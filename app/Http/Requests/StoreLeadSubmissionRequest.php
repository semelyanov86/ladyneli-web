<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\LeadFormId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreLeadSubmissionRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'form_id' => ['required', 'string', Rule::in([
                LeadFormId::F01->value,
                LeadFormId::F02->value,
                LeadFormId::F03->value,
                LeadFormId::F04->value,
                LeadFormId::F05->value,
                LeadFormId::F06->value,
            ])],
            'name' => ['nullable', 'string', 'max:120'],
            'contact_channel' => ['required', 'string', Rule::in(['WhatsApp', 'Telegram', 'Viber', 'Phone', 'Email'])],
            'contact_value' => ['required', 'string', 'max:190'],
            'message' => ['nullable', 'string', 'max:3000'],
            'city' => ['nullable', 'string', 'max:80'],
            'package_tier' => ['nullable', 'string', 'max:100'],
            'desired_date' => ['nullable', 'date_format:Y-m-d'],
            'desired_date_note' => ['nullable', 'string', 'max:255'],
            'partner1_citizenship' => ['nullable', 'string', 'max:100'],
            'partner2_citizenship' => ['nullable', 'string', 'max:100'],
            'legalization_country' => ['nullable', 'string', 'max:100'],
            'source_topic' => ['nullable', 'string', 'max:150'],
            'inquiry_topics' => ['nullable', 'array', 'max:25'],
            'inquiry_topics.*' => ['string', 'max:120'],
            'consent_analytics' => ['nullable', 'boolean'],
            'consent_marketing' => ['nullable', 'boolean'],
            'attribution' => ['nullable', 'array'],
            'attribution.*' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_channel.required' => (string) __('forms.validation.channel'),
            'contact_channel.in' => (string) __('forms.validation.channel'),
            'contact_value.required' => (string) __('forms.validation.contact'),
        ];
    }
}
