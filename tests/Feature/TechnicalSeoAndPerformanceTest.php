<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Models\City;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Support\CacheKeys;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

use function Pest\Laravel\get;
use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    seed(SiteContentSeeder::class);
    Cache::forget(CacheKeys::SITEMAP_XML);
});

/**
 * Extract and decode all JSON-LD `<script type="application/ld+json">` blocks from an HTML response.
 *
 * @return list<array<string, mixed>>
 */
function extractJsonLdBlocks(string $html): array
{
    preg_match_all(
        '/<script\s+type="application\/ld\+json"\s*>(.*?)<\/script>/is',
        $html,
        $matches,
    );

    $blocks = [];

    foreach ($matches[1] as $rawJson) {
        $decoded = json_decode(trim($rawJson), true, 512, JSON_THROW_ON_ERROR);

        if (is_array($decoded)) {
            /** @var array<string, mixed> $decoded */
            $blocks[] = $decoded;
        }
    }

    return $blocks;
}

/**
 * Find the first decoded JSON-LD block matching a given `@type`.
 *
 * @param  list<array<string, mixed>>  $blocks
 * @param  string|list<string>  $expectedType
 * @return array<string, mixed>|null
 */
function findJsonLdByType(array $blocks, string|array $expectedType): ?array
{
    foreach ($blocks as $block) {
        if (($block['@type'] ?? null) === $expectedType) {
            return $block;
        }
    }

    return null;
}

test('sitemap.xml returns cached valid multilingual XML with hreflang alternates and invalidates on content changes', function (): void {
    Config::set('app.url', 'https://ladyneli-web.bineli.de');

    $response = get('/sitemap.xml');

    $response
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    expect((string) $response->headers->get('Cache-Control'))
        ->toContain('public')
        ->toContain('max-age=3600')
        ->and($response->headers->getCookies())->toBeEmpty();

    $xmlString = (string) $response->getContent();
    $xml = simplexml_load_string($xmlString);

    expect($xml)->not->toBeFalse()
        ->and(Cache::has(CacheKeys::SITEMAP_XML))->toBeTrue();

    foreach (Locale::cases() as $locale) {
        expect($xmlString)
            ->toContain('https://ladyneli-web.bineli.de/'.$locale->value.'</loc>')
            ->toContain('https://ladyneli-web.bineli.de/'.$locale->value.'/cities/tbilisi</loc>')
            ->toContain('https://ladyneli-web.bineli.de/'.$locale->value.'/cities/batumi</loc>')
            ->toContain('https://ladyneli-web.bineli.de/'.$locale->value.'/cities/kutaisi</loc>')
            ->toContain('https://ladyneli-web.bineli.de/'.$locale->value.'/blog/02-previous-marriage</loc>')
            ->toContain('https://ladyneli-web.bineli.de/'.$locale->value.'/pages/apostille-translation</loc>')
            ->toContain('hreflang="'.$locale->hreflang().'"');
    }

    expect($xmlString)->toContain('hreflang="x-default"');
    expect($xmlString)->not->toContain('/pages/about</loc>');
    expect($xmlString)->not->toContain('/pages/guide</loc>');
    expect($xmlString)->not->toContain('/pages/privacy</loc>');
    expect($xmlString)->not->toContain('/pages/terms</loc>');

    $category = PostCategory::query()->firstOrFail();
    $newPost = Post::factory()->create([
        'category_id' => $category->id,
        'slug' => 'fresh-seo-test-article',
        'is_published' => true,
    ]);

    expect(Cache::has(CacheKeys::SITEMAP_XML))->toBeFalse();

    $refreshed = get('/sitemap.xml');
    $refreshed->assertOk();

    expect((string) $refreshed->getContent())
        ->toContain('https://ladyneli-web.bineli.de/ru/blog/'.$newPost->slug.'</loc>');
});

test('robots.txt disallows admin and api and points to production sitemap url', function (): void {
    Config::set('app.url', 'https://ladyneli-web.bineli.de');

    $response = get('/robots.txt');

    $response
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSeeHtml('User-agent: *')
        ->assertSeeHtml('Disallow: /admin')
        ->assertSeeHtml('Disallow: /api')
        ->assertSeeHtml('Sitemap: https://ladyneli-web.bineli.de/sitemap.xml');

    expect($response->headers->getCookies())->toBeEmpty();
});

test('homepage outputs valid Organization LocalBusiness and FAQPage JSON-LD', function (): void {
    $response = get('/ru');
    $response->assertOk();

    $blocks = extractJsonLdBlocks((string) $response->getContent());
    $org = findJsonLdByType($blocks, ['Organization', 'LocalBusiness']);
    $faq = findJsonLdByType($blocks, 'FAQPage');

    expect($org)->toBeArray();
    expect($faq)->toBeArray();

    if (is_array($org) && is_array($faq)) {
        $mainEntity = $faq['mainEntity'] ?? [];

        expect($org['name'] ?? null)->toBe('Lady Neli LLC')
            ->and($org['alternateName'] ?? null)->toBe('Lady Neli')
            ->and($mainEntity)->toBeArray()
            ->and(is_array($mainEntity) ? count($mainEntity) : 0)->toBeGreaterThan(0);
    }
});

test('blog article outputs Article and BreadcrumbList JSON-LD alongside OpenGraph article and Twitter tags', function (): void {
    $response = get('/he/blog/02-previous-marriage');
    $response
        ->assertOk()
        ->assertSeeHtml('property="og:type" content="article"')
        ->assertSeeHtml('property="og:locale" content="he_IL"')
        ->assertSeeHtml('property="og:locale:alternate" content="ru_RU"')
        ->assertSeeHtml('property="article:published_time"')
        ->assertSeeHtml('name="twitter:card" content="summary_large_image"')
        ->assertSeeHtml('name="twitter:title"')
        ->assertSeeHtml('name="twitter:image"');

    $blocks = extractJsonLdBlocks((string) $response->getContent());
    $article = findJsonLdByType($blocks, 'Article');
    $breadcrumbs = findJsonLdByType($blocks, 'BreadcrumbList');

    expect($article)->toBeArray();
    expect($breadcrumbs)->toBeArray();

    if (is_array($article) && is_array($breadcrumbs)) {
        $publisher = $article['publisher'] ?? null;
        $items = $breadcrumbs['itemListElement'] ?? [];

        expect($article['inLanguage'] ?? null)->toBe('he')
            ->and(is_array($publisher) ? ($publisher['name'] ?? null) : null)->toBe('Lady Neli LLC')
            ->and(is_array($items) ? count($items) : 0)->toBe(4);
    }
});

test('city packages and services pages output Service Offer and BreadcrumbList JSON-LD', function (): void {
    $cityResponse = get('/en/cities/tbilisi');
    $cityResponse->assertOk();
    $cityBlocks = extractJsonLdBlocks((string) $cityResponse->getContent());
    $cityService = findJsonLdByType($cityBlocks, 'Service');
    $cityBreadcrumbs = findJsonLdByType($cityBlocks, 'BreadcrumbList');

    expect($cityService)->toBeArray();
    expect($cityBreadcrumbs)->toBeArray();

    if (is_array($cityService)) {
        $offers = $cityService['offers'] ?? [];
        $firstOffer = is_array($offers) ? ($offers[0] ?? null) : null;

        expect(is_array($offers) ? count($offers) : 0)->toBeGreaterThan(0)
            ->and(is_array($firstOffer) ? ($firstOffer['priceCurrency'] ?? null) : null)->toBe('EUR');
    }

    $packagesResponse = get('/en/packages');
    $packagesResponse->assertOk();
    $packagesBlocks = extractJsonLdBlocks((string) $packagesResponse->getContent());
    $packagesService = findJsonLdByType($packagesBlocks, 'Service');

    expect($packagesService)->toBeArray();

    if (is_array($packagesService)) {
        $catalog = $packagesService['hasOfferCatalog'] ?? null;
        $catalogItems = is_array($catalog) ? ($catalog['itemListElement'] ?? []) : [];

        expect(is_array($catalog) ? ($catalog['@type'] ?? null) : null)->toBe('OfferCatalog')
            ->and(is_array($catalogItems) ? count($catalogItems) : 0)->toBe(9);
    }

    $servicesResponse = get('/ru/services');
    $servicesResponse->assertOk();
    $servicesBlocks = extractJsonLdBlocks((string) $servicesResponse->getContent());
    $addonsService = findJsonLdByType($servicesBlocks, 'Service');

    expect($addonsService)->toBeArray();

    if (is_array($addonsService)) {
        $addonCatalog = $addonsService['hasOfferCatalog'] ?? null;
        $addonItems = is_array($addonCatalog) ? ($addonCatalog['itemListElement'] ?? []) : [];

        expect(is_array($addonItems) ? count($addonItems) : 0)->toBe(10);
    }
});

test('canonical and hreflang strip tracking query params and normalize cms alias routes', function (): void {
    $response = get('/ru/documents?utm_source=google&gclid=test123&mode=estimate');
    $response->assertOk();

    $html = (string) $response->getContent();
    expect($html)
        ->toContain('<link rel="canonical" href="'.url('/ru/documents').'" />')
        ->toContain('<link rel="alternate" hreflang="en" href="'.url('/en/documents').'" />');
    expect($html)->not->toContain('rel="canonical" href="'.url('/ru/documents').'?');

    $aliasResponse = get('/ru/documents-overview');
    $aliasResponse->assertOk();

    expect((string) $aliasResponse->getContent())
        ->toContain('<link rel="canonical" href="'.url('/ru/pages/documents-overview').'" />');
});

test('custom 404 and 500 error views render localized branded markup with RTL support', function (): void {
    get('/ru/unknown/non-existent-page')
        ->assertNotFound()
        ->assertSeeHtml('lang="ru"')
        ->assertSeeHtml('dir="ltr"')
        ->assertSeeHtml('name="robots" content="noindex, follow"')
        ->assertSeeHtml('/images/brand/Lady-Neli-Wordmark.svg')
        ->assertSee(__('site.errors.not_found_title', [], 'ru'));

    get('/he/unknown/non-existent-page')
        ->assertNotFound()
        ->assertSeeHtml('lang="he"')
        ->assertSeeHtml('dir="rtl"')
        ->assertSee(__('site.errors.not_found_title', [], 'he'));

    get('/ar/unknown/non-existent-page')
        ->assertNotFound()
        ->assertSeeHtml('lang="ar"')
        ->assertSeeHtml('dir="rtl"')
        ->assertSee(__('site.errors.not_found_title', [], 'ar'));

    $rendered500Ar = view('errors.500')->render();

    expect($rendered500Ar)
        ->toContain('lang="ar"')
        ->toContain('dir="rtl"')
        ->toContain('500')
        ->toContain(__('site.errors.server_error_title', [], 'ar'))
        ->toContain('/images/brand/Lady-Neli-Wordmark.svg');
});

test('lazy loading prevention is active in non-production and all public routes render without lazy loading violations', function (): void {
    expect(Model::preventsLazyLoading())->toBeTrue();

    $publicRoutes = [
        '/ru',
        '/he',
        '/ar',
        '/ru/documents',
        '/ru/guide',
        '/en/packages',
        '/ru/services',
        '/ru/cities/tbilisi',
        '/de/cities/batumi',
        '/ka/cities/kutaisi',
        '/ru/about',
        '/en/stories',
        '/tr/contacts',
        '/ru/blog',
        '/ru/blog/02-previous-marriage',
        '/ru/pages/apostille-translation',
        '/ru/pages/documents-overview',
        '/ru/privacy',
        '/ru/terms',
    ];

    foreach ($publicRoutes as $path) {
        get($path)->assertOk();
    }

    $city = City::query()->where('slug', 'tbilisi')->firstOrFail();
    $page = Page::query()->where('slug', 'guide')->firstOrFail();
    expect($city->slug)->toBe('tbilisi')
        ->and($page->slug)->toBe('guide');
});
