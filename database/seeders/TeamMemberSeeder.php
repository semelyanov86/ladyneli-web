<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\TeamMember;
use Database\Seeders\Concerns\LoadsSeedData;
use Illuminate\Database\Seeder;

class TeamMemberSeeder extends Seeder
{
    use LoadsSeedData;

    /**
     * Seed Lady Neli LLC founder and local Georgia coordinator idempotently.
     */
    public function run(): void
    {
        foreach ($this->loadSeedList('team_members.json') as $memberData) {
            $isFounder = (bool) ($memberData['is_founder'] ?? false);
            $sortOrder = is_int($memberData['sort_order'] ?? null) ? $memberData['sort_order'] : 0;

            $attributes = $memberData;
            unset($attributes['is_founder'], $attributes['sort_order']);

            TeamMember::query()->firstOrCreate(
                [
                    'is_founder' => $isFounder,
                    'sort_order' => $sortOrder,
                ],
                $attributes,
            );
        }
    }
}
