<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->words(3, true);

        return [
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 9999),
            'template' => 'default',
            'is_published' => true,
            'title' => [
                'ru' => $title,
                'en' => $title,
            ],
            'subtitle' => [
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
            'body' => [
                'ru' => fake()->paragraphs(2, true),
                'en' => fake()->paragraphs(2, true),
            ],
            'sections_json' => [
                'ru' => [
                    ['heading' => 'Раздел 1', 'content' => fake()->paragraph()],
                ],
                'en' => [
                    ['heading' => 'Section 1', 'content' => fake()->paragraph()],
                ],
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

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => false,
        ]);
    }
}
