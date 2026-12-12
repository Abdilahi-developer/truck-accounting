<?php

declare(strict_types=1);

namespace App\Enums;

enum FeeType: string
{
    case Percent = 'percent';
    case Flat = 'flat';

    public function label(): string
    {
        return match ($this) {
            self::Percent => '% of gross',
            self::Flat => 'Flat per load',
        };
    }
}
