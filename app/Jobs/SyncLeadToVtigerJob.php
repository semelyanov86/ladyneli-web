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

class SyncLeadToVtigerJob implements ShouldQueue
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

        if ($lead->crm_status === CrmSyncStatus::Synced && is_string($lead->vtiger_lead_id) && trim($lead->vtiger_lead_id) !== '') {
            return;
        }

        if (! $client->isEnabled()) {
            Log::info('Skipping Vtiger lead sync because VTIGER_ENABLED is false.', [
                'lead_submission_id' => $lead->id,
                'external_lead_id' => $lead->external_lead_id,
            ]);

            return;
        }

        $attempts = $lead->crm_attempts + 1;

        try {
            $existingId = $this->findExistingLeadId($client, $lead->external_lead_id);

            if ($existingId !== null) {
                $lead->update([
                    'vtiger_lead_id' => $existingId,
                    'crm_status' => CrmSyncStatus::Synced,
                    'crm_synced_at' => now(),
                    'crm_last_error' => null,
                    'crm_attempts' => $attempts,
                ]);

                return;
            }

            $payload = VtigerLeadPayloadData::fromLeadSubmission(
                $lead,
                $client->defaultAssignedUserId(),
            )->toVtigerElement();

            $created = $client->create('Leads', $payload);
            $vtigerLeadId = is_string($created['id'] ?? null) ? trim($created['id']) : '';

            if ($vtigerLeadId === '') {
                throw new VtigerApiException('Vtiger create(Leads) response is missing lead id.');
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

            Log::warning('Failed to sync lead submission to Vtiger CRM.', [
                'lead_submission_id' => $lead->id,
                'external_lead_id' => $lead->external_lead_id,
                'attempts' => $attempts,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    private function findExistingLeadId(VtigerClient $client, string $externalLeadId): ?string
    {
        $quotedId = VtigerClient::quoteVtql($externalLeadId);
        $rows = $client->query(
            sprintf(
                'SELECT id, leadstatus, ln_external_lead_id FROM Leads WHERE ln_external_lead_id = %s;',
                $quotedId,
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
