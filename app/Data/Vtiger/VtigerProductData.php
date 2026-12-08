<?php

declare(strict_types=1);

namespace App\Data\Vtiger;

use App\Enums\PackageTier;
use Spatie\LaravelData\Data;

final class VtigerProductData extends Data
{
    public function __construct(
        public readonly string $vtigerId,
        public readonly string $crmCode,
        public readonly string $name,
        public readonly ?string $category,
        public readonly ?string $city,
        public readonly ?PackageTier $tier,
        public readonly ?string $priceEur,
        public readonly ?string $weekendPriceEur,
        public readonly bool $priceIsFrom,
        public readonly ?string $processingDays,
        public readonly bool $publishWeb,
        public readonly bool $isActive,
        public readonly int $sortOrder,
        public readonly ?string $description,
    ) {}

    /**
     * @param  array<string, mixed>  $record
     */
    public static function fromVtigerRecord(array $record): ?self
    {
        $vtigerId = self::stringValue($record['id'] ?? null);
        $crmCode = self::stringValue($record['ln_web_code'] ?? null);

        if ($vtigerId === null || $crmCode === null) {
            return null;
        }

        $publishWeb = self::boolValue($record['ln_publish_web'] ?? null);
        // Vtiger 8.4 quirk: discontinued = '1' means Product Active.
        $productActive = self::boolValue($record['discontinued'] ?? '1');

        return new self(
            vtigerId: $vtigerId,
            crmCode: $crmCode,
            name: self::stringValue($record['productname'] ?? null) ?? $crmCode,
            category: self::stringValue($record['productcategory'] ?? null),
            city: self::stringValue($record['ln_city'] ?? null),
            tier: PackageTier::fromCrmValue(self::stringValue($record['ln_package_tier'] ?? null)),
            priceEur: self::decimalValue($record['unit_price'] ?? null),
            weekendPriceEur: self::decimalValue($record['ln_weekend_price'] ?? null),
            priceIsFrom: self::boolValue($record['ln_price_is_from'] ?? null),
            processingDays: self::stringValue($record['ln_processing_days'] ?? null),
            publishWeb: $publishWeb,
            isActive: $publishWeb && $productActive,
            sortOrder: self::intValue($record['ln_sort_order'] ?? null),
            description: self::stringValue($record['description'] ?? null),
        );
    }

    private static function stringValue(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private static function decimalValue(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        if ($trimmed === '' || ! is_numeric($trimmed)) {
            return null;
        }

        return number_format((float) $trimmed, 2, '.', '');
    }

    private static function boolValue(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (! is_scalar($value)) {
            return false;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    private static function intValue(mixed $value): int
    {
        return is_numeric($value) ? max(0, (int) $value) : 0;
    }
}
