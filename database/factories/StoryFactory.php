<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\City;
use App\Models\Story;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Story>
 */
class StoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(4);

        return [
            'city_id' => City::factory(),
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 9999),
            'photo' => '/images/content/story-default.webp',
            'jurisdictions' => 'Israel + Germany',
            'couple_label' => fake()->firstName().' & '.fake()->firstName(),
            'is_published' => true,
            'sort_order' => fake()->numberBetween(1, 30),
            'title' => [
                'ru' => $title,
                'en' => $title,
            ],
            'summary' => [
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
            'quote' => [
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
            'body' => [
                'ru' => fake()->paragraphs(2, true),
                'en' => fake()->paragraphs(2, true),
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
