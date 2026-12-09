<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\LeadFormId;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SubmitLeadRequest extends FormRequest
{
    public const int MIN_FILL_SECONDS = 2;

    /**
     * @var list<string>
     */
    public const array ATTRIBUTION_KEYS = [
        'gclid',
        'gbraid',
        'wbraid',
        'last_gclid',
        'fbclid',
        'msclkid',
        'yclid',
        'ttclid',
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
        'ga_client_id',
        'ga_session_id',
        'landing_page',
        'source_page',
        'source_article',
        'source_topic',
        'cta_id',
        'referrer',
        'site_session_id',
    ];

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $formId = is_string($this->input('form_id')) ? strtoupper(trim($this->input('form_id'))) : '';
        $isF01 = $formId === LeadFormId::F01->value;
        $requiresQuestion = in_array($formId, [LeadFormId::F02->value, LeadFormId::F04->value], true);

        return [
            'form_id' => ['required', 'string', Rule::in([
                LeadFormId::F01->value,
                LeadFormId::F02->value,
                LeadFormId::F03->value,
                LeadFormId::F04->value,
                LeadFormId::F05->value,
                LeadFormId::F06->value,
            ])],
            // Anti-spam fields (no CAPTCHA)
            'website_url' => ['nullable', 'string', 'max:0'],
            'form_started_at' => ['nullable', 'integer'],

            // Contact & common fields
            'name' => ['nullable', 'string', 'max:120'],
            'contact_channel' => ['required', 'string', Rule::in(['WhatsApp', 'Telegram', 'Viber', 'Phone', 'Email'])],
            'contact_value' => ['required', 'string', 'max:190'],
            'message' => [$requiresQuestion ? 'required' : 'nullable', 'string', 'max:3000'],
            'details' => ['nullable', 'string', 'max:3000'],

            // Scenario & F01/F03 structured fields
            'city' => ['nullable', 'string', 'max:80'],
            'package_tier' => ['nullable', 'string', 'max:100'],
            'package_slug' => ['nullable', 'string', 'max:120'],
            'desired_date' => ['nullable', 'date_format:Y-m-d'],
            'desired_date_end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desired_date'],
            'desired_date_note' => ['nullable', 'string', 'max:255'],
            'partner1_citizenship' => [$isF01 ? 'required' : 'nullable', 'string', 'max:100'],
            'partner2_citizenship' => [$isF01 ? 'required' : 'nullable', 'string', 'max:100'],
            'legalization_country' => [$isF01 ? 'required' : 'nullable', 'string', 'max:100'],
            'guests' => ['nullable', 'string', 'max:60'],
            'addons' => ['nullable', 'array', 'max:25'],
            'addons.*' => ['string', 'max:120'],
            'inquiry_topics' => ['nullable', 'array', 'max:25'],
            'inquiry_topics.*' => ['string', 'max:120'],
            'form_payload' => ['nullable', 'array', 'max:40'],

            // Attribution & GDPR consent
            'source_article' => ['nullable', 'string', 'max:100'],
            'source_topic' => ['nullable', 'string', 'max:150'],
            'cta_id' => ['nullable', 'string', 'max:100'],
            'consent_analytics' => ['nullable', 'boolean'],
            'consent_marketing' => ['nullable', 'boolean'],
            'attribution' => ['nullable', 'array'],
            'attribution.*' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateFillDuration($validator);

                if ($validator->errors()->hasAny(['contact_channel', 'contact_value'])) {
                    return;
                }

                $this->validateContactForChannel($validator);
                $this->validateDateRange($validator);
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'website_url.max' => (string) __('forms.validation.spam_detected'),
            'contact_channel.required' => (string) __('forms.validation.channel'),
            'contact_channel.in' => (string) __('forms.validation.channel'),
            'contact_value.required' => (string) __('forms.validation.contact'),
            'message.required' => (string) __('forms.validation.question'),
            'partner1_citizenship.required' => (string) __('forms.validation.required'),
            'partner2_citizenship.required' => (string) __('forms.validation.required'),
            'legalization_country.required' => (string) __('forms.validation.required'),
            'desired_date.date_format' => (string) __('forms.validation.date'),
            'desired_date_end.date_format' => (string) __('forms.validation.date_range'),
            'desired_date_end.after_or_equal' => (string) __('forms.validation.date_range'),
        ];
    }

    private function validateFillDuration(Validator $validator): void
    {
        $startedAtRaw = $this->input('form_started_at');

        if ($startedAtRaw === null || $startedAtRaw === '') {
            return;
        }

        if (! is_numeric($startedAtRaw)) {
            $validator->errors()->add('form_started_at', (string) __('forms.validation.too_fast'));

            return;
        }

        $startedAt = (int) $startedAtRaw;
        $elapsed = now()->getTimestamp() - $startedAt;

        if ($elapsed < self::MIN_FILL_SECONDS) {
            $validator->errors()->add('form_started_at', (string) __('forms.validation.too_fast'));
        }
    }

    private function validateContactForChannel(Validator $validator): void
    {
        $channel = is_string($this->input('contact_channel')) ? trim($this->input('contact_channel')) : '';
        $value = is_string($this->input('contact_value')) ? trim($this->input('contact_value')) : '';

        if ($channel === '' || $value === '') {
            return;
        }

        $isValid = match ($channel) {
            'Email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'Phone', 'WhatsApp', 'Viber' => $this->isValidPhone($value),
            'Telegram' => $this->isValidTelegram($value),
            default => false,
        };

        if (! $isValid) {
            $validator->errors()->add('contact_value', (string) __('forms.validation.contact'));
        }
    }

    private function validateDateRange(Validator $validator): void
    {
        $payload = $this->input('form_payload');
        $dateMode = is_array($payload) && is_string($payload['date_mode'] ?? null) ? $payload['date_mode'] : null;

        if ($dateMode !== 'range') {
            return;
        }

        $start = is_string($this->input('desired_date')) ? trim($this->input('desired_date')) : '';
        $end = is_string($this->input('desired_date_end')) ? trim($this->input('desired_date_end')) : '';

        if ($start === '' || $end === '') {
            $validator->errors()->add('desired_date_end', (string) __('forms.validation.date_range'));
        }
    }

    private function isValidPhone(string $value): bool
    {
        $stripped = preg_replace('/[\s\-\(\)\.\x{00A0}\/]+/u', '', $value);

        if (! is_string($stripped) || $stripped === '') {
            return false;
        }

        return preg_match('/^\+?\d{7,15}$/', $stripped) === 1;
    }

    private function isValidTelegram(string $value): bool
    {
        if ($this->isValidPhone($value)) {
            return true;
        }

        return preg_match('/^(?:@|(?:https?:\/\/)?t\.me\/)?[A-Za-z][A-Za-z0-9_]{3,31}$/', $value) === 1;
    }
}
