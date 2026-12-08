<?php

declare(strict_types=1);

namespace App\Enums;

enum FaqSource: string
{
    case Local = 'local';
    case Crm = 'crm';

    public function label(): string
    {
        return match ($this) {
            self::Local => 'Local',
            self::Crm => 'CRM',
        };
    }
}
