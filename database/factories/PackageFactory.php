<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PackageFormat;
use App\Enums\PackageTier;
use App\Models\City;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $titleEn = fake()->words(3, true);
        $codeSuffix = strtoupper(Str::random(6));

        return [
            'city_id' => City::factory(),
            'crm_code' => 'PKG-'.$codeSuffix,
            'vtiger_id' => '14x'.fake()->numberBetween(100, 9999),
            'slug' => Str::slug($titleEn).'-'.strtolower($codeSuffix),
            'tier' => fake()->randomElement(PackageTier::cases()),
            'format' => fake()->randomElement(PackageFormat::cases()),
            'price_eur' => fake()->randomElement([800.00, 850.00, 900.00, 1450.00, 1550.00, 2800.00, 4900.00]),
            'weekend_price_eur' => null,
            'price_is_from' => false,
            'processing_days' => '1-4 business days',
            'is_featured' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 50),
            'synced_at' => now(),
            'title' => [
                'ru' => 'Пакет '.$titleEn,
                'en' => 'Package '.$titleEn,
            ],
            'pitch' => [
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
            'description' => [
                'ru' => fake()->paragraph(),
                'en' => fake()->paragraph(),
            ],
            'includes' => [
                'ru' => [
                    'Предварительная проверка документов',
                    'Нотариальный перевод паспортов на грузинский язык',
                    'Сопровождение в Доме Юстиции и 2 свидетеля',
                ],
                'en' => [
                    'Pre-arrival document review',
                    'Notarized Georgian passport translation',
                    'Public Service Hall escort and 2 witnesses',
                ],
            ],
            'note' => [
                'ru' => 'Госпошлины включены в стоимость пакета.',
                'en' => 'State fees are included in the package price.',
            ],
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_featured' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
