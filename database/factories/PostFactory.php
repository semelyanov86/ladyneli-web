<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PostTargetForm;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(5);
        $suffix = strtolower(Str::random(5));

        return [
            'category_id' => PostCategory::factory(),
            'code' => 'B'.str_pad((string) fake()->unique()->numberBetween(100, 999), 3, '0', STR_PAD_LEFT),
            'slug' => Str::slug($title).'-'.$suffix,
            'cover_image' => '/images/content/blog-default.webp',
            'target_form' => fake()->randomElement(PostTargetForm::cases()),
            'source_topic' => Str::slug(fake()->words(2, true)),
            'reading_time_minutes' => fake()->numberBetween(3, 12),
            'is_published' => true,
            'published_at' => now(),
            'sort_order' => fake()->numberBetween(1, 50),
            'title' => [
                'ru' => $title,
                'en' => $title,
            ],
            'lead' => [
                'ru' => fake()->paragraph(),
                'en' => fake()->paragraph(),
            ],
            'audience' => [
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
            'goal' => [
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
            'body' => [
                'ru' => fake()->paragraphs(3, true),
                'en' => fake()->paragraphs(3, true),
            ],
            'sections_json' => [
                'ru' => [
                    ['id' => 'p01', 'heading' => 'Введение', 'content' => fake()->paragraph()],
                ],
                'en' => [
                    ['id' => 'p01', 'heading' => 'Introduction', 'content' => fake()->paragraph()],
                ],
            ],
            'cta_title' => [
                'ru' => 'Получить персональный список документов',
                'en' => 'Get a personal document checklist',
            ],
            'cta_button' => [
                'ru' => 'Получить список документов',
                'en' => 'Get document checklist',
            ],
            'seo_title' => [
                'ru' => $title.' | Lady Neli',
                'en' => $title.' | Lady Neli',
            ],
            'seo_description' => [
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => false,
            'published_at' => null,
        ]);
    }
}
