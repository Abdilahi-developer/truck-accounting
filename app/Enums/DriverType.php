<?php

declare(strict_types=1);

namespace App\Enums;

enum DriverType: string
{
    case CompanyDriver = 'company_driver';
    case OwnerOperator = 'owner_operator';

    public function label(): string
    {
        return match ($this) {
            self::CompanyDriver => 'Company Driver',
            self::OwnerOperator => 'Owner Operator',
        };
    }

    /**
     * Who keeps the gross revenue on a load?
     * - Company driver: the dispatcher keeps gross, pays the driver a wage.
     * - Owner operator: the driver keeps a % of gross, pays a dispatch fee.
     */
    public function keepsGross(): bool
    {
        return $this === self::CompanyDriver;
    }
}
