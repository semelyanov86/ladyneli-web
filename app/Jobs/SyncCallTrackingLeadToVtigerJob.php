<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\Vtiger\VtigerLeadPayloadData;
use App\Enums\CrmSyncStatus;
use App\Models\LeadSubmission;
use App\Services\Vtiger\Exceptions\VtigerApiException;
use App\Services\Vtiger\VtigerClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SyncCallTrackingLeadToVtigerJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 60;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120, 600, 1800, 3600];

    public function __construct(
        public readonly int $leadSubmissionId,
    ) {}

    public function handle(VtigerClient $client): void
    {
        $lead = LeadSubmission::query()->find($this->leadSubmissionId);

        if (! $lead instanceof LeadSubmission) {
            return;
        }

        if (! $client->isEnabled()) {
            Log::info('Skipping Vtiger call tracking lead sync because VTIGER_ENABLED is false.', [
                'lead_submission_id' => $lead->id,
                'external_lead_id' => $lead->external_lead_id,
            ]);

            return;
        }

        $formPayload = is_array($lead->form_payload) ? $lead->form_payload : [];
        $callId = is_string($formPayload['ln_call_id'] ?? null) ? trim($formPayload['ln_call_id']) : '';

        if ($callId === '') {
            Log::warning('Skipping call tracking sync because ln_call_id is missing.', [
                'lead_submission_id' => $lead->id,
            ]);

            return;
        }

        $attempts = $lead->crm_attempts + 1;

        try {
            $payload = VtigerLeadPayloadData::fromLeadSubmission(
                $lead,
                $client->defaultAssignedUserId(),
            )->toVtigerElement();

            $existingId = $this->findExistingLeadIdByCallId($client, $callId);

            if ($existingId !== null) {
                $revised = $client->revise([
                    ...$payload,
                    'id' => $existingId,
                ]);
                $vtigerLeadId = is_string($revised['id'] ?? null) && trim($revised['id']) !== ''
                    ? trim($revised['id'])
                    : $existingId;
            } else {
                $created = $client->create('Leads', $payload);
                $vtigerLeadId = is_string($created['id'] ?? null) ? trim($created['id']) : '';

                if ($vtigerLeadId === '') {
                    throw new VtigerApiException('Vtiger create(Leads) response for call tracking is missing lead id.');
                }
            }

            $lead->update([
                'vtiger_lead_id' => $vtigerLeadId,
                'crm_status' => CrmSyncStatus::Synced,
                'crm_synced_at' => now(),
                'crm_last_error' => null,
                'crm_attempts' => $attempts,
            ]);
        } catch (Throwable $exception) {
            $lead->update([
                'crm_attempts' => $attempts,
                'crm_last_error' => Str::limit($exception->getMessage(), 2000),
                'crm_status' => CrmSyncStatus::Failed,
            ]);

            Log::warning('Failed to sync call tracking lead to Vtiger CRM.', [
                'lead_submission_id' => $lead->id,
                'call_id' => $callId,
                'attempts' => $attempts,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    private function findExistingLeadIdByCallId(VtigerClient $client, string $callId): ?string
    {
        $quotedCallId = VtigerClient::quoteVtql($callId);
        $rows = $client->query(
            sprintf(
                'SELECT id, ln_call_id, ln_call_status FROM Leads WHERE ln_call_id = %s;',
                $quotedCallId,
            ),
        );

        $firstRow = $rows[0] ?? null;

        if (! is_array($firstRow)) {
            return null;
        }

        $id = $firstRow['id'] ?? null;

        return is_string($id) && trim($id) !== '' ? trim($id) : null;
    }
}
