<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Provisioning / first-install bootstrapping
|--------------------------------------------------------------------------
|
| Centralised home for credentials consumed by `Database\Seeders\AdminUserSeeder`
| on first install. Reading from a dedicated config file (rather than calling
| `env()` from the seeder directly) keeps PHPStan happy and survives `config:cache`.
|
*/

return [
    'seed' => [
        'admin' => [
            'name' => env('SEED_ADMIN_NAME', 'Lady Neli Admin'),
            'email' => env('SEED_ADMIN_EMAIL', 'admin@ladyneli-web.test'),
            'password' => env('SEED_ADMIN_PASSWORD', 'password'),
        ],
    ],
];
