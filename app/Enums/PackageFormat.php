<?php

declare(strict_types=1);

namespace App\Enums;

enum PackageFormat: string
{
    case Registration = 'registration';
    case Ceremony = 'ceremony';
    case WeddingDay = 'wedding_day';

    public function label(): string
    {
        return match ($this) {
            self::Registration => 'Registration',
            self::Ceremony => 'Ceremony',
            self::WeddingDay => 'Wedding Day',
        };
    }
}
