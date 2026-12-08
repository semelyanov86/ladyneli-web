<?php

declare(strict_types=1);

namespace App\Enums;

enum AddonCategory: string
{
    case Legalization = 'legalization';
    case Logistics = 'logistics';
    case StyleBeauty = 'style_beauty';
    case PhotoVideo = 'photo_video';
    case Ceremony = 'ceremony';
    case Documents = 'documents';

    public function label(): string
    {
        return match ($this) {
            self::Legalization => 'Legalization',
            self::Logistics => 'Logistics',
            self::StyleBeauty => 'Style & Beauty',
            self::PhotoVideo => 'Photo & Video',
            self::Ceremony => 'Ceremony',
            self::Documents => 'Documents',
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
