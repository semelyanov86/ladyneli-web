<?php

declare(strict_types=1);

namespace App\Enums;

enum PackageTier: string
{
    case LegalMinimum = 'legal_minimum';
    case ClassicForTwo = 'classic_for_two';
    case IntimateCelebration = 'intimate_celebration';
    case PremiumTurnkey = 'premium_turnkey';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::LegalMinimum => 'Legal Minimum',
            self::ClassicForTwo => 'Classic for Two',
            self::IntimateCelebration => 'Intimate Celebration',
            self::PremiumTurnkey => 'Premium Turnkey',
            self::Custom => 'Custom',
        };
    }

    public function crmValue(): string
    {
        return $this->label();
    }

    public static function fromCrmValue(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim($value));

        foreach (self::cases() as $case) {
            if (strtolower($case->crmValue()) === $normalized || $case->value === $normalized) {
                return $case;
            }
        }

        return null;
    }
}
