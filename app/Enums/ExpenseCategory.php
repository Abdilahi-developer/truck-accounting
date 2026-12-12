<?php

declare(strict_types=1);

namespace App\Enums;

enum ExpenseCategory: string
{
    case Fuel = 'fuel';
    case Repair = 'repair';
    case Maintenance = 'maintenance';
    case Insurance = 'insurance';
    case Tolls = 'tolls';
    case Permits = 'permits';
    case Eld = 'eld';
    case FactoringFee = 'factoring_fee';
    case Office = 'office';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Fuel => 'Fuel',
            self::Repair => 'Repair',
            self::Maintenance => 'Maintenance',
            self::Insurance => 'Insurance',
            self::Tolls => 'Tolls',
            self::Permits => 'Permits',
            self::Eld => 'ELD',
            self::FactoringFee => 'Factoring Fee',
            self::Office => 'Office',
            self::Other => 'Other',
        };
    }
}
