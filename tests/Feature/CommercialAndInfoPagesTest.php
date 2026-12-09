<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Models\City;
use App\Models\Package;
use App\Models\Page;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;
use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    seed(SiteContentSeeder::class);
});

test('all stage 6 commercial, city, trust, guide, and CMS pages respond 200 across all 7 locales with proper direction and zero legacy brand', function (Locale $locale): void {
    $prefix = '/'.$locale->value;
    $expectedDir = $locale->direction();

    $routes = [
        "{$prefix}/packages",
        "{$prefix}/cities/tbilisi",
        "{$prefix}/cities/batumi",
        "{$prefix}/cities/kutaisi",
        "{$prefix}/services",
        "{$prefix}/guide",
        "{$prefix}/about",
        "{$prefix}/stories",
        "{$prefix}/contacts",
        "{$prefix}/pages/documents-overview",
        "{$prefix}/pages/apostille-translation",
        "{$prefix}/pages/privacy",
        "{$prefix}/pages/terms",
        "{$prefix}/privacy",
        "{$prefix}/terms",
        "{$prefix}/apostille-translation",
    ];

    foreach ($routes as $url) {
        $response = get($url);

        $response
            ->assertOk()
            ->assertSeeHtml('lang="'.$locale->value.'"')
            ->assertSeeHtml('dir="'.$expectedDir.'"')
            ->assertSeeHtml('rel="canonical"');

        expect(strtolower($response->getContent() ?: ''))
            ->not->toContain('bineli', "Legacy brand leak found on {$url}");
    }
})->with([
    'ru' => [Locale::Ru],
    'en' => [Locale::En],
    'de' => [Locale::De],
    'tr' => [Locale::Tr],
    'ka' => [Locale::Ka],
    'he' => [Locale::He],
    'ar' => [Locale::Ar],
]);

test('unknown or inactive cities and unknown or unpublished CMS pages return 404', function (): void {
    get('/ru/cities/unknown-city')->assertNotFound();
    get('/en/cities/sighnaghi')->assertNotFound();
    get('/ru/pages/non-existent-page')->assertNotFound();
    get('/he/non-existent-page')->assertNotFound();

    $inactiveCity = City::factory()->create([
        'slug' => 'telavi',
        'is_active' => false,
    ]);
    get('/ru/cities/'.$inactiveCity->slug)->assertNotFound();

    $draftPage = Page::factory()->create([
        'slug' => 'unpublished-draft',
        'is_published' => false,
    ]);
    get('/ru/pages/'.$draftPage->slug)->assertNotFound();
    get('/ru/'.$draftPage->slug)->assertNotFound();
});

test('packages page displays live CRM prices, weekend rates, from markers, filters, and F03 preselected links', function (): void {
    /** @var Package|null $classic */
    $classic = Package::query()->where('crm_code', 'PKG-TBILISI-CLASSIC')->first();
    expect($classic)->not->toBeNull();

    $classic?->update([
        'price_eur' => 1490,
        'weekend_price_eur' => 1690,
    ]);

    $response = get('/ru/packages');

    $response
        ->assertOk()
        ->assertSee('800')
        ->assertSee('1 490')
        ->assertSee('1 690')
        ->assertSee('2 800')
        ->assertSee('4 900')
        ->assertSee('Выходной день')
        ->assertSee('packageCatalogFilter')
        ->assertSeeHtml('/ru/documents?mode=estimate&amp;city=tbilisi&amp;package=tbilisi-classic-for-two#estimate-form')
        ->assertSeeHtml('/ru/cities/tbilisi')
        ->assertSeeHtml('/ru/cities/batumi')
        ->assertSeeHtml('/ru/cities/kutaisi');
});

test('city page renders localized places, route advice, city packages with F03 query params, relevant addons, and links to other 2 cities', function (): void {
    $response = get('/ru/cities/tbilisi');

    $response
        ->assertOk()
        ->assertSee('Тбилиси')
        ->assertSee('Дом Юстиции Тбилиси')
        ->assertSee('800')
        ->assertSee('1 450')
        ->assertSeeHtml('/ru/documents?mode=estimate&amp;city=tbilisi&amp;package=tbilisi-legal-minimum#estimate-form')
        ->assertSeeHtml('/ru/services?city=tbilisi')
        ->assertSeeHtml('/ru/cities/batumi')
        ->assertSeeHtml('/ru/cities/kutaisi')
        ->assertSee('Встреча в аэропорту Тбилиси и трансфер');

    $batumiResponse = get('/en/cities/batumi');

    $batumiResponse
        ->assertOk()
        ->assertSee('Batumi')
        ->assertSee('900')
        ->assertSeeHtml('/en/documents?mode=estimate&amp;city=batumi&amp;package=batumi-legal-minimum#estimate-form')
        ->assertSeeHtml('/en/cities/tbilisi')
        ->assertSeeHtml('/en/cities/kutaisi')
        ->assertDontSee('Tbilisi Airport Meet & Transfer');
});

test('services page renders categorized addons from cache and interactive Alpine addonBuilder targeting F03', function (): void {
    $response = get('/ru/services?city=tbilisi');

    $response
        ->assertOk()
        ->assertSee('Легализация')
        ->assertSee('Логистика и трансферы')
        ->assertSee('Стиль и образ')
        ->assertSee('Фото и видео')
        ->assertSee('Церемония и декор')
        ->assertSee('Срочный апостиль (1 рабочий день)')
        ->assertSee('150')
        ->assertSee('400')
        ->assertSee('По расчёту')
        ->assertSee('addonBuilder')
        ->assertSeeHtml('data-addon-slug="urgent-apostille"')
        ->assertSeeHtml('data-addon-slug="live-floral-arch"')
        ->assertSeeHtml('/ru/documents?mode=estimate#estimate-form');
});

test('guide page opens without contact gate and displays 7 steps, 4 budget categories, comparison table, and print trigger', function (): void {
    $response = get('/ru/guide');

    $response
        ->assertOk()
        ->assertSee('Общая памятка: документы, этапы и расходы')
        ->assertSee('7 шагов от первого запроса до готового свидетельства')
        ->assertSee('4 категории расходов для честного расчёта')
        ->assertSee('Таблица сравнения предложений по одинаковому составу')
        ->assertSeeHtml('window.print()')
        ->assertSeeHtml('/ru/documents?mode=plan#plan-form');
});

test('about page renders CMS content, team members, and embedded F04 question form', function (): void {
    $response = get('/ru/about');

    $response
        ->assertOk()
        ->assertSee('О компании Lady Neli LLC')
        ->assertSee('Илья Билецкий')
        ->assertSee('Евгения')
        ->assertSeeHtml('data-form-id="F04"')
        ->assertSeeHtml('name="source_topic" value="about"');
});

test('stories page renders real case scenarios and honest permission-based publishing notice', function (): void {
    $response = get('/ru/stories');

    $response
        ->assertOk()
        ->assertSee('Честная политика публикаций')
        ->assertSee('Israel + Ukraine')
        ->assertSee('Germany + Third Country')
        ->assertSee('International Couple')
        ->assertSeeHtml('/ru/cities/tbilisi')
        ->assertSeeHtml('/ru/cities/batumi');
});

test('contacts page renders official channels, LTR phone, working hours, legal details, and embedded F04 form', function (): void {
    $response = get('/he/contacts');

    $response
        ->assertOk()
        ->assertSeeHtml('dir="rtl"')
        ->assertSee('WhatsApp')
        ->assertSee('Telegram')
        ->assertSee('Viber')
        ->assertSee('info@ladyneli.ge')
        ->assertSeeHtml('dir="ltr"')
        ->assertSee('+995 599 00 00 00')
        ->assertSee('Lady Neli LLC')
        ->assertSeeHtml('data-form-id="F04"')
        ->assertSeeHtml('name="source_topic" value="contacts"');
});

test('universal CMS page route renders seeded and custom Filament-created pages with section anchors', function (): void {
    get('/ru/pages/apostille-translation')
        ->assertOk()
        ->assertSee('Апостиль и перевод свидетельства о браке в Грузии')
        ->assertSeeHtml('id="for-germany"')
        ->assertSeeHtml('id="for-israel"')
        ->assertSeeHtml('/ru/documents?mode=plan#plan-form');

    Page::factory()->create([
        'slug' => 'custom-filament-landing',
        'template' => 'default',
        'is_published' => true,
        'title' => ['ru' => 'Пользовательская страница из Filament', 'en' => 'Custom Filament Page'],
        'subtitle' => ['ru' => 'Описание новой страницы', 'en' => 'Subtitle'],
        'body' => ['ru' => '<p>Уникальный текст из админ-панели.</p>', 'en' => '<p>Custom body.</p>'],
        'sections_json' => [
            'ru' => [
                ['id' => 'custom-sec', 'heading' => 'Секция из CMS', 'items' => ['Первый пункт']],
            ],
            'en' => [
                ['id' => 'custom-sec', 'heading' => 'CMS Section', 'items' => ['First point']],
            ],
        ],
    ]);

    get('/ru/pages/custom-filament-landing')
        ->assertOk()
        ->assertSee('Пользовательская страница из Filament')
        ->assertSee('Уникальный текст из админ-панели.')
        ->assertSeeHtml('id="custom-sec"');
});
