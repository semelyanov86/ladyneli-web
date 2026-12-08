<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\CatalogCacheService;
use App\Services\SiteSettingsService;
use Illuminate\Database\Seeder;

class SiteContentSeeder extends Seeder
{
    /**
     * Master orchestrator for all idempotent Lady Neli LLC website content seeders.
     *
     * Safe to run repeatedly on every production deploy: uses firstOrCreate and never
     * truncates tables or overwrites edits made in Filament.
     */
    public function run(): void
    {
        $this->call([
            SiteSettingsSeeder::class,
            CityAndPackageSeeder::class,
            AddonServiceSeeder::class,
            PostCategorySeeder::class,
            PostSeeder::class,
            PageSeeder::class,
            FaqSeeder::class,
            TeamMemberSeeder::class,
            StorySeeder::class,
        ]);

        resolve(SiteSettingsService::class)->clearCache();
        resolve(CatalogCacheService::class)->forgetAllCatalog();
    }
}
