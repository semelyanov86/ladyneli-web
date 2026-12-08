<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Data\Vtiger\CallTrackingWebhookData;
use App\Data\Vtiger\VtigerLeadPayloadData;
use App\Enums\CrmSyncStatus;
use App\Enums\LeadFormId;
use App\Jobs\SyncCallTrackingLeadToVtigerJob;
use App\Models\LeadSubmission;
use App\Services\Vtiger\LeadSourceResolver;
use App\Services\Vtiger\PhoneNormalizer;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static LeadSubmission run(CallTrackingWebhookData $data)
 */
class ReceiveCallTrackingWebhookAction
{
    use AsAction;

    public function handle(CallTrackingWebhookData $data): LeadSubmission
    {
        $externalLeadId = $this->buildExternalLeadId($data->callId);
        $callerNumber = PhoneNormalizer::normalize($data->callerNumber) ?? trim($data->callerNumber);
        $trackingNumber = PhoneNormalizer::normalize($data->trackingNumber);
        $callStatus = VtigerLeadPayloadData::normalizeCallStatus($data->callStatus);

        $description = $data->description !== null && trim($data->description) !== ''
            ? trim($data->description)
            : ($data->callDuration !== null
                ? sprintf('Incoming dynamic call tracking call (duration %ds).', $data->callDuration)
                : 'Incoming dynamic call tracking call.');

        /** @var LeadSubmission $submission */
        $submission = DB::transaction(function () use (
            $data,
            $externalLeadId,
            $callerNumber,
            $trackingNumber,
            $callStatus,
            $description,
        ): LeadSubmission {
            $existing = LeadSubmission::query()
                ->where('external_lead_id', $externalLeadId)
                ->first();

            $existingAttribution = $existing instanceof LeadSubmission && is_array($existing->attribution)
                ? $existing->attribution
                : [];
            $mergedAttribution = array_merge($existingAttribution, $data->attribution);

            $existingPayload = $existing instanceof LeadSubmission && is_array($existing->form_payload)
                ? $existing->form_payload
                : [];

            $callPayload = array_filter([
                'ln_call_id' => $data->callId,
                'ln_call_provider' => $data->callProvider,
                'ln_caller_number' => $callerNumber,
                'ln_tracking_number' => $trackingNumber,
                'ln_call_status' => $callStatus,
                'ln_call_duration' => $data->callDuration,
                'ln_call_started_at' => $data->callStartedAt,
                'ln_call_recording_url' => $data->callRecordingUrl,
            ], static fn (mixed $value): bool => $value !== null && $value !== '');

            $mergedPayload = array_merge($existingPayload, $callPayload);
            $leadSource = LeadSourceResolver::resolve($mergedAttribution, LeadFormId::Call);

            $attributes = [
                'form_id' => LeadFormId::Call,
                'locale' => $data->locale,
                'last_name' => sprintf('Call %s', $callerNumber),
                'phone' => $callerNumber,
                'contact_channel' => 'Phone',
                'message' => $description,
                'form_payload' => $mergedPayload,
                'attribution' => $mergedAttribution,
                'consent_analytics' => $data->consentAnalytics || ($existing instanceof LeadSubmission && $existing->consent_analytics),
                'consent_marketing' => $data->consentMarketing || ($existing instanceof LeadSubmission && $existing->consent_marketing),
                'lead_source' => $leadSource,
                'crm_status' => CrmSyncStatus::Pending,
                'crm_last_error' => null,
            ];

            if ($existing instanceof LeadSubmission) {
                $existing->update($attributes);
                $lead = $existing;
            } else {
                $lead = LeadSubmission::query()->create([
                    ...$attributes,
                    'external_lead_id' => $externalLeadId,
                    'crm_attempts' => 0,
                ]);
            }

            dispatch(new SyncCallTrackingLeadToVtigerJob($lead->id))->afterCommit();

            return $lead;
        });

        return $submission;
    }

    private function buildExternalLeadId(string $callId): string
    {
        $clean = trim($callId);

        if (strlen($clean) <= 95) {
            return 'call_'.$clean;
        }

        return 'call_'.substr($clean, 0, 60).'_'.substr(hash('sha256', $clean), 0, 32);
    }
}
