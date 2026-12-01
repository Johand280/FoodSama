<x-app-layout title="Contáctenos y soporte">
    <x-page-header title="Contáctenos" subtitle="Comunícate con soporte técnico o con el equipo comercial para restaurantes." />

    <div class="grid gap-6 lg:grid-cols-[1.25fr_1fr]">
        <section class="rounded-2xl border border-neutral-200 bg-white p-6">
            <h2 class="font-semibold text-neutral-950">Nueva solicitud</h2>
            <form method="POST" action="{{ route('support.store') }}" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label class="mb-2 block text-sm font-semibold">Área de atención</label>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($audiences as $audience)
                            <label class="cursor-pointer rounded-xl border border-neutral-200 p-3.5 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/50">
                                <div class="flex items-center gap-2">
                                    <input type="radio" name="audience" value="{{ $audience['value'] }}" @checked(old('audience', 'technical_support') === $audience['value']) class="text-brand-600 focus:ring-brand-500">
                                    <span class="text-sm font-semibold text-neutral-900">{{ $audience['label'] }}</span>
                                </div>
                                <p class="mt-1 text-xs text-neutral-500">{{ $audience['description'] }}</p>
                            </label>
                        @endforeach
                    </div>
                    @error('audience')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1 block text-sm font-semibold">Tu nombre</label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120" class="w-full rounded-xl border border-neutral-300 px-3 py-2.5 text-sm">
                        @error('name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="email" class="mb-1 block text-sm font-semibold">Correo</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-xl border border-neutral-300 px-3 py-2.5 text-sm">
                        @error('email')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="phone" class="mb-1 block text-sm font-semibold">Teléfono / WhatsApp</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone', $business->phone) }}" maxlength="30" class="w-full rounded-xl border border-neutral-300 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="restaurant_name" class="mb-1 block text-sm font-semibold">Restaurante</label>
                        <input id="restaurant_name" name="restaurant_name" value="{{ old('restaurant_name', $business->name) }}" maxlength="150" class="w-full rounded-xl border border-neutral-300 px-3 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label for="subject" class="mb-1 block text-sm font-semibold">Asunto</label>
                    <input id="subject" name="subject" value="{{ old('subject') }}" required maxlength="150" placeholder="Ej. Duda con webhook de PSE o solicitud para nueva sede" class="w-full rounded-xl border border-neutral-300 px-3 py-2.5 text-sm">
                    @error('subject')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="message" class="mb-1 block text-sm font-semibold">Detalle de la consulta</label>
                    <textarea id="message" name="message" rows="4" required maxlength="2000" class="w-full rounded-xl border border-neutral-300 px-3 py-2.5 text-sm">{{ old('message') }}</textarea>
                    @error('message')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                    Enviar solicitud
                </button>
            </form>
        </section>

        <aside class="space-y-6">
            <div class="rounded-2xl border border-neutral-200 bg-white p-5">
                <h2 class="font-semibold text-neutral-950">Canales directos</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-neutral-500">Soporte técnico</dt>
                        <dd class="font-semibold">{{ $supportEmail }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-500">Atención a restaurantes</dt>
                        <dd class="font-semibold">{{ $restaurantsEmail }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-500">WhatsApp soporte</dt>
                        <dd class="font-semibold text-brand-700">{{ $supportWhatsapp }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl border border-neutral-200 bg-white p-5">
                <h2 class="font-semibold text-neutral-950">Historial de solicitudes</h2>
                @if ($messages->isEmpty())
                    <p class="mt-3 text-sm text-neutral-500">Tu negocio aún no tiene solicitudes enviadas.</p>
                @else
                    <div class="mt-4 divide-y divide-neutral-100">
                        @foreach ($messages as $ticket)
                            <div class="py-3 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-semibold text-neutral-700">{{ $ticket->ticket_number }}</span>
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $ticket->status->badgeClass() }}">{{ $ticket->status->label() }}</span>
                                </div>
                                <p class="mt-1 font-medium text-neutral-900">{{ $ticket->subject }}</p>
                                <p class="mt-0.5 text-xs text-neutral-500">{{ $ticket->audience->label() }} · {{ $ticket->created_at->format('d/m/Y H:i') }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4">
                        {{ $messages->links() }}
                    </div>
                @endif
            </div>
        </aside>
    </div>
</x-app-layout>
