<?php

declare(strict_types=1);

use App\Actions\Crm\SyncCrmCatalogAction;
use App\Enums\AddonCategory;
use App\Enums\FaqSource;
use App\Enums\Locale;
use App\Enums\PackageFormat;
use App\Enums\PackageTier;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Packages\Pages\ListPackages;
use App\Filament\Widgets\StatsOverviewWidget;
use App\Models\AddonService;
use App\Models\City;
use App\Models\Faq;
use App\Models\Package;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\CatalogCacheService;
use App\Services\SiteSettingsService;
use App\Services\Vtiger\Exceptions\VtigerConnectionException;
use App\Support\CacheKeys;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\PendingCommand;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;

uses(RefreshDatabase::class);

function enableVtigerForCatalog(): void
{
    config()->set('vtiger.enabled', true);
    config()->set('vtiger.api_url', 'https://crm.example.test/webservice.php');
    config()->set('vtiger.api_user', 'api_website');
    config()->set('vtiger.api_access_key', 'catalog-secret-key');
    config()->set('vtiger.default_assigned_user_id', '19x1');
}

/**
 * @param  list<array<string, mixed>>  $products
 * @param  list<array<string, mixed>>  $services
 * @param  list<array<string, mixed>>  $faqs
 */
function fakeVtigerCatalogResponses(array $products, array $services, array $faqs): void
{
    Http::fake([
        'https://crm.example.test/webservice.php*' => function (Request $request) use ($products, $services, $faqs) {
            $op = $request->data()['operation'] ?? null;

            if ($op === 'getchallenge') {
                return Http::response(['success' => true, 'result' => ['token' => 'tok_cat']]);
            }

            if ($op === 'login') {
                return Http::response(['success' => true, 'result' => ['sessionName' => 'sess_cat', 'userId' => '19x1']]);
            }

            if ($op === 'query') {
                $rawQuery = $request->data()['query'] ?? null;
                $vtql = is_string($rawQuery) ? $rawQuery : '';

                if (str_contains($vtql, 'FROM Products')) {
                    return Http::response(['success' => true, 'result' => $products]);
                }

                if (str_contains($vtql, 'FROM Services')) {
                    return Http::response(['success' => true, 'result' => $services]);
                }

                if (str_contains($vtql, 'FROM Faq')) {
                    return Http::response(['success' => true, 'result' => $faqs]);
                }
            }

            return Http::response(['success' => false]);
        },
    ]);
}

test('SyncCrmCatalogAction syncs packages, services, and FAQs, preserves 7-language translations, deactivates unpublished rows, and refreshes caches', function (): void {
    enableVtigerForCatalog();
    Http::preventStrayRequests();

    $city = City::factory()->create([
        'slug' => 'tbilisi',
        'crm_code' => 'Tbilisi',
    ]);

    SiteSetting::factory()->create([
        'brand_name' => 'Lady Neli',
        'legal_name' => 'Lady Neli LLC',
        'last_crm_sync_at' => null,
    ]);

    $existingPackage = Package::factory()->create([
        'city_id' => $city->id,
        'crm_code' => 'PKG-TBILISI-CLASSIC',
        'slug' => 'tbilisi-classic',
        'tier' => PackageTier::ClassicForTwo,
        'format' => PackageFormat::Ceremony,
        'price_eur' => '1450.00',
        'weekend_price_eur' => null,
        'price_is_from' => false,
        'is_active' => true,
        'sort_order' => 20,
        'title' => [
            'ru' => 'Классика для двоих (Маркетинговый текст)',
            'en' => 'Classic for Two (Editorial Copy)',
            'he' => 'קלאסי לשניים',
        ],
        'pitch' => ['ru' => 'Сохранённый питч'],
        'description' => ['ru' => 'Сохранённое описание'],
        'includes' => ['ru' => ['Перевод паспортов', 'Апостиль']],
        'note' => ['ru' => 'Сохранённая заметка'],
    ]);

    $removedPackage = Package::factory()->create([
        'city_id' => $city->id,
        'crm_code' => 'PKG-RETIRED',
        'slug' => 'retired-package',
        'is_active' => true,
    ]);

    $existingService = AddonService::factory()->create([
        'crm_code' => 'ADDON-URGENT-APOSTILLE',
        'slug' => 'urgent-apostille',
        'category' => AddonCategory::Legalization,
        'city_scope' => 'all',
        'price_eur' => '150.00',
        'price_is_from' => false,
        'is_active' => true,
        'title' => [
            'ru' => 'Срочный апостиль (7-язычный заголовок)',
            'de' => 'Express-Apostille',
        ],
        'description' => ['ru' => 'Уникальное маркетинговое описание услуги'],
        'note' => ['ru' => 'Без доплат'],
    ]);

    $removedService = AddonService::factory()->create([
        'crm_code' => 'ADDON-RETIRED',
        'slug' => 'retired-addon',
        'is_active' => true,
    ]);

    $existingCrmFaq = Faq::factory()->create([
        'crm_code' => 'FAQ-COST',
        'locale' => Locale::Ru,
        'category' => 'Pricing & Payment',
        'question' => 'Старый вопрос',
        'answer' => 'Старый ответ',
        'source' => FaqSource::Local,
        'is_active' => true,
    ]);

    $retiredCrmFaq = Faq::factory()->create([
        'crm_code' => 'FAQ-OLD-CRM',
        'locale' => Locale::Ru,
        'source' => FaqSource::Crm,
        'is_active' => true,
    ]);

    $localOnlyFaq = Faq::factory()->create([
        'crm_code' => 'FAQ-COST',
        'locale' => Locale::En,
        'source' => FaqSource::Local,
        'is_active' => true,
        'question' => 'Local English FAQ that must stay active',
    ]);

    // Warm catalog caches before sync
    resolve(CatalogCacheService::class)->activePackages();
    resolve(CatalogCacheService::class)->activeAddonServices();
    resolve(CatalogCacheService::class)->activeFaqs(Locale::Ru);
    resolve(SiteSettingsService::class)->get();

    expect(Cache::has(CacheKeys::PACKAGES_ACTIVE))->toBeTrue()
        ->and(Cache::has(CacheKeys::ADDON_SERVICES_ACTIVE))->toBeTrue()
        ->and(Cache::has(CacheKeys::faqs(Locale::Ru)))->toBeTrue();

    fakeVtigerCatalogResponses(
        products: [
            [
                'id' => '14x10',
                'productname' => 'CRM Internal Product Name',
                'productcategory' => 'Wedding Package',
                'unit_price' => '1590.00',
                'discontinued' => '1',
                'ln_web_code' => 'PKG-TBILISI-CLASSIC',
                'ln_publish_web' => '1',
                'ln_city' => 'Tbilisi',
                'ln_package_tier' => 'Classic for Two',
                'ln_price_is_from' => '1',
                'ln_weekend_price' => '1790.00',
                'ln_processing_days' => '2-4 business days',
                'ln_sort_order' => '15',
            ],
        ],
        services: [
            [
                'id' => '25x20',
                'servicename' => 'CRM Internal Service Name',
                'servicecategory' => 'Legalization',
                'unit_price' => '175.00',
                'discontinued' => '1',
                'ln_web_code' => 'ADDON-URGENT-APOSTILLE',
                'ln_publish_web' => '1',
                'ln_city' => 'All',
                'ln_price_is_from' => '0',
                'ln_price_unit' => 'per_document',
                'ln_sort_order' => '5',
            ],
        ],
        faqs: [
            [
                'id' => '15x30',
                'question' => 'Актуальный вопрос из CRM',
                'faq_answer' => 'Актуальный ответ из CRM',
                'faqcategories' => 'Pricing & Payment',
                'faqstatus' => 'Published',
                'ln_web_code' => 'FAQ-COST',
                'ln_publish_web' => '1',
                'ln_language' => 'ru',
                'ln_sort_order' => '10',
            ],
            [
                'id' => '15x31',
                'question' => 'New CRM FAQ in German',
                'faq_answer' => 'Antwort direkt aus Vtiger CRM.',
                'faqcategories' => 'Documents',
                'faqstatus' => 'Published',
                'ln_web_code' => 'FAQ-NEW-DE',
                'ln_publish_web' => '1',
                'ln_language' => 'de',
                'ln_sort_order' => '25',
            ],
        ],
    );

    $result = SyncCrmCatalogAction::make()->handle();

    expect($result->synced)->toBeTrue()
        ->and($result->packagesUpdated)->toBe(1)
        ->and($result->packagesDeactivated)->toBe(1)
        ->and($result->servicesUpdated)->toBe(1)
        ->and($result->servicesDeactivated)->toBe(1)
        ->and($result->faqsUpdated)->toBe(1)
        ->and($result->faqsCreated)->toBe(1)
        ->and($result->faqsDeactivated)->toBe(1)
        ->and($result->syncedAt)->not->toBeNull();

    // Package updated from CRM while 7-language copy is untouched
    $existingPackage->refresh();
    expect($existingPackage->vtiger_id)->toBe('14x10')
        ->and((string) $existingPackage->price_eur)->toBe('1590.00')
        ->and((string) $existingPackage->weekend_price_eur)->toBe('1790.00')
        ->and($existingPackage->price_is_from)->toBeTrue()
        ->and($existingPackage->processing_days)->toBe('2-4 business days')
        ->and($existingPackage->sort_order)->toBe(15)
        ->and($existingPackage->is_active)->toBeTrue()
        ->and($existingPackage->synced_at)->not->toBeNull()
        ->and($existingPackage->getTranslation('title', Locale::Ru))->toBe('Классика для двоих (Маркетинговый текст)')
        ->and($existingPackage->getTranslation('title', Locale::En))->toBe('Classic for Two (Editorial Copy)')
        ->and($existingPackage->getTranslation('title', Locale::He))->toBe('קלאסי לשניים')
        ->and($existingPackage->getTranslation('pitch', Locale::Ru))->toBe('Сохранённый питч')
        ->and($existingPackage->getTranslationList('includes', Locale::Ru))->toBe(['Перевод паспортов', 'Апостиль']);

    // Unpublished package deactivated, NOT deleted
    $removedPackage->refresh();
    expect($removedPackage->is_active)->toBeFalse();

    // Service updated from CRM while 7-language copy is untouched
    $existingService->refresh();
    expect($existingService->vtiger_id)->toBe('25x20')
        ->and((string) $existingService->price_eur)->toBe('175.00')
        ->and($existingService->sort_order)->toBe(5)
        ->and($existingService->getTranslation('title', Locale::Ru))->toBe('Срочный апостиль (7-язычный заголовок)')
        ->and($existingService->getTranslation('title', Locale::De))->toBe('Express-Apostille')
        ->and($existingService->getTranslation('description', Locale::Ru))->toBe('Уникальное маркетинговое описание услуги');

    $removedService->refresh();
    expect($removedService->is_active)->toBeFalse();

    // FAQs synced; CRM-retired deactivated; Local FAQ preserved
    $existingCrmFaq->refresh();
    expect($existingCrmFaq->vtiger_id)->toBe('15x30')
        ->and($existingCrmFaq->source)->toBe(FaqSource::Crm)
        ->and($existingCrmFaq->question)->toBe('Актуальный вопрос из CRM')
        ->and($existingCrmFaq->is_active)->toBeTrue();

    $newDeFaq = Faq::query()->where('crm_code', 'FAQ-NEW-DE')->where('locale', 'de')->first();
    expect($newDeFaq)->not->toBeNull()
        ->and($newDeFaq?->source)->toBe(FaqSource::Crm)
        ->and($newDeFaq?->vtiger_id)->toBe('15x31');

    $retiredCrmFaq->refresh();
    expect($retiredCrmFaq->is_active)->toBeFalse();

    $localOnlyFaq->refresh();
    expect($localOnlyFaq->is_active)->toBeTrue();

    // Site settings last_crm_sync_at updated & caches invalidated
    expect(Cache::has(CacheKeys::PACKAGES_ACTIVE))->toBeFalse()
        ->and(Cache::has(CacheKeys::ADDON_SERVICES_ACTIVE))->toBeFalse()
        ->and(Cache::has(CacheKeys::faqs(Locale::Ru)))->toBeFalse()
        ->and(resolve(SiteSettingsService::class)->lastCrmSyncAt())->not->toBeNull();
});

test('SyncCrmCatalogAction degrades gracefully when disabled or when Vtiger is unreachable', function (): void {
    Http::preventStrayRequests();

    $package = Package::factory()->create([
        'crm_code' => 'PKG-TBILISI-MIN',
        'price_eur' => '800.00',
        'is_active' => true,
    ]);

    config()->set('vtiger.enabled', false);
    $skipped = SyncCrmCatalogAction::make()->handle();

    expect($skipped->synced)->toBeFalse()
        ->and($skipped->skippedReason)->toContain('VTIGER_ENABLED=false');

    $package->refresh();
    expect($package->is_active)->toBeTrue();

    enableVtigerForCatalog();
    Http::fake([
        'https://crm.example.test/webservice.php*' => Http::failedConnection(),
    ]);

    expect(static fn () => SyncCrmCatalogAction::make()->handle())
        ->toThrow(VtigerConnectionException::class);

    // Local mirror must stay completely intact and active
    $package->refresh();
    expect($package->is_active)->toBeTrue()
        ->and((string) $package->price_eur)->toBe('800.00');
});

test('artisan crm:sync-catalog and crm:healthcheck commands report status cleanly', function (): void {
    enableVtigerForCatalog();
    Http::preventStrayRequests();

    Http::fake([
        'https://crm.example.test/webservice.php*' => function (Request $request) {
            $op = $request->data()['operation'] ?? null;

            if ($op === 'getchallenge') {
                return Http::response(['success' => true, 'result' => ['token' => 't_hc']]);
            }

            if ($op === 'login') {
                return Http::response(['success' => true, 'result' => ['sessionName' => 's_hc', 'userId' => '19x1']]);
            }

            if ($op === 'describe') {
                $rawModule = $request->data()['elementType'] ?? null;
                $module = is_string($rawModule) ? $rawModule : '';
                $fieldsByModule = [
                    'Leads' => ['lastname', 'leadsource', 'ln_external_lead_id', 'ln_call_id', 'ln_consent_analytics', 'ln_consent_marketing'],
                    'Products' => ['productname', 'unit_price', 'discontinued', 'ln_web_code', 'ln_publish_web'],
                    'Services' => ['servicename', 'unit_price', 'discontinued', 'ln_web_code', 'ln_publish_web'],
                    'Faq' => ['question', 'faq_answer', 'faqcategories', 'faqstatus', 'ln_web_code', 'ln_publish_web', 'ln_language'],
                ];

                $fields = array_map(
                    static fn (string $name): array => ['name' => $name],
                    $fieldsByModule[$module] ?? [],
                );

                return Http::response(['success' => true, 'result' => ['name' => $module, 'fields' => $fields]]);
            }

            if ($op === 'query') {
                return Http::response(['success' => true, 'result' => []]);
            }

            return Http::response(['success' => false]);
        },
    ]);

    $healthcheck = artisan('crm:healthcheck');
    expect($healthcheck)->toBeInstanceOf(PendingCommand::class);
    if ($healthcheck instanceof PendingCommand) {
        $healthcheck->expectsOutputToContain('Vtiger CRM healthcheck passed')
            ->assertSuccessful()
            ->run();
    }

    $syncCommand = artisan('crm:sync-catalog');
    expect($syncCommand)->toBeInstanceOf(PendingCommand::class);
    if ($syncCommand instanceof PendingCommand) {
        $syncCommand->expectsOutputToContain('Vtiger CRM catalog synchronized successfully.')
            ->assertSuccessful()
            ->run();
    }

    config()->set('vtiger.enabled', false);

    $disabledHealthcheck = artisan('crm:healthcheck');
    expect($disabledHealthcheck)->toBeInstanceOf(PendingCommand::class);
    if ($disabledHealthcheck instanceof PendingCommand) {
        $disabledHealthcheck->expectsOutputToContain('VTIGER_ENABLED=false')
            ->assertFailed()
            ->run();
    }
});

test('Filament catalog action, Dashboard action, and StatsOverviewWidget execute SyncCrmCatalogAction', function (): void {
    enableVtigerForCatalog();
    Http::preventStrayRequests();
    Filament::setCurrentPanel('admin');

    $admin = User::factory()->admin()->create();
    $city = City::factory()->create(['slug' => 'tbilisi', 'crm_code' => 'Tbilisi']);
    $package = Package::factory()->create([
        'city_id' => $city->id,
        'crm_code' => 'PKG-TBILISI-MIN',
        'price_eur' => '800.00',
    ]);

    fakeVtigerCatalogResponses(
        products: [
            [
                'id' => '14x1',
                'productname' => 'Legal Minimum',
                'unit_price' => '850.00',
                'discontinued' => '1',
                'ln_web_code' => 'PKG-TBILISI-MIN',
                'ln_publish_web' => '1',
                'ln_city' => 'Tbilisi',
                'ln_package_tier' => 'Legal Minimum',
                'ln_price_is_from' => '0',
                'ln_sort_order' => '10',
            ],
        ],
        services: [],
        faqs: [],
    );

    actingAs($admin);

    Livewire::test(ListPackages::class)
        ->callAction('syncCrmCatalog')
        ->assertNotified();

    $package->refresh();
    expect((string) $package->price_eur)->toBe('850.00')
        ->and($package->vtiger_id)->toBe('14x1');

    Livewire::test(Dashboard::class)
        ->callAction('syncCrmCatalog')
        ->assertNotified();

    Livewire::test(StatsOverviewWidget::class)
        ->call('syncCrmCatalog')
        ->assertNotified();
});
