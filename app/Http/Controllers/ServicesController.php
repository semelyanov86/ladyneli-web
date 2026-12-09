<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AddonCategory;
use App\Enums\Locale;
use App\Models\AddonService;
use App\Services\CatalogCacheService;
use Illuminate\Contracts\View\View;

final class ServicesController extends Controller
{
    public function __construct(
        private readonly CatalogCacheService $catalogCache,
    ) {}

    public function __invoke(string $locale): View
    {
        $currentLocale = Locale::fromString($locale);
        $cities = $this->catalogCache->activeCities();
        $addonServices = $this->catalogCache->activeAddonServices();

        /** @var list<array{category: AddonCategory, services: list<AddonService>}> $groupedServices */
        $groupedServices = [];

        foreach (AddonCategory::cases() as $category) {
            $items = $addonServices
                ->filter(static fn (AddonService $service): bool => $service->category === $category)
                ->values()
                ->all();

            if ($items !== []) {
                $groupedServices[] = [
                    'category' => $category,
                    'services' => $items,
                ];
            }
        }

        /** @var list<array{slug: string, crm_code: string, title: string, category: string, city_scope: string, price_eur: float, price_is_from: bool, price_unit: string}> $builderCatalog */
        $builderCatalog = [];

        foreach ($addonServices as $service) {
            $builderCatalog[] = [
                'slug' => $service->slug,
                'crm_code' => $service->crm_code ?? $service->slug,
                'title' => $service->getTranslation('title', $currentLocale) ?? $service->slug,
                'category' => $service->category->value,
                'city_scope' => $service->city_scope,
                'price_eur' => (float) $service->price_eur,
                'price_is_from' => $service->price_is_from,
                'price_unit' => $service->price_unit,
            ];
        }

        return view('pages.services', [
            'cities' => $cities,
            'addonServices' => $addonServices,
            'groupedServices' => $groupedServices,
            'builderCatalog' => $builderCatalog,
        ]);
    }
}
