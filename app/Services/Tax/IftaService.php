<?php

declare(strict_types=1);

namespace App\Services\Tax;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\Load;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * IFTA quarterly fuel tax summary — miles + gallons per state per quarter.
 *
 * IFTA formula per state:
 *   tax_due = (miles_in_state × state_tax_rate) − fuel_bought_in_state × state_tax_rate
 *
 * For our purposes we produce the INPUTS the accountant needs:
 *   - miles per state per truck (from loads' pickup/delivery states — approximated)
 *   - fuel gallons per state (from expenses where category=fuel and state is set)
 *
 * We do NOT compute the actual tax owed because state tax rates change quarterly
 * and the user's accountant will plug them in. We produce the summary they need.
 */
class IftaService
{
    /** Per-state miles + gallons for a quarter. */
    public function quarterlySummary(int $year, int $quarter): Collection
    {
        [$start, $end] = $this->quarterBounds($year, $quarter);

        // Miles by state — we count pickup_state and delivery_state as miles in those states.
        // This is a simplification; a full implementation would use GPS/ELD trip data.
        $loads = Load::query()
            ->whereBetween('pickup_at', [$start, $end])
            ->whereNotNull('pickup_state')
            ->whereNotNull('delivery_state')
            ->get();

        $milesByState = collect();
        foreach ($loads as $load) {
            // Approximate: half miles in origin, half in destination (rough — real impl uses ELD)
            if ($load->pickup_state) {
                $milesByState[$load->pickup_state] = ($milesByState[$load->pickup_state] ?? 0) + (int) ($load->loaded_miles / 2);
            }
            if ($load->delivery_state) {
                $milesByState[$load->delivery_state] = ($milesByState[$load->delivery_state] ?? 0) + (int) ($load->loaded_miles / 2);
            }
        }

        // Fuel gallons by state
        $fuelByState = Expense::query()
            ->where('category', ExpenseCategory::Fuel)
            ->whereNotNull('state')
            ->whereBetween('incurred_on', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('state, SUM(fuel_gallons) as gallons, SUM(amount_cents) as cost_cents')
            ->groupBy('state')
            ->get()
            ->keyBy('state');

        $states = $milesByState->keys()->merge($fuelByState->keys())->unique()->sort();

        return $states->map(function ($state) use ($milesByState, $fuelByState) {
            $fuel = $fuelByState->get($state);
            $miles = $milesByState->get($state, 0);
            $gallons = $fuel?->gallons ?? 0;
            return [
                'state'         => $state,
                'miles'         => $miles,
                'gallons'       => (int) $gallons,
                'mpg'           => $gallons > 0 ? round($miles / $gallons, 2) : null,
                'fuel_cost'     => (int) ($fuel?->cost_cents ?? 0),
            ];
        })->values();
    }

    private function quarterBounds(int $year, int $quarter): array
    {
        $startMonth = ($quarter - 1) * 3 + 1;
        $start = Carbon::create($year, $startMonth, 1)->startOfDay();
        $end = (clone $start)->addMonths(3)->subDay()->endOfDay();
        return [$start, $end];
    }
}
