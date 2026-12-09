<?php

declare(strict_types=1);

use App\Enums\Locale;
use Illuminate\Support\Arr;

/**
 * @return array<string, mixed>
 */
function loadTranslationFile(Locale $locale, string $group): array
{
    $path = lang_path($locale->value.'/'.$group.'.php');

    expect($path)->toBeFile();

    $data = require $path;

    expect($data)->toBeArray();

    /** @var array<string, mixed> $data */
    return $data;
}

test('all 7 locales have complete key parity across nav, site, forms, footer, home, and pages translation files', function (): void {
    $groups = ['nav', 'site', 'forms', 'footer', 'home', 'pages'];

    foreach ($groups as $group) {
        $reference = Arr::dot(loadTranslationFile(Locale::Ru, $group));
        $referenceKeys = array_keys($reference);
        sort($referenceKeys);

        foreach (Locale::cases() as $locale) {
            $translations = Arr::dot(loadTranslationFile($locale, $group));
            $localeKeys = array_keys($translations);
            sort($localeKeys);

            expect($localeKeys)
                ->toBe($referenceKeys, "Key mismatch in lang/{$locale->value}/{$group}.php");

            foreach ($translations as $key => $value) {
                expect($value)->toBeString("Non-string value at lang/{$locale->value}/{$group}.php:{$key}");

                if (is_string($value)) {
                    expect(trim($value))
                        ->not->toBe('', "Empty value at lang/{$locale->value}/{$group}.php:{$key}");
                }
            }
        }
    }
});

test('translation files contain no forbidden legacy brand mentions and keep Lady Neli in Latin script', function (): void {
    $groups = ['nav', 'site', 'forms', 'footer', 'home', 'pages'];

    foreach (Locale::cases() as $locale) {
        $site = loadTranslationFile($locale, 'site');

        expect($site['brand'] ?? null)->toBe('Lady Neli')
            ->and($site['legal_entity'] ?? null)->toBe('Lady Neli LLC');

        foreach ($groups as $group) {
            $translations = Arr::dot(loadTranslationFile($locale, $group));

            foreach ($translations as $key => $value) {
                if (! is_string($value)) {
                    continue;
                }

                expect(strtolower($value))
                    ->not->toContain('bineli', "Forbidden legacy brand mention in lang/{$locale->value}/{$group}.php:{$key}");
            }
        }
    }
});
