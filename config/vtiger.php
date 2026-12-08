<?php

declare(strict_types=1);

return [
    'enabled' => filter_var(env('VTIGER_ENABLED', false), FILTER_VALIDATE_BOOL),

    'api_url' => (string) env('VTIGER_API_URL', 'https://ladyneli.test/webservice.php'),

    'crm_public_url' => (string) env('VTIGER_CRM_PUBLIC_URL', 'https://ladyneli.test'),

    'api_user' => (string) env('VTIGER_API_USER', 'api_website'),

    'api_access_key' => (string) env('VTIGER_API_ACCESS_KEY', ''),

    'default_assigned_user_id' => (string) env('VTIGER_DEFAULT_ASSIGNED_USER_ID', '19x1'),

    'timeout_seconds' => max(1, (int) env('VTIGER_TIMEOUT_SECONDS', 10)),

    'connect_timeout_seconds' => max(1, (int) env('VTIGER_CONNECT_TIMEOUT_SECONDS', 5)),

    'session_ttl_seconds' => max(60, (int) env('VTIGER_SESSION_TTL_SECONDS', 600)),

    'catalog_sync_interval_minutes' => max(1, min(59, (int) env('VTIGER_CATALOG_SYNC_INTERVAL_MINUTES', 15))),

    'calltracking_webhook_secret' => (string) env('VTIGER_CALLTRACKING_WEBHOOK_SECRET', ''),
];
