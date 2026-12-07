<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the default Filament administrator account.
     *
     * Idempotent: existing administrator passwords are never overwritten on re-seed.
     */
    public function run(): void
    {
        $name = Config::string('provisioning.seed.admin.name');
        $email = Config::string('provisioning.seed.admin.email');
        $password = Config::string('provisioning.seed.admin.password');

        $admin = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => Date::now(),
            ],
        );

        $attributes = [];

        if (! $admin->isAdmin()) {
            $attributes['is_admin'] = true;
        }

        if (! $admin->hasVerifiedEmail()) {
            $attributes['email_verified_at'] = Date::now();
        }

        if ($attributes !== []) {
            $admin->forceFill($attributes)->save();
        }
    }
}
