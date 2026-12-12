<?php

declare(strict_types=1);

namespace App\Services\Money;

use Illuminate\Support\Carbon;

/**
 * Period profit summary DTO.
 */
final readonly class ProfitSummary
{
    public function __construct(
        public \DateTimeInterface $from,
        public \DateTimeInterface $to,
        public int $loadCount,
        public int $revenueCents,
        public int $driverPayCents,
        public int $dispatcherFeeCents,
        public int $dispatcherAbsorbedCents,
        public int $expenseCents,
        public int $netProfitCents,
    ) {}

    public function marginPercent(): float
    {
        if ($this->revenueCents === 0) {
            return 0.0;
        }
        return ($this->netProfitCents / $this->revenueCents) * 100;
    }
}
