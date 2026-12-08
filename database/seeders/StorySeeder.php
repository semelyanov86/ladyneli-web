<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\City;
use App\Models\Story;
use Database\Seeders\Concerns\LoadsSeedData;
use Illuminate\Database\Seeder;
use RuntimeException;

class StorySeeder extends Seeder
{
    use LoadsSeedData;

    /**
     * Seed structured international marriage case scenarios across 7 languages idempotently.
     */
    public function run(): void
    {
        /** @var array<string, int> $cityIdsBySlug */
        $cityIdsBySlug = City::query()
            ->pluck('id', 'slug')
            ->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)
            ->all();

        foreach ($this->loadSeedList('stories.json') as $storyData) {
            $slug = is_string($storyData['slug'] ?? null) ? $storyData['slug'] : '';
            $citySlug = is_string($storyData['city_slug'] ?? null) ? $storyData['city_slug'] : '';

            if ($slug === '') {
                throw new RuntimeException('Story seed item is missing a valid slug.');
            }

            $attributes = $storyData;
            unset($attributes['slug'], $attributes['city_slug']);
            $attributes['city_id'] = $citySlug !== '' ? ($cityIdsBySlug[$citySlug] ?? null) : null;

            Story::query()->firstOrCreate(
                ['slug' => $slug],
                $attributes,
            );
        }
    }
}
