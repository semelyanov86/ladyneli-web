<?php

declare(strict_types=1);

namespace App\Data\Vtiger;

use Carbon\CarbonInterface;
use Spatie\LaravelData\Data;

final class CatalogSyncResultData extends Data
{
    public function __construct(
        public readonly bool $synced,
        public readonly ?string $skippedReason = null,
        public readonly int $packagesUpdated = 0,
        public readonly int $packagesCreated = 0,
        public readonly int $packagesDeactivated = 0,
        public readonly int $servicesUpdated = 0,
        public readonly int $servicesCreated = 0,
        public readonly int $servicesDeactivated = 0,
        public readonly int $faqsCreated = 0,
        public readonly int $faqsUpdated = 0,
        public readonly int $faqsDeactivated = 0,
        public readonly ?CarbonInterface $syncedAt = null,
    ) {}
}
