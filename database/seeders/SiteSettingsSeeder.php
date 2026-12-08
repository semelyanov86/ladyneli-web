<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SiteSetting;
use Database\Seeders\Concerns\LoadsSeedData;
use Illuminate\Database\Seeder;

class SiteSettingsSeeder extends Seeder
{
    use LoadsSeedData;

    /**
     * Seed official Lady Neli LLC site settings (idempotent: never overwrites existing settings).
     */
    public function run(): void
    {
        if (SiteSetting::query()->exists()) {
            return;
        }

        $data = $this->loadSeedObject('site_settings.json');

        SiteSetting::query()->create($data);
    }
}
