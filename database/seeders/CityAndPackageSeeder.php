<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PackageFormat;
use App\Enums\PackageTier;
use App\Models\City;
use App\Models\Package;
use Database\Seeders\Concerns\LoadsSeedData;
use Illuminate\Database\Seeder;
use RuntimeException;

class CityAndPackageSeeder extends Seeder
{
    use LoadsSeedData;

    /**
     * Seed the 3 Georgian cities and 9 Brandbook v2.0 wedding packages idempotently.
     */
    public function run(): void
    {
        /** @var array<string, City> $citiesBySlug */
        $citiesBySlug = [];

        foreach ($this->loadSeedList('cities.json') as $cityData) {
            $slug = is_string($cityData['slug'] ?? null) ? $cityData['slug'] : '';

            if ($slug === '') {
                throw new RuntimeException('City seed item is missing a valid slug.');
            }

            $attributes = $cityData;
            unset($attributes['slug']);

            $citiesBySlug[$slug] = City::query()->firstOrCreate(
                ['slug' => $slug],
                $attributes,
            );
        }

        foreach ($this->loadSeedList('packages.json') as $packageData) {
            $crmCode = is_string($packageData['crm_code'] ?? null) ? $packageData['crm_code'] : '';
            $citySlug = is_string($packageData['city_slug'] ?? null) ? $packageData['city_slug'] : '';
            $tierValue = is_string($packageData['tier'] ?? null) ? $packageData['tier'] : '';
            $formatValue = is_string($packageData['format'] ?? null) ? $packageData['format'] : '';

            if ($crmCode === '' || $citySlug === '') {
                throw new RuntimeException('Package seed item is missing crm_code or city_slug.');
            }

            $city = $citiesBySlug[$citySlug] ?? City::query()->where('slug', $citySlug)->first();

            if (! $city instanceof City) {
                throw new RuntimeException(sprintf('City "%s" not found for package "%s".', $citySlug, $crmCode));
            }

            $attributes = $packageData;
            unset($attributes['crm_code'], $attributes['city_slug']);
            $attributes['city_id'] = $city->id;
            $attributes['tier'] = PackageTier::from($tierValue);
            $attributes['format'] = PackageFormat::from($formatValue);

            Package::query()->firstOrCreate(
                ['crm_code' => $crmCode],
                $attributes,
            );
        }
    }
}
