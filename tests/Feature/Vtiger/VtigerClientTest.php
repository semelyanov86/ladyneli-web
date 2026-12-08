<?php

declare(strict_types=1);

use App\Services\Vtiger\Exceptions\VtigerApiException;
use App\Services\Vtiger\Exceptions\VtigerAuthException;
use App\Services\Vtiger\Exceptions\VtigerConnectionException;
use App\Services\Vtiger\VtigerClient;
use App\Support\CacheKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function configureVtigerClient(): void
{
    config()->set('vtiger.enabled', true);
    config()->set('vtiger.api_url', 'https://crm.example.test/webservice.php');
    config()->set('vtiger.api_user', 'api_website');
    config()->set('vtiger.api_access_key', 'secret-access-key');
    config()->set('vtiger.default_assigned_user_id', '19x1');
    config()->set('vtiger.timeout_seconds', 10);
    config()->set('vtiger.session_ttl_seconds', 600);
}

test('authenticates with getchallenge and md5 login, caches session across calls, and survives database cache without serializable classes', function (): void {
    configureVtigerClient();
    config()->set('cache.default', 'database');
    config()->set('cache.serializable_classes', false);
    Cache::setDefaultDriver('database');
    Http::preventStrayRequests();

    $challengeCalls = 0;
    $loginCalls = 0;

    Http::fake([
        'https://crm.example.test/webservice.php*' => function (Request $request) use (&$challengeCalls, &$loginCalls) {
            $op = $request->data()['operation'] ?? null;

            if ($op === 'getchallenge') {
                $challengeCalls++;

                return Http::response([
                    'success' => true,
                    'result' => ['token' => 'tok_abc123'],
                ]);
            }

            if ($op === 'login') {
                $loginCalls++;
                expect($request->isForm())->toBeTrue()
                    ->and($request->data()['username'])->toBe('api_website')
                    ->and($request->data()['accessKey'])->toBe(hash('md5', 'tok_abc123secret-access-key'));

                return Http::response([
                    'success' => true,
                    'result' => [
                        'sessionName' => 'sess_cached_001',
                        'userId' => '19x7',
                    ],
                ]);
            }

            if ($op === 'describe') {
                expect($request->data()['sessionName'])->toBe('sess_cached_001');

                return Http::response([
                    'success' => true,
                    'result' => [
                        'name' => $request->data()['elementType'],
                        'fields' => [['name' => 'lastname']],
                    ],
                ]);
            }

            return Http::response(['success' => false, 'error' => ['code' => 'UNEXPECTED', 'message' => 'Unexpected op']]);
        },
    ]);

    $client = resolve(VtigerClient::class);
    $leads = $client->describe('Leads');
    $products = $client->describe('Products');

    expect($leads['name'])->toBe('Leads')
        ->and($products['name'])->toBe('Products')
        ->and($challengeCalls)->toBe(1)
        ->and($loginCalls)->toBe(1)
        ->and(Cache::has(CacheKeys::vtigerSession('https://crm.example.test/webservice.php', 'api_website')))->toBeTrue();
});

test('automatically performs one re-login when Vtiger returns INVALID_SESSIONID', function (): void {
    configureVtigerClient();
    Http::preventStrayRequests();

    Cache::put(
        CacheKeys::vtigerSession('https://crm.example.test/webservice.php', 'api_website'),
        ['sessionName' => 'expired_session', 'userId' => '19x1'],
        600,
    );

    $retrieveCalls = 0;

    Http::fake([
        'https://crm.example.test/webservice.php*' => function (Request $request) use (&$retrieveCalls) {
            $op = $request->data()['operation'] ?? null;

            if ($op === 'retrieve') {
                $retrieveCalls++;

                if ($request->data()['sessionName'] === 'expired_session') {
                    return Http::response([
                        'success' => false,
                        'error' => [
                            'code' => 'INVALID_SESSIONID',
                            'message' => 'Session Identifier provided is Invalid',
                        ],
                    ]);
                }

                expect($request->data()['sessionName'])->toBe('fresh_session_999');

                return Http::response([
                    'success' => true,
                    'result' => ['id' => '10x42', 'lastname' => 'Keller'],
                ]);
            }

            if ($op === 'getchallenge') {
                return Http::response([
                    'success' => true,
                    'result' => ['token' => 'fresh_token'],
                ]);
            }

            if ($op === 'login') {
                return Http::response([
                    'success' => true,
                    'result' => ['sessionName' => 'fresh_session_999', 'userId' => '19x1'],
                ]);
            }

            return Http::response(['success' => false]);
        },
    ]);

    $record = resolve(VtigerClient::class)->retrieve('10x42');

    expect($record['id'])->toBe('10x42')
        ->and($record['lastname'])->toBe('Keller')
        ->and($retrieveCalls)->toBe(2);
});

test('throws VtigerAuthException when INVALID_SESSIONID persists after re-login', function (): void {
    configureVtigerClient();
    Http::preventStrayRequests();

    Http::fake([
        'https://crm.example.test/webservice.php*' => function (Request $request) {
            $op = $request->data()['operation'] ?? null;

            return match ($op) {
                'getchallenge' => Http::response(['success' => true, 'result' => ['token' => 'tok']]),
                'login' => Http::response(['success' => true, 'result' => ['sessionName' => 'bad_sess', 'userId' => '19x1']]),
                default => Http::response([
                    'success' => false,
                    'error' => ['code' => 'INVALID_SESSIONID', 'message' => 'Still invalid'],
                ]),
            };
        },
    ]);

    expect(static fn () => resolve(VtigerClient::class)->describe('Leads'))
        ->toThrow(VtigerAuthException::class);
});

test('supports paginated queryAll across 100-row batches, create, and revise operations', function (): void {
    configureVtigerClient();
    Http::preventStrayRequests();

    $page1 = array_map(
        static fn (int $i): array => ['id' => "14x{$i}", 'ln_web_code' => "PKG-{$i}"],
        range(1, 100),
    );
    $page2 = [
        ['id' => '14x101', 'ln_web_code' => 'PKG-101'],
        ['id' => '14x102', 'ln_web_code' => 'PKG-102'],
    ];

    Http::fake([
        'https://crm.example.test/webservice.php*' => function (Request $request) use ($page1, $page2) {
            $op = $request->data()['operation'] ?? null;

            if ($op === 'getchallenge') {
                return Http::response(['success' => true, 'result' => ['token' => 't1']]);
            }

            if ($op === 'login') {
                return Http::response(['success' => true, 'result' => ['sessionName' => 's1', 'userId' => '19x1']]);
            }

            if ($op === 'query') {
                $rawQuery = $request->data()['query'] ?? null;
                $vtql = is_string($rawQuery) ? $rawQuery : '';

                if (str_contains($vtql, 'LIMIT 0, 100;')) {
                    return Http::response(['success' => true, 'result' => $page1]);
                }

                if (str_contains($vtql, 'LIMIT 100, 100;')) {
                    return Http::response(['success' => true, 'result' => $page2]);
                }
            }

            if ($op === 'create') {
                expect($request->isForm())->toBeTrue()
                    ->and($request->data()['elementType'])->toBe('Leads');

                return Http::response(['success' => true, 'result' => ['id' => '10x500']]);
            }

            if ($op === 'revise') {
                expect($request->isForm())->toBeTrue();

                return Http::response(['success' => true, 'result' => ['id' => '10x500', 'ln_call_status' => 'Answered']]);
            }

            return Http::response(['success' => false]);
        },
    ]);

    $client = resolve(VtigerClient::class);
    $all = $client->queryAll("SELECT id, ln_web_code FROM Products WHERE ln_publish_web = '1'");
    $created = $client->create('Leads', ['lastname' => 'Test', 'assigned_user_id' => '19x1']);
    $revised = $client->revise(['id' => '10x500', 'ln_call_status' => 'Answered']);

    expect($all)->toHaveCount(102)
        ->and($created['id'])->toBe('10x500')
        ->and($revised['ln_call_status'])->toBe('Answered');
});

test('throws VtigerConnectionException on failed network connection', function (): void {
    configureVtigerClient();
    Http::preventStrayRequests();

    Http::fake([
        'https://crm.example.test/webservice.php*' => Http::failedConnection(),
    ]);

    expect(static fn () => resolve(VtigerClient::class)->describe('Leads'))
        ->toThrow(VtigerConnectionException::class);
});

test('throws VtigerConnectionException on HTTP 5xx response', function (): void {
    configureVtigerClient();
    Http::preventStrayRequests();

    Http::fake([
        'https://crm.example.test/webservice.php*' => Http::response('Service Unavailable', 503),
    ]);

    expect(static fn () => resolve(VtigerClient::class)->describe('Leads'))
        ->toThrow(VtigerConnectionException::class);
});

test('throws VtigerApiException with error code and message on Vtiger API failure', function (): void {
    configureVtigerClient();
    Http::preventStrayRequests();

    Http::fake([
        'https://crm.example.test/webservice.php*' => fn (Request $request) => match ($request->data()['operation'] ?? null) {
            'getchallenge' => Http::response(['success' => true, 'result' => ['token' => 't1']]),
            'login' => Http::response(['success' => true, 'result' => ['sessionName' => 's1', 'userId' => '19x1']]),
            default => Http::response([
                'success' => false,
                'error' => ['code' => 'ACCESS_DENIED', 'message' => 'Permission to perform the operation is denied'],
            ]),
        },
    ]);

    $caught = null;

    try {
        resolve(VtigerClient::class)->describe('Potentials');
    } catch (VtigerApiException $exception) {
        $caught = $exception;
    }

    expect($caught)->toBeInstanceOf(VtigerApiException::class)
        ->and($caught?->vtigerCode)->toBe('ACCESS_DENIED')
        ->and($caught?->vtigerMessage)->toContain('Permission');
});

test('escapes VTQL string literals safely against quotes, backslashes, and NUL bytes', function (): void {
    $raw = "O'Reilly\\test\0' OR 1=1 --";

    expect(VtigerClient::escapeVtqlString($raw))->toBe("O\\'Reilly\\\\test\\' OR 1=1 --")
        ->and(VtigerClient::quoteVtql($raw))->toBe("'O\\'Reilly\\\\test\\' OR 1=1 --'");
});
