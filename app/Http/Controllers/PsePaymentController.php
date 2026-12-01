<?php

namespace App\Http\Controllers;

use App\Http\Requests\InitiatePsePaymentRequest;
use App\Models\Business;
use App\Models\Order;
use App\Models\Payment;
use App\OrderStatus;
use App\PaymentGatewayProvider;
use App\PaymentStatus;
use App\Services\PaymentGatewayService;
use App\Support\PseBanks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PsePaymentController extends Controller
{
    /**
     * Show the public PSE payment page for an order.
     */
    public function create(Business $business, string $token): View|RedirectResponse
    {
        $order = $this->findPublicOrder($business, $token);

        if ($order->paid_at !== null) {
            return redirect()
                ->route('public.orders.show', [$business->slug, $token])
                ->with('status', 'Este pedido ya cuenta con pago confirmado.');
        }

        if ($order->status === OrderStatus::Cancelled || ! $business->supportsPsePayments()) {
            return redirect()
                ->route('public.orders.show', [$business->slug, $token])
                ->with('error', 'El pago por PSE no está disponible para este pedido.');
        }

        return view('public.payments.pse', [
            'business' => $business,
            'order' => $order,
            'banks' => PseBanks::all(),
            'personTypes' => PseBanks::personTypes(),
            'documentTypes' => PseBanks::documentTypes(),
            'latestPayment' => $order->payments()->first(),
        ]);
    }

    /**
     * Initiate a PSE transaction and redirect to the gateway or simulator.
     */
    public function store(
        InitiatePsePaymentRequest $request,
        Business $business,
        string $token,
        PaymentGatewayService $gatewayService,
    ): RedirectResponse {
        $order = $this->findPublicOrder($business, $token);
        $returnUrl = route('public.orders.show', [
            'business' => $business->slug,
            'token' => $order->public_token,
        ]);

        $payment = $gatewayService->initiatePsePayment($order, $request->validated(), $returnUrl);

        return redirect()->away((string) $payment->checkout_url);
    }

    /**
     * Show the local sandbox PSE simulator screen.
     */
    public function simulator(Business $business, string $reference): View|RedirectResponse
    {
        $payment = Payment::query()
            ->withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('reference', $reference)
            ->with('order')
            ->firstOrFail();

        if ($payment->gateway !== PaymentGatewayProvider::Sandbox) {
            abort(404);
        }

        if ($payment->status !== PaymentStatus::Pending) {
            return redirect()->route('public.orders.show', [
                'business' => $business->slug,
                'token' => $payment->order->public_token,
            ]);
        }

        return view('public.payments.pse-simulator', [
            'business' => $business,
            'payment' => $payment,
            'order' => $payment->order,
        ]);
    }

    /**
     * Process the sandbox PSE decision through the signed webhook verifier.
     */
    public function completeSimulator(
        Request $request,
        Business $business,
        string $reference,
        PaymentGatewayService $gatewayService,
    ): RedirectResponse {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['APPROVED', 'DECLINED'])],
        ]);

        $payment = Payment::query()
            ->withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('reference', $reference)
            ->with('order')
            ->firstOrFail();

        if ($payment->gateway !== PaymentGatewayProvider::Sandbox) {
            abort(404);
        }

        if ($payment->status === PaymentStatus::Pending) {
            $signed = $gatewayService->buildSandboxWebhookPayload($payment, $data['decision']);
            $gatewayService->processWebhook(
                PaymentGatewayProvider::Sandbox->value,
                $signed['payload'],
                $signed['signature'],
                $signed['body'],
            );
        }

        $message = $data['decision'] === 'APPROVED'
            ? 'Pago PSE aprobado y verificado por webhook.'
            : 'El pago PSE fue rechazado. Puedes intentarlo nuevamente.';

        return redirect()
            ->route('public.orders.show', [
                'business' => $business->slug,
                'token' => $payment->order->public_token,
            ])
            ->with($data['decision'] === 'APPROVED' ? 'status' : 'error', $message);
    }

    /**
     * Re-check the latest pending PSE payment against the gateway.
     */
    public function verify(
        Business $business,
        string $token,
        PaymentGatewayService $gatewayService,
    ): RedirectResponse {
        $order = $this->findPublicOrder($business, $token);
        $payment = $order->payments()->first();

        if ($payment === null) {
            return back()->with('error', 'No hay intentos de pago registrados para este pedido.');
        }

        $updated = $gatewayService->verifyPaymentWithGateway($payment);

        if ($updated->status === PaymentStatus::Approved) {
            return back()->with('status', 'Pago verificado y confirmado.');
        }

        return back()->with('status', "Estado actual del pago: {$updated->status->label()}.");
    }

    private function findPublicOrder(Business $business, string $token): Order
    {
        return $business->orders()
            ->where('public_token', $token)
            ->with(['items', 'business'])
            ->firstOrFail();
    }
}
