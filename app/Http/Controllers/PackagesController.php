<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PackageFormat;
use App\Models\City;
use App\Models\Package;
use App\Services\CatalogCacheService;
use Illuminate\Contracts\View\View;

final class PackagesController extends Controller
{
    public function __construct(
        private readonly CatalogCacheService $catalogCache,
    ) {}

    public function __invoke(string $locale): View
    {
        $cities = $this->catalogCache->activeCities();
        $packages = $this->catalogCache->activePackages();

        /** @var array<string, float> $cityMinPrices */
        $cityMinPrices = [];

        foreach ($cities as $city) {
            $minPrice = $packages
                ->filter(static fn (Package $package): bool => $package->city_id === $city->id)
                ->min(static fn (Package $package): float => (float) $package->price_eur);

            if (is_numeric($minPrice)) {
                $cityMinPrices[$city->slug] = (float) $minPrice;
            }
        }

        $tbilisi = $cities->first(static fn (City $city): bool => $city->slug === 'tbilisi');
        $featuredPackages = $packages
            ->filter(static fn (Package $package): bool => $tbilisi instanceof City && $package->city_id === $tbilisi->id)
            ->take(4)
            ->values();

        if ($featuredPackages->isEmpty()) {
            $featuredPackages = $packages->take(4)->values();
        }

        return view('pages.packages', [
            'cities' => $cities,
            'packages' => $packages,
            'featuredPackages' => $featuredPackages,
            'cityMinPrices' => $cityMinPrices,
            'formats' => PackageFormat::cases(),
        ]);
    }
}
