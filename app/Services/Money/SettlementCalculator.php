<?php

declare(strict_types=1);

namespace App\Services\Money;

use App\Models\Driver;
use App\Models\DriverDeduction;
use App\Models\Load;
use App\Models\Settlement;
use App\Services\Money\LoadCalculator;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Builds a weekly driver settlement: every load in the ISO week, with
 * gross, driver pay, pass-through accessorials, deductions, and net.
 *
 * Settlement period = Monday 00:00 → Sunday 23:59 in the dispatcher's
 * timezone (config('app.timezone'), typically America/New_York).
 *
 * Net = driverPay + accessorialPassThrough − deductions
 *
 * Net can be negative if advances/deductions exceed earnings — that
 * carries forward as a negative opening balance on next week's settlement.
 */
final class SettlementCalculator
{
    public function __construct(
        private readonly LoadCalculator $calculator,
    ) {}

    /**
     * Build (or rebuild) the settlement row for a driver + ISO week.
     * Recomputes from loads + deductions every time — never trusts stale totals.
     */
    public function build(Driver $driver, int $year, int $week): Settlement
    {
        [$periodStart, $periodEnd] = $this->weekBounds($year, $week);

        $loads = $driver->loads()
            ->whereBetween('pickup_at', [$periodStart, $periodEnd])
            ->whereNotIn('status', [\App\Enums\LoadStatus::Cancelled])
            ->get();

        $deductions = $driver->deductions()
            ->whereBetween('effective_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->get();

        $gross = $loads->sum(fn (Load $l) => $l->rate_cents + $this->calculator->brokerPaidAccessorials($l->accessorials()->get()));

        $driverPayBase = $loads->sum(fn (Load $l) => $this->calculator->driverPay($l)->cents);
        $accessorialPassThrough = $loads->sum(fn (Load $l) => $this->calculator->driverPassThrough($l->accessorials()->get())->cents);
        $deductionsTotal = $deductions->sum('amount_cents');
        $net = $driverPayBase + $accessorialPassThrough - $deductionsTotal;

        return DB::transaction(function () use ($driver, $year, $week, $periodStart, $periodEnd, $gross, $driverPayBase, $accessorialPassThrough, $deductionsTotal, $net): Settlement {
            return Settlement::updateOrCreate(
                ['driver_id' => $driver->id, 'year' => $year, 'week' => $week],
                [
                    'number'               => $this->number($driver, $year, $week),
                    'period_start'         => $periodStart,
                    'period_end'           => $periodEnd,
                    'gross_cents'          => $gross,
                    'driver_pay_cents'     => $driverPayBase,
                    'accessorial_pay_cents'=> $accessorialPassThrough,
                    'deductions_cents'     => $deductionsTotal,
                    'net_pay_cents'        => $net,
                    'status'               => 'draft',
                ],
            );
        });
    }

    /** Per-load breakdown lines for the settlement PDF. */
    public function lineItems(Settlement $settlement): Collection
    {
        return $settlement->loads()->with(['accessorials', 'broker', 'truck'])->get()
            ->map(function (Load $load): array {
                $analysis = $this->calculator->analyze($load);
                return [
                    'load_number'      => $load->internal_load_number,
                    'broker'           => $load->broker?->name,
                    'pickup'           => $load->pickup_city . ', ' . $load->pickup_state,
                    'delivery'         => $load->delivery_city . ', ' . $load->delivery_state,
                    'rate_cents'       => $load->rate_cents,
                    'driver_pay_cents' => $analysis->driverPayBase->cents,
                    'accessorial_cents'=> $analysis->driverPassThrough->cents,
                    'net_to_driver'    => $analysis->driverPay->cents,
                ];
            });
    }

    private function weekBounds(int $year, int $week): array
    {
        $start = Carbon::now()->setISODate($year, $week)->startOfWeek();
        $end = (clone $start)->endOfWeek();
        return [$start, $end];
    }

    private function number(Driver $driver, int $year, int $week): string
    {
        return sprintf('SET-%d-W%02d-DRV-%d', $year, $week, $driver->id);
    }
}
