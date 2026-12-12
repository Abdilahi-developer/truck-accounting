<?php

declare(strict_types=1);

namespace App\Enums;

enum BrokerRating: string
{
    case Good = 'good';
    case Watch = 'watch';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Good',
            self::Watch => 'Watch',
            self::Blocked => 'Blocked',
        };
    }

    public function chipVariant(): string
    {
        return match ($this) {
            self::Good => 'ok',
            self::Watch => 'warn',
            self::Blocked => 'danger',
        };
    }

    /** Whether loads to this broker should be blocked at entry. */
    public function blocksNewLoads(): bool
    {
        return $this === self::Blocked;
    }
}
