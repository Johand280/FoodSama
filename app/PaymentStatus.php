<?php

namespace App;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';
    case Voided = 'voided';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Approved => 'Aprobado',
            self::Declined => 'Rechazado',
            self::Voided => 'Anulado',
            self::Error => 'Error',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800 ring-amber-600/20',
            self::Approved => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
            self::Declined => 'bg-rose-100 text-rose-800 ring-rose-600/20',
            self::Voided => 'bg-neutral-100 text-neutral-700 ring-neutral-500/20',
            self::Error => 'bg-rose-100 text-rose-800 ring-rose-600/20',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
