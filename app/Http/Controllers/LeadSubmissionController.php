<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Leads\SubmitLeadAction;
use App\Data\Vtiger\LeadSubmissionInputData;
use App\Enums\LeadFormId;
use App\Enums\Locale;
use App\Http\Requests\StoreLeadSubmissionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

final class LeadSubmissionController extends Controller
{
    public function store(StoreLeadSubmissionRequest $request, string $locale): JsonResponse|RedirectResponse
    {
        $resolvedLocale = Locale::fromString($locale);
        $validated = $request->validated();

        $formIdValue = is_string($validated['form_id'] ?? null) ? $validated['form_id'] : LeadFormId::F04->value;
        $formId = LeadFormId::tryFrom($formIdValue) ?? LeadFormId::F04;

        $contactChannel = is_string($validated['contact_channel'] ?? null) ? $validated['contact_channel'] : 'WhatsApp';
        $contactValue = is_string($validated['contact_value'] ?? null) ? trim($validated['contact_value']) : '';

        $email = $contactChannel === 'Email' && filter_var($contactValue, FILTER_VALIDATE_EMAIL) !== false
            ? $contactValue
            : null;
        $phone = $email === null && $contactValue !== '' ? $contactValue : null;

        $rawName = is_string($validated['name'] ?? null) ? trim($validated['name']) : '';
        $firstName = null;
        $lastName = null;

        if ($rawName !== '') {
            $nameParts = preg_split('/\s+/u', $rawName, 2) ?: [];
            $firstName = $nameParts[0] ?? null;
            $lastName = $nameParts[1] ?? $nameParts[0] ?? null;
        }

        /** @var list<string> $inquiryTopics */
        $inquiryTopics = [];

        if (is_array($validated['inquiry_topics'] ?? null)) {
            foreach ($validated['inquiry_topics'] as $topic) {
                if (is_string($topic) && trim($topic) !== '') {
                    $inquiryTopics[] = trim($topic);
                }
            }
        }

        /** @var array<string, mixed> $attribution */
        $attribution = [];

        if (is_array($validated['attribution'] ?? null)) {
            foreach ($validated['attribution'] as $key => $value) {
                if (is_string($key) && is_string($value) && trim($value) !== '') {
                    $attribution[$key] = trim($value);
                }
            }
        }

        if (is_string($validated['source_topic'] ?? null) && trim($validated['source_topic']) !== '') {
            $attribution['source_topic'] = trim($validated['source_topic']);
        }

        $submission = SubmitLeadAction::run(new LeadSubmissionInputData(
            formId: $formId,
            locale: $resolvedLocale,
            firstName: $firstName,
            lastName: $lastName,
            email: $email,
            phone: $phone,
            contactChannel: $contactChannel,
            city: is_string($validated['city'] ?? null) ? $validated['city'] : null,
            packageTier: is_string($validated['package_tier'] ?? null) ? $validated['package_tier'] : null,
            desiredDate: is_string($validated['desired_date'] ?? null) ? $validated['desired_date'] : null,
            desiredDateNote: is_string($validated['desired_date_note'] ?? null) ? $validated['desired_date_note'] : null,
            partner1Citizenship: is_string($validated['partner1_citizenship'] ?? null) ? $validated['partner1_citizenship'] : null,
            partner2Citizenship: is_string($validated['partner2_citizenship'] ?? null) ? $validated['partner2_citizenship'] : null,
            legalizationCountry: is_string($validated['legalization_country'] ?? null) ? $validated['legalization_country'] : null,
            message: is_string($validated['message'] ?? null) ? trim($validated['message']) : null,
            inquiryTopics: $inquiryTopics,
            formPayload: [
                'contact_value' => $contactValue,
                'source_topic' => is_string($validated['source_topic'] ?? null) ? $validated['source_topic'] : null,
            ],
            attribution: $attribution,
            consentAnalytics: (bool) ($validated['consent_analytics'] ?? false),
            consentMarketing: (bool) ($validated['consent_marketing'] ?? false),
            ipAddress: $request->ip(),
        ));

        $formKey = strtolower($formId->value);
        $doneTitle = (string) __("forms.{$formKey}.done_title");
        $doneBody = (string) __("forms.{$formKey}.done_body");

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'external_lead_id' => $submission->external_lead_id,
                'title' => $doneTitle,
                'message' => $doneBody,
            ], 201);
        }

        return back()->with('lead_submitted', [
            'title' => $doneTitle,
            'message' => $doneBody,
        ]);
    }
}
