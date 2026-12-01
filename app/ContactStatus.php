<?php

namespace App;

enum ContactStatus: string
{
    case Open = 'open';
    case InReview = 'in_review';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Recibido',
            self::InReview => 'En revisión',
            self::Resolved => 'Resuelto',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'bg-blue-100 text-blue-800 ring-blue-600/20',
            self::InReview => 'bg-amber-100 text-amber-800 ring-amber-600/20',
            self::Resolved => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        };
    }
}
