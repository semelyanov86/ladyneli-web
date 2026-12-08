<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Locale;

final class CacheKeys
{
    public const string SITE_SETTINGS = 'ladyneli.site_settings';

    public const string CITIES_ACTIVE = 'ladyneli.cities.active';

    public const string PACKAGES_ACTIVE = 'ladyneli.packages.active';

    public const string ADDON_SERVICES_ACTIVE = 'ladyneli.addon_services.active';

    /** @var list<string> */
    public const array KNOWN_CITY_SLUGS = ['tbilisi', 'batumi', 'kutaisi'];

    public static function cityPackages(string $citySlug): string
    {
        return 'ladyneli.packages.city.'.strtolower(trim($citySlug));
    }

    public static function cityAddons(string $citySlug): string
    {
        return 'ladyneli.addon_services.city.'.strtolower(trim($citySlug));
    }

    public static function faqs(Locale|string $locale): string
    {
        $code = $locale instanceof Locale ? $locale->value : strtolower(trim($locale));

        return 'ladyneli.faqs.'.$code;
    }

    /**
     * @return list<string>
     */
    public static function allFaqKeys(): array
    {
        return array_map(
            self::faqs(...),
            Locale::cases(),
        );
    }

    /**
     * @param  list<string>  $extraCitySlugs
     * @return list<string>
     */
    public static function allCatalogKeys(array $extraCitySlugs = []): array
    {
        $slugs = array_values(array_unique([...self::KNOWN_CITY_SLUGS, ...$extraCitySlugs]));
        $keys = [
            self::CITIES_ACTIVE,
            self::PACKAGES_ACTIVE,
            self::ADDON_SERVICES_ACTIVE,
        ];

        foreach ($slugs as $slug) {
            $keys[] = self::cityPackages($slug);
            $keys[] = self::cityAddons($slug);
        }

        return [...$keys, ...self::allFaqKeys()];
    }
}
