<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\City;
use App\Models\Package;
use App\Services\CatalogCacheService;
use Illuminate\Contracts\View\View;

final class CityController extends Controller
{
    public function __construct(
        private readonly CatalogCacheService $catalogCache,
    ) {}

    public function __invoke(string $locale, string $slug): View
    {
        $currentLocale = Locale::fromString($locale);
        $normalizedSlug = strtolower(trim($slug));

        $cities = $this->catalogCache->activeCities();
        $city = $cities->first(static fn (City $item): bool => $item->slug === $normalizedSlug);

        if (! $city instanceof City) {
            abort(404);
        }

        $allPackages = $this->catalogCache->activePackages();
        $cityPackages = $this->catalogCache->activePackages($city->slug);
        $cityAddons = $this->catalogCache->activeAddonServices($city->slug);

        /** @var array<string, float> $cityMinPrices */
        $cityMinPrices = [];

        foreach ($cities as $item) {
            $minPrice = $allPackages
                ->filter(static fn (Package $package): bool => $package->city_id === $item->id)
                ->min(static fn (Package $package): float => (float) $package->price_eur);

            if (is_numeric($minPrice)) {
                $cityMinPrices[$item->slug] = (float) $minPrice;
            }
        }

        $startingPrice = $cityMinPrices[$city->slug] ?? null;

        /** @var list<array{title: string, description: string}> $places */
        $places = [];
        $rawPlaces = $city->getTranslationData('places_json', $currentLocale);

        foreach ($rawPlaces as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = is_string($entry['title'] ?? null) ? trim($entry['title']) : '';
            $description = is_string($entry['description'] ?? null) ? trim($entry['description']) : '';

            if ($title !== '') {
                $places[] = [
                    'title' => $title,
                    'description' => $description,
                ];
            }
        }

        $otherCities = $cities
            ->filter(static fn (City $item): bool => $item->id !== $city->id)
            ->values();

        return view('pages.city', [
            'city' => $city,
            'startingPrice' => $startingPrice,
            'places' => $places,
            'packages' => $cityPackages,
            'addonServices' => $cityAddons,
            'otherCities' => $otherCities,
            'cityMinPrices' => $cityMinPrices,
        ]);
    }
}
