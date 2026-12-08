<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\Locale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

/**
 * Strictly typed JSON translations for Eloquent models.
 *
 * Supports string translations (`array<string, string>`),
 * string lists (`array<string, list<string>>`, e.g. `includes`),
 * and structured JSON blocks (`array<string, array<int|string, mixed>>`).
 *
 * @phpstan-require-extends Model
 */
trait HasTranslations
{
    public function getTranslation(string $attribute, string|Locale|null $locale = null, bool $useFallback = true): ?string
    {
        $translations = $this->getTranslations($attribute);

        if ($translations === []) {
            return null;
        }

        $targetLocale = $this->resolveTranslationLocale($locale);
        $value = $translations[$targetLocale] ?? null;

        if (is_string($value) && trim($value) !== '') {
            return $value;
        }

        if ($useFallback) {
            $fallbackLocale = Locale::fallback()->value;

            if ($fallbackLocale !== $targetLocale) {
                $fallbackValue = $translations[$fallbackLocale] ?? null;

                if (is_string($fallbackValue) && trim($fallbackValue) !== '') {
                    return $fallbackValue;
                }
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function getTranslationList(string $attribute, string|Locale|null $locale = null, bool $useFallback = true): array
    {
        $translations = $this->getTranslations($attribute);

        if ($translations === []) {
            return [];
        }

        $targetLocale = $this->resolveTranslationLocale($locale);
        $list = $this->normalizeStringList($translations[$targetLocale] ?? null);

        if ($list !== []) {
            return $list;
        }

        if ($useFallback) {
            $fallbackLocale = Locale::fallback()->value;

            if ($fallbackLocale !== $targetLocale) {
                return $this->normalizeStringList($translations[$fallbackLocale] ?? null);
            }
        }

        return [];
    }

    /**
     * @return array<int|string, mixed>
     */
    public function getTranslationData(string $attribute, string|Locale|null $locale = null, bool $useFallback = true): array
    {
        $translations = $this->getTranslations($attribute);

        if ($translations === []) {
            return [];
        }

        $targetLocale = $this->resolveTranslationLocale($locale);
        $value = $translations[$targetLocale] ?? null;

        if (is_array($value) && $value !== []) {
            return $value;
        }

        if ($useFallback) {
            $fallbackLocale = Locale::fallback()->value;

            if ($fallbackLocale !== $targetLocale) {
                $fallbackValue = $translations[$fallbackLocale] ?? null;

                if (is_array($fallbackValue) && $fallbackValue !== []) {
                    return $fallbackValue;
                }
            }
        }

        return [];
    }

    /**
     * @param  string|array<int|string, mixed>|null  $value
     */
    public function setTranslation(string $attribute, string|Locale $locale, string|array|null $value): static
    {
        $localeKey = $locale instanceof Locale ? $locale->value : strtolower(trim($locale));
        $translations = $this->getTranslations($attribute);

        if ($value === null) {
            unset($translations[$localeKey]);
        } else {
            $translations[$localeKey] = $value;
        }

        $this->setAttribute($attribute, $translations);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $translations
     */
    public function setTranslations(string $attribute, array $translations): static
    {
        $this->setAttribute($attribute, $translations);

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getTranslations(string $attribute): array
    {
        $raw = $this->getAttribute($attribute);

        if (! is_array($raw)) {
            return [];
        }

        $normalized = [];

        foreach ($raw as $key => $value) {
            if (is_string($key)) {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    public function hasTranslation(string $attribute, string|Locale $locale): bool
    {
        $localeKey = $locale instanceof Locale ? $locale->value : strtolower(trim($locale));
        $translations = $this->getTranslations($attribute);

        if (! array_key_exists($localeKey, $translations)) {
            return false;
        }

        $value = $translations[$localeKey];

        if (is_string($value)) {
            return trim($value) !== '';
        }

        if (is_array($value)) {
            return $value !== [];
        }

        return false;
    }

    private function resolveTranslationLocale(string|Locale|null $locale): string
    {
        if ($locale instanceof Locale) {
            return $locale->value;
        }

        if (is_string($locale) && trim($locale) !== '') {
            return strtolower(trim($locale));
        }

        return strtolower(trim(App::getLocale()));
    }

    /**
     * @return list<string>
     */
    private function normalizeStringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];

        foreach ($value as $item) {
            if (is_string($item) && trim($item) !== '') {
                $items[] = $item;
            }
        }

        return $items;
    }
}
