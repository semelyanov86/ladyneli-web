<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PostTargetForm;
use App\Models\Post;
use App\Models\PostCategory;
use Database\Seeders\Concerns\LoadsSeedData;
use Illuminate\Database\Seeder;
use RuntimeException;

class PostSeeder extends Seeder
{
    use LoadsSeedData;

    /**
     * Seed all 16 expert blog articles (B01-B16) across 7 languages idempotently.
     */
    public function run(): void
    {
        /** @var array<string, int> $categoryIdsBySlug */
        $categoryIdsBySlug = PostCategory::query()
            ->pluck('id', 'slug')
            ->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)
            ->all();

        foreach ($this->loadSeedList('posts.json') as $postData) {
            $code = is_string($postData['code'] ?? null) ? $postData['code'] : '';
            $slug = is_string($postData['slug'] ?? null) ? $postData['slug'] : '';
            $categorySlug = is_string($postData['category_slug'] ?? null) ? $postData['category_slug'] : '';
            $targetFormValue = is_string($postData['target_form'] ?? null) ? $postData['target_form'] : '';

            if ($code === '' || $slug === '' || $categorySlug === '') {
                throw new RuntimeException('Post seed item is missing code, slug, or category_slug.');
            }

            $categoryId = $categoryIdsBySlug[$categorySlug] ?? null;

            if ($categoryId === null || $categoryId === 0) {
                throw new RuntimeException(sprintf('PostCategory "%s" not found for post "%s".', $categorySlug, $code));
            }

            if (Post::query()->where('code', $code)->orWhere('slug', $slug)->exists()) {
                continue;
            }

            $attributes = $postData;
            unset($attributes['code'], $attributes['category_slug']);
            $attributes['category_id'] = $categoryId;
            $attributes['target_form'] = PostTargetForm::from($targetFormValue);

            Post::query()->firstOrCreate(
                ['code' => $code],
                $attributes,
            );
        }
    }
}
