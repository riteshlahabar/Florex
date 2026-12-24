<?php

declare(strict_types=1);

namespace Florex\Payments\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Payments\Actions\ReceiveWebhookAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /webhooks/razorpay
 *
 * No token: the signature over the raw body is the authentication, so the body
 * is handed on exactly as it arrived.
 */
final class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, ReceiveWebhookAction $receive): JsonResponse
    {
        $receive->handle(
            $request->getContent(),
            (string) $request->header('X-Razorpay-Signature'),
            trim((string) $request->header('X-Razorpay-Event-Id')),
        );

        return ApiResponse::ok();
    }
}
