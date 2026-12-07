<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Description('Create or promote a verified Filament administrator account')]
#[Signature('app:make-admin
        {--name= : Administrator display name}
        {--email= : Administrator email address}
        {--password= : Administrator password (min 8 characters)}
        {--force : Update password and grant admin access if the email already exists}')]
class CreateFilamentAdminCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = $this->resolveStringOption('name') ?? $this->askString('Name', 'Lady Neli Admin');
        $email = mb_strtolower(trim($this->resolveStringOption('email') ?? $this->askString('Email address')));
        $password = $this->resolveStringOption('password') ?? $this->askSecret('Password (min 8 characters)');

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:8'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $existing = User::query()->where('email', $email)->first();
        $force = (bool) $this->option('force');

        if ($existing !== null && ! $force) {
            $this->components->error("User [{$email}] already exists. Re-run with --force to update password and grant admin access.");

            return self::FAILURE;
        }

        if ($existing !== null) {
            $existing->forceFill([
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => $existing->email_verified_at ?? Date::now(),
                'is_admin' => true,
            ])->save();

            $this->components->info("Filament administrator [{$email}] updated.");

            return self::SUCCESS;
        }

        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $user->forceFill([
            'email_verified_at' => Date::now(),
            'is_admin' => true,
        ])->save();

        $this->components->info("Filament administrator [{$email}] created.");

        return self::SUCCESS;
    }

    private function resolveStringOption(string $key): ?string
    {
        $value = $this->option($key);

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return $value;
    }

    private function askString(string $question, ?string $default = null): string
    {
        $answer = $this->ask($question, $default);

        return is_string($answer) ? $answer : '';
    }

    private function askSecret(string $question): string
    {
        $answer = $this->secret($question);

        return is_string($answer) ? $answer : '';
    }
}
