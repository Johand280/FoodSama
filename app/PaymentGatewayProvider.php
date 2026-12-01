<?php

namespace App;

enum PaymentGatewayProvider: string
{
    case Disabled = 'disabled';
    case Sandbox = 'sandbox';
    case Wompi = 'wompi';

    public function label(): string
    {
        return match ($this) {
            self::Disabled => 'Desactivada (solo pago manual)',
            self::Sandbox => 'Simulador PSE local (pruebas y demos)',
            self::Wompi => 'Wompi Colombia (PSE y Webhooks)',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $provider): array => ['value' => $provider->value, 'label' => $provider->label()],
            self::cases(),
        );
    }
}
