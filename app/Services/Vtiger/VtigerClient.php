<?php

declare(strict_types=1);

namespace App\Services\Vtiger;

use App\Services\Vtiger\Exceptions\VtigerApiException;
use App\Services\Vtiger\Exceptions\VtigerAuthException;
use App\Services\Vtiger\Exceptions\VtigerConnectionException;
use App\Support\CacheKeys;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use JsonException;

final class VtigerClient
{
    public function isEnabled(): bool
    {
        return (bool) config('vtiger.enabled', false);
    }

    public function isConfigured(): bool
    {
        return $this->apiUrl() !== ''
            && $this->apiUser() !== ''
            && $this->apiAccessKey() !== '';
    }

    public function defaultAssignedUserId(): string
    {
        $configured = config('vtiger.default_assigned_user_id');

        return is_string($configured) && trim($configured) !== ''
            ? trim($configured)
            : '19x1';
    }

    public function clearSessionCache(): void
    {
        $apiUrl = $this->apiUrl();
        $username = $this->apiUser();

        if ($apiUrl === '' || $username === '') {
            return;
        }

        Cache::forget(CacheKeys::vtigerSession($apiUrl, $username));
    }

    /**
     * @return array<string, mixed>
     */
    public function describe(string $elementType): array
    {
        $result = $this->executeAuthenticated(
            fn (string $sessionName): mixed => $this->requestGet([
                'operation' => 'describe',
                'sessionName' => $sessionName,
                'elementType' => trim($elementType),
            ]),
        );

        return $this->expectAssociativeArray($result, 'describe');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function query(string $vtql): array
    {
        $normalizedQuery = trim($vtql);

        if (! str_ends_with($normalizedQuery, ';')) {
            $normalizedQuery .= ';';
        }

        $result = $this->executeAuthenticated(
            fn (string $sessionName): mixed => $this->requestGet([
                'operation' => 'query',
                'sessionName' => $sessionName,
                'query' => $normalizedQuery,
            ]),
        );

        if (! is_array($result)) {
            throw new VtigerConnectionException('Vtiger query returned a non-array result payload.');
        }

        $rows = [];

        foreach ($result as $row) {
            if (is_array($row)) {
                $rows[] = $this->normalizeStringKeyedArray($row);
            }
        }

        return $rows;
    }

    /**
     * Execute a VTQL SELECT query across paginated batches of up to 100 rows.
     *
     * @return list<array<string, mixed>>
     */
    public function queryAll(string $vtqlWithoutLimit, int $pageSize = 100, int $maxPages = 50): array
    {
        $baseQuery = rtrim(trim($vtqlWithoutLimit), ';');
        $effectivePageSize = max(1, min(100, $pageSize));
        $effectiveMaxPages = max(1, $maxPages);

        $allRows = [];

        for ($page = 0; $page < $effectiveMaxPages; $page++) {
            $offset = $page * $effectivePageSize;
            $batch = $this->query(sprintf('%s LIMIT %d, %d;', $baseQuery, $offset, $effectivePageSize));

            foreach ($batch as $row) {
                $allRows[] = $row;
            }

            if (count($batch) < $effectivePageSize) {
                break;
            }
        }

        return $allRows;
    }

    /**
     * @param  array<string, mixed>  $element
     * @return array<string, mixed>
     */
    public function create(string $elementType, array $element): array
    {
        $encoded = $this->encodeElement($element);

        $result = $this->executeAuthenticated(
            fn (string $sessionName): mixed => $this->requestPost([
                'operation' => 'create',
                'sessionName' => $sessionName,
                'elementType' => trim($elementType),
                'element' => $encoded,
            ]),
        );

        return $this->expectAssociativeArray($result, 'create');
    }

    /**
     * @param  array<string, mixed>  $element
     * @return array<string, mixed>
     */
    public function revise(array $element): array
    {
        if (! isset($element['id']) || ! is_string($element['id']) || trim($element['id']) === '') {
            throw new VtigerApiException('Vtiger revise operation requires a non-empty record id.');
        }

        $encoded = $this->encodeElement($element);

        $result = $this->executeAuthenticated(
            fn (string $sessionName): mixed => $this->requestPost([
                'operation' => 'revise',
                'sessionName' => $sessionName,
                'element' => $encoded,
            ]),
        );

        return $this->expectAssociativeArray($result, 'revise');
    }

    /**
     * @return array<string, mixed>
     */
    public function retrieve(string $id): array
    {
        $result = $this->executeAuthenticated(
            fn (string $sessionName): mixed => $this->requestGet([
                'operation' => 'retrieve',
                'sessionName' => $sessionName,
                'id' => trim($id),
            ]),
        );

        return $this->expectAssociativeArray($result, 'retrieve');
    }

    public static function escapeVtqlString(string $value): string
    {
        $clean = str_replace("\0", '', $value);

        return str_replace(['\\', "'"], ['\\\\', "\\'"], $clean);
    }

    public static function quoteVtql(string $value): string
    {
        return "'".self::escapeVtqlString($value)."'";
    }

    /**
     * @template TResult
     *
     * @param  callable(string): TResult  $operation
     * @return TResult
     */
    private function executeAuthenticated(callable $operation): mixed
    {
        $session = $this->authenticate(forceFresh: false);

        try {
            return $operation($session['sessionName']);
        } catch (VtigerApiException $exception) {
            if (! $exception->isInvalidSession()) {
                throw $exception;
            }
        }

        $this->clearSessionCache();
        $freshSession = $this->authenticate(forceFresh: true);

        try {
            return $operation($freshSession['sessionName']);
        } catch (VtigerApiException $exception) {
            if ($exception->isInvalidSession()) {
                $this->clearSessionCache();

                throw new VtigerAuthException(
                    'Vtiger rejected the refreshed session (INVALID_SESSIONID).',
                    0,
                    $exception,
                );
            }

            throw $exception;
        }
    }

    /**
     * @return array{sessionName: string, userId: string}
     */
    private function authenticate(bool $forceFresh): array
    {
        $apiUrl = $this->apiUrl();
        $username = $this->apiUser();
        $accessKey = $this->apiAccessKey();

        if ($apiUrl === '' || $username === '' || $accessKey === '') {
            throw new VtigerAuthException(
                'Vtiger API credentials are incomplete (check VTIGER_API_URL, VTIGER_API_USER, VTIGER_API_ACCESS_KEY).',
            );
        }

        $cacheKey = CacheKeys::vtigerSession($apiUrl, $username);

        if (! $forceFresh) {
            $cached = Cache::get($cacheKey);

            if (
                is_array($cached)
                && is_string($cached['sessionName'] ?? null)
                && $cached['sessionName'] !== ''
                && is_string($cached['userId'] ?? null)
            ) {
                return [
                    'sessionName' => $cached['sessionName'],
                    'userId' => $cached['userId'],
                ];
            }
        }

        try {
            $challengeResult = $this->requestGet([
                'operation' => 'getchallenge',
                'username' => $username,
            ]);
        } catch (VtigerApiException $exception) {
            throw new VtigerAuthException(
                'Vtiger getchallenge failed: '.$exception->getMessage(),
                0,
                $exception,
            );
        }

        $challenge = $this->expectAssociativeArray($challengeResult, 'getchallenge');
        $token = $challenge['token'] ?? null;

        if (! is_string($token) || $token === '') {
            throw new VtigerAuthException('Vtiger getchallenge response is missing a valid token.');
        }

        $hash = hash('md5', $token.$accessKey);

        try {
            $loginResult = $this->requestPost([
                'operation' => 'login',
                'username' => $username,
                'accessKey' => $hash,
            ]);
        } catch (VtigerApiException $exception) {
            throw new VtigerAuthException(
                'Vtiger login failed: '.$exception->getMessage(),
                0,
                $exception,
            );
        }

        $login = $this->expectAssociativeArray($loginResult, 'login');
        $sessionName = $login['sessionName'] ?? null;
        $userId = $login['userId'] ?? null;

        if (! is_string($sessionName) || $sessionName === '') {
            throw new VtigerAuthException('Vtiger login response is missing sessionName.');
        }

        $session = [
            'sessionName' => $sessionName,
            'userId' => is_string($userId) ? $userId : $this->defaultAssignedUserId(),
        ];

        Cache::put($cacheKey, $session, $this->sessionTtlSeconds());

        return $session;
    }

    /**
     * @param  array<string, string>  $query
     */
    private function requestGet(array $query): mixed
    {
        $apiUrl = $this->apiUrl();

        try {
            $response = $this->httpClient()->get($apiUrl, $query);
        } catch (ConnectionException $exception) {
            throw new VtigerConnectionException(
                sprintf('Unable to connect to Vtiger API (%s): %s', $apiUrl, $exception->getMessage()),
                0,
                $exception,
            );
        }

        return $this->parseResponse($response);
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function requestPost(array $payload): mixed
    {
        $apiUrl = $this->apiUrl();

        try {
            $response = $this->httpClient()->asForm()->post($apiUrl, $payload);
        } catch (ConnectionException $exception) {
            throw new VtigerConnectionException(
                sprintf('Unable to connect to Vtiger API (%s): %s', $apiUrl, $exception->getMessage()),
                0,
                $exception,
            );
        }

        return $this->parseResponse($response);
    }

    private function httpClient(): PendingRequest
    {
        $timeout = $this->timeoutSeconds();
        $connectTimeout = min($this->connectTimeoutSeconds(), $timeout);

        return Http::acceptJson()
            ->connectTimeout($connectTimeout)
            ->timeout($timeout);
    }

    private function parseResponse(Response $response): mixed
    {
        if ($response->failed()) {
            throw new VtigerConnectionException(
                sprintf('Vtiger API responded with HTTP %d.', $response->status()),
                $response->status(),
            );
        }

        $payload = $response->json();

        if (! is_array($payload) || ! array_key_exists('success', $payload)) {
            throw new VtigerConnectionException('Vtiger API returned an invalid JSON envelope.');
        }

        if ($payload['success'] !== true) {
            $error = is_array($payload['error'] ?? null) ? $payload['error'] : [];
            $code = is_string($error['code'] ?? null) ? $error['code'] : null;
            $message = is_string($error['message'] ?? null) ? $error['message'] : 'Unknown Vtiger API error.';

            throw new VtigerApiException(
                $code !== null ? sprintf('Vtiger API error [%s]: %s', $code, $message) : $message,
                $code,
                $message,
            );
        }

        return $payload['result'] ?? null;
    }

    /**
     * @param  array<string, mixed>  $element
     */
    private function encodeElement(array $element): string
    {
        try {
            return json_encode($element, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $exception) {
            throw new VtigerApiException('Failed to encode Vtiger element payload to JSON.', null, null, 0, $exception);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function expectAssociativeArray(mixed $value, string $operation): array
    {
        if (! is_array($value)) {
            throw new VtigerConnectionException(
                sprintf('Vtiger %s returned an unexpected non-array result.', $operation),
            );
        }

        return $this->normalizeStringKeyedArray($value);
    }

    /**
     * @param  array<mixed, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeStringKeyedArray(array $data): array
    {
        $normalized = [];

        foreach ($data as $key => $value) {
            $normalized[(string) $key] = $value;
        }

        return $normalized;
    }

    private function apiUrl(): string
    {
        $value = config('vtiger.api_url');

        return is_string($value) ? trim($value) : '';
    }

    private function apiUser(): string
    {
        $value = config('vtiger.api_user');

        return is_string($value) ? trim($value) : '';
    }

    private function apiAccessKey(): string
    {
        $value = config('vtiger.api_access_key');

        return is_string($value) ? trim($value) : '';
    }

    private function timeoutSeconds(): int
    {
        $value = config('vtiger.timeout_seconds');

        return is_numeric($value) ? max(1, (int) $value) : 10;
    }

    private function connectTimeoutSeconds(): int
    {
        $value = config('vtiger.connect_timeout_seconds');

        return is_numeric($value) ? max(1, (int) $value) : 5;
    }

    private function sessionTtlSeconds(): int
    {
        $value = config('vtiger.session_ttl_seconds');

        return is_numeric($value) ? max(60, (int) $value) : 600;
    }
}
