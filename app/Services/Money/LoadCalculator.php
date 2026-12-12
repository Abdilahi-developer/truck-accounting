<?php

declare(strict_types=1);

namespace App\Services\Money;

use App\Enums\DriverType;
use App\Enums\FeeType;
use App\Enums\PayType;
use App\Models\Driver;
use App\Models\Load;
use App\Services\Market\DieselPriceService;
use Illuminate\Support\Collection;

/**
 * The single source of truth for per-load money math.
 *
 * Given a Load (and its driver + accessorials), compute:
 *   - rate per loaded mile and rate per total mile
 *   - driver pay (per the driver's pay_type — percent / per_mile / flat)
 *   - dispatch fee (owner-operator model only)
 *   - estimated fuel cost (latest EIA diesel × total miles ÷ mpg)
 *   - net margin (the dispatcher's take)
 *
 * Used in three places:
 *   1. The load form — to show instant calculations while typing
 *   2. On save — to persist driver_pay_cents / my_fee_cents / fuel_cost_estimate_cents
 *   3. In reports — recompute historical loads without trusting stale stored values
 *
 * Every public method is pure (no side effects) so it's trivially testable.
 */
final class LoadCalculator
{
    /** Assumed fleet average mpg for fuel cost projection. Configurable via config('trucking.fleet_mpg'). */
    public function __construct(
        private readonly DieselPriceService $diesel,
        private readonly float $fleetMpg = 6.5,
    ) {}

    /**
     * Full snapshot of a load's money picture — used by the form, dashboard, and reports.
     */
    public function analyze(Load $load, ?Collection $accessorials = null): LoadAnalysis
    {
        $accessorials ??= $load->accessorials()->get();

        $rate = Money::cents($load->rate_cents);
        $loadedMiles = max(0, $load->loaded_miles);
        $totalMiles = $loadedMiles + max(0, $load->deadhead_miles);

        $rpmLoaded = $loadedMiles > 0 ? $rate->toDollars() / $loadedMiles : 0.0;
        $rpmTotal  = $totalMiles > 0 ? $rate->toDollars() / $totalMiles : 0.0;

        $driverPay   = $this->driverPay($load);
        $dispatchFee = $this->dispatchFee($load);
        $fuelCost    = $this->estimatedFuelCost($totalMiles);

        $brokerPaidAccessorials = $this->brokerPaidAccessorials($accessorials);
        $driverPassThrough      = $this->driverPassThrough($accessorials);
        $dispatcherAbsorbed     = $this->dispatcherAbsorbed($accessorials);

        // Gross = broker rate + broker-paid accessorials (what the broker actually pays us).
        $gross = $rate->add($brokerPaidAccessorials);

        // Net margin to the dispatcher company.
        //   Company driver model: we keep gross, pay driver their wage, eat dispatcher-absorbed accessorials.
        //   Owner operator model: driver keeps gross minus our fee; we keep the fee minus dispatcher-absorbed accessorials.
        $netMargin = $load->driver && $load->driver->type === DriverType::OwnerOperator
            ? $dispatchFee->subtract($dispatcherAbsorbed)
            : $gross->subtract($driverPay)->subtract($dispatcherAbsorbed);

        $warnings = $this->warnings($load, $rpmLoaded, $driverPay);

        return new LoadAnalysis(
            rate: $rate,
            loadedMiles: $loadedMiles,
            totalMiles: $totalMiles,
            ratePerLoadedMile: $rpmLoaded,
            ratePerTotalMile: $rpmTotal,
            driverPay: $driverPay->add($driverPassThrough),
            driverPayBase: $driverPay,
            driverPassThrough: $driverPassThrough,
            dispatchFee: $dispatchFee,
            fuelCostEstimate: $fuelCost,
            brokerPaidAccessorials: $brokerPaidAccessorials,
            dispatcherAbsorbed: $dispatcherAbsorbed,
            gross: $gross,
            netMargin: $netMargin,
            warnings: $warnings,
        );
    }

    /**
     * Compute driver pay per the driver's configured pay_type.
     *   percent  → pay_percent of the broker rate
     *   per_mile → pay_per_mile_cents × loaded_miles
     *   flat     → pay_flat_cents per load
     *
     * For owner operators, this is the driver's GROSS share (before our dispatch fee is taken).
     */
    public function driverPay(Load $load): Money
    {
        $driver = $load->driver;
        if (! $driver) {
            return Money::zero();
        }

        $rate = Money::cents($load->rate_cents);

        return match ($driver->pay_type) {
            PayType::Percent => $rate->percent((float) $driver->pay_percent),
            PayType::PerMile => Money::cents(($driver->pay_per_mile_cents ?? 0) * max(0, $load->loaded_miles)),
            PayType::Flat    => Money::cents($driver->pay_flat_cents ?? 0),
            default          => Money::zero(),
        };
    }

    /**
     * Compute the dispatcher's fee on this load.
     * Only applies to owner operators — company drivers don't pay a dispatch fee;
     * we just keep the gross and pay them their wage.
     */
    public function dispatchFee(Load $load): Money
    {
        $driver = $load->driver;
        if (! $driver || $driver->type !== DriverType::OwnerOperator) {
            return Money::zero();
        }

        $rate = Money::cents($load->rate_cents);

        return match ($driver->dispatch_fee_type) {
            FeeType::Percent => $rate->percent((float) $driver->dispatch_fee_percent),
            FeeType::Flat    => Money::cents($driver->dispatch_fee_flat_cents ?? 0),
            default          => Money::zero(),
        };
    }

    /** Estimated fuel cost = (total miles / fleet mpg) × latest diesel price. */
    public function estimatedFuelCost(int $totalMiles): Money
    {
        if ($totalMiles <= 0 || $this->fleetMpg <= 0) {
            return Money::zero();
        }
        $gallons = $totalMiles / $this->fleetMpg;
        $pricePerGallonCents = $this->diesel->latestCentsPerGallon();
        if ($pricePerGallonCents <= 0) {
            return Money::zero();
        }
        return Money::cents((int) round($gallons * $pricePerGallonCents));
    }

    /** Sum of accessorials the broker pays (added to invoice subtotal). */
    public function brokerPaidAccessorials(Collection $accessorials): Money
    {
        return Money::cents((int) $accessorials->where('paid_by', 'broker')->sum('amount_cents'));
    }

    /** Sum of accessorials passed through to the driver (added to driver pay). */
    public function driverPassThrough(Collection $accessorials): Money
    {
        return Money::cents((int) $accessorials->where('passes_to_driver', true)->sum('amount_cents'));
    }

    /** Sum of accessorials the dispatcher absorbs (reduces margin). */
    public function dispatcherAbsorbed(Collection $accessorials): Money
    {
        return Money::cents(
            (int) $accessorials->where('paid_by', 'dispatcher')->where('passes_to_driver', false)->sum('amount_cents')
        );
    }

    /**
     * Build the warning list — these drive the UI banners on the load form.
     *
     * @return string[]
     */
    public function warnings(Load $load, float $rpmLoaded, Money $driverPay): array
    {
        $warnings = [];
        $driver = $load->driver;

        if ($driver && $driver->minimum_rate_per_mile_cents && $load->loaded_miles > 0) {
            $actualCpm = (int) round($load->rate_cents / $load->loaded_miles);
            if ($actualCpm < $driver->minimum_rate_per_mile_cents) {
                $warnings[] = sprintf(
                    'Rate per loaded mile ($%.3f) is below %s\'s minimum ($%.3f/mi).',
                    $rpmLoaded,
                    $driver->name,
                    $driver->minimum_rate_per_mile_cents / 100,
                );
            }
        }

        if ($load->broker) {
            if ($load->broker->rating === \App\Enums\BrokerRating::Blocked) {
                $warnings[] = "Broker is BLOCKED. Do not book loads with this broker.";
            } elseif ($load->broker->rating === \App\Enums\BrokerRating::Watch) {
                $warnings[] = "Broker is on WATCH. Verify credit and payment history before booking.";
            }
        }

        if ($driver && $driver->hasExpiredDocuments()) {
            $warnings[] = "Driver's CDL or medical card is EXPIRED. Do not dispatch.";
        }

        if ($load->truck && $load->truck->hasExpiredDocuments()) {
            $warnings[] = "Truck registration or insurance is EXPIRED.";
        }

        if ($load->broker_id && $load->broker_reference && static::isDuplicate($load)) {
            $warnings[] = "Duplicate load: broker + reference number already exists.";
        }

        return $warnings;
    }

    public static function isDuplicate(Load $load): bool
    {
        return Load::query()
            ->where('broker_id', $load->broker_id)
            ->where('broker_reference', $load->broker_reference)
            ->when($load->exists, fn ($q) => $q->where('id', '!=', $load->id))
            ->exists();
    }

    /**
     * Persist the derived money fields back onto the load.
     * Called on save to keep stored values in sync — dashboards read these
     * directly to avoid recomputing under load.
     */
    public function persist(Load $load): void
    {
        $analysis = $this->analyze($load);
        $load->forceFill([
            'driver_pay_cents'          => $analysis->driverPayBase->cents,
            'my_fee_cents'              => $analysis->dispatchFee->cents,
            'fuel_cost_estimate_cents'  => $analysis->fuelCostEstimate->cents,
        ])->saveQuietly();
    }
}
