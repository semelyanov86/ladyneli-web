<?php

declare(strict_types=1);

use App\Actions\Leads\SubmitLeadAction;
use App\Data\Vtiger\LeadSubmissionInputData;
use App\Enums\CrmSyncStatus;
use App\Enums\LeadFormId;
use App\Enums\Locale;
use App\Filament\Resources\LeadSubmissions\Pages\ViewLeadSubmission;
use App\Filament\Support\CrmSyncHelper;
use App\Jobs\SyncCallTrackingLeadToVtigerJob;
use App\Jobs\SyncLeadToVtigerJob;
use App\Models\LeadSubmission;
use App\Models\User;
use App\Services\Vtiger\Exceptions\VtigerConnectionException;
use App\Services\Vtiger\LeadSourceResolver;
use App\Services\Vtiger\PhoneNormalizer;
use App\Services\Vtiger\VtigerClient;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\freezeTime;

uses(RefreshDatabase::class);

function enableVtigerForLeads(): void
{
    config()->set('vtiger.enabled', true);
    config()->set('vtiger.api_url', 'https://crm.example.test/webservice.php');
    config()->set('vtiger.crm_public_url', 'https://crm.example.test');
    config()->set('vtiger.api_user', 'api_website');
    config()->set('vtiger.api_access_key', 'lead-secret-key');
    config()->set('vtiger.default_assigned_user_id', '19x1');
}

test('normalizes international phone numbers to E.164 and preserves non-phone handles', function (): void {
    expect(PhoneNormalizer::normalize('+49 (170) 123-45-67'))->toBe('+491701234567')
        ->and(PhoneNormalizer::normalize('00 972 50-123-4567'))->toBe('+972501234567')
        ->and(PhoneNormalizer::normalize('995 599 12 34 56'))->toBe('+995599123456')
        ->and(PhoneNormalizer::normalize('@anna_keller'))->toBe('@anna_keller')
        ->and(PhoneNormalizer::normalize('   '))->toBeNull();
});

test('resolves lead_source strictly according to Section 2 of the CRM analytics contract', function (): void {
    expect(LeadSourceResolver::resolve(['gclid' => 'gclid_001'], LeadFormId::F01))->toBe('Google Ads')
        ->and(LeadSourceResolver::resolve(['gbraid' => 'gbraid_001'], LeadFormId::F01))->toBe('Google Ads')
        ->and(LeadSourceResolver::resolve(['wbraid' => 'wbraid_001'], LeadFormId::F02))->toBe('Google Ads')
        ->and(LeadSourceResolver::resolve(['utm_source' => 'google', 'utm_medium' => 'cpc'], LeadFormId::F03))->toBe('Google Ads')
        ->and(LeadSourceResolver::resolve(['utm_source' => 'whatsapp'], LeadFormId::F04))->toBe('WhatsApp')
        ->and(LeadSourceResolver::resolve(['utm_source' => 'telegram'], LeadFormId::F04))->toBe('Telegram')
        ->and(LeadSourceResolver::resolve(['utm_source' => 'viber'], LeadFormId::F04))->toBe('Viber')
        ->and(LeadSourceResolver::resolve(['fbclid' => 'fb_123'], LeadFormId::F05))->toBe('Social Media')
        ->and(LeadSourceResolver::resolve(['referrer' => 'https://www.instagram.com/ladyneli/'], LeadFormId::F05))->toBe('Social Media')
        ->and(LeadSourceResolver::resolve(['referrer' => 'https://www.google.co.il/'], LeadFormId::F02))->toBe('Organic Search')
        ->and(LeadSourceResolver::resolve(['utm_medium' => 'organic'], LeadFormId::F02))->toBe('Organic Search')
        ->and(LeadSourceResolver::resolve(['referrer' => 'https://partner-blog.example.de/georgia'], LeadFormId::F01))->toBe('Referral')
        ->and(LeadSourceResolver::resolve([], LeadFormId::F04))->toBe('Website Form')
        ->and(LeadSourceResolver::resolve([], LeadFormId::Call))->toBe('Call Tracking');
});

test('SubmitLeadAction handles all forms F01-F06, fallback lastname, E.164 normalization, and queues SyncLeadToVtigerJob', function (
    LeadFormId $formId,
    Locale $locale,
    ?string $firstName,
    ?string $lastName,
    string $expectedLastNamePattern,
): void {
    Queue::fake([SyncLeadToVtigerJob::class]);
    freezeTime();

    $lead = SubmitLeadAction::run(new LeadSubmissionInputData(
        formId: $formId,
        locale: $locale,
        firstName: $firstName,
        lastName: $lastName,
        email: 'couple@example.com',
        phone: '0049 (170) 123-4567',
        contactChannel: 'whatsapp',
        city: 'tbilisi',
        packageTier: 'classic_for_two',
        desiredDate: '2027-06-15',
        desiredDateNote: 'June 2027',
        partner1Citizenship: 'Israel',
        partner2Citizenship: 'Germany',
        legalizationCountry: 'Israel',
        message: 'Inquiry message for '.$formId->value,
        inquiryTopics: $formId === LeadFormId::F06
            ? [['id' => 'B02', 'title' => 'Предыдущий брак']]
            : ['personal-plan'],
        formPayload: ['form_step' => 'complete'],
        attribution: [
            'gclid' => 'gclid_test_'.$formId->value,
            'ga_client_id' => '1234567890.1796658000',
            'source_page' => '/ru/documents',
            'cta_id' => 'B0847',
        ],
        consentAnalytics: true,
        consentMarketing: true,
        ipAddress: '203.0.113.42',
    ));

    expect($lead->external_lead_id)->toMatch('/^site_'.now()->format('Ymd').'_[0-9a-z]{26}$/')
        ->and($lead->phone)->toBe('+491701234567')
        ->and($lead->contact_channel)->toBe('WhatsApp')
        ->and($lead->city)->toBe('Tbilisi')
        ->and($lead->package_tier)->toBe('Classic for Two')
        ->and($lead->lead_source)->toBe('Google Ads')
        ->and($lead->crm_status)->toBe(CrmSyncStatus::Pending)
        ->and($lead->last_name)->toMatch($expectedLastNamePattern)
        ->and($lead->ip_hash)->toBe(hash('sha256', '203.0.113.42'));

    Queue::assertPushed(
        SyncLeadToVtigerJob::class,
        static fn (SyncLeadToVtigerJob $job): bool => $job->leadSubmissionId === $lead->id,
    );
})->with([
    'F01 with full name' => [LeadFormId::F01, Locale::Ru, 'Anna', 'Keller', '/^Keller$/'],
    'F02 with full name' => [LeadFormId::F02, Locale::He, 'David', 'Cohen', '/^Cohen$/'],
    'F03 with last name only' => [LeadFormId::F03, Locale::De, null, 'Weber', '/^Weber$/'],
    'F04 without name falls back' => [LeadFormId::F04, Locale::En, null, null, '/^Website Inquiry #\d+$/'],
    'F05 without name falls back' => [LeadFormId::F05, Locale::Tr, '', '', '/^Website Inquiry #\d+$/'],
    'F06 with single first name promotes to lastname' => [LeadFormId::F06, Locale::Ar, 'Elena', null, '/^Elena$/'],
]);

test('SyncLeadToVtigerJob maps all contract ln_* fields and creates lead in Vtiger with retry policy', function (): void {
    enableVtigerForLeads();
    Http::preventStrayRequests();

    $job = new SyncLeadToVtigerJob(1);
    expect($job->tries)->toBe(5)
        ->and($job->backoff)->toBe([30, 120, 600, 1800, 3600]);

    $lead = LeadSubmission::factory()->create([
        'external_lead_id' => 'site_20261208_01testlead0000000000000001',
        'form_id' => LeadFormId::F01,
        'locale' => Locale::Ru,
        'first_name' => 'Anna',
        'last_name' => 'Keller',
        'email' => 'anna.keller@example.com',
        'phone' => '+491701234567',
        'contact_channel' => 'WhatsApp',
        'city' => 'Tbilisi',
        'package_tier' => 'Classic for Two',
        'desired_date' => '2027-06-15',
        'desired_date_note' => 'June 2027',
        'partner1_citizenship' => 'Israel',
        'partner2_citizenship' => 'Germany',
        'legalization_country' => 'Israel',
        'message' => 'F01 Personal Plan inquiry.',
        'inquiry_topics' => ['personal-plan', 'apostille'],
        'attribution' => [
            'gclid' => 'gclid_first_001',
            'gbraid' => 'gbraid_001',
            'wbraid' => 'wbraid_001',
            'last_gclid' => 'gclid_last_002',
            'ga_client_id' => '1234567890.1796658000',
            'ga_session_id' => '1796658000',
            'utm_source' => 'google',
            'utm_medium' => 'cpc',
            'utm_campaign' => 'georgia_marriage_il_ru',
            'utm_content' => 'rsa_v1',
            'utm_term' => 'брак в грузии',
            'last_utm_source' => 'google',
            'last_utm_medium' => 'cpc',
            'last_utm_campaign' => 'georgia_marriage_il_ru',
            'landing_page' => '/ru/',
            'source_page' => '/ru/documents',
            'source_article' => 'B02',
            'source_topic' => 'previous-marriage',
            'cta_id' => 'B0847',
            'referrer' => 'https://www.google.com/',
            'session_id' => 'sess-uuid-1234',
        ],
        'consent_analytics' => true,
        'consent_marketing' => false,
        'lead_source' => 'Google Ads',
        'crm_status' => CrmSyncStatus::Pending,
        'crm_attempts' => 0,
    ]);

    /** @var array<string, mixed>|null $capturedElement */
    $capturedElement = null;

    Http::fake([
        'https://crm.example.test/webservice.php*' => function (Request $request) use (&$capturedElement) {
            $op = $request->data()['operation'] ?? null;

            return match ($op) {
                'getchallenge' => Http::response(['success' => true, 'result' => ['token' => 'tok1']]),
                'login' => Http::response(['success' => true, 'result' => ['sessionName' => 'sess1', 'userId' => '19x1']]),
                'query' => Http::response(['success' => true, 'result' => []]),
                'create' => (static function () use ($request, &$capturedElement) {
                    $rawElement = $request->data()['element'] ?? null;
                    $decoded = is_string($rawElement) ? json_decode($rawElement, true) : null;
                    $capturedElement = is_array($decoded) ? $decoded : null;

                    return Http::response(['success' => true, 'result' => ['id' => '10x801']]);
                })(),
                default => Http::response(['success' => false]),
            };
        },
    ]);

    (new SyncLeadToVtigerJob($lead->id))->handle(resolve(VtigerClient::class));

    $lead->refresh();

    expect($lead->crm_status)->toBe(CrmSyncStatus::Synced)
        ->and($lead->vtiger_lead_id)->toBe('10x801')
        ->and($lead->crm_attempts)->toBe(1)
        ->and($lead->crm_synced_at)->not->toBeNull()
        ->and($lead->crm_last_error)->toBeNull()
        ->and($capturedElement)->toBeArray()
        ->and($capturedElement['firstname'] ?? null)->toBe('Anna')
        ->and($capturedElement['lastname'] ?? null)->toBe('Keller')
        ->and($capturedElement['mobile'] ?? null)->toBe('+491701234567')
        ->and($capturedElement['leadsource'] ?? null)->toBe('Google Ads')
        ->and($capturedElement['assigned_user_id'] ?? null)->toBe('19x1')
        ->and($capturedElement['ln_city'] ?? null)->toBe('Tbilisi')
        ->and($capturedElement['ln_package'] ?? null)->toBe('Classic for Two')
        ->and($capturedElement['ln_desired_date'] ?? null)->toBe('2027-06-15')
        ->and($capturedElement['ln_partner1_citizenship'] ?? null)->toBe('Israel')
        ->and($capturedElement['ln_partner2_citizenship'] ?? null)->toBe('Germany')
        ->and($capturedElement['ln_legalization_country'] ?? null)->toBe('Israel')
        ->and($capturedElement['ln_contact_channel'] ?? null)->toBe('WhatsApp')
        ->and($capturedElement['ln_site_language'] ?? null)->toBe('ru')
        ->and($capturedElement['ln_form_id'] ?? null)->toBe('F01')
        ->and($capturedElement['ln_inquiry_topics'] ?? null)->toBe('["personal-plan","apostille"]')
        ->and($capturedElement['ln_gclid'] ?? null)->toBe('gclid_first_001')
        ->and($capturedElement['ln_last_gclid'] ?? null)->toBe('gclid_last_002')
        ->and($capturedElement['ln_ga_client_id'] ?? null)->toBe('1234567890.1796658000')
        ->and($capturedElement['ln_utm_campaign'] ?? null)->toBe('georgia_marriage_il_ru')
        ->and($capturedElement['ln_source_article'] ?? null)->toBe('B02')
        ->and($capturedElement['ln_cta_id'] ?? null)->toBe('B0847')
        ->and($capturedElement['ln_site_session_id'] ?? null)->toBe('sess-uuid-1234')
        ->and($capturedElement['ln_external_lead_id'] ?? null)->toBe('site_20261208_01testlead0000000000000001')
        ->and($capturedElement['ln_consent_analytics'] ?? null)->toBe('1')
        ->and($capturedElement['ln_consent_marketing'] ?? null)->toBe('0');
});

test('SyncLeadToVtigerJob deduplicates by ln_external_lead_id and never creates a duplicate lead', function (): void {
    enableVtigerForLeads();
    Http::preventStrayRequests();

    $lead = LeadSubmission::factory()->create([
        'external_lead_id' => 'site_20261208_dedup_key',
        'crm_status' => CrmSyncStatus::Pending,
        'vtiger_lead_id' => null,
    ]);

    $createCalled = false;

    Http::fake([
        'https://crm.example.test/webservice.php*' => function (Request $request) use (&$createCalled) {
            $op = $request->data()['operation'] ?? null;

            if ($op === 'create') {
                $createCalled = true;
            }

            return match ($op) {
                'getchallenge' => Http::response(['success' => true, 'result' => ['token' => 'tok1']]),
                'login' => Http::response(['success' => true, 'result' => ['sessionName' => 'sess1', 'userId' => '19x1']]),
                'query' => Http::response([
                    'success' => true,
                    'result' => [
                        ['id' => '10x777', 'leadstatus' => 'Not Contacted', 'ln_external_lead_id' => 'site_20261208_dedup_key'],
                    ],
                ]),
                default => Http::response(['success' => false]),
            };
        },
    ]);

    (new SyncLeadToVtigerJob($lead->id))->handle(resolve(VtigerClient::class));

    $lead->refresh();

    expect($createCalled)->toBeFalse()
        ->and($lead->crm_status)->toBe(CrmSyncStatus::Synced)
        ->and($lead->vtiger_lead_id)->toBe('10x777')
        ->and($lead->crm_attempts)->toBe(1);
});

test('SyncLeadToVtigerJob marks lead Failed on error and keeps Pending when VTIGER_ENABLED is false', function (): void {
    Http::preventStrayRequests();

    $disabledLead = LeadSubmission::factory()->create([
        'crm_status' => CrmSyncStatus::Pending,
        'crm_attempts' => 0,
    ]);

    config()->set('vtiger.enabled', false);
    (new SyncLeadToVtigerJob($disabledLead->id))->handle(resolve(VtigerClient::class));

    $disabledLead->refresh();
    expect($disabledLead->crm_status)->toBe(CrmSyncStatus::Pending)
        ->and($disabledLead->crm_attempts)->toBe(0);

    enableVtigerForLeads();
    Http::fake([
        'https://crm.example.test/webservice.php*' => Http::response('Gateway Timeout', 504),
    ]);

    $failingLead = LeadSubmission::factory()->create([
        'crm_status' => CrmSyncStatus::Pending,
        'crm_attempts' => 0,
    ]);

    expect(static fn () => (new SyncLeadToVtigerJob($failingLead->id))->handle(resolve(VtigerClient::class)))
        ->toThrow(VtigerConnectionException::class);

    $failingLead->refresh();
    expect($failingLead->crm_status)->toBe(CrmSyncStatus::Failed)
        ->and($failingLead->crm_attempts)->toBe(1)
        ->and($failingLead->crm_last_error)->toContain('HTTP 504');
});

test('Filament retry action dispatches SyncLeadToVtigerJob and generates Vtiger URL from vtiger.crm_public_url', function (): void {
    Queue::fake([SyncLeadToVtigerJob::class, SyncCallTrackingLeadToVtigerJob::class]);
    Filament::setCurrentPanel('admin');
    config()->set('vtiger.crm_public_url', 'https://crm.example.test');

    $admin = User::factory()->admin()->create();
    $failedLead = LeadSubmission::factory()->failed()->create([
        'form_id' => LeadFormId::F02,
    ]);
    $failedCall = LeadSubmission::factory()->failed()->create([
        'form_id' => LeadFormId::Call,
    ]);

    actingAs($admin);

    Livewire::test(ViewLeadSubmission::class, ['record' => $failedLead->id])
        ->callAction('retryCrmSync')
        ->assertNotified();

    Queue::assertPushed(
        SyncLeadToVtigerJob::class,
        static fn (SyncLeadToVtigerJob $job): bool => $job->leadSubmissionId === $failedLead->id,
    );

    CrmSyncHelper::retryLeadSync($failedCall);
    Queue::assertPushed(
        SyncCallTrackingLeadToVtigerJob::class,
        static fn (SyncCallTrackingLeadToVtigerJob $job): bool => $job->leadSubmissionId === $failedCall->id,
    );

    expect(CrmSyncHelper::vtigerLeadUrl('10x42'))
        ->toBe('https://crm.example.test/index.php?module=Leads&view=Detail&record=42');
});
