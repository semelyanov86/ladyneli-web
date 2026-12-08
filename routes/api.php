<?php

declare(strict_types=1);

use App\Http\Controllers\Api\CallTrackingWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/calltracking', CallTrackingWebhookController::class)
    ->middleware('verify.calltracking.webhook')
    ->name('api.webhooks.calltracking');
