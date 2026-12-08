<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Locale;
use App\Models\AddonService;
use App\Models\City;
use App\Models\Faq;
use App\Models\Package;
use App\Support\CacheKeys;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

final class CatalogCacheService
{
    private const int TTL_SECONDS = 3600;

    /**
     * @return Collection<int, City>
     */
    public function activeCities(): Collection
    {
        return Cache::remember(
            CacheKeys::CITIES_ACTIVE,
            self::TTL_SECONDS,
            static fn (): Collection => City::query()->active()->ordered()->get(),
        );
    }

    /**
     * @return Collection<int, Package>
     */
    public function activePackages(?string $citySlug = null): Collection
    {
        if ($citySlug === null || trim($citySlug) === '') {
            return Cache::remember(
                CacheKeys::PACKAGES_ACTIVE,
                self::TTL_SECONDS,
                static fn (): Collection => Package::query()
                    ->with('city')
                    ->active()
                    ->ordered()
                    ->get(),
            );
        }

        $normalizedSlug = strtolower(trim($citySlug));

        return Cache::remember(
            CacheKeys::cityPackages($normalizedSlug),
            self::TTL_SECONDS,
            static fn (): Collection => Package::query()
                ->with('city')
                ->active()
                ->whereHas('city', static fn ($query) => $query->where('slug', $normalizedSlug))
                ->ordered()
                ->get(),
        );
    }

    /**
     * @return Collection<int, AddonService>
     */
    public function activeAddonServices(?string $citySlug = null): Collection
    {
        if ($citySlug === null || trim($citySlug) === '') {
            return Cache::remember(
                CacheKeys::ADDON_SERVICES_ACTIVE,
                self::TTL_SECONDS,
                static fn (): Collection => AddonService::query()
                    ->active()
                    ->ordered()
                    ->get(),
            );
        }

        $normalizedSlug = strtolower(trim($citySlug));

        return Cache::remember(
            CacheKeys::cityAddons($normalizedSlug),
            self::TTL_SECONDS,
            static fn (): Collection => AddonService::query()
                ->active()
                ->forCity($normalizedSlug)
                ->ordered()
                ->get(),
        );
    }

    /**
     * @return Collection<int, Faq>
     */
    public function activeFaqs(Locale|string $locale): Collection
    {
        $resolved = $locale instanceof Locale ? $locale : Locale::fromString($locale);

        return Cache::remember(
            CacheKeys::faqs($resolved),
            self::TTL_SECONDS,
            static fn (): Collection => Faq::query()
                ->active()
                ->forLocale($resolved)
                ->ordered()
                ->get(),
        );
    }

    /**
     * @param  list<string>  $extraCitySlugs
     */
    public function forgetCities(array $extraCitySlugs = []): void
    {
        Cache::forget(CacheKeys::CITIES_ACTIVE);
        $this->forgetPackages($extraCitySlugs);
        $this->forgetAddonServices($extraCitySlugs);
    }

    /**
     * @param  list<string>  $extraCitySlugs
     */
    public function forgetPackages(array $extraCitySlugs = []): void
    {
        Cache::forget(CacheKeys::PACKAGES_ACTIVE);

        foreach ($this->citySlugs($extraCitySlugs) as $slug) {
            Cache::forget(CacheKeys::cityPackages($slug));
        }
    }

    /**
     * @param  list<string>  $extraCitySlugs
     */
    public function forgetAddonServices(array $extraCitySlugs = []): void
    {
        Cache::forget(CacheKeys::ADDON_SERVICES_ACTIVE);

        foreach ($this->citySlugs($extraCitySlugs) as $slug) {
            Cache::forget(CacheKeys::cityAddons($slug));
        }
    }

    public function forgetFaqs(Locale|string|null $locale = null): void
    {
        if ($locale !== null) {
            Cache::forget(CacheKeys::faqs($locale));

            return;
        }

        foreach (CacheKeys::allFaqKeys() as $key) {
            Cache::forget($key);
        }
    }

    /**
     * @param  list<string>  $extraCitySlugs
     */
    public function forgetAllCatalog(array $extraCitySlugs = []): void
    {
        foreach (CacheKeys::allCatalogKeys($this->citySlugs($extraCitySlugs)) as $key) {
            Cache::forget($key);
        }
    }

    /**
     * @param  list<string>  $extraCitySlugs
     * @return list<string>
     */
    private function citySlugs(array $extraCitySlugs = []): array
    {
        return array_values(array_unique([...CacheKeys::KNOWN_CITY_SLUGS, ...$extraCitySlugs]));
    }
}
