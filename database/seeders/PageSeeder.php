<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Page;
use Database\Seeders\Concerns\LoadsSeedData;
use Illuminate\Database\Seeder;
use RuntimeException;

class PageSeeder extends Seeder
{
    use LoadsSeedData;

    /**
     * Seed the 6 core CMS pages across all 7 languages idempotently.
     */
    public function run(): void
    {
        foreach ($this->loadSeedList('pages.json') as $pageData) {
            $slug = is_string($pageData['slug'] ?? null) ? $pageData['slug'] : '';

            if ($slug === '') {
                throw new RuntimeException('Page seed item is missing a valid slug.');
            }

            $attributes = $pageData;
            unset($attributes['slug']);

            Page::query()->firstOrCreate(
                ['slug' => $slug],
                $attributes,
            );
        }
    }
}
