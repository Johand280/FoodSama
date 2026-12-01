<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\PaymentStatus;
use App\Services\PaymentGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * Display the business's PSE & gateway payments and webhook verification log.
     */
    public function index(Request $request): View
    {
        $business = $request->user()->business;
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $payments = Payment::query()
            ->with('order')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('pse_bank_name', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($orderQuery) use ($search): void {
                            $orderQuery->where('order_number', 'like', "%{$search}%")
                                ->orWhere('customer_name', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $webhookEvents = PaymentWebhookEvent::query()
            ->with('payment')
            ->latest('received_at')
            ->limit(15)
            ->get();

        $approvedTotal = Payment::query()
            ->where('status', PaymentStatus::Approved)
            ->sum('amount');

        $pendingCount = Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->count();

        $verifiedWebhooksCount = PaymentWebhookEvent::query()
            ->where('signature_valid', true)
            ->where('status', 'processed')
            ->count();

        return view('payments.index', [
            'business' => $business,
            'payments' => $payments,
            'webhookEvents' => $webhookEvents,
            'approvedTotal' => $approvedTotal,
            'pendingCount' => $pendingCount,
            'verifiedWebhooksCount' => $verifiedWebhooksCount,
            'status' => $status,
            'search' => $search,
            'statuses' => PaymentStatus::options(),
            'webhookUrl' => route('webhooks.payments', [
                'gateway' => $business->payment_gateway->value === 'disabled'
                    ? 'wompi'
                    : $business->payment_gateway->value,
            ]),
        ]);
    }

    /**
     * Manually query the payment gateway to verify a payment's status.
     */
    public function verify(
        Request $request,
        Payment $payment,
        PaymentGatewayService $gatewayService,
    ): RedirectResponse {
        $updated = $gatewayService->verifyPaymentWithGateway($payment, $request->user());

        if ($updated->status === PaymentStatus::Approved) {
            return back()->with('status', "Pago {$updated->reference} verificado y aprobado.");
        }

        return back()->with('status', "Estado consultado en pasarela: {$updated->status->label()}.");
    }
}
