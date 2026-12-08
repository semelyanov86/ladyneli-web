<?php

declare(strict_types=1);

namespace App\Services\Vtiger;

final class PhoneNormalizer
{
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);

        if ($trimmed === '') {
            return null;
        }

        $stripped = preg_replace('/[\s\-\(\)\.\x{00A0}\/]+/u', '', $trimmed);

        if (! is_string($stripped) || $stripped === '') {
            return $trimmed;
        }

        if (str_starts_with($stripped, '00')) {
            $stripped = '+'.substr($stripped, 2);
        }

        if (preg_match('/^\+[1-9]\d{6,14}$/', $stripped) === 1) {
            return $stripped;
        }

        if (preg_match('/^[1-9]\d{9,14}$/', $stripped) === 1) {
            return '+'.$stripped;
        }

        return $trimmed;
    }
}
