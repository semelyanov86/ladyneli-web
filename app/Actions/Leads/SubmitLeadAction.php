<?php

declare(strict_types=1);

namespace App\Actions\Leads;

use App\Data\Vtiger\LeadSubmissionInputData;
use App\Data\Vtiger\VtigerLeadPayloadData;
use App\Enums\CrmSyncStatus;
use App\Jobs\SyncLeadToVtigerJob;
use App\Models\LeadSubmission;
use App\Services\Vtiger\LeadSourceResolver;
use App\Services\Vtiger\PhoneNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static LeadSubmission run(LeadSubmissionInputData $input)
 */
class SubmitLeadAction
{
    use AsAction;

    public function handle(LeadSubmissionInputData $input): LeadSubmission
    {
        $externalLeadId = $this->resolveExternalLeadId($input->externalLeadId);
        $normalizedPhone = PhoneNormalizer::normalize($input->phone);
        $leadSource = LeadSourceResolver::resolve($input->attribution, $input->formId);
        $contactChannel = VtigerLeadPayloadData::normalizeContactChannel($input->contactChannel) ?? 'WhatsApp';

        $firstName = $this->trimOrNull($input->firstName);
        $lastName = $this->trimOrNull($input->lastName);
        $needsFallbackLastName = false;

        if ($lastName === null) {
            if ($firstName !== null) {
                $lastName = $firstName;
                $firstName = null;
            } else {
                $lastName = 'Website Inquiry';
                $needsFallbackLastName = true;
            }
        }

        $ipHash = $this->trimOrNull($input->ipAddress) !== null
            ? hash('sha256', (string) $this->trimOrNull($input->ipAddress))
            : null;

        /** @var LeadSubmission $lead */
        $lead = DB::transaction(function () use (
            $input,
            $externalLeadId,
            $firstName,
            $lastName,
            $needsFallbackLastName,
            $normalizedPhone,
            $contactChannel,
            $leadSource,
            $ipHash,
        ): LeadSubmission {
            $submission = LeadSubmission::query()->create([
                'external_lead_id' => $externalLeadId,
                'form_id' => $input->formId,
                'locale' => $input->locale,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $this->trimOrNull($input->email),
                'phone' => $normalizedPhone,
                'contact_channel' => $contactChannel,
                'city' => VtigerLeadPayloadData::normalizeCity($input->city),
                'package_tier' => VtigerLeadPayloadData::normalizePackage($input->packageTier),
                'desired_date' => $this->trimOrNull($input->desiredDate),
                'desired_date_note' => $this->trimOrNull($input->desiredDateNote),
                'partner1_citizenship' => $this->trimOrNull($input->partner1Citizenship),
                'partner2_citizenship' => $this->trimOrNull($input->partner2Citizenship),
                'legalization_country' => $this->trimOrNull($input->legalizationCountry),
                'message' => $this->trimOrNull($input->message),
                'inquiry_topics' => $input->inquiryTopics !== [] ? $input->inquiryTopics : null,
                'form_payload' => $input->formPayload,
                'attribution' => $input->attribution,
                'consent_analytics' => $input->consentAnalytics,
                'consent_marketing' => $input->consentMarketing,
                'lead_source' => $leadSource,
                'crm_status' => CrmSyncStatus::Pending,
                'crm_attempts' => 0,
                'ip_hash' => $ipHash,
            ]);

            if ($needsFallbackLastName) {
                $submission->update([
                    'last_name' => sprintf('Website Inquiry #%d', $submission->id),
                ]);
            }

            dispatch(new SyncLeadToVtigerJob($submission->id))->afterCommit();

            return $submission;
        });

        return $lead;
    }

    private function resolveExternalLeadId(?string $provided): string
    {
        $trimmed = $this->trimOrNull($provided);

        if ($trimmed !== null) {
            return Str::limit($trimmed, 100, '');
        }

        return sprintf('site_%s_%s', now()->format('Ymd'), strtolower((string) Str::ulid()));
    }

    private function trimOrNull(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
