<?php

declare(strict_types=1);

use App\Enums\DriverType;
use App\Enums\LoadStatus;
use App\Models\Accessorial;
use App\Models\Broker;
use App\Models\CompanySetting;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Load;
use App\Models\Truck;
use App\Services\Money\ProfitReporter;
use Carbon\Carbon;

beforeEach(function () {
    CompanySetting::factory()->create();
    $this->reporter = app(ProfitReporter::class);
    $this->broker = Broker::factory()->good()->create();
    $this->truck = Truck::factory()->create();

    $this->from = Carbon::now()->startOfMonth();
    $this->to   = Carbon::now()->endOfMonth();
});

describe('profit totals', function () {

    it('aggregates revenue, driver pay, expenses, net profit for a period', function () {
        // Two company-driver loads: $2,500 and $3,000, driver gets 30%
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load1 = Load::factory()->for($this->broker)->for($driver, 'driver')->for($this->truck, 'truck')->create([
            'rate_cents' => 250000, 'loaded_miles' => 1000, 'pickup_at' => now(),
            'status' => \App\Enums\LoadStatus::Booked,
        ]);
        $load2 = Load::factory()->for($this->broker)->for($driver, 'driver')->for($this->truck, 'truck')->create([
            'rate_cents' => 300000, 'loaded_miles' => 1200, 'pickup_at' => now(),
            'status' => \App\Enums\LoadStatus::Booked,
        ]);

        // Truck expense: $400 fuel
        Expense::factory()->for($this->truck, 'truck')->create([
            'amount_cents' => 40000, 'incurred_on' => today(),
        ]);

        $summary = $this->reporter->summary($this->from, $this->to);

        // Revenue (dispatcher margin) = (250k − 75k) + (300k − 90k) = 175k + 210k = 385k
        // Driver pay = 75k + 90k = 165k
        // Expenses = 40k
        // Net profit = 385k − 40k = 345k
        expect($summary->loadCount)->toBe(2)
            ->and($summary->revenueCents)->toBe(385000)
            ->and($summary->driverPayCents)->toBe(165000)
            ->and($summary->expenseCents)->toBe(40000)
            ->and($summary->netProfitCents)->toBe(345000)
            ->and($summary->marginPercent())->toEqualWithDelta(89.61, 0.01); // 345k / 385k × 100
    });

    it('handles owner-operator loads where dispatcher revenue = dispatch fee only', function () {
        $oo = Driver::factory()->ownerOperator()->state([
            'pay_type' => \App\Enums\PayType::Percent->value,
            'pay_percent' => 90.00,
            'dispatch_fee_type' => \App\Enums\FeeType::Percent->value,
            'dispatch_fee_percent' => 8.00,
        ])->create();

        Load::factory()->for($this->broker)->for($oo, 'driver')->for($this->truck, 'truck')->create([
            'rate_cents' => 250000, 'loaded_miles' => 1000, 'pickup_at' => now(),
            'status' => \App\Enums\LoadStatus::Booked,
        ]);

        $summary = $this->reporter->summary($this->from, $this->to);

        // Dispatcher revenue = dispatch fee = 8% of 250k = 20k
        // Driver pay (recorded) = 90% of 250k = 225k — but this is the OO's gross, not our cost
        // Net profit = 20k (no expenses)
        expect($summary->revenueCents)->toBe(20000)
            ->and($summary->dispatcherFeeCents)->toBe(20000)
            ->and($summary->driverPayCents)->toBe(225000) // tracked for reporting, not a cost to us
            ->and($summary->netProfitCents)->toBe(20000);
    });

    it('excludes cancelled loads from profit', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        Load::factory()->for($this->broker)->for($driver, 'driver')->for($this->truck, 'truck')->create([
            'rate_cents' => 250000, 'status' => LoadStatus::Cancelled, 'pickup_at' => now(),
        ]);

        $summary = $this->reporter->summary($this->from, $this->to);

        expect($summary->loadCount)->toBe(0)
            ->and($summary->revenueCents)->toBe(0)
            ->and($summary->netProfitCents)->toBe(0);
    });

    it('breaks profit down by truck', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $truck2 = Truck::factory()->create();

        Load::factory()->for($this->broker)->for($driver, 'driver')->for($this->truck, 'truck')->create(['rate_cents' => 250000, 'pickup_at' => now(), 'status' => \App\Enums\LoadStatus::Booked]);
        Load::factory()->for($this->broker)->for($driver, 'driver')->for($truck2, 'truck')->create(['rate_cents' => 200000, 'pickup_at' => now(), 'status' => \App\Enums\LoadStatus::Booked]);

        Expense::factory()->for($this->truck, 'truck')->create(['amount_cents' => 30000, 'incurred_on' => today()]);
        Expense::factory()->for($truck2, 'truck')->create(['amount_cents' => 10000, 'incurred_on' => today()]);

        $byTruck = $this->reporter->byTruck($this->from, $this->to);

        expect($byTruck)->toHaveCount(2);
        $first = $byTruck->first(); // sorted by profit desc
        // truck1: margin 175k, expenses 30k → profit 145k
        // truck2: margin 140k, expenses 10k → profit 130k
        expect($first['profit_cents'])->toBe(145000);
    });

    it('breaks profit down by broker with revenue + margin', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $broker2 = Broker::factory()->good()->create();

        Load::factory()->for($this->broker)->for($driver, 'driver')->for($this->truck, 'truck')->create(['rate_cents' => 250000, 'pickup_at' => now(), 'status' => \App\Enums\LoadStatus::Booked]);
        Load::factory()->for($broker2)->for($driver, 'driver')->for($this->truck, 'truck')->create(['rate_cents' => 200000, 'pickup_at' => now(), 'status' => \App\Enums\LoadStatus::Booked]);

        $byBroker = $this->reporter->byBroker($this->from, $this->to);

        expect($byBroker)->toHaveCount(2)
            ->and($byBroker->where('broker_id', $this->broker->id)->first()['gross_cents'])->toBe(250000)
            ->and($byBroker->where('broker_id', $this->broker->id)->first()['margin_cents'])->toBe(175000); // 250k − 75k
    });
});
