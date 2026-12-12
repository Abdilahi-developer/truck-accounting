<?php

declare(strict_types=1);

namespace App\Enums;

enum LoadStatus: string
{
    case Booked = 'booked';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case Invoiced = 'invoiced';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Booked => 'Booked',
            self::InTransit => 'In Transit',
            self::Delivered => 'Delivered',
            self::Invoiced => 'Invoiced',
            self::Paid => 'Paid',
            self::Cancelled => 'Cancelled',
        };
    }

    public function chipVariant(): string
    {
        return match ($this) {
            self::Booked => 'info',
            self::InTransit => 'brand',
            self::Delivered => 'warn',
            self::Invoiced => 'neutral',
            self::Paid => 'ok',
            self::Cancelled => 'danger',
        };
    }

    /** Ordered pipeline for the kanban board. */
    public static function pipeline(): array
    {
        return [
            self::Booked,
            self::InTransit,
            self::Delivered,
            self::Invoiced,
            self::Paid,
        ];
    }

    /** Loads still in motion (not yet invoiced or paid). */
    public static function active(): array
    {
        return [self::Booked, self::InTransit, self::Delivered];
    }
}
