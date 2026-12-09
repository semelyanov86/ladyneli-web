<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Locale;
use App\Models\AddonService;
use App\Models\City;
use App\Models\Faq;
use App\Models\Package;
use App\Support\CacheKeys;
use App\Support\CacheModelHydrator;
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
        $cached = Cache::get(CacheKeys::CITIES_ACTIVE);

        if (is_array($cached)) {
            return CacheModelHydrator::hydrateCollection(City::class, $cached);
        }

        $cities = City::query()->active()->ordered()->get();
        Cache::put(CacheKeys::CITIES_ACTIVE, CacheModelHydrator::dehydrateCollection($cities), self::TTL_SECONDS);

        return $cities;
    }

    /**
     * @return Collection<int, Package>
     */
    public function activePackages(?string $citySlug = null): Collection
    {
        if ($citySlug === null || trim($citySlug) === '') {
            $cached = Cache::get(CacheKeys::PACKAGES_ACTIVE);

            if (is_array($cached)) {
                return CacheModelHydrator::hydrateCollection(Package::class, $cached, ['city' => City::class]);
            }

            $packages = Package::query()
                ->with('city')
                ->active()
                ->ordered()
                ->get();

            Cache::put(
                CacheKeys::PACKAGES_ACTIVE,
                CacheModelHydrator::dehydrateCollection($packages, ['city']),
                self::TTL_SECONDS,
            );

            return $packages;
        }

        $normalizedSlug = strtolower(trim($citySlug));
        $cacheKey = CacheKeys::cityPackages($normalizedSlug);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return CacheModelHydrator::hydrateCollection(Package::class, $cached, ['city' => City::class]);
        }

        $packages = Package::query()
            ->with('city')
            ->active()
            ->whereHas('city', static fn ($query) => $query->where('slug', $normalizedSlug))
            ->ordered()
            ->get();

        Cache::put(
            $cacheKey,
            CacheModelHydrator::dehydrateCollection($packages, ['city']),
            self::TTL_SECONDS,
        );

        return $packages;
    }

    /**
     * @return Collection<int, AddonService>
     */
    public function activeAddonServices(?string $citySlug = null): Collection
    {
        if ($citySlug === null || trim($citySlug) === '') {
            $cached = Cache::get(CacheKeys::ADDON_SERVICES_ACTIVE);

            if (is_array($cached)) {
                return CacheModelHydrator::hydrateCollection(AddonService::class, $cached);
            }

            $services = AddonService::query()
                ->active()
                ->ordered()
                ->get();

            Cache::put(
                CacheKeys::ADDON_SERVICES_ACTIVE,
                CacheModelHydrator::dehydrateCollection($services),
                self::TTL_SECONDS,
            );

            return $services;
        }

        $normalizedSlug = strtolower(trim($citySlug));
        $cacheKey = CacheKeys::cityAddons($normalizedSlug);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return CacheModelHydrator::hydrateCollection(AddonService::class, $cached);
        }

        $services = AddonService::query()
            ->active()
            ->forCity($normalizedSlug)
            ->ordered()
            ->get();

        Cache::put(
            $cacheKey,
            CacheModelHydrator::dehydrateCollection($services),
            self::TTL_SECONDS,
        );

        return $services;
    }

    /**
     * @return Collection<int, Faq>
     */
    public function activeFaqs(Locale|string $locale): Collection
    {
        $resolved = $locale instanceof Locale ? $locale : Locale::fromString($locale);
        $cacheKey = CacheKeys::faqs($resolved);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return CacheModelHydrator::hydrateCollection(Faq::class, $cached);
        }

        $faqs = Faq::query()
            ->active()
            ->forLocale($resolved)
            ->ordered()
            ->get();

        Cache::put($cacheKey, CacheModelHydrator::dehydrateCollection($faqs), self::TTL_SECONDS);

        return $faqs;
    }

    /**
     * @param  list<string>  $extraCitySlugs
     */
    public function forgetCities(array $extraCitySlugs = []): void
    {
        Cache::forget(CacheKeys::CITIES_ACTIVE);
        Cache::forget(CacheKeys::SITEMAP_XML);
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

        Cache::forget(CacheKeys::SITEMAP_XML);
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
