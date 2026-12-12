<?php

declare(strict_types=1);

namespace App\Enums;

enum PayType: string
{
    case Percent = 'percent';
    case PerMile = 'per_mile';
    case Flat = 'flat';

    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Percent of gross',
            self::PerMile => 'Per loaded mile',
            self::Flat => 'Flat per load',
        };
    }

    public function unit(): string
    {
        return match ($this) {
            self::Percent => '%',
            self::PerMile => '/mi',
            self::Flat => '/load',
        };
    }
}
