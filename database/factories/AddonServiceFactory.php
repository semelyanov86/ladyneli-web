<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AddonCategory;
use App\Models\AddonService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AddonService>
 */
class AddonServiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->words(3, true);
        $suffix = strtoupper(Str::random(6));

        return [
            'crm_code' => 'ADDON-'.$suffix,
            'vtiger_id' => '25x'.fake()->numberBetween(100, 9999),
            'slug' => Str::slug($title).'-'.strtolower($suffix),
            'category' => fake()->randomElement(AddonCategory::cases()),
            'city_scope' => 'all',
            'price_eur' => fake()->randomElement([50.00, 100.00, 120.00, 150.00, 180.00, 200.00, 220.00, 250.00, 400.00]),
            'price_is_from' => false,
            'price_unit' => 'per_order',
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 50),
            'synced_at' => now(),
            'title' => [
                'ru' => 'Услуга '.$title,
                'en' => 'Service '.$title,
            ],
            'description' => [
                'ru' => fake()->paragraph(),
                'en' => fake()->paragraph(),
            ],
            'note' => [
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
