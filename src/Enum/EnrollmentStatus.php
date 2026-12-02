<?php

namespace App\Enum;

enum EnrollmentStatus: string
{
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Payée',
            self::Cancelled => 'Annulée',
        };
    }
}