<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyCallTrackingWebhook
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $configuredSecret = config('vtiger.calltracking_webhook_secret');
        $secret = is_string($configuredSecret) ? trim($configuredSecret) : '';

        if ($secret === '') {
            return response()->json([
                'message' => 'Call tracking webhook secret is not configured.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        if ($this->hasValidHmacSignature($request, $secret) || $this->hasValidSecretHeader($request, $secret)) {
            return $next($request);
        }

        return response()->json([
            'message' => 'Invalid call tracking webhook signature or secret.',
        ], Response::HTTP_UNAUTHORIZED);
    }

    private function hasValidHmacSignature(Request $request, string $secret): bool
    {
        $rawHeader = $request->header('X-Webhook-Signature')
            ?? $request->header('X-Calltracking-Signature');

        if (! is_string($rawHeader) || trim($rawHeader) === '') {
            return false;
        }

        $provided = trim($rawHeader);

        if (str_starts_with(strtolower($provided), 'sha256=')) {
            $provided = substr($provided, 7);
        }

        if ($provided === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals(strtolower($expected), strtolower($provided));
    }

    private function hasValidSecretHeader(Request $request, string $secret): bool
    {
        $provided = $request->header('X-Webhook-Secret')
            ?? $request->header('X-Calltracking-Secret');

        if (! is_string($provided) || $provided === '') {
            return false;
        }

        return hash_equals($secret, $provided);
    }
}
