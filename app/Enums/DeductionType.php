<?php

declare(strict_types=1);

namespace App\Enums;

enum DeductionType: string
{
    case FuelAdvance = 'fuel_advance';
    case Insurance = 'insurance';
    case Eld = 'eld';
    case Escrow = 'escrow';
    case LumperReimbursement = 'lumper_reimbursement';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::FuelAdvance => 'Fuel Advance',
            self::Insurance => 'Insurance',
            self::Eld => 'ELD',
            self::Escrow => 'Escrow',
            self::LumperReimbursement => 'Lumper Reimbursement',
            self::Other => 'Other',
        };
    }
}
