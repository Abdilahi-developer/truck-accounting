<?php

declare(strict_types=1);

namespace App\Services\Money;

use App\Enums\ExpenseCategory;
use App\Enums\LoadStatus;
use App\Models\Load;
use App\Services\Money\LoadCalculator;
use App\Support\DataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Profit reports by week / month / truck / driver / broker.
 *
 * The dispatcher's profit on a load = net margin (LoadCalculator::netMarginCents),
 * MINUS expenses attributable to the truck/driver for the period.
 *
 * For owner-operator loads the dispatcher's revenue is the dispatch fee;
 * for company-driver loads it's gross − driver_pay.
 *
 * Always recomputes margin from raw load data — never trusts stored snapshots.
 */
final class ProfitReporter
{
    public function __construct(
        private readonly LoadCalculator $calculator,
    ) {}

    /**
     * Period summary: revenue, driver pay, expenses, net profit.
     */
    public function summary(?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): ProfitSummary
    {
        $from ??= now()->startOfYear();
        $to   ??= now();

        $loads = Load::query()
            ->whereNotIn('status', [LoadStatus::Cancelled])
            ->whereBetween('pickup_at', [$from, $to])
            ->with(['driver', 'broker', 'accessorials'])
            ->get();

        $revenue = 0;
        $driverPay = 0;
        $dispatcherFees = 0;
        $dispatcherAbsorbed = 0;

        foreach ($loads as $load) {
            $analysis = $this->calculator->analyze($load);
            // Dispatcher revenue = net margin per load
            $revenue += $analysis->netMargin->cents;
            $driverPay += $analysis->driverPay->cents;
            $dispatcherFees += $analysis->dispatchFee->cents;
            $dispatcherAbsorbed += $analysis->dispatcherAbsorbed->cents;
        }

        $expenses = (int) DB::table('expenses')
            ->where('is_demo', DataMode::isDemo())
            ->whereBetween('incurred_on', [$from, $to])
            ->sum('amount_cents');

        $netProfit = $revenue - $expenses;

        return new ProfitSummary(
            from: $from,
            to: $to,
            loadCount: $loads->count(),
            revenueCents: $revenue,
            driverPayCents: $driverPay,
            dispatcherFeeCents: $dispatcherFees,
            dispatcherAbsorbedCents: $dispatcherAbsorbed,
            expenseCents: $expenses,
            netProfitCents: $netProfit,
        );
    }

    /** Net profit per truck for the period. */
    public function byTruck(\DateTimeInterface $from, \DateTimeInterface $to): Collection
    {
        return Load::query()
            ->whereNotIn('status', [LoadStatus::Cancelled])
            ->whereBetween('pickup_at', [$from, $to])
            ->with(['truck', 'accessorials'])
            ->get()
            ->groupBy(fn (Load $l) => $l->truck_id)
            ->map(function (Collection $loads, $truckId) use ($from, $to): array {
                $margin = $loads->sum(fn (Load $l) => $this->calculator->analyze($l)->netMargin->cents);
                $expenses = (int) DB::table('expenses')
            ->where('is_demo', DataMode::isDemo())
                    ->where('truck_id', $truckId)
                    ->whereBetween('incurred_on', [$from, $to])
                    ->sum('amount_cents');
                return [
                    'truck_id'        => $truckId,
                    'truck_label'     => $loads->first()?->truck?->unit_number ?? 'Unassigned',
                    'load_count'      => $loads->count(),
                    'margin_cents'    => $margin,
                    'expense_cents'   => $expenses,
                    'profit_cents'    => $margin - $expenses,
                ];
            })
            ->sortByDesc('profit_cents')
            ->values();
    }

    /** Net profit per driver for the period. */
    public function byDriver(\DateTimeInterface $from, \DateTimeInterface $to): Collection
    {
        return Load::query()
            ->whereNotIn('status', [LoadStatus::Cancelled])
            ->whereBetween('pickup_at', [$from, $to])
            ->with(['driver', 'accessorials'])
            ->get()
            ->groupBy(fn (Load $l) => $l->driver_id)
            ->map(function (Collection $loads, $driverId) use ($from, $to): array {
                $margin = $loads->sum(fn (Load $l) => $this->calculator->analyze($l)->netMargin->cents);
                $expenses = (int) DB::table('expenses')
            ->where('is_demo', DataMode::isDemo())
                    ->where('driver_id', $driverId)
                    ->whereBetween('incurred_on', [$from, $to])
                    ->sum('amount_cents');
                return [
                    'driver_id'    => $driverId,
                    'driver_name'  => $loads->first()?->driver?->name ?? 'Unassigned',
                    'load_count'   => $loads->count(),
                    'margin_cents' => $margin,
                    'expense_cents'=> $expenses,
                    'profit_cents' => $margin - $expenses,
                ];
            })
            ->sortByDesc('profit_cents')
            ->values();
    }

    /** Performance per broker for the period — loads, revenue, margin. */
    public function byBroker(\DateTimeInterface $from, \DateTimeInterface $to): Collection
    {
        return Load::query()
            ->whereNotIn('status', [LoadStatus::Cancelled])
            ->whereBetween('pickup_at', [$from, $to])
            ->with(['broker', 'accessorials'])
            ->get()
            ->groupBy(fn (Load $l) => $l->broker_id)
            ->map(function (Collection $loads) use ($from, $to): array {
                $gross = $loads->sum(fn (Load $l) => $this->calculator->analyze($l)->gross->cents);
                $margin = $loads->sum(fn (Load $l) => $this->calculator->analyze($l)->netMargin->cents);
                return [
                    'broker_id'    => $loads->first()?->broker_id,
                    'broker_name'  => $loads->first()?->broker?->name ?? 'Unknown',
                    'load_count'   => $loads->count(),
                    'gross_cents'  => $gross,
                    'margin_cents' => $margin,
                ];
            })
            ->sortByDesc('margin_cents')
            ->values();
    }
}
