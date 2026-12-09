<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Leads\SubmitLeadAction;
use App\Data\Vtiger\LeadSubmissionInputData;
use App\Enums\LeadFormId;
use App\Enums\Locale;
use App\Http\Requests\SubmitLeadRequest;
use App\Models\AddonService;
use App\Models\Package;
use App\Services\CatalogCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

final class LeadSubmissionController extends Controller
{
    public function __construct(
        private readonly CatalogCacheService $catalogCache,
    ) {}

    public function store(SubmitLeadRequest $request, string $locale): JsonResponse|RedirectResponse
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

        [$firstName, $lastName] = $this->splitName(
            is_string($validated['name'] ?? null) ? $validated['name'] : null,
        );

        $rawPayload = is_array($validated['form_payload'] ?? null) ? $this->sanitizePayload($validated['form_payload']) : [];
        $city = is_string($validated['city'] ?? null) && trim($validated['city']) !== '' ? trim($validated['city']) : null;
        $packageTier = is_string($validated['package_tier'] ?? null) && trim($validated['package_tier']) !== ''
            ? trim($validated['package_tier'])
            : null;
        $packageSlug = is_string($validated['package_slug'] ?? null) && trim($validated['package_slug']) !== ''
            ? trim($validated['package_slug'])
            : null;

        if ($packageSlug !== null) {
            $matchedPackage = $this->findPackageBySlug($packageSlug);

            if ($matchedPackage instanceof Package) {
                $packageTier ??= $matchedPackage->tier->crmValue();
                $city ??= $matchedPackage->city?->slug;
                $rawPayload['package_slug'] = $matchedPackage->slug;
                $rawPayload['package_crm_code'] = $matchedPackage->crm_code;
                $rawPayload['package_price_eur'] = (float) $matchedPackage->price_eur;
            }
        }

        $desiredDate = is_string($validated['desired_date'] ?? null) && trim($validated['desired_date']) !== ''
            ? trim($validated['desired_date'])
            : null;
        $desiredDateEnd = is_string($validated['desired_date_end'] ?? null) && trim($validated['desired_date_end']) !== ''
            ? trim($validated['desired_date_end'])
            : null;
        $desiredDateNote = is_string($validated['desired_date_note'] ?? null) && trim($validated['desired_date_note']) !== ''
            ? trim($validated['desired_date_note'])
            : null;

        if ($desiredDate !== null && $desiredDateEnd !== null) {
            $rangeNote = sprintf('%s — %s', $desiredDate, $desiredDateEnd);
            $desiredDateNote = $desiredDateNote !== null ? "{$rangeNote} ({$desiredDateNote})" : $rangeNote;
            $rawPayload['desired_date_end'] = $desiredDateEnd;
        }

        $inquiryTopics = $this->extractStringList($validated['inquiry_topics'] ?? null);
        $selectedAddonSlugs = $this->extractStringList($validated['addons'] ?? null);

        if ($selectedAddonSlugs !== []) {
            $addonSummary = $this->resolveAddonsSummary($selectedAddonSlugs, $resolvedLocale);

            if ($inquiryTopics === []) {
                $inquiryTopics = $addonSummary['codes'];
            }

            $rawPayload['addons'] = $addonSummary['items'];
            $rawPayload['addons_fixed_total_eur'] = $addonSummary['fixed_total_eur'];
            $rawPayload['addons_has_variable'] = $addonSummary['has_variable'];
        }

        $guests = is_string($validated['guests'] ?? null) && trim($validated['guests']) !== ''
            ? trim($validated['guests'])
            : null;

        if ($guests !== null) {
            $rawPayload['guests'] = $guests;
        }

        $details = is_string($validated['details'] ?? null) && trim($validated['details']) !== ''
            ? trim($validated['details'])
            : null;

        if ($details !== null) {
            $rawPayload['details'] = $details;
        }

        $attribution = $this->buildAttribution($validated, $request->headers->get('referer'));

        $formPayload = [
            ...$rawPayload,
            'contact_value' => $contactValue,
            'source_topic' => $attribution['source_topic'] ?? null,
            'source_article' => $attribution['source_article'] ?? null,
        ];

        $message = $this->composeMessage(
            formId: $formId,
            rawMessage: is_string($validated['message'] ?? null) ? trim($validated['message']) : null,
            details: $details,
            formPayload: $formPayload,
            desiredDateNote: $desiredDateNote,
        );

        $submission = SubmitLeadAction::run(new LeadSubmissionInputData(
            formId: $formId,
            locale: $resolvedLocale,
            firstName: $firstName,
            lastName: $lastName,
            email: $email,
            phone: $phone,
            contactChannel: $contactChannel,
            city: $city,
            packageTier: $packageTier,
            desiredDate: $desiredDate,
            desiredDateNote: $desiredDateNote,
            partner1Citizenship: is_string($validated['partner1_citizenship'] ?? null) ? trim($validated['partner1_citizenship']) : null,
            partner2Citizenship: is_string($validated['partner2_citizenship'] ?? null) ? trim($validated['partner2_citizenship']) : null,
            legalizationCountry: is_string($validated['legalization_country'] ?? null) ? trim($validated['legalization_country']) : null,
            message: $message,
            inquiryTopics: $inquiryTopics,
            formPayload: $formPayload,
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
                'form_id' => $submission->form_id->value,
                'city' => $submission->city,
                'package_tier' => $submission->package_tier,
                'title' => $doneTitle,
                'message' => $doneBody,
            ], 201);
        }

        return back()->with('lead_submitted', [
            'external_lead_id' => $submission->external_lead_id,
            'form_id' => $submission->form_id->value,
            'title' => $doneTitle,
            'message' => $doneBody,
        ]);
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function splitName(?string $rawName): array
    {
        $trimmed = $rawName !== null ? trim($rawName) : '';

        if ($trimmed === '') {
            return [null, null];
        }

        $parts = preg_split('/\s+/u', $trimmed, 2) ?: [];

        return [
            $parts[0] ?? null,
            $parts[1] ?? $parts[0] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, string>
     */
    private function buildAttribution(array $validated, ?string $refererHeader): array
    {
        /** @var array<string, string> $attribution */
        $attribution = [];

        if (is_array($validated['attribution'] ?? null)) {
            foreach ($validated['attribution'] as $key => $value) {
                if (
                    is_string($key)
                    && in_array($key, SubmitLeadRequest::ATTRIBUTION_KEYS, true)
                    && is_string($value)
                    && trim($value) !== ''
                ) {
                    $attribution[$key] = Str::limit(trim($value), 500, '');
                }
            }
        }

        foreach (['source_article', 'source_topic', 'cta_id'] as $topKey) {
            if (is_string($validated[$topKey] ?? null) && trim($validated[$topKey]) !== '') {
                $attribution[$topKey] = Str::limit(trim($validated[$topKey]), 150, '');
            }
        }

        if (! isset($attribution['source_page']) && is_string($refererHeader) && $refererHeader !== '') {
            $parsedPath = parse_url($refererHeader, PHP_URL_PATH);
            $parsedQuery = parse_url($refererHeader, PHP_URL_QUERY);

            if (is_string($parsedPath) && $parsedPath !== '') {
                $sourcePage = $parsedPath.(is_string($parsedQuery) && $parsedQuery !== '' ? '?'.$parsedQuery : '');
                $attribution['source_page'] = Str::limit($sourcePage, 500, '');
            }
        }

        return $attribution;
    }

    /**
     * @param  array<mixed, mixed>  $payload
     * @return array<string, string|int|float|bool|null>
     */
    private function sanitizePayload(array $payload): array
    {
        /** @var array<string, string|int|float|bool|null> $clean */
        $clean = [];

        foreach ($payload as $key => $value) {
            if (! is_string($key) || trim($key) === '') {
                continue;
            }

            if (is_bool($value) || is_int($value) || is_float($value)) {
                $clean[$key] = $value;

                continue;
            }

            if (is_string($value)) {
                $trimmed = trim($value);

                if ($trimmed !== '') {
                    $clean[$key] = Str::limit($trimmed, 500, '');
                }
            }
        }

        return $clean;
    }

    /**
     * @return list<string>
     */
    private function extractStringList(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        /** @var list<string> $list */
        $list = [];

        foreach ($raw as $item) {
            if (is_string($item) && trim($item) !== '') {
                $list[] = trim($item);
            }
        }

        return array_values(array_unique($list));
    }

    private function findPackageBySlug(string $slug): ?Package
    {
        foreach ($this->catalogCache->activePackages() as $package) {
            if ($package->slug === $slug || $package->crm_code === $slug) {
                return $package;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $slugs
     * @return array{codes: list<string>, items: list<array{slug: string, crm_code: string, title: string, price_eur: float, price_is_from: bool}>, fixed_total_eur: float, has_variable: bool}
     */
    private function resolveAddonsSummary(array $slugs, Locale $locale): array
    {
        $catalog = $this->catalogCache->activeAddonServices();
        $codes = [];
        $items = [];
        $fixedTotal = 0.0;
        $hasVariable = false;

        foreach ($slugs as $slug) {
            /** @var AddonService|null $service */
            $service = $catalog->first(static fn (AddonService $candidate): bool => $candidate->slug === $slug || $candidate->crm_code === $slug);

            if (! $service instanceof AddonService) {
                $codes[] = $slug;

                continue;
            }

            $code = $service->crm_code ?? $service->slug;
            $codes[] = $code;
            $items[] = [
                'slug' => $service->slug,
                'crm_code' => $code,
                'title' => $service->getTranslation('title', $locale) ?? $service->slug,
                'price_eur' => (float) $service->price_eur,
                'price_is_from' => $service->price_is_from,
            ];

            if ($service->price_is_from) {
                $hasVariable = true;
            } else {
                $fixedTotal += (float) $service->price_eur;
            }
        }

        return [
            'codes' => array_values(array_unique($codes)),
            'items' => $items,
            'fixed_total_eur' => $fixedTotal,
            'has_variable' => $hasVariable,
        ];
    }

    /**
     * @param  array<string, mixed>  $formPayload
     */
    private function composeMessage(
        LeadFormId $formId,
        ?string $rawMessage,
        ?string $details,
        array $formPayload,
        ?string $desiredDateNote,
    ): ?string {
        $lines = [];

        if ($rawMessage !== null && $rawMessage !== '') {
            $lines[] = $rawMessage;
        }

        if ($details !== null && $details !== '') {
            $lines[] = 'Details: '.$details;
        }

        if ($formId === LeadFormId::F01) {
            $summaryParts = [];

            foreach ([
                'partner1_residence' => 'P1 residence',
                'partner1_previous_marriage' => 'P1 prev marriage',
                'partner1_marriage_end' => 'P1 marriage end',
                'partner1_stay' => 'P1 stay basis',
                'partner2_residence' => 'P2 residence',
                'partner2_previous_marriage' => 'P2 prev marriage',
                'partner2_marriage_end' => 'P2 marriage end',
                'partner2_stay' => 'P2 stay basis',
            ] as $key => $label) {
                if (is_string($formPayload[$key] ?? null) && $formPayload[$key] !== '') {
                    $summaryParts[] = sprintf('%s: %s', $label, $formPayload[$key]);
                }
            }

            if ($desiredDateNote !== null) {
                $summaryParts[] = 'Date/period: '.$desiredDateNote;
            }

            if ($summaryParts !== []) {
                $lines[] = 'F01 summary: '.implode('; ', $summaryParts);
            }
        }

        if ($formId === LeadFormId::F03) {
            $summaryParts = [];

            if (is_string($formPayload['guests'] ?? null) && $formPayload['guests'] !== '') {
                $summaryParts[] = 'Guests: '.$formPayload['guests'];
            }

            if (is_numeric($formPayload['estimated_total_eur'] ?? null)) {
                $summaryParts[] = sprintf('Estimate: %s EUR', (string) $formPayload['estimated_total_eur']);
            }

            if ($summaryParts !== []) {
                $lines[] = 'F03 summary: '.implode('; ', $summaryParts);
            }
        }

        $joined = trim(implode("\n\n", $lines));

        return $joined !== '' ? Str::limit($joined, 3000, '') : null;
    }
}
