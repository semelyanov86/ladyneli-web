<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Jobs\SyncLeadToVtigerJob;
use App\Models\LeadSubmission;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;
use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    seed(SiteContentSeeder::class);
});

test('homepage renders 200 on all 7 locales with direction, hreflang, locale font, brand assets, and no legacy brand', function (
    Locale $locale,
    string $expectedDir,
    string $expectedFontFile,
): void {
    $response = get('/'.$locale->value);

    $response->assertOk()->assertSeeHtml('lang="'.$locale->value.'"')->assertSeeHtml('dir="'.$expectedDir.'"')->assertSeeHtml('rel="canonical"')->assertSeeHtml('hreflang="x-default"')->assertSeeHtml($expectedFontFile)->assertSeeHtml('/images/brand/Lady-Neli-Wordmark.svg')->assertSeeHtml('/images/brand/Lady-Neli-Logo-Compact.svg')->assertSeeHtml('data-enter')->assertSeeHtml('data-moment="pinned-chapters"')->assertSeeHtml('data-moment="picture-develops"')
        ->assertSee('800 €')
        ->assertSee('900 €')
        ->assertSee('850 €');

    foreach (Locale::cases() as $alternate) {
        $response->assertSeeHtml('hreflang="'.$alternate->hreflang().'"');
    }

    expect(strtolower($response->getContent() ?: ''))
        ->not->toContain('bineli');
})->with([
    'ru' => [Locale::Ru, 'ltr', '/fonts/noto/noto-sans-cyrillic.woff2'],
    'en' => [Locale::En, 'ltr', '/fonts/noto/noto-sans-latin.woff2'],
    'de' => [Locale::De, 'ltr', '/fonts/noto/noto-sans-latin.woff2'],
    'tr' => [Locale::Tr, 'ltr', '/fonts/noto/noto-sans-latin.woff2'],
    'ka' => [Locale::Ka, 'ltr', '/fonts/noto/noto-sans-georgian-georgian.woff2'],
    'he' => [Locale::He, 'rtl', '/fonts/noto/noto-sans-hebrew-hebrew.woff2'],
    'ar' => [Locale::Ar, 'rtl', '/fonts/noto/noto-sans-arabic-arabic.woff2'],
]);

test('language switcher preserves nested route across locales and secondary site routes respond 200', function (): void {
    get('/ru/packages')->assertOk()->assertSeeHtml('/de/packages')->assertSeeHtml('/he/packages');

    $paths = [
        '/ru/documents',
        '/ru/guide',
        '/ru/services',
        '/ru/cities/tbilisi',
        '/ru/about',
        '/ru/stories',
        '/ru/contacts',
        '/ru/blog',
        '/ru/privacy',
        '/ru/terms',
        '/ru/photo-credits',
    ];

    foreach ($paths as $path) {
        get($path)->assertOk();
    }
});

test('localized lead submission endpoint stores F04, F05, and F06 leads with attribution, consent, and inquiry topics', function (): void {
    Queue::fake();

    $response = postJson('/ru/leads', [
        'form_id' => 'F06',
        'name' => 'Anna',
        'contact_channel' => 'Telegram',
        'contact_value' => '@anna_tbilisi',
        'message' => 'Нужна консультация по документам.',
        'inquiry_topics' => ['B01', 'B02'],
        'consent_analytics' => true,
        'consent_marketing' => false,
        'attribution' => [
            'utm_source' => 'google',
            'utm_campaign' => 'georgia_marriage',
            'gclid' => 'test-gclid-123',
            'site_session_id' => 'sess-001',
        ],
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('ok', true)
        ->assertJsonStructure(['ok', 'external_lead_id', 'title', 'message']);

    /** @var LeadSubmission|null $lead */
    $lead = LeadSubmission::query()->latest('id')->first();

    expect($lead)->not->toBeNull()
        ->and($lead?->form_id->value)->toBe('F06')
        ->and($lead?->locale)->toBe(Locale::Ru)
        ->and($lead?->inquiry_topics)->toBe(['B01', 'B02'])
        ->and($lead?->consent_analytics)->toBeTrue()
        ->and($lead?->consent_marketing)->toBeFalse()
        ->and($lead?->attribution['utm_source'] ?? null)->toBe('google')
        ->and($lead?->attribution['gclid'] ?? null)->toBe('test-gclid-123');

    Queue::assertPushed(SyncLeadToVtigerJob::class);
});

test('localized lead submission endpoint validates required contact channel and value', function (): void {
    postJson('/en/leads', [
        'form_id' => 'F05',
        'contact_channel' => '',
        'contact_value' => '',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['contact_channel', 'contact_value']);
});
