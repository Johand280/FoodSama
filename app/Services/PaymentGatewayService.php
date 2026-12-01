<?php

namespace App\Services;

use App\Actions\ConfirmOrderPayment;
use App\Models\Business;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\OrderStatus;
use App\PaymentGatewayProvider;
use App\PaymentMethod;
use App\PaymentStatus;
use App\Support\Money;
use App\Support\PseBanks;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentGatewayService
{
    public function __construct(private ConfirmOrderPayment $confirmOrderPayment) {}

    /**
     * Initiate a PSE payment attempt for an order.
     *
     * @param  array{
     *     bank_code: string,
     *     person_type: string,
     *     document_type: string,
     *     document_number: string,
     *     payer_email: string
     * }  $pseData
     */
    public function initiatePsePayment(Order $order, array $pseData, string $returnUrl): Payment
    {
        $business = $order->business;

        if (! $business->supportsPsePayments()) {
            throw ValidationException::withMessages([
                'payment' => 'Este negocio no tiene habilitados los pagos por PSE en este momento.',
            ]);
        }

        if ($order->status === OrderStatus::Cancelled) {
            throw ValidationException::withMessages([
                'payment' => 'No es posible pagar un pedido cancelado.',
            ]);
        }

        if ($order->paid_at !== null) {
            throw ValidationException::withMessages([
                'payment' => 'Este pedido ya tiene el pago confirmado.',
            ]);
        }

        $bankName = PseBanks::nameFor($pseData['bank_code']) ?? 'Banco PSE';
        $gateway = $business->payment_gateway;
        $reference = sprintf(
            'FS-%d-%s-%s',
            $business->id,
            $order->order_number,
            strtoupper(Str::random(6)),
        );

        $checkoutUrl = $gateway === PaymentGatewayProvider::Wompi
            ? $this->buildWompiCheckoutUrl($business, $order, $reference, $returnUrl)
            : route('public.payments.pse.simulator', [
                'business' => $business->slug,
                'reference' => $reference,
            ]);

        $payment = Payment::create([
            'business_id' => $business->id,
            'order_id' => $order->id,
            'reference' => $reference,
            'gateway' => $gateway,
            'method' => PaymentMethod::Pse,
            'amount' => $order->total,
            'currency' => $business->currency,
            'status' => PaymentStatus::Pending,
            'pse_bank_code' => $pseData['bank_code'],
            'pse_bank_name' => $bankName,
            'pse_person_type' => $pseData['person_type'],
            'pse_document_type' => $pseData['document_type'],
            'pse_document_number' => $pseData['document_number'],
            'payer_email' => $pseData['payer_email'],
            'checkout_url' => $checkoutUrl,
        ]);

        OrderEvent::create([
            'business_id' => $business->id,
            'order_id' => $order->id,
            'user_id' => null,
            'event_type' => 'payment_initiated',
            'from_value' => 'unpaid',
            'to_value' => 'pending',
            'note' => sprintf('Pago PSE iniciado (%s · %s · Ref: %s)', $gateway->label(), $bankName, $reference),
            'occurred_at' => now(),
        ]);

        return $payment;
    }

    /**
     * Build a signed webhook payload for the local sandbox PSE simulator.
     *
     * @return array{payload: array<string, mixed>, body: string, signature: string}
     */
    public function buildSandboxWebhookPayload(
        Payment $payment,
        string $gatewayStatus,
        ?string $externalTransactionId = null,
    ): array {
        $business = $payment->business()->withoutGlobalScopes()->firstOrFail();
        $transactionId = $externalTransactionId ?: 'SBX-'.strtoupper(Str::random(10));

        $payload = [
            'event' => 'transaction.updated',
            'event_id' => (string) Str::uuid(),
            'timestamp' => now()->timestamp,
            'data' => [
                'transaction' => [
                    'id' => $transactionId,
                    'reference' => $payment->reference,
                    'status' => strtoupper($gatewayStatus),
                    'payment_method_type' => 'PSE',
                    'amount_in_cents' => Money::toMinorUnits($payment->amount),
                    'currency' => $payment->currency,
                    'bank_name' => $payment->pse_bank_name,
                ],
            ],
        ];

        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $body, $business->resolvedEventsSecret());

        return [
            'payload' => $payload,
            'body' => $body,
            'signature' => $signature,
        ];
    }

    /**
     * Process and verify an incoming payment gateway webhook event.
     *
     * @param  array<string, mixed>  $payload
     */
    public function processWebhook(
        string $gateway,
        array $payload,
        ?string $headerSignature,
        string $rawBody,
    ): PaymentWebhookEvent {
        $normalizedGateway = strtolower($gateway);
        $transaction = $this->extractTransactionData($payload);
        $reference = $transaction['reference'];
        $externalId = $transaction['id'];
        $eventType = (string) ($payload['event'] ?? 'transaction.updated');
        $eventId = isset($payload['event_id']) ? (string) $payload['event_id'] : null;

        $payment = Payment::query()
            ->withoutGlobalScopes()
            ->when($reference !== null, fn ($q) => $q->where('reference', $reference))
            ->when($reference === null && $externalId !== null, fn ($q) => $q->where('external_transaction_id', $externalId))
            ->first();

        if ($payment === null) {
            return PaymentWebhookEvent::create([
                'gateway' => $normalizedGateway,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'reference' => $reference,
                'signature_valid' => false,
                'status' => 'rejected',
                'payload' => $payload,
                'error_message' => 'Referencia de pago no encontrada.',
                'received_at' => now(),
            ]);
        }

        $business = Business::query()->findOrFail($payment->business_id);
        $signatureValid = $this->verifyWebhookSignature($business, $normalizedGateway, $payload, $headerSignature, $rawBody);

        if (! $signatureValid) {
            return PaymentWebhookEvent::create([
                'business_id' => $business->id,
                'payment_id' => $payment->id,
                'gateway' => $normalizedGateway,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'reference' => $payment->reference,
                'signature_valid' => false,
                'status' => 'rejected',
                'payload' => $payload,
                'error_message' => 'Firma de webhook inválida.',
                'received_at' => now(),
            ]);
        }

        $amountInCents = $transaction['amount_in_cents'];
        if ($amountInCents !== null && $amountInCents !== Money::toMinorUnits($payment->amount)) {
            return PaymentWebhookEvent::create([
                'business_id' => $business->id,
                'payment_id' => $payment->id,
                'gateway' => $normalizedGateway,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'reference' => $payment->reference,
                'signature_valid' => true,
                'status' => 'rejected',
                'payload' => $payload,
                'error_message' => 'El monto reportado por la pasarela no coincide con el pedido.',
                'received_at' => now(),
            ]);
        }

        $mappedStatus = $this->mapGatewayStatus($transaction['status']);

        $webhookEvent = DB::transaction(function () use ($payment, $business, $normalizedGateway, $eventId, $eventType, $payload, $transaction, $mappedStatus): PaymentWebhookEvent {
            $lockedPayment = Payment::query()->withoutGlobalScopes()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::Approved) {
                return PaymentWebhookEvent::create([
                    'business_id' => $business->id,
                    'payment_id' => $lockedPayment->id,
                    'gateway' => $normalizedGateway,
                    'event_id' => $eventId,
                    'event_type' => $eventType,
                    'reference' => $lockedPayment->reference,
                    'signature_valid' => true,
                    'status' => 'ignored',
                    'payload' => $payload,
                    'error_message' => 'El pago ya había sido verificado anteriormente.',
                    'received_at' => now(),
                ]);
            }

            $lockedPayment->status = $mappedStatus;
            $lockedPayment->external_transaction_id = $transaction['id'] ?? $lockedPayment->external_transaction_id;
            $lockedPayment->gateway_payload = $payload;
            $lockedPayment->verified_at = now();

            if ($mappedStatus === PaymentStatus::Approved) {
                $lockedPayment->paid_at = now();
            }

            $lockedPayment->save();

            $order = Order::query()->withoutGlobalScopes()->whereKey($lockedPayment->order_id)->firstOrFail();

            if ($mappedStatus === PaymentStatus::Approved) {
                $this->confirmOrderPayment->confirmFromPayment($order, $lockedPayment);
            } elseif (in_array($mappedStatus, [PaymentStatus::Declined, PaymentStatus::Voided, PaymentStatus::Error], true)) {
                OrderEvent::create([
                    'business_id' => $business->id,
                    'order_id' => $order->id,
                    'user_id' => null,
                    'event_type' => 'payment_failed',
                    'from_value' => 'pending',
                    'to_value' => $mappedStatus->value,
                    'note' => sprintf('Pago PSE %s por pasarela · Ref: %s', strtolower($mappedStatus->label()), $lockedPayment->reference),
                    'occurred_at' => now(),
                ]);
            }

            return PaymentWebhookEvent::create([
                'business_id' => $business->id,
                'payment_id' => $lockedPayment->id,
                'gateway' => $normalizedGateway,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'reference' => $lockedPayment->reference,
                'signature_valid' => true,
                'status' => 'processed',
                'payload' => $payload,
                'received_at' => now(),
            ]);
        });

        return $webhookEvent;
    }

    /**
     * Query the gateway directly to verify the current status of a pending payment.
     */
    public function verifyPaymentWithGateway(Payment $payment, ?User $actor = null): Payment
    {
        $business = Business::query()->findOrFail($payment->business_id);

        if ($actor !== null && $actor->business_id !== $business->id) {
            abort(404);
        }

        if ($payment->gateway === PaymentGatewayProvider::Wompi) {
            $baseUrl = rtrim((string) config('services.wompi.base_url', 'https://sandbox.wompi.co/v1'), '/');
            $publicKey = $business->payment_public_key ?: (string) config('services.wompi.public_key', '');

            $request = Http::timeout(8)->acceptJson();
            if ($publicKey !== '') {
                $request = $request->withToken($publicKey);
            }

            $response = $request->get("{$baseUrl}/transactions", [
                'reference' => $payment->reference,
            ]);

            if ($response->successful()) {
                $transactions = $response->json('data', []);
                $latest = is_array($transactions) && $transactions !== [] ? $transactions[0] : null;

                if (is_array($latest)) {
                    $status = $this->mapGatewayStatus((string) ($latest['status'] ?? 'PENDING'));
                    $payment->external_transaction_id = isset($latest['id']) ? (string) $latest['id'] : $payment->external_transaction_id;
                    $payment->gateway_payload = $latest;
                    $payment->verified_at = now();
                    $payment->status = $status;

                    if ($status === PaymentStatus::Approved && $payment->paid_at === null) {
                        $payment->paid_at = now();
                    }

                    $payment->save();

                    if ($status === PaymentStatus::Approved) {
                        $order = Order::query()->withoutGlobalScopes()->whereKey($payment->order_id)->firstOrFail();
                        $this->confirmOrderPayment->confirmFromPayment($order, $payment, $actor);
                    }
                }
            }
        }

        return $payment->fresh(['order', 'webhookEvents']);
    }

    /**
     * Verify incoming webhook cryptographic signature.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhookSignature(
        Business $business,
        string $gateway,
        array $payload,
        ?string $headerSignature,
        string $rawBody,
    ): bool {
        $secret = $business->resolvedEventsSecret();

        if ($secret === '') {
            return false;
        }

        if ($gateway === PaymentGatewayProvider::Wompi->value) {
            return $this->verifyWompiChecksum($payload, $headerSignature, $secret);
        }

        if ($gateway === PaymentGatewayProvider::Sandbox->value) {
            if ($headerSignature === null || $headerSignature === '') {
                return false;
            }

            $expected = hash_hmac('sha256', $rawBody, $secret);

            return hash_equals(strtolower($expected), strtolower(trim($headerSignature)));
        }

        return false;
    }

    /**
     * Verify Wompi's SHA-256 event checksum.
     *
     * @param  array<string, mixed>  $payload
     */
    private function verifyWompiChecksum(array $payload, ?string $headerChecksum, string $eventsSecret): bool
    {
        $properties = Arr::get($payload, 'signature.properties');
        $providedChecksum = Arr::get($payload, 'signature.checksum') ?: $headerChecksum;
        $timestamp = Arr::get($payload, 'timestamp');
        $data = Arr::get($payload, 'data');

        if (! is_array($properties) || $properties === [] || ! is_string($providedChecksum) || $providedChecksum === '' || $timestamp === null || ! is_array($data)) {
            return false;
        }

        $concatenated = '';

        foreach ($properties as $propertyPath) {
            if (! is_string($propertyPath)) {
                return false;
            }

            $value = Arr::get($data, $propertyPath);
            if ($value === null || is_array($value) || is_object($value)) {
                return false;
            }

            $concatenated .= (string) $value;
        }

        $concatenated .= (string) $timestamp.$eventsSecret;
        $expectedChecksum = hash('sha256', $concatenated);

        return hash_equals(strtolower($expectedChecksum), strtolower(trim($providedChecksum)));
    }

    /**
     * Build Wompi's signed checkout URL with integrity hash.
     */
    private function buildWompiCheckoutUrl(Business $business, Order $order, string $reference, string $returnUrl): string
    {
        $checkoutBase = rtrim((string) config('services.wompi.checkout_url', 'https://checkout.wompi.co/p/'), '/').'/';
        $publicKey = $business->payment_public_key ?: (string) config('services.wompi.public_key', '');
        $integritySecret = $business->payment_integrity_secret ?: (string) config('services.wompi.integrity_secret', '');
        $amountInCents = Money::toMinorUnits($order->total);

        $params = [
            'public-key' => $publicKey,
            'currency' => $business->currency,
            'amount-in-cents' => (string) $amountInCents,
            'reference' => $reference,
            'redirect-url' => $returnUrl,
        ];

        if ($integritySecret !== '') {
            $params['signature:integrity'] = hash('sha256', $reference.$amountInCents.$business->currency.$integritySecret);
        }

        return $checkoutBase.'?'.http_build_query($params);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{id: ?string, reference: ?string, status: string, amount_in_cents: ?int}
     */
    private function extractTransactionData(array $payload): array
    {
        $transaction = Arr::get($payload, 'data.transaction');

        if (! is_array($transaction)) {
            $transaction = $payload;
        }

        $amount = Arr::get($transaction, 'amount_in_cents');

        return [
            'id' => isset($transaction['id']) ? (string) $transaction['id'] : null,
            'reference' => isset($transaction['reference']) ? (string) $transaction['reference'] : null,
            'status' => strtoupper((string) ($transaction['status'] ?? 'PENDING')),
            'amount_in_cents' => is_numeric($amount) ? (int) $amount : null,
        ];
    }

    private function mapGatewayStatus(string $gatewayStatus): PaymentStatus
    {
        return match (strtoupper($gatewayStatus)) {
            'APPROVED' => PaymentStatus::Approved,
            'DECLINED' => PaymentStatus::Declined,
            'VOIDED' => PaymentStatus::Voided,
            'ERROR' => PaymentStatus::Error,
            default => PaymentStatus::Pending,
        };
    }
}
