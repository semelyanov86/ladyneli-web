<?php

declare(strict_types=1);

use App\Enums\LeadFormId;
use App\Enums\Locale;
use App\Jobs\SyncLeadToVtigerJob;
use App\Models\LeadSubmission;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;

use function Pest\Laravel\from;
use function Pest\Laravel\postJson;
use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    seed(SiteContentSeeder::class);
    RateLimiter::clear('lead-submissions');
});

test('F01 submission persists full wizard answers, conditional branch, date range, full attribution, and queues CRM sync', function (): void {
    Queue::fake();

    $attribution = [
        'gclid' => 'gclid-first-001',
        'gbraid' => 'gbraid-001',
        'wbraid' => 'wbraid-001',
        'last_gclid' => 'gclid-last-002',
        'fbclid' => 'fbclid-001',
        'msclkid' => 'msclkid-001',
        'yclid' => 'yclid-001',
        'ttclid' => 'ttclid-001',
        'utm_source' => 'google',
        'utm_medium' => 'cpc',
        'utm_campaign' => 'georgia_marriage_il',
        'utm_content' => 'rsa_plan',
        'utm_term' => 'marriage in georgia',
        'last_utm_source' => 'google',
        'last_utm_medium' => 'cpc',
        'last_utm_campaign' => 'georgia_marriage_il_retarget',
        'last_utm_content' => 'rsa_v2',
        'last_utm_term' => 'georgia marriage docs',
        'ga_client_id' => '1234567890.1796658000',
        'ga_session_id' => '1796658000',
        'landing_page' => '/ru/?gclid=gclid-first-001',
        'source_page' => '/ru/documents?mode=plan',
        'source_article' => 'B01',
        'source_topic' => 'personal-plan',
        'cta_id' => 'documents-f01-submit',
        'referrer' => 'https://www.google.com/',
        'site_session_id' => 'sess-f01-uuid-01',
    ];

    $response = postJson('/ru/leads', [
        'form_id' => 'F01',
        'form_started_at' => now()->subSeconds(15)->timestamp,
        'website_url' => '',
        'name' => 'Anna Keller',
        'contact_channel' => 'WhatsApp',
        'contact_value' => '+972 50 123 45 67',
        'message' => 'Хотим уложиться в 4 дня.',
        'city' => 'Tbilisi',
        'desired_date' => '2027-06-10',
        'desired_date_end' => '2027-06-18',
        'partner1_citizenship' => 'Israel',
        'partner2_citizenship' => 'Germany',
        'legalization_country' => 'Israel',
        'inquiry_topics' => ['personal-plan'],
        'form_payload' => [
            'partner1_residence' => 'Israel',
            'partner1_previous_marriage' => 'yes',
            'partner1_marriage_end' => 'divorce',
            'partner1_stay' => 'visa_free',
            'partner2_residence' => 'Germany',
            'partner2_previous_marriage' => 'no',
            'partner2_stay' => 'visa_free',
            'date_mode' => 'range',
        ],
        'attribution' => $attribution,
        'consent_analytics' => true,
        'consent_marketing' => true,
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('form_id', 'F01')
        ->assertJsonPath('city', 'Tbilisi')
        ->assertJsonStructure(['ok', 'external_lead_id', 'form_id', 'city', 'package_tier', 'title', 'message']);

    /** @var LeadSubmission|null $lead */
    $lead = LeadSubmission::query()->latest('id')->first();

    expect($lead)->not->toBeNull()
        ->and($lead?->form_id)->toBe(LeadFormId::F01)
        ->and($lead?->locale)->toBe(Locale::Ru)
        ->and($lead?->first_name)->toBe('Anna')
        ->and($lead?->last_name)->toBe('Keller')
        ->and($lead?->phone)->toBe('+972501234567')
        ->and($lead?->contact_channel)->toBe('WhatsApp')
        ->and($lead?->city)->toBe('Tbilisi')
        ->and($lead?->partner1_citizenship)->toBe('Israel')
        ->and($lead?->partner2_citizenship)->toBe('Germany')
        ->and($lead?->legalization_country)->toBe('Israel')
        ->and($lead?->desired_date?->format('Y-m-d'))->toBe('2027-06-10')
        ->and($lead?->desired_date_note)->toBe('2027-06-10 — 2027-06-18')
        ->and($lead?->form_payload['partner1_marriage_end'] ?? null)->toBe('divorce')
        ->and($lead?->consent_analytics)->toBeTrue()
        ->and($lead?->consent_marketing)->toBeTrue()
        ->and($lead?->lead_source)->toBe('Google Ads');

    foreach ($attribution as $key => $expected) {
        expect($lead?->attribution[$key] ?? null)->toBe($expected, "Missing attribution key: {$key}");
    }

    Queue::assertPushed(SyncLeadToVtigerJob::class, static fn (SyncLeadToVtigerJob $job): bool => $job->leadSubmissionId === $lead?->id);
});

test('F02 submission preserves blog source_article and source_topic and requires question text', function (): void {
    Queue::fake();

    postJson('/he/leads', [
        'form_id' => 'F02',
        'form_started_at' => now()->subSeconds(10)->timestamp,
        'contact_channel' => 'Telegram',
        'contact_value' => '@david_cohen',
        'message' => '',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['message']);

    $response = postJson('/he/leads', [
        'form_id' => 'F02',
        'form_started_at' => now()->subSeconds(10)->timestamp,
        'contact_channel' => 'Telegram',
        'contact_value' => '@david_cohen',
        'message' => 'Нужно проверить решение суда о разводе из Германии.',
        'details' => 'Есть оригинал решения без апостиля.',
        'source_article' => 'B02',
        'source_topic' => 'second-marriage-divorce-documents',
        'cta_id' => 'blog-b02-cta',
    ]);

    $response->assertCreated()->assertJsonPath('form_id', 'F02');

    /** @var LeadSubmission|null $lead */
    $lead = LeadSubmission::query()->latest('id')->first();

    expect($lead)->not->toBeNull()
        ->and($lead?->form_id)->toBe(LeadFormId::F02)
        ->and($lead?->locale)->toBe(Locale::He)
        ->and($lead?->attribution['source_article'] ?? null)->toBe('B02')
        ->and($lead?->attribution['source_topic'] ?? null)->toBe('second-marriage-divorce-documents')
        ->and($lead?->attribution['cta_id'] ?? null)->toBe('blog-b02-cta');

    Queue::assertPushed(SyncLeadToVtigerJob::class);
});

test('F03 submission maps package slug to CRM tier and resolves selected addons from catalog cache', function (): void {
    Queue::fake();

    $response = postJson('/en/leads', [
        'form_id' => 'F03',
        'form_started_at' => now()->subSeconds(12)->timestamp,
        'name' => 'Markus Weber',
        'contact_channel' => 'Email',
        'contact_value' => 'm.weber@example.com',
        'city' => 'tbilisi',
        'package_slug' => 'tbilisi-classic-for-two',
        'guests' => 'up_to_10',
        'desired_date_note' => 'approx_month',
        'addons' => ['urgent-apostille', 'second-certificate-with-apostille'],
        'form_payload' => [
            'estimated_total_eur' => 1720,
            'has_variable_price' => false,
        ],
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('form_id', 'F03')
        ->assertJsonPath('city', 'Tbilisi')
        ->assertJsonPath('package_tier', 'Classic for Two');

    /** @var LeadSubmission|null $lead */
    $lead = LeadSubmission::query()->latest('id')->first();

    expect($lead)->not->toBeNull()
        ->and($lead?->form_id)->toBe(LeadFormId::F03)
        ->and($lead?->email)->toBe('m.weber@example.com')
        ->and($lead?->package_tier)->toBe('Classic for Two')
        ->and($lead?->inquiry_topics)->toBe(['ADDON-URGENT-APOSTILLE', 'ADDON-SECOND-CERTIFICATE'])
        ->and($lead?->form_payload['addons_fixed_total_eur'] ?? null)->toEqual(270);

    Queue::assertPushed(SyncLeadToVtigerJob::class);
});

test('non-AJAX standard POST works as graceful fallback with reference number flashed in session', function (): void {
    Queue::fake();

    $response = from('/ru/contacts')->post('/ru/leads', [
        'form_id' => 'F04',
        'form_started_at' => now()->subSeconds(10)->timestamp,
        'website_url' => '',
        'contact_channel' => 'Phone',
        'contact_value' => '+995 599 11 22 33',
        'message' => 'Подскажите ближайшие свободные даты в Батуми.',
        'source_topic' => 'contacts',
    ]);

    $response
        ->assertRedirect('/ru/contacts')
        ->assertSessionHas('lead_submitted.form_id', 'F04')
        ->assertSessionHas('lead_submitted.external_lead_id');

    expect(LeadSubmission::query()->count())->toBe(1);
    Queue::assertPushed(SyncLeadToVtigerJob::class);
});

test('channel-specific contact validation rejects mismatched formats and accepts valid ones', function (
    string $channel,
    string $invalidValue,
    string $validValue,
): void {
    Queue::fake();

    postJson('/en/leads', [
        'form_id' => 'F05',
        'form_started_at' => now()->subSeconds(10)->timestamp,
        'contact_channel' => $channel,
        'contact_value' => $invalidValue,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['contact_value']);

    postJson('/en/leads', [
        'form_id' => 'F05',
        'form_started_at' => now()->subSeconds(10)->timestamp,
        'contact_channel' => $channel,
        'contact_value' => $validValue,
    ])->assertCreated();
})->with([
    'Email' => ['Email', 'not-an-email', 'couple@example.com'],
    'WhatsApp' => ['WhatsApp', 'invalid-text', '+972 50 123 45 67'],
    'Viber' => ['Viber', 'abc', '+49 170 123 4567'],
    'Phone' => ['Phone', '123', '+995599123456'],
    'Telegram handle' => ['Telegram', '12', '@anna_georgia'],
    'Telegram phone' => ['Telegram', 'a', '+995 599 12 34 56'],
]);

test('F01 rejects inverted date range where end is before start', function (): void {
    postJson('/ru/leads', [
        'form_id' => 'F01',
        'form_started_at' => now()->subSeconds(10)->timestamp,
        'contact_channel' => 'WhatsApp',
        'contact_value' => '+972501234567',
        'partner1_citizenship' => 'Israel',
        'partner2_citizenship' => 'Germany',
        'legalization_country' => 'Israel',
        'desired_date' => '2027-07-20',
        'desired_date_end' => '2027-07-10',
        'form_payload' => ['date_mode' => 'range'],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['desired_date_end']);
});

test('spam protection blocks honeypot and too-fast submissions without creating leads or jobs', function (): void {
    Queue::fake();

    // 1. Filled honeypot
    postJson('/ru/leads', [
        'form_id' => 'F05',
        'form_started_at' => now()->subSeconds(10)->timestamp,
        'website_url' => 'https://spam-bot.example',
        'contact_channel' => 'Email',
        'contact_value' => 'bot@example.com',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['website_url']);

    // 2. Submitted faster than minimum fill time (< 2 seconds)
    postJson('/ru/leads', [
        'form_id' => 'F05',
        'form_started_at' => now()->timestamp,
        'website_url' => '',
        'contact_channel' => 'Email',
        'contact_value' => 'fast@example.com',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['form_started_at']);

    expect(LeadSubmission::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('rate limiter throttles excessive lead submissions from the same IP and session', function (): void {
    Queue::fake();

    for ($i = 1; $i <= 10; $i++) {
        postJson('/en/leads', [
            'form_id' => 'F05',
            'form_started_at' => now()->subSeconds(10)->timestamp,
            'contact_channel' => 'Email',
            'contact_value' => "couple{$i}@example.com",
        ])->assertCreated();
    }

    postJson('/en/leads', [
        'form_id' => 'F05',
        'form_started_at' => now()->subSeconds(10)->timestamp,
        'contact_channel' => 'Email',
        'contact_value' => 'couple11@example.com',
    ])->assertTooManyRequests();
});
