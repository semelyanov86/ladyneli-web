<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\Vtiger\CallTrackingWebhookData;
use App\Enums\Locale;
use Illuminate\Foundation\Http\FormRequest;

class CallTrackingWebhookRequest extends FormRequest
{
    /**
     * @return ValidationRules
     */
    public function rules(): array
    {
        return [
            'ln_call_id' => ['required', 'string', 'max:150'],
            'ln_call_provider' => ['required', 'string', 'max:100'],
            'ln_caller_number' => ['required', 'string', 'max:50'],
            'ln_tracking_number' => ['nullable', 'string', 'max:50'],
            'ln_call_status' => ['nullable', 'string', 'max:50'],
            'ln_call_duration' => ['nullable', 'integer', 'min:0'],
            'ln_call_started_at' => ['nullable', 'string', 'max:40'],
            'ln_call_recording_url' => ['nullable', 'url', 'max:500'],
            'description' => ['nullable', 'string', 'max:2000'],
            'ln_site_language' => ['nullable', 'string', 'max:20'],
            'locale' => ['nullable', 'string', 'max:20'],
            'attribution' => ['nullable', 'array'],
            'ln_consent_analytics' => ['nullable', 'boolean'],
            'consent_analytics' => ['nullable', 'boolean'],
            'ln_consent_marketing' => ['nullable', 'boolean'],
            'consent_marketing' => ['nullable', 'boolean'],
            'ln_gclid' => ['nullable', 'string', 'max:255'],
            'gclid' => ['nullable', 'string', 'max:255'],
            'ln_gbraid' => ['nullable', 'string', 'max:255'],
            'gbraid' => ['nullable', 'string', 'max:255'],
            'ln_wbraid' => ['nullable', 'string', 'max:255'],
            'wbraid' => ['nullable', 'string', 'max:255'],
            'ln_last_gclid' => ['nullable', 'string', 'max:255'],
            'last_gclid' => ['nullable', 'string', 'max:255'],
            'ln_fbclid' => ['nullable', 'string', 'max:255'],
            'fbclid' => ['nullable', 'string', 'max:255'],
            'ln_msclkid' => ['nullable', 'string', 'max:255'],
            'msclkid' => ['nullable', 'string', 'max:255'],
            'ln_yclid' => ['nullable', 'string', 'max:255'],
            'yclid' => ['nullable', 'string', 'max:255'],
            'ln_ttclid' => ['nullable', 'string', 'max:255'],
            'ttclid' => ['nullable', 'string', 'max:255'],
            'ln_ga_client_id' => ['nullable', 'string', 'max:100'],
            'ga_client_id' => ['nullable', 'string', 'max:100'],
            'ln_ga_session_id' => ['nullable', 'string', 'max:100'],
            'ga_session_id' => ['nullable', 'string', 'max:100'],
            'ln_utm_source' => ['nullable', 'string', 'max:150'],
            'utm_source' => ['nullable', 'string', 'max:150'],
            'ln_utm_medium' => ['nullable', 'string', 'max:150'],
            'utm_medium' => ['nullable', 'string', 'max:150'],
            'ln_utm_campaign' => ['nullable', 'string', 'max:255'],
            'utm_campaign' => ['nullable', 'string', 'max:255'],
            'ln_utm_content' => ['nullable', 'string', 'max:255'],
            'utm_content' => ['nullable', 'string', 'max:255'],
            'ln_utm_term' => ['nullable', 'string', 'max:255'],
            'utm_term' => ['nullable', 'string', 'max:255'],
            'ln_last_utm_source' => ['nullable', 'string', 'max:150'],
            'last_utm_source' => ['nullable', 'string', 'max:150'],
            'ln_last_utm_medium' => ['nullable', 'string', 'max:150'],
            'last_utm_medium' => ['nullable', 'string', 'max:150'],
            'ln_last_utm_campaign' => ['nullable', 'string', 'max:255'],
            'last_utm_campaign' => ['nullable', 'string', 'max:255'],
            'ln_last_utm_content' => ['nullable', 'string', 'max:255'],
            'last_utm_content' => ['nullable', 'string', 'max:255'],
            'ln_last_utm_term' => ['nullable', 'string', 'max:255'],
            'last_utm_term' => ['nullable', 'string', 'max:255'],
            'ln_landing_page' => ['nullable', 'string', 'max:500'],
            'landing_page' => ['nullable', 'string', 'max:500'],
            'ln_source_page' => ['nullable', 'string', 'max:500'],
            'source_page' => ['nullable', 'string', 'max:500'],
            'ln_referrer' => ['nullable', 'string', 'max:500'],
            'referrer' => ['nullable', 'string', 'max:500'],
            'ln_site_session_id' => ['nullable', 'string', 'max:100'],
            'site_session_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function toWebhookData(): CallTrackingWebhookData
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        $attribution = [];

        if (is_array($validated['attribution'] ?? null)) {
            foreach ($validated['attribution'] as $key => $value) {
                $attribution[(string) $key] = $value;
            }
        }

        $attributionKeys = [
            'gclid',
            'gbraid',
            'wbraid',
            'last_gclid',
            'fbclid',
            'msclkid',
            'yclid',
            'ttclid',
            'ga_client_id',
            'ga_session_id',
            'utm_source',
            'utm_medium',
            'utm_campaign',
            'utm_content',
            'utm_term',
            'last_utm_source',
            'last_utm_medium',
            'last_utm_campaign',
            'last_utm_content',
            'last_utm_term',
            'landing_page',
            'source_page',
            'referrer',
            'site_session_id',
        ];

        foreach ($attributionKeys as $key) {
            $value = $validated['ln_'.$key] ?? ($validated[$key] ?? null);

            if (is_string($value) && trim($value) !== '') {
                $attribution[$key] = trim($value);
            }
        }

        $rawLocale = $this->stringOrNull($validated['ln_site_language'] ?? ($validated['locale'] ?? null));
        $duration = $validated['ln_call_duration'] ?? null;

        return new CallTrackingWebhookData(
            callId: (string) $this->stringOrNull($validated['ln_call_id'] ?? null),
            callProvider: (string) $this->stringOrNull($validated['ln_call_provider'] ?? null),
            callerNumber: (string) $this->stringOrNull($validated['ln_caller_number'] ?? null),
            trackingNumber: $this->stringOrNull($validated['ln_tracking_number'] ?? null),
            callStatus: $this->stringOrNull($validated['ln_call_status'] ?? null),
            callDuration: is_numeric($duration) ? (int) $duration : null,
            callStartedAt: $this->stringOrNull($validated['ln_call_started_at'] ?? null),
            callRecordingUrl: $this->stringOrNull($validated['ln_call_recording_url'] ?? null),
            description: $this->stringOrNull($validated['description'] ?? null),
            locale: Locale::fromString($rawLocale),
            attribution: $attribution,
            consentAnalytics: $this->boolFrom($validated['ln_consent_analytics'] ?? ($validated['consent_analytics'] ?? false)),
            consentMarketing: $this->boolFrom($validated['ln_consent_marketing'] ?? ($validated['consent_marketing'] ?? false)),
        );
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function boolFrom(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOL);
    }
}
