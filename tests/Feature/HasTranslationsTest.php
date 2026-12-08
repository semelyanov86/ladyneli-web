<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Models\City;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;

uses(RefreshDatabase::class);

test('getTranslation resolves active locale, falls back to configured fallback locale, and respects useFallback false', function (): void {
    Config::set('locales.fallback', 'ru');
    App::setLocale('de');

    $city = City::factory()->create([
        'slug' => 'tbilisi',
        'name' => [
            'ru' => 'Тбилиси',
            'en' => 'Tbilisi',
            'he' => 'טביליסי',
        ],
    ]);

    expect($city->getTranslation('name'))->toBe('Тбилиси')
        ->and($city->getTranslation('name', 'en'))->toBe('Tbilisi')
        ->and($city->getTranslation('name', Locale::He))->toBe('טביליסי')
        ->and($city->getTranslation('name', 'de', useFallback: true))->toBe('Тбилиси')
        ->and($city->getTranslation('name', 'de', useFallback: false))->toBeNull();
});

test('getTranslation treats whitespace-only strings as missing and falls back', function (): void {
    Config::set('locales.fallback', 'en');

    $city = City::factory()->create([
        'name' => [
            'en' => 'Batumi',
            'tr' => '   ',
        ],
    ]);

    expect($city->getTranslation('name', 'tr'))->toBe('Batumi')
        ->and($city->getTranslation('name', 'tr', useFallback: false))->toBeNull()
        ->and($city->hasTranslation('name', 'tr'))->toBeFalse()
        ->and($city->hasTranslation('name', Locale::En))->toBeTrue();
});

test('getTranslationList and setTranslation handle typed string lists such as package includes', function (): void {
    Config::set('locales.fallback', 'ru');

    $package = Package::factory()->create([
        'includes' => [
            'ru' => ['Перевод паспортов', 'Сопровождение в Доме Юстиции'],
            'en' => ['Passport translation', 'Public Service Hall escort'],
        ],
    ]);

    expect($package->getTranslationList('includes', Locale::En))
        ->toBe(['Passport translation', 'Public Service Hall escort'])
        ->and($package->getTranslationList('includes', Locale::De))
        ->toBe(['Перевод паспортов', 'Сопровождение в Доме Юстиции'])
        ->and($package->getTranslationList('includes', Locale::De, useFallback: false))
        ->toBe([]);

    $package->setTranslation('includes', Locale::De, ['Passübersetzung', 'Begleitung im Justizhaus']);
    $package->save();
    $package->refresh();

    expect($package->getTranslationList('includes', Locale::De, useFallback: false))
        ->toBe(['Passübersetzung', 'Begleitung im Justizhaus']);

    $package->setTranslation('includes', Locale::De, null);
    $package->save();
    $package->refresh();

    expect($package->hasTranslation('includes', Locale::De))->toBeFalse();
});

test('getTranslationData resolves structured JSON sections with fallback', function (): void {
    Config::set('locales.fallback', 'ru');

    $city = City::factory()->create([
        'places_json' => [
            'ru' => [
                ['name' => 'Старый город', 'description' => 'Исторический центр Тбилиси'],
            ],
        ],
    ]);

    expect($city->getTranslationData('places_json', Locale::Ar))
        ->toBe([['name' => 'Старый город', 'description' => 'Исторический центр Тбилиси']])
        ->and($city->getTranslationData('places_json', Locale::Ar, useFallback: false))
        ->toBe([]);
});
