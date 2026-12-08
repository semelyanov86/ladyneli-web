<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PostCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PostCategory>
 */
class PostCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 9999),
            'sort_order' => fake()->numberBetween(1, 20),
            'name' => [
                'ru' => 'Категория '.$name,
                'en' => 'Category '.$name,
            ],
            'description' => [
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
        ];
    }
}
