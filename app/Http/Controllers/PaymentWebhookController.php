<?php

namespace App\Http\Controllers;

use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    /**
     * Receive and verify payment gateway webhook notifications.
     */
    public function handle(
        Request $request,
        string $gateway,
        PaymentGatewayService $gatewayService,
    ): JsonResponse {
        $payload = $request->json()->all();

        if ($payload === []) {
            $payload = $request->all();
        }

        $headerSignature = $request->header('X-Event-Checksum')
            ?? $request->header('X-FoodSama-Signature');

        $rawBody = $request->getContent();
        if ($rawBody === '' && $payload !== []) {
            $rawBody = json_encode($payload, JSON_THROW_ON_ERROR);
        }

        $event = $gatewayService->processWebhook($gateway, $payload, $headerSignature, $rawBody);

        if (! $event->signature_valid) {
            return response()->json([
                'ok' => false,
                'status' => $event->status,
                'message' => $event->error_message ?? 'Firma inválida.',
            ], 401);
        }

        if ($event->status === 'rejected') {
            return response()->json([
                'ok' => false,
                'status' => $event->status,
                'message' => $event->error_message ?? 'Evento rechazado.',
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'status' => $event->status,
            'reference' => $event->reference,
        ]);
    }
}
