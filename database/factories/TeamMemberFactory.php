<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->name();

        return [
            'photo' => '/images/content/team-default.webp',
            'is_founder' => false,
            'is_published' => true,
            'sort_order' => fake()->numberBetween(1, 20),
            'name' => [
                'ru' => $name,
                'en' => $name,
            ],
            'role' => [
                'ru' => 'Координатор в Грузии',
                'en' => 'Coordinator in Georgia',
            ],
            'bio' => [
                'ru' => fake()->paragraph(),
                'en' => fake()->paragraph(),
            ],
        ];
    }

    public function founder(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_founder' => true,
        ]);
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => false,
        ]);
    }
}
