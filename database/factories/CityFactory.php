<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<City>
 */
class CityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city();
        $slug = Str::slug($name).'-'.fake()->unique()->numberBetween(1, 9999);

        return [
            'slug' => $slug,
            'crm_code' => Str::studly($slug),
            'hero_image' => '/images/content/city-default.webp',
            'sort_order' => fake()->numberBetween(1, 30),
            'is_active' => true,
            'name' => [
                'ru' => $name,
                'en' => $name,
                'de' => $name,
                'tr' => $name,
                'ka' => $name,
                'he' => $name,
                'ar' => $name,
            ],
            'locative' => [
                'ru' => 'в '.$name,
                'en' => 'in '.$name,
            ],
            'region' => [
                'ru' => 'Грузия',
                'en' => 'Georgia',
            ],
            'tagline' => [
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
            'intro' => [
                'ru' => fake()->paragraph(),
                'en' => fake()->paragraph(),
            ],
            'route_advice' => [
                'ru' => fake()->paragraph(),
                'en' => fake()->paragraph(),
            ],
            'places_json' => [
                'ru' => [
                    ['name' => 'Дом Юстиции', 'description' => 'Официальная регистрация брака'],
                ],
                'en' => [
                    ['name' => 'Public Service Hall', 'description' => 'Official marriage registration'],
                ],
            ],
            'seo_title' => [
                'ru' => 'Регистрация брака — '.$name.' | Lady Neli',
                'en' => 'Marriage registration in '.$name.' | Lady Neli',
            ],
            'seo_description' => [
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
