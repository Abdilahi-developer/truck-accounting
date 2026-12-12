<?php

declare(strict_types=1);

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Partial = 'partial';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Void = 'void';
    case Factored = 'factored';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Sent => 'Sent',
            self::Partial => 'Partial',
            self::Paid => 'Paid',
            self::Overdue => 'Overdue',
            self::Void => 'Void',
            self::Factored => 'Factored',
        };
    }

    public function chipVariant(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Sent => 'info',
            self::Partial => 'warn',
            self::Paid => 'ok',
            self::Overdue => 'danger',
            self::Void => 'neutral',
            self::Factored => 'brand',
        };
    }
}
