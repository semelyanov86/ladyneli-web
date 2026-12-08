<?php

declare(strict_types=1);

use Illuminate\Http\Request;

use function Pest\Laravel\withServerVariables;

test('it trusts forwarded https headers from loopback reverse proxy', function (): void {
    $response = withServerVariables([
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_X_FORWARDED_FOR' => '203.0.113.10',
        'HTTP_X_FORWARDED_PROTO' => 'https',
        'HTTP_X_FORWARDED_HOST' => 'ladyneli-web.bineli.de',
        'HTTP_X_FORWARDED_PORT' => '443',
    ])->get('/up');

    $response->assertSuccessful();

    $request = resolve(Request::class);

    expect($request->isSecure())->toBeTrue()
        ->and($request->ip())->toBe('203.0.113.10')
        ->and($request->getSchemeAndHttpHost())->toBe('https://ladyneli-web.bineli.de');
});

test('it ignores forwarded headers from untrusted remote addresses', function (): void {
    $response = withServerVariables([
        'REMOTE_ADDR' => '198.51.100.25',
        'HTTP_X_FORWARDED_FOR' => '203.0.113.10',
        'HTTP_X_FORWARDED_PROTO' => 'https',
        'HTTP_X_FORWARDED_HOST' => 'evil.example.com',
    ])->get('/up');

    $response->assertSuccessful();

    $request = resolve(Request::class);

    expect($request->ip())->toBe('198.51.100.25')
        ->and($request->getHost())->not->toBe('evil.example.com');
});
