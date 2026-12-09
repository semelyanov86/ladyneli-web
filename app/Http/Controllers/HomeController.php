<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\City;
use App\Models\Package;
use App\Services\CatalogCacheService;
use App\Services\ContentCacheService;
use Illuminate\Contracts\View\View;

final class HomeController extends Controller
{
    public function __construct(
        private readonly CatalogCacheService $catalogCache,
        private readonly ContentCacheService $contentCache,
    ) {}

    public function index(string $locale): View
    {
        $currentLocale = Locale::fromString($locale);

        $cities = $this->catalogCache->activeCities();
        $packages = $this->catalogCache->activePackages();
        $addonServices = $this->catalogCache->activeAddonServices();
        $faqs = $this->catalogCache->activeFaqs($currentLocale);
        $teamMembers = $this->contentCache->publishedTeamMembers();
        $allPosts = $this->contentCache->publishedPosts();

        /** @var array<string, float> $cityMinPrices */
        $cityMinPrices = [];

        foreach ($cities as $city) {
            $cityPackages = $packages->filter(
                static fn (Package $package): bool => $package->city_id === $city->id,
            );

            $minPrice = $cityPackages->min(static fn (Package $package): float => (float) $package->price_eur);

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

        $featuredPosts = $allPosts->take(3)->values();

        return view('pages.home', [
            'cities' => $cities,
            'cityMinPrices' => $cityMinPrices,
            'featuredPackages' => $featuredPackages,
            'addonServices' => $addonServices,
            'faqs' => $faqs,
            'teamMembers' => $teamMembers,
            'topicPosts' => $allPosts,
            'featuredPosts' => $featuredPosts,
        ]);
    }
}
