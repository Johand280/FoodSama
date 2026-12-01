@use('Illuminate\Support\Number')

<x-guest-layout :title="'Simulador PSE · '.$business->name">
    <main class="mx-auto flex min-h-screen max-w-xl items-center px-5 py-12">
        <section class="w-full rounded-3xl border border-neutral-200 bg-white p-7 shadow-sm sm:p-9">
            <div class="flex items-center justify-between border-b border-neutral-100 pb-4">
                <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800">
                    <x-icon name="bank" class="size-4" />
                    Simulador PSE · Modo pruebas
                </span>
                <span class="font-mono text-xs text-neutral-500">{{ $payment->reference }}</span>
            </div>

            <h1 class="mt-5 text-2xl font-bold text-neutral-950">{{ $payment->pse_bank_name }}</h1>
            <p class="mt-1 text-sm text-neutral-600">Autorización de pago electrónico PSE para <span class="font-semibold">{{ $business->name }}</span></p>

            <dl class="mt-6 space-y-2 rounded-2xl bg-neutral-50 p-5 text-sm">
                <div class="flex justify-between">
                    <dt class="text-neutral-500">Pedido</dt>
                    <dd class="font-semibold">{{ $order->order_number }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-neutral-500">Titular</dt>
                    <dd class="font-medium">{{ $payment->pse_document_type }} {{ $payment->pse_document_number }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-neutral-500">Correo</dt>
                    <dd class="font-medium">{{ $payment->payer_email }}</dd>
                </div>
                <div class="flex justify-between border-t border-neutral-200 pt-3 text-base font-bold">
                    <dt>Total a debitar</dt>
                    <dd>{{ Number::currency($payment->amount, $payment->currency, locale: 'es-CO') }}</dd>
                </div>
            </dl>

            <p class="mt-5 text-xs text-neutral-500">
                Al elegir una respuesta, el simulador enviará un webhook firmado con HMAC-SHA256 al servidor para verificar la transacción de forma segura.
            </p>

            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                <form method="POST" action="{{ route('public.payments.pse.simulator.complete', [$business->slug, $payment->reference]) }}">
                    @csrf
                    <input type="hidden" name="decision" value="APPROVED">
                    <button type="submit" class="w-full rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700">
                        Aprobar pago PSE
                    </button>
                </form>

                <form method="POST" action="{{ route('public.payments.pse.simulator.complete', [$business->slug, $payment->reference]) }}">
                    @csrf
                    <input type="hidden" name="decision" value="DECLINED">
                    <button type="submit" class="w-full rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                        Simular rechazo
                    </button>
                </form>
            </div>
        </section>
    </main>
</x-guest-layout>
