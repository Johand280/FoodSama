<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBusinessSettingsRequest;
use App\Http\Requests\UpdatePaymentGatewayRequest;
use App\PaymentGatewayProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessSettingsController extends Controller
{
    /**
     * Show the business settings form.
     */
    public function edit(Request $request): View
    {
        $business = $request->user()->business;
        $gatewayForWebhook = $business->payment_gateway === PaymentGatewayProvider::Disabled
            ? PaymentGatewayProvider::Wompi->value
            : $business->payment_gateway->value;

        return view('settings.edit', [
            'business' => $business,
            'employees' => $business->users()
                ->where('role', 'employee')
                ->orderBy('name')
                ->get(),
            'publicMenuUrl' => route('public.menu', $business->slug),
            'gatewayProviders' => PaymentGatewayProvider::options(),
            'webhookUrl' => route('webhooks.payments', ['gateway' => $gatewayForWebhook]),
        ]);
    }

    /**
     * Update the business profile.
     */
    public function update(UpdateBusinessSettingsRequest $request): RedirectResponse
    {
        $request->user()->business->update($request->validated());

        return back()->with('status', 'Datos del negocio actualizados.');
    }

    /**
     * Update the business payment gateway and PSE configuration.
     */
    public function updatePaymentGateway(UpdatePaymentGatewayRequest $request): RedirectResponse
    {
        $business = $request->user()->business;
        $validated = $request->validated();

        $updates = [
            'payment_gateway' => $validated['payment_gateway'],
            'pse_enabled' => $request->boolean('pse_enabled'),
            'payment_public_key' => $validated['payment_public_key'] ?? null,
        ];

        if (! empty($validated['payment_integrity_secret'])) {
            $updates['payment_integrity_secret'] = $validated['payment_integrity_secret'];
        }

        if (! empty($validated['payment_events_secret'])) {
            $updates['payment_events_secret'] = $validated['payment_events_secret'];
        }

        $business->update($updates);

        return back()->with('status', 'Configuración de pasarela de pagos y PSE actualizada.');
    }
}
