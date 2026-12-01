<?php

namespace App;

enum ContactAudience: string
{
    case TechnicalSupport = 'technical_support';
    case Restaurants = 'restaurants';

    public function label(): string
    {
        return match ($this) {
            self::TechnicalSupport => 'Soporte técnico',
            self::Restaurants => 'Restaurantes y alianzas',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::TechnicalSupport => 'Reporta fallas, dudas sobre pedidos, comprobantes o configuración de pasarela PSE y webhooks.',
            self::Restaurants => 'Solicita información para afiliar tu restaurante, activar múltiples sedes o resolver dudas comerciales.',
        };
    }

    /**
     * @return array<int, array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $audience): array => [
                'value' => $audience->value,
                'label' => $audience->label(),
                'description' => $audience->description(),
            ],
            self::cases(),
        );
    }
}
