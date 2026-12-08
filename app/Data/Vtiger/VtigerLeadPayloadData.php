<?php

declare(strict_types=1);

namespace App\Data\Vtiger;

use App\Enums\LeadFormId;
use App\Enums\PackageTier;
use App\Models\LeadSubmission;
use App\Services\Vtiger\LeadSourceResolver;
use App\Services\Vtiger\PhoneNormalizer;
use Spatie\LaravelData\Data;

final class VtigerLeadPayloadData extends Data
{
    public function __construct(
        public readonly string $lastname,
        public readonly string $leadsource,
        public readonly string $assigned_user_id,
        public readonly string $leadstatus = 'Not Contacted',
        public readonly ?string $firstname = null,
        public readonly ?string $email = null,
        public readonly ?string $mobile = null,
        public readonly ?string $phone = null,
        public readonly ?string $description = null,
        public readonly ?string $ln_city = null,
        public readonly ?string $ln_package = null,
        public readonly ?string $ln_desired_date = null,
        public readonly ?string $ln_desired_date_note = null,
        public readonly ?string $ln_partner1_citizenship = null,
        public readonly ?string $ln_partner2_citizenship = null,
        public readonly ?string $ln_legalization_country = null,
        public readonly ?string $ln_contact_channel = null,
        public readonly ?string $ln_site_language = null,
        public readonly ?string $ln_form_id = null,
        public readonly ?string $ln_inquiry_topics = null,
        public readonly ?string $ln_gclid = null,
        public readonly ?string $ln_gbraid = null,
        public readonly ?string $ln_wbraid = null,
        public readonly ?string $ln_last_gclid = null,
        public readonly ?string $ln_fbclid = null,
        public readonly ?string $ln_msclkid = null,
        public readonly ?string $ln_yclid = null,
        public readonly ?string $ln_ttclid = null,
        public readonly ?string $ln_ga_client_id = null,
        public readonly ?string $ln_ga_session_id = null,
        public readonly ?string $ln_utm_source = null,
        public readonly ?string $ln_utm_medium = null,
        public readonly ?string $ln_utm_campaign = null,
        public readonly ?string $ln_utm_content = null,
        public readonly ?string $ln_utm_term = null,
        public readonly ?string $ln_last_utm_source = null,
        public readonly ?string $ln_last_utm_medium = null,
        public readonly ?string $ln_last_utm_campaign = null,
        public readonly ?string $ln_last_utm_content = null,
        public readonly ?string $ln_last_utm_term = null,
        public readonly ?string $ln_landing_page = null,
        public readonly ?string $ln_source_page = null,
        public readonly ?string $ln_source_article = null,
        public readonly ?string $ln_source_topic = null,
        public readonly ?string $ln_cta_id = null,
        public readonly ?string $ln_referrer = null,
        public readonly ?string $ln_site_session_id = null,
        public readonly ?string $ln_external_lead_id = null,
        public readonly string $ln_consent_analytics = '0',
        public readonly string $ln_consent_marketing = '0',
        public readonly ?string $ln_call_provider = null,
        public readonly ?string $ln_call_id = null,
        public readonly ?string $ln_tracking_number = null,
        public readonly ?string $ln_caller_number = null,
        public readonly ?string $ln_call_status = null,
        public readonly ?string $ln_call_duration = null,
        public readonly ?string $ln_call_started_at = null,
        public readonly ?string $ln_call_recording_url = null,
    ) {}

    public static function fromLeadSubmission(LeadSubmission $lead, ?string $assignedUserId = null): self
    {
        $attribution = is_array($lead->attribution) ? $lead->attribution : [];
        $resolvedAssignedUser = self::resolveAssignedUserId($assignedUserId);
        $normalizedPhone = PhoneNormalizer::normalize($lead->phone);

        $lastName = trim((string) $lead->last_name);

        if ($lastName === '') {
            $lastName = sprintf('Website Inquiry #%d', $lead->id);
        }

        $inquiryTopicsJson = null;

        if (is_array($lead->inquiry_topics) && $lead->inquiry_topics !== []) {
            $encoded = json_encode($lead->inquiry_topics, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $inquiryTopicsJson = is_string($encoded) ? $encoded : null;
        }

        $isCall = $lead->form_id === LeadFormId::Call;
        $formPayload = is_array($lead->form_payload) ? $lead->form_payload : [];

        return new self(
            lastname: $lastName,
            leadsource: trim((string) $lead->lead_source) !== '' ? trim((string) $lead->lead_source) : ($isCall ? 'Call Tracking' : 'Website Form'),
            assigned_user_id: $resolvedAssignedUser,
            leadstatus: 'Not Contacted',
            firstname: self::nonEmpty($lead->first_name),
            email: self::nonEmpty($lead->email),
            mobile: $isCall ? null : $normalizedPhone,
            phone: $isCall ? $normalizedPhone : null,
            description: self::nonEmpty($lead->message),
            ln_city: self::normalizeCity($lead->city),
            ln_package: self::normalizePackage($lead->package_tier),
            ln_desired_date: $lead->desired_date?->format('Y-m-d'),
            ln_desired_date_note: self::nonEmpty($lead->desired_date_note),
            ln_partner1_citizenship: self::nonEmpty($lead->partner1_citizenship),
            ln_partner2_citizenship: self::nonEmpty($lead->partner2_citizenship),
            ln_legalization_country: self::nonEmpty($lead->legalization_country),
            ln_contact_channel: self::normalizeContactChannel($lead->contact_channel),
            ln_site_language: $lead->locale->value,
            ln_form_id: $lead->form_id->value,
            ln_inquiry_topics: $inquiryTopicsJson,
            ln_gclid: self::extractFirstTouch($attribution, 'gclid'),
            ln_gbraid: self::extractFirstTouch($attribution, 'gbraid'),
            ln_wbraid: self::extractFirstTouch($attribution, 'wbraid'),
            ln_last_gclid: self::extractLastTouch($attribution, 'last_gclid', 'gclid'),
            ln_fbclid: LeadSourceResolver::extractString($attribution, ['fbclid']),
            ln_msclkid: LeadSourceResolver::extractString($attribution, ['msclkid']),
            ln_yclid: LeadSourceResolver::extractString($attribution, ['yclid']),
            ln_ttclid: LeadSourceResolver::extractString($attribution, ['ttclid']),
            ln_ga_client_id: LeadSourceResolver::extractString($attribution, ['ga_client_id']),
            ln_ga_session_id: LeadSourceResolver::extractString($attribution, ['ga_session_id']),
            ln_utm_source: self::extractFirstTouch($attribution, 'utm_source'),
            ln_utm_medium: self::extractFirstTouch($attribution, 'utm_medium'),
            ln_utm_campaign: self::extractFirstTouch($attribution, 'utm_campaign'),
            ln_utm_content: self::extractFirstTouch($attribution, 'utm_content'),
            ln_utm_term: self::extractFirstTouch($attribution, 'utm_term'),
            ln_last_utm_source: self::extractLastTouch($attribution, 'last_utm_source', 'utm_source'),
            ln_last_utm_medium: self::extractLastTouch($attribution, 'last_utm_medium', 'utm_medium'),
            ln_last_utm_campaign: self::extractLastTouch($attribution, 'last_utm_campaign', 'utm_campaign'),
            ln_last_utm_content: self::extractLastTouch($attribution, 'last_utm_content', 'utm_content'),
            ln_last_utm_term: self::extractLastTouch($attribution, 'last_utm_term', 'utm_term'),
            ln_landing_page: LeadSourceResolver::extractString($attribution, ['landing_page', 'landing_url']),
            ln_source_page: LeadSourceResolver::extractString($attribution, ['source_page']),
            ln_source_article: LeadSourceResolver::extractString($attribution, ['source_article']),
            ln_source_topic: LeadSourceResolver::extractString($attribution, ['source_topic']),
            ln_cta_id: LeadSourceResolver::extractString($attribution, ['cta_id']),
            ln_referrer: LeadSourceResolver::extractString($attribution, ['referrer', 'landing_referrer', 'referrer_page']),
            ln_site_session_id: LeadSourceResolver::extractString($attribution, ['site_session_id', 'session_id']),
            ln_external_lead_id: self::nonEmpty($lead->external_lead_id),
            ln_consent_analytics: $lead->consent_analytics ? '1' : '0',
            ln_consent_marketing: $lead->consent_marketing ? '1' : '0',
            ln_call_provider: self::payloadString($formPayload, 'ln_call_provider'),
            ln_call_id: self::payloadString($formPayload, 'ln_call_id'),
            ln_tracking_number: PhoneNormalizer::normalize(self::payloadString($formPayload, 'ln_tracking_number')),
            ln_caller_number: PhoneNormalizer::normalize(self::payloadString($formPayload, 'ln_caller_number')),
            ln_call_status: self::normalizeCallStatus(self::payloadString($formPayload, 'ln_call_status')),
            ln_call_duration: self::payloadDuration($formPayload),
            ln_call_started_at: self::payloadString($formPayload, 'ln_call_started_at'),
            ln_call_recording_url: self::payloadString($formPayload, 'ln_call_recording_url'),
        );
    }

    public static function fromCallTracking(
        CallTrackingWebhookData $call,
        string $leadSource,
        ?string $externalLeadId = null,
        ?string $assignedUserId = null,
    ): self {
        $callerNumber = PhoneNormalizer::normalize($call->callerNumber) ?? trim($call->callerNumber);
        $trackingNumber = PhoneNormalizer::normalize($call->trackingNumber);
        $attribution = $call->attribution;

        $description = self::nonEmpty($call->description);

        $description ??= $call->callDuration !== null
            ? sprintf('Incoming dynamic call tracking call (duration %ds).', $call->callDuration)
            : 'Incoming dynamic call tracking call.';

        return new self(
            lastname: sprintf('Call %s', $callerNumber),
            leadsource: $leadSource,
            assigned_user_id: self::resolveAssignedUserId($assignedUserId),
            leadstatus: 'Not Contacted',
            phone: $callerNumber,
            description: $description,
            ln_contact_channel: 'Phone',
            ln_site_language: $call->locale->value,
            ln_form_id: LeadFormId::Call->value,
            ln_gclid: self::extractFirstTouch($attribution, 'gclid'),
            ln_gbraid: self::extractFirstTouch($attribution, 'gbraid'),
            ln_wbraid: self::extractFirstTouch($attribution, 'wbraid'),
            ln_last_gclid: self::extractLastTouch($attribution, 'last_gclid', 'gclid'),
            ln_fbclid: LeadSourceResolver::extractString($attribution, ['fbclid']),
            ln_msclkid: LeadSourceResolver::extractString($attribution, ['msclkid']),
            ln_yclid: LeadSourceResolver::extractString($attribution, ['yclid']),
            ln_ttclid: LeadSourceResolver::extractString($attribution, ['ttclid']),
            ln_ga_client_id: LeadSourceResolver::extractString($attribution, ['ga_client_id']),
            ln_ga_session_id: LeadSourceResolver::extractString($attribution, ['ga_session_id']),
            ln_utm_source: self::extractFirstTouch($attribution, 'utm_source'),
            ln_utm_medium: self::extractFirstTouch($attribution, 'utm_medium'),
            ln_utm_campaign: self::extractFirstTouch($attribution, 'utm_campaign'),
            ln_utm_content: self::extractFirstTouch($attribution, 'utm_content'),
            ln_utm_term: self::extractFirstTouch($attribution, 'utm_term'),
            ln_last_utm_source: self::extractLastTouch($attribution, 'last_utm_source', 'utm_source'),
            ln_last_utm_medium: self::extractLastTouch($attribution, 'last_utm_medium', 'utm_medium'),
            ln_last_utm_campaign: self::extractLastTouch($attribution, 'last_utm_campaign', 'utm_campaign'),
            ln_last_utm_content: self::extractLastTouch($attribution, 'last_utm_content', 'utm_content'),
            ln_last_utm_term: self::extractLastTouch($attribution, 'last_utm_term', 'utm_term'),
            ln_landing_page: LeadSourceResolver::extractString($attribution, ['landing_page', 'landing_url']),
            ln_source_page: LeadSourceResolver::extractString($attribution, ['source_page']),
            ln_source_article: LeadSourceResolver::extractString($attribution, ['source_article']),
            ln_source_topic: LeadSourceResolver::extractString($attribution, ['source_topic']),
            ln_cta_id: LeadSourceResolver::extractString($attribution, ['cta_id']),
            ln_referrer: LeadSourceResolver::extractString($attribution, ['referrer', 'landing_referrer', 'referrer_page']),
            ln_site_session_id: LeadSourceResolver::extractString($attribution, ['site_session_id', 'session_id']),
            ln_external_lead_id: self::nonEmpty($externalLeadId),
            ln_consent_analytics: $call->consentAnalytics ? '1' : '0',
            ln_consent_marketing: $call->consentMarketing ? '1' : '0',
            ln_call_provider: self::nonEmpty($call->callProvider),
            ln_call_id: self::nonEmpty($call->callId),
            ln_tracking_number: $trackingNumber,
            ln_caller_number: $callerNumber,
            ln_call_status: self::normalizeCallStatus($call->callStatus),
            ln_call_duration: $call->callDuration !== null ? (string) max(0, $call->callDuration) : null,
            ln_call_started_at: self::nonEmpty($call->callStartedAt),
            ln_call_recording_url: self::nonEmpty($call->callRecordingUrl),
        );
    }

    /**
     * Convert DTO into a clean Vtiger Webservice element payload (omitting null optional keys).
     *
     * @return array<string, string>
     */
    public function toVtigerElement(): array
    {
        $raw = $this->toArray();
        $element = [];

        foreach ($raw as $key => $value) {
            if (is_string($value) && $value !== '') {
                $element[(string) $key] = $value;
            }
        }

        return $element;
    }

    public static function normalizeCity(?string $city): ?string
    {
        if ($city === null || trim($city) === '') {
            return null;
        }

        return match (strtolower(trim($city))) {
            'tbilisi', 'тбилиси' => 'Tbilisi',
            'batumi', 'батуми' => 'Batumi',
            'kutaisi', 'кутаиси' => 'Kutaisi',
            'undecided', 'not_decided', 'other' => 'Undecided',
            default => trim($city),
        };
    }

    public static function normalizePackage(?string $package): ?string
    {
        if ($package === null || trim($package) === '') {
            return null;
        }

        $tier = PackageTier::fromCrmValue($package);

        if ($tier instanceof PackageTier) {
            return $tier->crmValue();
        }

        return trim($package);
    }

    public static function normalizeContactChannel(?string $channel): ?string
    {
        if ($channel === null || trim($channel) === '') {
            return null;
        }

        return match (strtolower(trim($channel))) {
            'whatsapp' => 'WhatsApp',
            'telegram' => 'Telegram',
            'viber' => 'Viber',
            'phone', 'call' => 'Phone',
            'email', 'mail' => 'Email',
            default => trim($channel),
        };
    }

    public static function normalizeCallStatus(?string $status): ?string
    {
        if ($status === null || trim($status) === '') {
            return null;
        }

        return match (strtolower(trim($status))) {
            'answered', 'completed', 'connected' => 'Answered',
            'missed', 'no-answer', 'no_answer', 'noanswer', 'unanswered' => 'Missed',
            'voicemail' => 'Voicemail',
            'busy' => 'Busy',
            'failed', 'canceled', 'cancelled' => 'Failed',
            default => trim($status),
        };
    }

    private static function resolveAssignedUserId(?string $assignedUserId): string
    {
        if ($assignedUserId !== null && trim($assignedUserId) !== '') {
            return trim($assignedUserId);
        }

        $configured = config('vtiger.default_assigned_user_id');

        return is_string($configured) && trim($configured) !== ''
            ? trim($configured)
            : '19x1';
    }

    private static function nonEmpty(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param  array<string, mixed>  $attribution
     */
    private static function extractFirstTouch(array $attribution, string $key): ?string
    {
        $direct = $attribution[$key] ?? null;

        if (is_scalar($direct) && trim((string) $direct) !== '') {
            return trim((string) $direct);
        }

        $firstTouch = $attribution['first_touch'] ?? null;

        if (is_array($firstTouch) && isset($firstTouch[$key]) && is_scalar($firstTouch[$key])) {
            $value = trim((string) $firstTouch[$key]);

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $attribution
     */
    private static function extractLastTouch(array $attribution, string $lastKey, string $nestedKey): ?string
    {
        $direct = $attribution[$lastKey] ?? null;

        if (is_scalar($direct) && trim((string) $direct) !== '') {
            return trim((string) $direct);
        }

        $lastTouch = $attribution['last_touch'] ?? null;

        if (is_array($lastTouch) && isset($lastTouch[$nestedKey]) && is_scalar($lastTouch[$nestedKey])) {
            $value = trim((string) $lastTouch[$nestedKey]);

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function payloadString(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        if (! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function payloadDuration(array $payload): ?string
    {
        $value = $payload['ln_call_duration'] ?? null;

        if (! is_numeric($value)) {
            return null;
        }

        return (string) max(0, (int) $value);
    }
}
