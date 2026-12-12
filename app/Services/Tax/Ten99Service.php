<?php

declare(strict_types=1);

namespace App\Services\Tax;

use App\Enums\DriverType;
use App\Models\Driver;
use App\Services\Money\LoadCalculator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Year-end 1099-NEC summary for owner operators.
 *
 * Owner operators are independent contractors — they get a 1099-NEC showing
 * total nonemployee compensation (their gross pay from your loads).
 *
 * Company drivers are W-2 employees — NOT included here; their W-2 comes
 * from your payroll provider.
 *
 * Threshold: $600+ in a calendar year triggers a 1099.
 */
class Ten99Service
{
    public function __construct(
        private readonly LoadCalculator $calculator,
    ) {}

    public function yearlySummary(int $year): Collection
    {
        $start = Carbon::create($year, 1, 1)->startOfDay();
        $end   = Carbon::create($year, 12, 31)->endOfDay();

        return Driver::query()
            ->where('type', DriverType::OwnerOperator)
            ->with(['loads' => fn ($q) => $q->whereBetween('pickup_at', [$start, $end])])
            ->get()
            ->map(function (Driver $driver) use ($year) {
                $gross = $driver->loads->sum(fn ($load) => $this->calculator->driverPay($load)->cents);
                return [
                    'driver_id'        => $driver->id,
                    'driver_name'      => $driver->name,
                    'address'          => trim("{$driver->state}"),
                    'ein_or_ssn'       => null, // collected separately on W-9
                    'gross_cents'      => $gross,
                    'load_count'       => $driver->loads->count(),
                    'threshold_met'    => $gross >= 60000, // $600 IRS threshold
                    'year'             => $year,
                ];
            })
            ->sortByDesc('gross_cents')
            ->values();
    }
}
