<?php

namespace App;

enum PaymentMethod: string
{
    case Pse = 'pse';
    case Card = 'card';
    case Nequi = 'nequi';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Pse => 'PSE (Débito bancario)',
            self::Card => 'Tarjeta',
            self::Nequi => 'Nequi',
            self::Manual => 'Manual / Efectivo',
        };
    }
}
