<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\PostCategory;
use Database\Seeders\Concerns\LoadsSeedData;
use Illuminate\Database\Seeder;
use RuntimeException;

class PostCategorySeeder extends Seeder
{
    use LoadsSeedData;

    /**
     * Seed blog categories across all 7 languages idempotently.
     */
    public function run(): void
    {
        foreach ($this->loadSeedList('post_categories.json') as $categoryData) {
            $slug = is_string($categoryData['slug'] ?? null) ? $categoryData['slug'] : '';

            if ($slug === '') {
                throw new RuntimeException('PostCategory seed item is missing a valid slug.');
            }

            $attributes = $categoryData;
            unset($attributes['slug']);

            PostCategory::query()->firstOrCreate(
                ['slug' => $slug],
                $attributes,
            );
        }
    }
}
