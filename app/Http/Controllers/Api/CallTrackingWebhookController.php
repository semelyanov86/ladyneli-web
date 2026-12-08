<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Crm\ReceiveCallTrackingWebhookAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\CallTrackingWebhookRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class CallTrackingWebhookController extends Controller
{
    public function __invoke(
        CallTrackingWebhookRequest $request,
        ReceiveCallTrackingWebhookAction $action,
    ): JsonResponse {
        $data = $request->toWebhookData();
        $submission = $action->handle($data);

        return response()->json([
            'status' => 'accepted',
            'external_lead_id' => $submission->external_lead_id,
            'call_id' => $data->callId,
        ], Response::HTTP_ACCEPTED);
    }
}
