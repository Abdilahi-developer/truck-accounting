<?php

declare(strict_types=1);

namespace App\Enums;

enum AccessorialType: string
{
    case Detention = 'detention';
    case Lumper = 'lumper';
    case Layover = 'layover';
    case Tonu = 'tonu'; // Truck Ordered Not Used
    case ExtraStop = 'extra_stop';
    case FuelSurcharge = 'fuel_surcharge';
    case DetentionRecovery = 'detention_recovery';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Detention => 'Detention',
            self::Lumper => 'Lumper',
            self::Layover => 'Layover',
            self::Tonu => 'TONU',
            self::ExtraStop => 'Extra Stop',
            self::FuelSurcharge => 'Fuel Surcharge',
            self::DetentionRecovery => 'Detention Recovery',
            self::Other => 'Other',
        };
    }
}
