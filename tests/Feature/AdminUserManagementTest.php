<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $parameters
 */
function pendingArtisan(string $command, array $parameters = []): PendingCommand
{
    $pending = artisan($command, $parameters);

    if (! $pending instanceof PendingCommand) {
        throw new RuntimeException("Expected PendingCommand for [{$command}].");
    }

    return $pending;
}

test('admin user seeder creates a verified filament admin and is idempotent', function (): void {
    Config::set('provisioning.seed.admin.name', 'Seed Admin');
    Config::set('provisioning.seed.admin.email', 'seed-admin@ladyneli-web.test');
    Config::set('provisioning.seed.admin.password', 'initial-secret-123');

    pendingArtisan('db:seed', ['--class' => AdminUserSeeder::class])->assertSuccessful();

    $admin = User::query()->where('email', 'seed-admin@ladyneli-web.test')->first();

    expect($admin)->not->toBeNull()
        ->and($admin?->name)->toBe('Seed Admin')
        ->and($admin?->isAdmin())->toBeTrue()
        ->and($admin?->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('initial-secret-123', (string) $admin?->password))->toBeTrue();

    // Re-seeding with a different configured password must not overwrite the existing password
    Config::set('provisioning.seed.admin.password', 'other-secret-456');
    pendingArtisan('db:seed', ['--class' => DatabaseSeeder::class])->assertSuccessful();

    $admin?->refresh();

    expect(User::query()->where('email', 'seed-admin@ladyneli-web.test')->count())->toBe(1)
        ->and(Hash::check('initial-secret-123', (string) $admin?->password))->toBeTrue();
});

test('app:make-admin creates a verified filament admin non-interactively', function (): void {
    pendingArtisan('app:make-admin', [
        '--name' => 'Panel Admin',
        '--email' => 'Admin@Bineli.de',
        '--password' => 'strong-pass-123',
    ])
        ->expectsOutputToContain('created')
        ->assertSuccessful();

    $user = User::query()->where('email', 'admin@bineli.de')->first();

    expect($user)->not->toBeNull()
        ->and($user?->name)->toBe('Panel Admin')
        ->and($user?->isAdmin())->toBeTrue()
        ->and($user?->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('strong-pass-123', (string) $user?->password))->toBeTrue();
});

test('app:make-admin creates a verified filament admin interactively', function (): void {
    pendingArtisan('app:make-admin')
        ->expectsQuestion('Name', 'Interactive Admin')
        ->expectsQuestion('Email address', 'interactive@bineli.de')
        ->expectsQuestion('Password (min 8 characters)', 'secret-pass-999')
        ->expectsOutputToContain('created')
        ->assertSuccessful();

    $user = User::query()->where('email', 'interactive@bineli.de')->first();

    expect($user)->not->toBeNull()
        ->and($user?->isAdmin())->toBeTrue()
        ->and($user?->hasVerifiedEmail())->toBeTrue();
});

test('app:make-admin rejects duplicate email without --force and promotes with --force', function (): void {
    $regularUser = User::factory()->unverified()->create([
        'name' => 'Regular User',
        'email' => 'member@bineli.de',
        'password' => 'old-password-123',
    ]);

    pendingArtisan('app:make-admin', [
        '--name' => 'Promoted Admin',
        '--email' => 'member@bineli.de',
        '--password' => 'new-password-123',
    ])
        ->expectsOutputToContain('already exists')
        ->assertFailed();

    $regularUser->refresh();
    expect($regularUser->isAdmin())->toBeFalse();

    pendingArtisan('app:make-admin', [
        '--name' => 'Promoted Admin',
        '--email' => 'member@bineli.de',
        '--password' => 'new-password-123',
        '--force' => true,
    ])
        ->expectsOutputToContain('updated')
        ->assertSuccessful();

    $regularUser->refresh();

    expect($regularUser->name)->toBe('Promoted Admin')
        ->and($regularUser->isAdmin())->toBeTrue()
        ->and($regularUser->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('new-password-123', $regularUser->password))->toBeTrue();
});

test('app:make-admin validates email and password', function (): void {
    pendingArtisan('app:make-admin', [
        '--name' => 'Invalid Admin',
        '--email' => 'not-an-email',
        '--password' => 'short',
    ])->assertFailed();

    expect(User::query()->count())->toBe(0);
});

test('only verified admins can access the filament admin panel', function (): void {
    $admin = User::factory()->admin()->create();
    $unverifiedAdmin = User::factory()->admin()->unverified()->create();
    $regularUser = User::factory()->create();

    actingAs($admin);
    get('/admin')->assertOk();

    actingAs($unverifiedAdmin);
    get('/admin')->assertForbidden();

    actingAs($regularUser);
    get('/admin')->assertForbidden();
});
