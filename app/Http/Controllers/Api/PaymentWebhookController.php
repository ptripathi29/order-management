<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;

use App\Http\Requests\PaymentWebhookRequest;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentWebhookController extends Controller
{
    public function __invoke(
        PaymentWebhookRequest $request,
        PaymentService $paymentService
    ): JsonResponse {

        $secret = (string) config('services.payment_webhook.secret');
        $signature = (string) $request->header('X-Signature', '');

        if ($secret === '' || $signature === '') {
            return response()->json([
                'message' => 'Invalid webhook signature.',
            ], 401);
        }

        // Verify the signature against the exact raw request body.
        $expectedSignature = hash_hmac(
            'sha256',
            $request->getContent(),
            $secret
        );

        if (!hash_equals($expectedSignature, strtolower($signature))) {
            return response()->json([
                'message' => 'Invalid webhook signature.',
            ], 401);
        }

        $result = $paymentService->process($request->validated());

        return response()->json([
            'message' => $result['duplicate']
                ? 'Payment notification already processed.'
                : 'Payment processed successfully.',
            'data' => [
                'order_id' => $result['order']->id,
                'status' => $result['order']->status->value,
            ],
        ]);
    }
}

