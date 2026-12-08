<?php

declare(strict_types=1);

use App\Enums\AddonCategory;
use App\Enums\CrmSyncStatus;
use App\Enums\FaqSource;
use App\Enums\LeadFormId;
use App\Enums\Locale;
use App\Enums\PackageFormat;
use App\Enums\PackageTier;
use App\Enums\PostTargetForm;
use App\Models\AddonService;
use App\Models\City;
use App\Models\Faq;
use App\Models\LeadSubmission;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\SiteSetting;
use App\Models\Story;
use App\Models\TeamMember;
use App\Services\CatalogCacheService;
use App\Services\SiteSettingsService;
use App\Support\CacheKeys;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

test('all domain factories persist valid models with relationships and enum casts', function (): void {
    $settings = SiteSetting::factory()->create();
    $city = City::factory()->create(['slug' => 'tbilisi', 'crm_code' => 'Tbilisi']);
    $package = Package::factory()->featured()->for($city)->create([
        'crm_code' => 'PKG-TBILISI-MIN',
        'tier' => PackageTier::LegalMinimum,
        'format' => PackageFormat::Registration,
        'price_eur' => 800.00,
    ]);
    $addon = AddonService::factory()->create([
        'crm_code' => 'ADDON-URGENT-APOSTILLE',
        'category' => AddonCategory::Legalization,
        'city_scope' => 'all',
        'price_eur' => 150.00,
    ]);
    $faq = Faq::factory()->fromCrm()->create([
        'crm_code' => 'FAQ-COST',
        'locale' => Locale::Ru,
    ]);
    $category = PostCategory::factory()->create(['slug' => 'documents']);
    $post = Post::factory()->for($category, 'category')->create([
        'code' => 'B01',
        'target_form' => PostTargetForm::F01,
    ]);
    $page = Page::factory()->create(['slug' => 'about']);
    $story = Story::factory()->for($city)->create();
    $member = TeamMember::factory()->founder()->create();
    $lead = LeadSubmission::factory()->create([
        'form_id' => LeadFormId::F01,
        'locale' => Locale::He,
        'crm_status' => CrmSyncStatus::Pending,
    ]);

    expect($settings->brand_name)->toBe('Lady Neli')
        ->and($city->packages)->toHaveCount(1)
        ->and($city->stories)->toHaveCount(1)
        ->and($package->city?->is($city))->toBeTrue()
        ->and($package->tier)->toBe(PackageTier::LegalMinimum)
        ->and($package->format)->toBe(PackageFormat::Registration)
        ->and($addon->category)->toBe(AddonCategory::Legalization)
        ->and($faq->locale)->toBe(Locale::Ru)
        ->and($faq->source)->toBe(FaqSource::Crm)
        ->and($category->posts)->toHaveCount(1)
        ->and($post->category?->is($category))->toBeTrue()
        ->and($post->target_form)->toBe(PostTargetForm::F01)
        ->and($page->is_published)->toBeTrue()
        ->and($story->city?->is($city))->toBeTrue()
        ->and($member->is_founder)->toBeTrue()
        ->and($lead->form_id)->toBe(LeadFormId::F01)
        ->and($lead->locale)->toBe(Locale::He)
        ->and($lead->crm_status)->toBe(CrmSyncStatus::Pending);
});

test('faqs enforce composite uniqueness on crm_code and locale while allowing same crm_code across locales', function (): void {
    Faq::factory()->create(['crm_code' => 'FAQ-COST', 'locale' => Locale::Ru]);
    Faq::factory()->create(['crm_code' => 'FAQ-COST', 'locale' => Locale::En]);

    expect(Faq::query()->where('crm_code', 'FAQ-COST')->count())->toBe(2);

    expect(fn (): Faq => Faq::factory()->create(['crm_code' => 'FAQ-COST', 'locale' => Locale::Ru]))
        ->toThrow(QueryException::class);
});

test('site settings service caches settings, provides defaults when empty, and invalidates on update', function (): void {
    Cache::flush();

    $service = resolve(SiteSettingsService::class);

    expect($service->brandName())->toBe('Lady Neli')
        ->and($service->legalName())->toBe('Lady Neli LLC')
        ->and($service->phone())->toBeNull();

    $settings = SiteSetting::factory()->create([
        'phone' => '+995599112233',
        'email' => 'team@ladyneli.ge',
    ]);

    expect(Cache::has(CacheKeys::SITE_SETTINGS))->toBeFalse()
        ->and($service->phone())->toBe('+995599112233')
        ->and(Cache::has(CacheKeys::SITE_SETTINGS))->toBeTrue();

    $settings->update(['phone' => '+995599445566']);

    expect(Cache::has(CacheKeys::SITE_SETTINGS))->toBeFalse()
        ->and($service->phone())->toBe('+995599445566');
});

test('catalog cache service caches active catalog records and invalidates when models change', function (): void {
    Cache::flush();

    $cacheService = resolve(CatalogCacheService::class);

    $tbilisi = City::factory()->create(['slug' => 'tbilisi', 'is_active' => true, 'sort_order' => 1]);
    City::factory()->inactive()->create(['slug' => 'inactive-city']);

    Package::factory()->for($tbilisi)->create(['is_active' => true, 'sort_order' => 1]);
    Package::factory()->inactive()->for($tbilisi)->create();

    AddonService::factory()->create(['city_scope' => 'all', 'is_active' => true]);
    AddonService::factory()->create(['city_scope' => 'tbilisi', 'is_active' => true]);
    AddonService::factory()->create(['city_scope' => 'batumi', 'is_active' => true]);

    Faq::factory()->create(['locale' => Locale::Ru, 'is_active' => true]);
    Faq::factory()->inactive()->create(['locale' => Locale::Ru]);

    expect($cacheService->activeCities())->toHaveCount(1)
        ->and($cacheService->activePackages('tbilisi'))->toHaveCount(1)
        ->and($cacheService->activeAddonServices('tbilisi'))->toHaveCount(2)
        ->and($cacheService->activeFaqs(Locale::Ru))->toHaveCount(1)
        ->and(Cache::has(CacheKeys::CITIES_ACTIVE))->toBeTrue()
        ->and(Cache::has(CacheKeys::cityPackages('tbilisi')))->toBeTrue()
        ->and(Cache::has(CacheKeys::faqs(Locale::Ru)))->toBeTrue();

    Package::factory()->for($tbilisi)->create(['is_active' => true, 'sort_order' => 2]);

    expect(Cache::has(CacheKeys::cityPackages('tbilisi')))->toBeFalse()
        ->and($cacheService->activePackages('tbilisi'))->toHaveCount(2);

    $cacheService->forgetAllCatalog();

    expect(Cache::has(CacheKeys::CITIES_ACTIVE))->toBeFalse()
        ->and(Cache::has(CacheKeys::cityPackages('tbilisi')))->toBeFalse()
        ->and(Cache::has(CacheKeys::faqs(Locale::Ru)))->toBeFalse();
});
