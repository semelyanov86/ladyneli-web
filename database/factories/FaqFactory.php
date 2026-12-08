<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FaqSource;
use App\Enums\Locale;
use App\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'crm_code' => 'FAQ-'.strtoupper(Str::random(6)),
            'vtiger_id' => '15x'.fake()->numberBetween(100, 9999),
            'locale' => Locale::Ru,
            'category' => fake()->randomElement([
                'Documents',
                'Pricing & Payment',
                'Timeline & Travel',
                'Legalization',
                'Ceremony',
            ]),
            'question' => fake()->sentence().'?',
            'answer' => fake()->paragraph(),
            'source' => FaqSource::Local,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 100),
            'synced_at' => null,
        ];
    }

    public function fromCrm(): static
    {
        return $this->state(fn (array $attributes): array => [
            'source' => FaqSource::Crm,
            'synced_at' => now(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
