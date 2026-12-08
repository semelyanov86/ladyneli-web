<?php

declare(strict_types=1);

namespace App\Data\Vtiger;

use App\Enums\LeadFormId;
use App\Enums\Locale;
use Spatie\LaravelData\Data;

final class LeadSubmissionInputData extends Data
{
    /**
     * @param  list<string|array<string, mixed>>  $inquiryTopics
     * @param  array<string, mixed>  $formPayload
     * @param  array<string, mixed>  $attribution
     */
    public function __construct(
        public readonly LeadFormId $formId,
        public readonly Locale $locale,
        public readonly ?string $firstName = null,
        public readonly ?string $lastName = null,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
        public readonly string $contactChannel = 'WhatsApp',
        public readonly ?string $city = null,
        public readonly ?string $packageTier = null,
        public readonly ?string $desiredDate = null,
        public readonly ?string $desiredDateNote = null,
        public readonly ?string $partner1Citizenship = null,
        public readonly ?string $partner2Citizenship = null,
        public readonly ?string $legalizationCountry = null,
        public readonly ?string $message = null,
        public readonly array $inquiryTopics = [],
        public readonly array $formPayload = [],
        public readonly array $attribution = [],
        public readonly bool $consentAnalytics = false,
        public readonly bool $consentMarketing = false,
        public readonly ?string $ipAddress = null,
        public readonly ?string $externalLeadId = null,
    ) {}
}
