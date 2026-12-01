@use('Illuminate\Support\Number')

<x-guest-layout :title="'Pagar con PSE · '.$business->name">
    <main class="mx-auto max-w-2xl px-5 py-10">
        <a href="{{ route('public.orders.show', [$business->slug, $order->public_token]) }}" class="text-sm font-semibold text-brand-700 hover:underline">← Volver al resumen del pedido</a>

        <section class="mt-4 rounded-3xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-neutral-100 pb-5">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800">
                        <x-icon name="bank" class="size-3.5" />
                        Apartado de pagos por PSE
                    </span>
                    <h1 class="mt-3 text-2xl font-bold text-neutral-950">{{ $business->name }}</h1>
                    <p class="mt-1 text-sm text-neutral-500">Pedido {{ $order->order_number }} · Verificación automática mediante pasarela y webhook</p>
                </div>
                <div class="text-left sm:text-right">
                    <p class="text-xs text-neutral-500">Total a pagar</p>
                    <p class="text-2xl font-bold text-neutral-950">{{ Number::currency($order->total, $business->currency, locale: 'es-CO') }}</p>
                </div>
            </div>

            <x-flash />

            <form method="POST" action="{{ route('public.payments.pse.store', [$business->slug, $order->public_token]) }}" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="bank_code" class="mb-1.5 block text-sm font-semibold text-neutral-800">Banco o billetera PSE</label>
                    <select id="bank_code" name="bank_code" required class="w-full rounded-xl border border-neutral-300 bg-white px-3.5 py-3 text-sm">
                        <option value="">Selecciona tu entidad financiera...</option>
                        @foreach ($banks as $code => $name)
                            <option value="{{ $code }}" @selected(old('bank_code') === (string) $code)>{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('bank_code')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="person_type" class="mb-1.5 block text-sm font-semibold text-neutral-800">Tipo de persona</label>
                        <select id="person_type" name="person_type" required class="w-full rounded-xl border border-neutral-300 bg-white px-3.5 py-3 text-sm">
                            @foreach ($personTypes as $value => $label)
                                <option value="{{ $value }}" @selected(old('person_type', 'natural') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('person_type')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="document_type" class="mb-1.5 block text-sm font-semibold text-neutral-800">Tipo de documento</label>
                        <select id="document_type" name="document_type" required class="w-full rounded-xl border border-neutral-300 bg-white px-3.5 py-3 text-sm">
                            @foreach ($documentTypes as $value => $label)
                                <option value="{{ $value }}" @selected(old('document_type', 'CC') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('document_type')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="document_number" class="mb-1.5 block text-sm font-semibold text-neutral-800">Número de documento</label>
                        <input id="document_number" name="document_number" value="{{ old('document_number') }}" required maxlength="30" placeholder="Ej. 1061700123" class="w-full rounded-xl border border-neutral-300 px-3.5 py-3 text-sm">
                        @error('document_number')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="payer_email" class="mb-1.5 block text-sm font-semibold text-neutral-800">Correo electrónico</label>
                        <input id="payer_email" name="payer_email" type="email" value="{{ old('payer_email') }}" required placeholder="tucorreo@ejemplo.com" class="w-full rounded-xl border border-neutral-300 px-3.5 py-3 text-sm">
                        @error('payer_email')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="rounded-2xl bg-neutral-50 p-4 text-xs text-neutral-600">
                    <p class="font-semibold text-neutral-800">Pasarela activa: {{ $business->payment_gateway->label() }}</p>
                    <p class="mt-1">Cuando tu banco confirme el débito PSE, la pasarela enviará una notificación webhook firmada para marcar el pedido como pagado.</p>
                </div>

                <button type="submit" class="w-full rounded-xl bg-blue-700 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">
                    Continuar al pago PSE
                </button>
            </form>
        </section>
    </main>
</x-guest-layout>
