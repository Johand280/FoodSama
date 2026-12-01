@use('Illuminate\Support\Number')
@use('App\PaymentStatus')

<x-app-layout title="Pagos PSE y pasarela">
    <x-page-header title="Pagos PSE y pasarela" subtitle="Supervisa transacciones PSE y la verificación automática mediante webhooks." />

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-neutral-200 bg-white p-5">
            <p class="text-sm font-medium text-neutral-500">Recaudado en línea</p>
            <p class="mt-3 text-2xl font-bold text-emerald-700">{{ Number::currency($approvedTotal, $business->currency, locale: 'es-CO') }}</p>
            <p class="mt-1 text-xs text-neutral-400">Pagos PSE aprobados</p>
        </div>

        <div class="rounded-2xl border border-neutral-200 bg-white p-5">
            <p class="text-sm font-medium text-neutral-500">Pagos pendientes</p>
            <p class="mt-3 text-2xl font-bold text-amber-700">{{ $pendingCount }}</p>
            <p class="mt-1 text-xs text-neutral-400">Esperando confirmación bancaria</p>
        </div>

        <div class="rounded-2xl border border-neutral-200 bg-white p-5">
            <p class="text-sm font-medium text-neutral-500">Webhooks verificados</p>
            <p class="mt-3 text-2xl font-bold text-neutral-950">{{ $verifiedWebhooksCount }}</p>
            <p class="mt-1 text-xs text-neutral-400">Pasarela: {{ $business->payment_gateway->label() }}</p>
        </div>
    </div>

    <div class="mt-6 rounded-2xl border border-blue-200 bg-blue-50/70 p-4 text-sm text-blue-950">
        <p class="font-semibold">URL de Webhook configurada para tu pasarela</p>
        <p class="mt-1 break-all font-mono text-xs text-blue-800">{{ $webhookUrl }}</p>
    </div>

    <form method="GET" action="{{ route('payments.index') }}" class="mt-6 flex flex-wrap items-center gap-3 rounded-2xl border border-neutral-200 bg-white p-4">
        <input name="search" value="{{ $search }}" placeholder="Buscar por referencia, banco, cliente o pedido..." class="min-w-[220px] flex-1 rounded-xl border border-neutral-300 px-3.5 py-2.5 text-sm">
        <select name="status" class="rounded-xl border border-neutral-300 px-3.5 py-2.5 text-sm">
            <option value="">Todos los estados</option>
            @foreach ($statuses as $option)
                <option value="{{ $option['value'] }}" @selected($status === $option['value'])>{{ $option['label'] }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-neutral-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-neutral-800">Filtrar</button>
    </form>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-white">
            <div class="border-b border-neutral-100 px-5 py-4">
                <h2 class="font-semibold text-neutral-950">Transacciones PSE</h2>
            </div>

            @if ($payments->isEmpty())
                <div class="p-8 text-center text-sm text-neutral-500">Todavía no hay transacciones PSE registradas en este negocio.</div>
            @else
                <div class="divide-y divide-neutral-100">
                    @foreach ($payments as $payment)
                        <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('orders.show', $payment->order) }}" class="font-semibold text-brand-700 hover:underline">{{ $payment->order->order_number }}</a>
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $payment->status->badgeClass() }}">{{ $payment->status->label() }}</span>
                                </div>
                                <p class="mt-1 text-sm text-neutral-700">{{ $payment->pse_bank_name ?? $payment->method->label() }} · {{ $payment->order->customer_name }}</p>
                                <p class="mt-0.5 font-mono text-xs text-neutral-400">{{ $payment->reference }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-neutral-950">{{ Number::currency($payment->amount, $payment->currency, locale: 'es-CO') }}</p>
                                <p class="mt-0.5 text-xs text-neutral-500">{{ $payment->created_at->format('d/m/Y H:i') }}</p>
                                @if ($payment->status === PaymentStatus::Pending)
                                    <form method="POST" action="{{ route('payments.verify', $payment) }}" class="mt-1">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold text-brand-700 hover:underline">Verificar ahora</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="border-t border-neutral-100 px-5 py-4">
                    {{ $payments->links() }}
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-white">
            <div class="border-b border-neutral-100 px-5 py-4">
                <h2 class="font-semibold text-neutral-950">Registro de webhooks</h2>
            </div>

            @if ($webhookEvents->isEmpty())
                <div class="p-8 text-center text-sm text-neutral-500">Sin notificaciones webhook recibidas todavía.</div>
            @else
                <div class="divide-y divide-neutral-100">
                    @foreach ($webhookEvents as $event)
                        <div class="px-5 py-3.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold uppercase text-neutral-800">{{ $event->gateway }} · {{ $event->event_type }}</span>
                                <span class="rounded-full px-2 py-0.5 font-semibold {{ $event->signature_valid ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $event->signature_valid ? 'Firma válida' : 'Firma inválida' }}
                                </span>
                            </div>
                            @if ($event->reference)
                                <p class="mt-1 font-mono text-neutral-600">{{ $event->reference }}</p>
                            @endif
                            <p class="mt-1 text-neutral-400">{{ ucfirst($event->status) }} · {{ $event->received_at->format('d/m/Y H:i:s') }}</p>
                            @if ($event->error_message)
                                <p class="mt-1 text-rose-700">{{ $event->error_message }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
