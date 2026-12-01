@use('Illuminate\Support\Number')
@use('App\OrderStatus')
@use('App\PaymentStatus')

<x-guest-layout :title="'Pedido confirmado · '.$business->name">
    <main class="mx-auto flex min-h-screen max-w-2xl items-center px-5 py-12">
        <section class="w-full rounded-3xl border border-neutral-200 bg-white p-7 text-center shadow-sm sm:p-10">
            <x-flash />

            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-700">✓</span>
            <p class="mt-5 text-sm font-semibold uppercase tracking-widest text-brand-700">{{ $business->name }}</p>
            <h1 class="mt-2 text-2xl font-bold text-neutral-950">Tu pedido quedó registrado</h1>
            <p class="mt-2 text-neutral-600">Código <span class="font-semibold">{{ $order->order_number }}</span>. El negocio debe confirmar y atender el pedido.</p>

            <div class="my-6 rounded-2xl bg-neutral-50 p-5 text-left">
                @foreach ($order->items as $item)
                    <div class="flex justify-between gap-4 py-2 text-sm">
                        <span>{{ $item->quantity }} × {{ $item->name }}</span>
                        <span class="font-medium">{{ Number::currency($item->lineTotal(), $business->currency, locale: 'es-CO') }}</span>
                    </div>
                @endforeach
                <div class="mt-2 flex justify-between border-t border-neutral-200 pt-4 font-bold">
                    <span>Total</span>
                    <span>{{ Number::currency($order->total, $business->currency, locale: 'es-CO') }}</span>
                </div>
            </div>

            <div class="mb-6 rounded-2xl border border-neutral-200 bg-neutral-50/70 p-4 text-left">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-semibold text-neutral-900">Estado del pago</span>
                    @if ($order->paid_at)
                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-600/20">Pago confirmado</span>
                    @elseif ($latestPayment)
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $latestPayment->status->badgeClass() }}">
                            PSE · {{ $latestPayment->status->label() }}
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/20">Pendiente de pago</span>
                    @endif
                </div>

                @if ($latestPayment)
                    <p class="mt-2 text-xs text-neutral-500">
                        Referencia: <span class="font-mono">{{ $latestPayment->reference }}</span>
                        @if ($latestPayment->pse_bank_name)
                            · {{ $latestPayment->pse_bank_name }}
                        @endif
                    </p>
                @endif

                @if (! $order->paid_at && $order->status !== OrderStatus::Cancelled && $business->supportsPsePayments())
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('public.payments.pse', [$business->slug, $order->public_token]) }}" class="flex-1 rounded-xl bg-blue-700 px-4 py-3 text-center text-sm font-semibold text-white transition hover:bg-blue-800">
                            Pagar con PSE
                        </a>
                        @if ($latestPayment && $latestPayment->status === PaymentStatus::Pending)
                            <form method="POST" action="{{ route('public.payments.verify', [$business->slug, $order->public_token]) }}" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full rounded-xl border border-neutral-300 bg-white px-4 py-3 text-sm font-semibold text-neutral-800 hover:bg-neutral-100">
                                    Verificar estado
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

            <p class="mb-4 text-sm text-neutral-500">El pedido ya está guardado. Puedes enviar el resumen al negocio por WhatsApp.</p>
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="block rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700">Enviar resumen por WhatsApp</a>
            <a href="{{ route('public.menu', $business->slug) }}" class="mt-4 inline-block text-sm font-semibold text-brand-700 hover:underline">Volver al menú</a>
        </section>
    </main>
</x-guest-layout>
