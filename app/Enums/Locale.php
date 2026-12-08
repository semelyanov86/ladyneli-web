<?php

declare(strict_types=1);

namespace App\Enums;

enum Locale: string
{
    case Ru = 'ru';
    case En = 'en';
    case De = 'de';
    case Tr = 'tr';
    case Ka = 'ka';
    case He = 'he';
    case Ar = 'ar';

    public function label(): string
    {
        return match ($this) {
            self::Ru => 'Russian',
            self::En => 'English',
            self::De => 'German',
            self::Tr => 'Turkish',
            self::Ka => 'Georgian',
            self::He => 'Hebrew',
            self::Ar => 'Arabic',
        };
    }

    public function nativeLabel(): string
    {
        return match ($this) {
            self::Ru => 'Русский',
            self::En => 'English',
            self::De => 'Deutsch',
            self::Tr => 'Türkçe',
            self::Ka => 'ქართული',
            self::He => 'עברית',
            self::Ar => 'العربية',
        };
    }

    public function isRtl(): bool
    {
        return match ($this) {
            self::He, self::Ar => true,
            default => false,
        };
    }

    public function direction(): string
    {
        return $this->isRtl() ? 'rtl' : 'ltr';
    }

    public function hreflang(): string
    {
        return $this->value;
    }

    public function fontFamily(): string
    {
        return match ($this) {
            self::He => 'Noto Sans Hebrew',
            self::Ar => 'Noto Sans Arabic',
            self::Ka => 'Noto Sans Georgian',
            default => 'Noto Sans',
        };
    }

    public function ogLocale(): string
    {
        return match ($this) {
            self::Ru => 'ru_RU',
            self::En => 'en_US',
            self::De => 'de_DE',
            self::Tr => 'tr_TR',
            self::Ka => 'ka_GE',
            self::He => 'he_IL',
            self::Ar => 'ar_AR',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $locale): string => $locale->value,
            self::cases(),
        );
    }

    /**
     * @return list<self>
     */
    public static function supported(): array
    {
        $configured = config('locales.supported');

        if (! is_array($configured) || $configured === []) {
            return self::cases();
        }

        $locales = [];

        foreach ($configured as $code) {
            if (! is_string($code)) {
                continue;
            }

            $locale = self::tryFrom(strtolower(trim($code)));

            if ($locale instanceof self) {
                $locales[] = $locale;
            }
        }

        return $locales !== [] ? $locales : self::cases();
    }

    public static function default(): self
    {
        $configured = config('locales.default');

        if (is_string($configured)) {
            $locale = self::tryFrom(strtolower(trim($configured)));

            if ($locale instanceof self) {
                return $locale;
            }
        }

        return self::Ru;
    }

    public static function fallback(): self
    {
        $configured = config('locales.fallback');

        if (is_string($configured)) {
            $locale = self::tryFrom(strtolower(trim($configured)));

            if ($locale instanceof self) {
                return $locale;
            }
        }

        return self::default();
    }

    public static function fromString(?string $value): self
    {
        if ($value === null) {
            return self::default();
        }

        return self::tryFrom(strtolower(trim($value))) ?? self::default();
    }

    public static function routePattern(): string
    {
        return implode('|', self::values());
    }
}
