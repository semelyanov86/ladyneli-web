<?php

declare(strict_types=1);

namespace App\Data\Vtiger;

use App\Enums\Locale;
use Spatie\LaravelData\Data;

final class CallTrackingWebhookData extends Data
{
    /**
     * @param  array<string, mixed>  $attribution
     */
    public function __construct(
        public readonly string $callId,
        public readonly string $callProvider,
        public readonly string $callerNumber,
        public readonly ?string $trackingNumber = null,
        public readonly ?string $callStatus = null,
        public readonly ?int $callDuration = null,
        public readonly ?string $callStartedAt = null,
        public readonly ?string $callRecordingUrl = null,
        public readonly ?string $description = null,
        public readonly Locale $locale = Locale::Ru,
        public readonly array $attribution = [],
        public readonly bool $consentAnalytics = false,
        public readonly bool $consentMarketing = false,
    ) {}
}
