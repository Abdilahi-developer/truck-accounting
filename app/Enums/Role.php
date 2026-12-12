<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Dispatcher = 'dispatcher';
    case Accountant = 'accountant';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Dispatcher => 'Dispatcher',
            self::Accountant => 'Accountant',
        };
    }

    public function canSeeMoney(): bool
    {
        return in_array($this, [self::Owner, self::Accountant]);
    }

    public function canEditLoads(): bool
    {
        return in_array($this, [self::Owner, self::Dispatcher]);
    }

    public function canManageSettings(): bool
    {
        return $this === self::Owner;
    }
}
