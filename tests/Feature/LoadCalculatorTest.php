<?php

declare(strict_types=1);

use App\Enums\DriverType;
use App\Enums\FeeType;
use App\Enums\PayType;
use App\Models\Accessorial;
use App\Models\Broker;
use App\Models\Driver;
use App\Models\Load;
use App\Models\Truck;
use App\Services\Money\LoadCalculator;

beforeEach(function () {
    $this->broker = Broker::factory()->good()->create();
    $this->truck  = Truck::factory()->create();
    $this->calculator = app(LoadCalculator::class);
});

function makeLoad(Driver $driver, Broker $broker, Truck $truck, array $overrides = []): Load
{
    return Load::factory()->for($broker)->for($driver, 'driver')->for($truck, 'truck')->create(array_merge([
        'loaded_miles'   => 1000,
        'deadhead_miles' => 100,
        'rate_cents'     => 250000, // $2,500
    ], $overrides));
}

describe('rate-per-mile math', function () {

    it('computes rate per loaded mile = rate / loaded_miles', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load = makeLoad($driver, $this->broker, $this->truck);

        $analysis = $this->calculator->analyze($load);

        expect($analysis->ratePerLoadedMile)->toBe(2.5)        // $2,500 / 1,000 mi
            ->and($analysis->ratePerTotalMile)->toEqualWithDelta(2.2727, 0.001); // $2,500 / 1,100 mi
    });

    it('returns zero rpm when miles are zero (no division by zero)', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load = makeLoad($driver, $this->broker, $this->truck, ['loaded_miles' => 0, 'deadhead_miles' => 0]);

        $analysis = $this->calculator->analyze($load);

        expect($analysis->ratePerLoadedMile)->toBe(0.0)
            ->and($analysis->ratePerTotalMile)->toBe(0.0);
    });
});

describe('company driver pay', function () {

    it('pays percent of gross correctly', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load = makeLoad($driver, $this->broker, $this->truck, ['rate_cents' => 250000]);

        $pay = $this->calculator->driverPay($load);

        expect($pay->cents)->toBe(75000); // 30% of $2,500 = $750.00
    });

    it('pays per-mile correctly', function () {
        $driver = Driver::factory()->companyDriver()->payPerMile(55)->create(); // $0.55/mi
        $load = makeLoad($driver, $this->broker, $this->truck, ['loaded_miles' => 1000]);

        $pay = $this->calculator->driverPay($load);

        expect($pay->cents)->toBe(55000); // 1000 × 55 = $550.00
    });

    it('pays flat per load correctly', function () {
        $driver = Driver::factory()->companyDriver()->payFlat(25000)->create(); // $250/load
        $load = makeLoad($driver, $this->broker, $this->truck);

        $pay = $this->calculator->driverPay($load);

        expect($pay->cents)->toBe(25000);
    });

    it('company driver has zero dispatch fee', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load = makeLoad($driver, $this->broker, $this->truck);

        expect($this->calculator->dispatchFee($load)->cents)->toBe(0);
    });

    it('company driver net margin = gross − driver_pay', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load = makeLoad($driver, $this->broker, $this->truck, ['rate_cents' => 250000]);

        $analysis = $this->calculator->analyze($load);

        // gross = $2,500, driver pay = $750, my_fee = 0
        // margin = 250000 − 75000 = 175000 = $1,750
        expect($analysis->netMargin->cents)->toBe(175000);
    });
});

describe('owner operator pay + dispatch fee', function () {

    it('OO driver pay = percent of gross (their share); dispatch fee separate', function () {
        $driver = Driver::factory()->ownerOperator()->state([
            'pay_type'            => PayType::Percent->value,
            'pay_percent'         => 90.00, // driver keeps 90%
            'dispatch_fee_type'   => FeeType::Percent->value,
            'dispatch_fee_percent'=> 8.00,  // dispatcher takes 8% of gross
        ])->create();
        $load = makeLoad($driver, $this->broker, $this->truck, ['rate_cents' => 250000]);

        $driverPay = $this->calculator->driverPay($load);
        $fee       = $this->calculator->dispatchFee($load);

        expect($driverPay->cents)->toBe(225000) // 90% of $2,500 = $2,250
            ->and($fee->cents)->toBe(20000);    // 8% of $2,500 = $200
    });

    it('OO with flat dispatch fee', function () {
        $driver = Driver::factory()->ownerOperator()->state([
            'pay_type'               => PayType::Percent->value,
            'pay_percent'            => 88.00,
            'dispatch_fee_type'      => FeeType::Flat->value,
            'dispatch_fee_flat_cents'=> 15000, // $150/load
        ])->create();
        $load = makeLoad($driver, $this->broker, $this->truck, ['rate_cents' => 250000]);

        expect($this->calculator->dispatchFee($load)->cents)->toBe(15000);
    });

    it('OO net margin = dispatch fee − dispatcher-absorbed accessorials', function () {
        $driver = Driver::factory()->ownerOperator()->state([
            'pay_type'            => PayType::Percent->value,
            'pay_percent'         => 90.00,
            'dispatch_fee_type'   => FeeType::Percent->value,
            'dispatch_fee_percent'=> 8.00,
        ])->create();
        $load = makeLoad($driver, $this->broker, $this->truck, ['rate_cents' => 250000]);
        Accessorial::factory()->for($load, 'loadRecord')->create([
            'amount_cents'      => 5000, // $50 detention absorbed by dispatcher
            'paid_by'           => 'dispatcher',
            'passes_to_driver'  => false,
        ]);

        $analysis = $this->calculator->analyze($load);

        // margin = 20000 (fee) − 5000 (absorbed) = 15000
        expect($analysis->netMargin->cents)->toBe(15000);
    });
});

describe('accessorials', function () {

    it('broker-paid accessorials add to invoice gross', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load = makeLoad($driver, $this->broker, $this->truck, ['rate_cents' => 250000]);
        Accessorial::factory()->for($load, 'loadRecord')->create(['amount_cents' => 15000, 'paid_by' => 'broker', 'passes_to_driver' => false]); // $150 detention
        Accessorial::factory()->for($load, 'loadRecord')->create(['amount_cents' => 20000, 'paid_by' => 'broker', 'passes_to_driver' => true]);  // $200 lumper passed to driver

        $analysis = $this->calculator->analyze($load);

        expect($analysis->brokerPaidAccessorials->cents)->toBe(35000)
            ->and($analysis->gross->cents)->toBe(285000); // 250k + 35k
    });

    it('driver pass-through accessorials add to driver pay', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load = makeLoad($driver, $this->broker, $this->truck, ['rate_cents' => 250000]);
        Accessorial::factory()->for($load, 'loadRecord')->create(['amount_cents' => 20000, 'paid_by' => 'broker', 'passes_to_driver' => true]);

        $analysis = $this->calculator->analyze($load);

        // base pay = 75k (30%), +20k pass-through = 95k
        expect($analysis->driverPayBase->cents)->toBe(75000)
            ->and($analysis->driverPassThrough->cents)->toBe(20000)
            ->and($analysis->driverPay->cents)->toBe(95000);
    });

    it('dispatcher-absorbed accessorials reduce company-driver margin', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load = makeLoad($driver, $this->broker, $this->truck, ['rate_cents' => 250000]);
        Accessorial::factory()->for($load, 'loadRecord')->create([
            'amount_cents'     => 10000,
            'paid_by'          => 'dispatcher',
            'passes_to_driver' => false,
        ]);

        $analysis = $this->calculator->analyze($load);

        // gross = 250k, driver pay = 75k, absorbed = 10k
        // margin = 250k − 75k − 10k = 165k
        expect($analysis->dispatcherAbsorbed->cents)->toBe(10000)
            ->and($analysis->netMargin->cents)->toBe(165000);
    });
});

describe('warnings', function () {

    it('warns when rate per mile is below driver minimum', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create([
            'minimum_rate_per_mile_cents' => 200, // $2.00/mi minimum
        ]);
        $load = makeLoad($driver, $this->broker, $this->truck, ['rate_cents' => 150000, 'loaded_miles' => 1000]); // $1.50/mi

        $analysis = $this->calculator->analyze($load);

        expect($analysis->warnings)->toHaveCount(1)
            ->and($analysis->warnings[0])->toContain('below')
            ->and($analysis->warnings[0])->toContain('minimum');
    });

    it('does NOT warn when rate is at or above minimum', function () {
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create([
            'minimum_rate_per_mile_cents' => 200,
        ]);
        $load = makeLoad($driver, $this->broker, $this->truck, ['rate_cents' => 200000, 'loaded_miles' => 1000]); // $2.00/mi exactly

        expect($this->calculator->analyze($load)->warnings)->toBeEmpty();
    });

    it('blocks when broker is blocked', function () {
        $blockedBroker = Broker::factory()->blocked()->create();
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load = makeLoad($driver, $blockedBroker, $this->truck);

        $warnings = $this->calculator->analyze($load)->warnings;

        expect($warnings)->toContain('Broker is BLOCKED. Do not book loads with this broker.');
    });

    it('warns when broker is on watch', function () {
        $watchBroker = Broker::factory()->watch()->create();
        $driver = Driver::factory()->companyDriver()->payPercent(30)->create();
        $load = makeLoad($driver, $watchBroker, $this->truck);

        $warnings = $this->calculator->analyze($load)->warnings;

        expect(collect($warnings)->contains(fn ($w) => str_contains($w, 'WATCH')))->toBeTrue();
    });

    it('warns when driver documents are expired', function () {
        $driver = Driver::factory()->companyDriver()->expiredDocs()->payPercent(30)->create();
        $load = makeLoad($driver, $this->broker, $this->truck);

        $warnings = $this->calculator->analyze($load)->warnings;

        expect(collect($warnings)->contains(fn ($w) => str_contains($w, 'EXPIRED')))->toBeTrue();
    });
});
