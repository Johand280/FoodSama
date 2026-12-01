<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Payment;
use App\Models\User;
use App\OrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmOrderPayment
{
    public function __construct(private IssueReceipt $issueReceipt) {}

    /**
     * Confirm an order's payment manually by a staff member or owner.
     */
    public function handle(User $user, Order $order): Order
    {
        return $this->confirm($order, $user, null);
    }

    /**
     * Confirm an order's payment automatically from a verified gateway payment.
     */
    public function confirmFromPayment(Order $order, Payment $payment, ?User $actor = null): Order
    {
        $note = sprintf(
            'Pago verificado por %s (%s) · Ref: %s',
            $payment->gateway->label(),
            $payment->method->label(),
            $payment->reference,
        );

        return $this->confirm($order, $actor, $note);
    }

    private function confirm(Order $order, ?User $user, ?string $note): Order
    {
        return DB::transaction(function () use ($user, $order, $note): Order {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($user !== null && $order->business_id !== $user->business_id) {
                abort(404);
            }

            if ($order->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'payment' => 'No se puede confirmar el pago de un pedido cancelado.',
                ]);
            }

            if ($order->paid_at === null) {
                $now = now();
                $order->paid_at = $now;
                $order->paid_by_user_id = $user?->id;

                if ($order->status === OrderStatus::Delivered) {
                    $order->completed_at = $now;
                    $order->sold_at = $now;
                }

                $order->save();

                OrderEvent::create([
                    'business_id' => $order->business_id,
                    'order_id' => $order->id,
                    'user_id' => $user?->id,
                    'event_type' => 'payment',
                    'from_value' => 'unpaid',
                    'to_value' => 'paid',
                    'note' => $note,
                    'occurred_at' => $now,
                ]);
            }

            if ($order->isCompleted()) {
                $this->issueReceipt->handle($user, $order);
            }

            return $order->load(['items', 'receipt', 'payments']);
        });
    }
}
