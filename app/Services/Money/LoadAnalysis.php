<?php

declare(strict_types=1);

namespace App\Services\Money;

use Illuminate\Support\Collection;

/**
 * Pure data transfer object — the result of LoadCalculator::analyze().
 * All money values are Money instances. Miles are integers. RPMs are floats
 * (used only for display, never for billing).
 */
final readonly class LoadAnalysis
{
    /**
     * @param string[] $warnings
     */
    public function __construct(
        public Money $rate,
        public int $loadedMiles,
        public int $totalMiles,
        public float $ratePerLoadedMile,
        public float $ratePerTotalMile,
        public Money $driverPay,
        public Money $driverPayBase,
        public Money $driverPassThrough,
        public Money $dispatchFee,
        public Money $fuelCostEstimate,
        public Money $brokerPaidAccessorials,
        public Money $dispatcherAbsorbed,
        public Money $gross,
        public Money $netMargin,
        public array $warnings,
    ) {}

    public function grossMarginPercent(): float
    {
        if ($this->gross->isZero()) {
            return 0.0;
        }
        return ($this->netMargin->toDollars() / $this->gross->toDollars()) * 100;
    }
}
