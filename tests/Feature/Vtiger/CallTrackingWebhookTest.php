<?php

declare(strict_types=1);

use App\Enums\CrmSyncStatus;
use App\Enums\LeadFormId;
use App\Jobs\SyncCallTrackingLeadToVtigerJob;
use App\Models\LeadSubmission;
use App\Services\Vtiger\Exceptions\VtigerConnectionException;
use App\Services\Vtiger\VtigerClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\call;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

test('call tracking webhook rejects unconfigured secret with 503 and invalid auth with 401', function (): void {
    $payload = [
        'ln_call_id' => 'call_prov_001',
        'ln_call_provider' => 'Matelso',
        'ln_caller_number' => '+491709998877',
    ];

    config()->set('vtiger.calltracking_webhook_secret', '');

    postJson('/api/webhooks/calltracking', $payload)
        ->assertServiceUnavailable();

    config()->set('vtiger.calltracking_webhook_secret', 'super-webhook-secret');

    postJson('/api/webhooks/calltracking', $payload)
        ->assertUnauthorized();

    postJson('/api/webhooks/calltracking', $payload, [
        'X-Webhook-Secret' => 'wrong-secret',
    ])->assertUnauthorized();

    postJson('/api/webhooks/calltracking', $payload, [
        'X-Webhook-Signature' => 'sha256=deadbeef',
    ])->assertUnauthorized();
});

test('call tracking webhook validates payload and accepts valid HMAC signature or secret header', function (): void {
    Queue::fake([SyncCallTrackingLeadToVtigerJob::class]);
    config()->set('vtiger.calltracking_webhook_secret', 'super-webhook-secret');

    // Validation error on missing required fields
    postJson('/api/webhooks/calltracking', [
        'ln_call_recording_url' => 'not-a-valid-url',
    ], [
        'X-Webhook-Secret' => 'super-webhook-secret',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['ln_call_id', 'ln_call_provider', 'ln_caller_number', 'ln_call_recording_url']);

    $payload = [
        'ln_call_id' => 'call_prov_987654321',
        'ln_call_provider' => 'Matelso',
        'ln_caller_number' => '0049 170 999 88 77',
        'ln_tracking_number' => '+49 40 12345601',
        'ln_call_status' => 'Answered',
        'ln_call_duration' => 214,
        'ln_call_started_at' => '2026-12-07T14:35:00Z',
        'ln_call_recording_url' => 'https://recordings.provider.example/calls/987654321',
        'ln_site_language' => 'de',
        'ln_gclid' => 'example_gclid_call_003',
        'ln_ga_client_id' => '333444555.1796658300',
        'ln_ga_session_id' => '1796658300',
        'ln_utm_source' => 'google',
        'ln_utm_medium' => 'cpc',
        'ln_utm_campaign' => 'heiraten_georgien_de',
        'ln_landing_page' => '/de/tbilisi',
        'ln_site_session_id' => 'c9d4e3f2-5a6b-4c7d-8e9f-001122334455',
        'ln_consent_analytics' => true,
        'ln_consent_marketing' => true,
    ];

    $rawJson = json_encode($payload, JSON_THROW_ON_ERROR);
    $hmac = hash_hmac('sha256', $rawJson, 'super-webhook-secret');

    $response = call(
        'POST',
        '/api/webhooks/calltracking',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => 'sha256='.$hmac,
        ],
        $rawJson,
    );

    $response->assertAccepted()
        ->assertJson([
            'status' => 'accepted',
            'external_lead_id' => 'call_call_prov_987654321',
            'call_id' => 'call_prov_987654321',
        ]);

    $submission = LeadSubmission::query()->where('external_lead_id', 'call_call_prov_987654321')->firstOrFail();

    expect($submission->form_id)->toBe(LeadFormId::Call)
        ->and($submission->phone)->toBe('+491709998877')
        ->and($submission->last_name)->toBe('Call +491709998877')
        ->and($submission->contact_channel)->toBe('Phone')
        ->and($submission->lead_source)->toBe('Google Ads')
        ->and($submission->consent_analytics)->toBeTrue()
        ->and($submission->consent_marketing)->toBeTrue()
        ->and($submission->form_payload['ln_call_provider'] ?? null)->toBe('Matelso')
        ->and($submission->form_payload['ln_call_duration'] ?? null)->toBe(214);

    Queue::assertPushed(
        SyncCallTrackingLeadToVtigerJob::class,
        static fn (SyncCallTrackingLeadToVtigerJob $job): bool => $job->leadSubmissionId === $submission->id,
    );
});

test('SyncCallTrackingLeadToVtigerJob creates a new lead when ln_call_id is new and revises when it already exists', function (): void {
    config()->set('vtiger.enabled', true);
    config()->set('vtiger.api_url', 'https://crm.example.test/webservice.php');
    config()->set('vtiger.api_user', 'api_website');
    config()->set('vtiger.api_access_key', 'call-secret-key');
    config()->set('vtiger.default_assigned_user_id', '19x1');
    Http::preventStrayRequests();

    $submission = LeadSubmission::factory()->create([
        'external_lead_id' => 'call_call_prov_555',
        'form_id' => LeadFormId::Call,
        'last_name' => 'Call +491709998877',
        'phone' => '+491709998877',
        'contact_channel' => 'Phone',
        'lead_source' => 'Google Ads',
        'message' => 'Incoming dynamic call tracking call.',
        'form_payload' => [
            'ln_call_id' => 'call_prov_555',
            'ln_call_provider' => 'Matelso',
            'ln_caller_number' => '+491709998877',
            'ln_tracking_number' => '+494012345601',
            'ln_call_status' => 'Answered',
            'ln_call_started_at' => '2026-12-07T14:35:00Z',
        ],
        'attribution' => [
            'gclid' => 'gclid_call_555',
        ],
        'consent_analytics' => true,
        'consent_marketing' => true,
        'crm_status' => CrmSyncStatus::Pending,
    ]);

    /** @var array<string, mixed>|null $createdPayload */
    $createdPayload = null;
    /** @var array<string, mixed>|null $revisedPayload */
    $revisedPayload = null;
    $existingInCrm = false;

    Http::fake([
        'https://crm.example.test/webservice.php*' => function (Request $request) use (&$createdPayload, &$revisedPayload, &$existingInCrm) {
            $op = $request->data()['operation'] ?? null;

            if ($op === 'getchallenge') {
                return Http::response(['success' => true, 'result' => ['token' => 'tok_call']]);
            }

            if ($op === 'login') {
                return Http::response(['success' => true, 'result' => ['sessionName' => 'sess_call', 'userId' => '19x1']]);
            }

            if ($op === 'query') {
                return Http::response([
                    'success' => true,
                    'result' => $existingInCrm
                        ? [['id' => '10x905', 'ln_call_id' => 'call_prov_555', 'ln_call_status' => 'Answered']]
                        : [],
                ]);
            }

            if ($op === 'create') {
                $rawElement = $request->data()['element'] ?? null;
                $decoded = is_string($rawElement) ? json_decode($rawElement, true) : null;
                $createdPayload = is_array($decoded) ? $decoded : null;
                $existingInCrm = true;

                return Http::response(['success' => true, 'result' => ['id' => '10x905']]);
            }

            if ($op === 'revise') {
                $rawElement = $request->data()['element'] ?? null;
                $decoded = is_string($rawElement) ? json_decode($rawElement, true) : null;
                $revisedPayload = is_array($decoded) ? $decoded : null;

                return Http::response(['success' => true, 'result' => ['id' => '10x905']]);
            }

            return Http::response(['success' => false]);
        },
    ]);

    // First webhook event: creates lead
    (new SyncCallTrackingLeadToVtigerJob($submission->id))->handle(resolve(VtigerClient::class));

    $submission->refresh();
    expect($submission->crm_status)->toBe(CrmSyncStatus::Synced)
        ->and($submission->vtiger_lead_id)->toBe('10x905')
        ->and($createdPayload)->toBeArray()
        ->and($createdPayload['ln_call_id'] ?? null)->toBe('call_prov_555')
        ->and($createdPayload['phone'] ?? null)->toBe('+491709998877')
        ->and($createdPayload['ln_form_id'] ?? null)->toBe('Call')
        ->and($revisedPayload)->toBeNull();

    // Second webhook event (call ended with duration + recording URL): revises existing lead
    $existingFormPayload = is_array($submission->form_payload) ? $submission->form_payload : [];
    $submission->update([
        'form_payload' => [
            ...$existingFormPayload,
            'ln_call_duration' => 214,
            'ln_call_recording_url' => 'https://recordings.provider.example/calls/555',
        ],
        'crm_status' => CrmSyncStatus::Pending,
    ]);

    (new SyncCallTrackingLeadToVtigerJob($submission->id))->handle(resolve(VtigerClient::class));

    $submission->refresh();
    expect($submission->crm_status)->toBe(CrmSyncStatus::Synced)
        ->and($submission->vtiger_lead_id)->toBe('10x905')
        ->and($revisedPayload)->toBeArray()
        ->and($revisedPayload['id'] ?? null)->toBe('10x905')
        ->and($revisedPayload['ln_call_duration'] ?? null)->toBe('214')
        ->and($revisedPayload['ln_call_recording_url'] ?? null)->toBe('https://recordings.provider.example/calls/555');
});

test('SyncCallTrackingLeadToVtigerJob records failure on connection error', function (): void {
    config()->set('vtiger.enabled', true);
    config()->set('vtiger.api_url', 'https://crm.example.test/webservice.php');
    config()->set('vtiger.api_user', 'api_website');
    config()->set('vtiger.api_access_key', 'call-secret-key');
    Http::preventStrayRequests();

    Http::fake([
        'https://crm.example.test/webservice.php*' => Http::failedConnection(),
    ]);

    $submission = LeadSubmission::factory()->create([
        'external_lead_id' => 'call_fail_001',
        'form_id' => LeadFormId::Call,
        'form_payload' => [
            'ln_call_id' => 'fail_001',
            'ln_call_provider' => 'Matelso',
            'ln_caller_number' => '+491709998877',
        ],
        'crm_status' => CrmSyncStatus::Pending,
        'crm_attempts' => 0,
    ]);

    expect(static fn () => (new SyncCallTrackingLeadToVtigerJob($submission->id))->handle(resolve(VtigerClient::class)))
        ->toThrow(VtigerConnectionException::class);

    $submission->refresh();
    expect($submission->crm_status)->toBe(CrmSyncStatus::Failed)
        ->and($submission->crm_attempts)->toBe(1)
        ->and($submission->crm_last_error)->not->toBeNull();
});
