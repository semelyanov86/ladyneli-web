<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AddonCategory;
use App\Models\AddonService;
use Database\Seeders\Concerns\LoadsSeedData;
use Illuminate\Database\Seeder;
use RuntimeException;

class AddonServiceSeeder extends Seeder
{
    use LoadsSeedData;

    /**
     * Seed the 10 Brandbook v2.0 add-on services idempotently.
     */
    public function run(): void
    {
        foreach ($this->loadSeedList('addon_services.json') as $serviceData) {
            $crmCode = is_string($serviceData['crm_code'] ?? null) ? $serviceData['crm_code'] : '';
            $categoryValue = is_string($serviceData['category'] ?? null) ? $serviceData['category'] : '';

            if ($crmCode === '' || $categoryValue === '') {
                throw new RuntimeException('AddonService seed item is missing crm_code or category.');
            }

            $attributes = $serviceData;
            unset($attributes['crm_code']);
            $attributes['category'] = AddonCategory::from($categoryValue);

            AddonService::query()->firstOrCreate(
                ['crm_code' => $crmCode],
                $attributes,
            );
        }
    }
}
