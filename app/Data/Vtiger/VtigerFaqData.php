<?php

declare(strict_types=1);

namespace App\Data\Vtiger;

use App\Enums\Locale;
use Spatie\LaravelData\Data;

final class VtigerFaqData extends Data
{
    public function __construct(
        public readonly string $vtigerId,
        public readonly string $crmCode,
        public readonly Locale $locale,
        public readonly string $category,
        public readonly string $status,
        public readonly string $question,
        public readonly string $answer,
        public readonly bool $publishWeb,
        public readonly int $sortOrder,
    ) {}

    /**
     * @param  array<string, mixed>  $record
     */
    public static function fromVtigerRecord(array $record): ?self
    {
        $vtigerId = self::stringValue($record['id'] ?? null);
        $crmCode = self::stringValue($record['ln_web_code'] ?? null);
        $question = self::stringValue($record['question'] ?? null);
        $answer = self::stringValue($record['faq_answer'] ?? ($record['answer'] ?? null));

        if ($vtigerId === null || $crmCode === null || $question === null || $answer === null) {
            return null;
        }

        $rawLanguage = self::stringValue($record['ln_language'] ?? null);
        $locale = $rawLanguage !== null ? Locale::tryFrom(strtolower($rawLanguage)) : null;

        if (! $locale instanceof Locale) {
            return null;
        }

        $status = self::stringValue($record['faqstatus'] ?? ($record['status'] ?? null)) ?? '';
        $category = self::stringValue($record['faqcategories'] ?? ($record['category'] ?? null)) ?? 'General';
        $publishWeb = self::boolValue($record['ln_publish_web'] ?? null);

        return new self(
            vtigerId: $vtigerId,
            crmCode: $crmCode,
            locale: $locale,
            category: $category,
            status: $status,
            question: $question,
            answer: $answer,
            publishWeb: $publishWeb && strcasecmp($status, 'Published') === 0,
            sortOrder: self::intValue($record['ln_sort_order'] ?? null),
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
