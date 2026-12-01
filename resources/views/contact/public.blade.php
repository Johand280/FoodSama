<x-guest-layout title="Contáctenos · Food-Sama">
    <header class="border-b border-neutral-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-5">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-xl bg-brand-600 text-lg font-bold text-white">F</span>
                <span class="text-lg font-bold tracking-tight text-neutral-950">Food-Sama</span>
            </a>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-xl bg-neutral-950 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-800">Ir al panel</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-neutral-200 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700">
                            <x-icon name="logout" class="size-4" />
                            Cerrar sesión
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-semibold text-neutral-700 hover:text-neutral-950">Iniciar sesión</a>
                    <a href="{{ route('register') }}" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Crear cuenta</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-12">
        <div class="max-w-2xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white px-3 py-1 text-xs font-semibold text-brand-800">
                <x-icon name="support" class="size-3.5" />
                Centro de contacto Food-Sama
            </span>
            <h1 class="mt-4 text-3xl font-bold tracking-tight text-neutral-950 sm:text-4xl">Contáctenos</h1>
            <p class="mt-3 text-neutral-600">Atendemos consultas de soporte técnico para negocios activos y solicitudes comerciales para nuevos restaurantes.</p>
        </div>

        <div class="mt-8 grid gap-8 lg:grid-cols-[1.35fr_1fr]">
            <section class="rounded-3xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
                <x-flash />

                <form method="POST" action="{{ route('contact.store') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-neutral-900">¿Con qué área deseas comunicarte?</label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($audiences as $audience)
                                <label class="cursor-pointer rounded-2xl border border-neutral-200 p-4 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/50">
                                    <div class="flex items-center gap-2">
                                        <input type="radio" name="audience" value="{{ $audience['value'] }}" @checked(old('audience', $selectedAudience) === $audience['value']) class="text-brand-600 focus:ring-brand-500">
                                        <span class="text-sm font-semibold text-neutral-950">{{ $audience['label'] }}</span>
                                    </div>
                                    <p class="mt-1.5 text-xs leading-relaxed text-neutral-500">{{ $audience['description'] }}</p>
                                </label>
                            @endforeach
                        </div>
                        @error('audience')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1 block text-sm font-semibold">Nombre completo</label>
                            <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" class="w-full rounded-xl border border-neutral-300 px-3.5 py-2.5 text-sm">
                            @error('name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="email" class="mb-1 block text-sm font-semibold">Correo electrónico</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-neutral-300 px-3.5 py-2.5 text-sm">
                            @error('email')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="phone" class="mb-1 block text-sm font-semibold">Teléfono / WhatsApp <span class="font-normal text-neutral-500">(opcional)</span></label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="30" class="w-full rounded-xl border border-neutral-300 px-3.5 py-2.5 text-sm">
                            @error('phone')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="restaurant_name" class="mb-1 block text-sm font-semibold">Nombre del restaurante <span class="font-normal text-neutral-500">(obligatorio para restaurantes)</span></label>
                            <input id="restaurant_name" name="restaurant_name" value="{{ old('restaurant_name') }}" maxlength="150" class="w-full rounded-xl border border-neutral-300 px-3.5 py-2.5 text-sm">
                            @error('restaurant_name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label for="subject" class="mb-1 block text-sm font-semibold">Asunto</label>
                        <input id="subject" name="subject" value="{{ old('subject') }}" required maxlength="150" placeholder="Ej. Configuración de webhooks PSE o afiliación de restaurante" class="w-full rounded-xl border border-neutral-300 px-3.5 py-2.5 text-sm">
                        @error('subject')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="message" class="mb-1 block text-sm font-semibold">Mensaje</label>
                        <textarea id="message" name="message" rows="4" required maxlength="2000" placeholder="Cuéntanos en qué podemos ayudarte..." class="w-full rounded-xl border border-neutral-300 px-3.5 py-2.5 text-sm">{{ old('message') }}</textarea>
                        @error('message')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-brand-600 px-5 py-3.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                        Enviar mensaje
                    </button>
                </form>
            </section>

            <aside class="space-y-5">
                <div class="rounded-3xl border border-neutral-200 bg-white p-6">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">Soporte técnico</p>
                    <h2 class="mt-2 text-lg font-bold text-neutral-950">Asistencia operativa y pasarela PSE</h2>
                    <p class="mt-2 text-sm text-neutral-600">¿Problemas con un pedido, comprobante, respaldo o verificación de webhooks Wompi / PSE?</p>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div>
                            <dt class="text-neutral-500">Correo técnico</dt>
                            <dd class="font-semibold text-neutral-900">{{ $supportEmail }}</dd>
                        </div>
                        <div>
                            <dt class="text-neutral-500">Horario</dt>
                            <dd class="font-medium text-neutral-800">Lunes a sábado · 8:00 a. m. – 8:00 p. m.</p>
                        </div>
                    </dl>
                </div>

                <div class="rounded-3xl bg-neutral-950 p-6 text-white">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-300">Para restaurantes</p>
                    <h2 class="mt-2 text-lg font-bold">Lleva Food-Sama a tu negocio</h2>
                    <p class="mt-2 text-sm text-neutral-300">Acompañamos a restaurantes, hamburgueserías y cocinas ocultas en la configuración de su menú digital y pagos por PSE.</p>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div>
                            <dt class="text-neutral-400">Correo comercial</dt>
                            <dd class="font-semibold text-white">{{ $restaurantsEmail }}</dd>
                        </div>
                        <div>
                            <dt class="text-neutral-400">WhatsApp de atención</dt>
                            <dd class="font-semibold text-brand-300">{{ $supportWhatsapp }}</dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>
    </main>
</x-guest-layout>
