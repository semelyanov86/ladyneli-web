<?php

declare(strict_types=1);

namespace App\Enums;

enum LeadFormId: string
{
    case F01 = 'F01';
    case F02 = 'F02';
    case F03 = 'F03';
    case F04 = 'F04';
    case F05 = 'F05';
    case F06 = 'F06';
    case Call = 'Call';

    public function label(): string
    {
        return match ($this) {
            self::F01 => 'F01 — Personal Checklist & Plan',
            self::F02 => 'F02 — Document Check',
            self::F03 => 'F03 — Format Estimate',
            self::F04 => 'F04 — General Inquiry',
            self::F05 => 'F05 — Short Request',
            self::F06 => 'F06 — Topic Consultation',
            self::Call => 'Call — Incoming Call Tracking',
        };
    }
}
