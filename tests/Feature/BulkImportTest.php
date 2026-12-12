<?php

declare(strict_types=1);

use App\Models\Broker;
use App\Models\Driver;
use App\Models\Invoice;
use App\Models\Load;
use App\Models\Truck;
use App\Models\User;
use App\Support\DataMode;
use Illuminate\Http\Testing\File;

/*
|--------------------------------------------------------------------------
| Control Data — bulk import of loads and invoices
|--------------------------------------------------------------------------
*/

it('imports loads from csv, auto-creating brokers / trucks and computing driver pay', function () {
    DataMode::setMode(DataMode::REAL);

    // Existing driver with 25% pay — the import must match and use it
    Driver::factory()->payPercent(25)->create(['name' => 'John Doe']);

    $date = now()->toDateString();
    $csv = "Broker,Driver,Truck,Pickup City,Pickup State,Pickup At,Delivery City,Destination State,Miles,Rate,Driver Pay,Equipment,Status,Broker Ref,Notes\n"
        . "Acme Freight,John Doe,T-101,Chicago,IL,{$date} 08:00,Atlanta,GA,717,\"$2,450.00\",,Dry Van,Delivered,ACME-88123,Detention 2h\n"
        . "Roadway,John Doe,T-102,Dallas,TX,{$date} 06:30,Memphis,TN,452,1890.50,700.00,reefer,Booked,RL-4471,\n"
        . "NoBroker,,,IL,GA,500,1000\n"; // garbage row -> skipped

    $this->post(route('control-data.import.loads'), [
        'file' => File::createWithContent('loads.csv', $csv),
    ])->assertRedirect(route('control-data.index'));

    $loads = Load::withoutDataMode()->where('is_demo', false)->get();
    expect($loads)->toHaveCount(2)
        ->and(session('loadsImport')['skipped'])->toBe(1)
        ->and(session('loadsImport')['created'])->toBe(['brokers' => 2, 'trucks' => 2]);

    $one = $loads->firstWhere('broker_reference', 'ACME-88123');
    expect($one)
        ->not->toBeNull()
        ->and($one->rate_cents)->toBe(245000)
        ->and($one->pickup_state)->toBe('IL')
        ->and($one->delivery_state)->toBe('GA')
        ->and($one->loaded_miles)->toBe(717)
        ->and($one->status->value)->toBe('delivered')
        ->and($one->delivered_at)->not->toBeNull()
        // driver pay computed from the matched driver's 25%: 2450 * 0.25 = 612.50
        ->and($one->driver_pay_cents)->toBe(61250)
        ->and($one->fuel_cost_estimate_cents)->toBeGreaterThan(0)
        ->and($one->internal_load_number)->toBe('TA-00001')
        ->and($one->booked_by)->toBe(auth()->id());

    $two = $loads->firstWhere('broker_reference', 'RL-4471');
    expect($two)
        ->not->toBeNull()
        // explicit driver_pay column wins over the driver's percentage
        ->and($two->driver_pay_cents)->toBe(70000)
        ->and($two->equipment_type->value)->toBe('reefer')
        ->and($two->internal_load_number)->toBe('TA-00002');

    // Entities auto-created exactly once
    expect(Broker::withoutDataMode()->where('is_demo', false)->count())->toBe(2)
        ->and(Driver::withoutDataMode()->where('is_demo', false)->count())->toBe(1) // matched, not created
        ->and(Truck::withoutDataMode()->where('is_demo', false)->count())->toBe(2);
});

it('skips duplicate broker references and load numbers on re-import', function () {
    DataMode::setMode(DataMode::REAL);

    $csv = "broker,driver,truck,rate,broker_reference\n"
        . "Acme Freight,John Doe,T-101,2450.00,ACME-88123\n";

    $this->post(route('control-data.import.loads'), ['file' => File::createWithContent('loads.csv', $csv)]);
    expect(Load::count())->toBe(1);

    // Same file again — the duplicate reference must not create a second load
    $this->post(route('control-data.import.loads'), ['file' => File::createWithContent('loads.csv', $csv)]);
    $result = session('loadsImport');
    expect(Load::count())->toBe(1)
        ->and($result['imported'])->toBe(0)
        ->and($result['skipped'])->toBe(1)
        ->and($result['errors'][0])->toContain('duplicate');

    // A load number that already exists is rejected too
    $dup = "broker,driver,truck,rate,load_number\nAcme Freight,John Doe,T-101,2000.00,TA-00001\n";
    $this->post(route('control-data.import.loads'), ['file' => File::createWithContent('loads2.csv', $dup)]);
    expect(Load::count())->toBe(1)
        ->and(session('loadsImport')['skipped'])->toBe(1);
});

it('imports loads as json too', function () {
    DataMode::setMode(DataMode::REAL);

    $json = json_encode([
        ['broker' => 'Acme Freight', 'driver' => 'John Doe', 'truck' => 'T-101', 'rate' => 2100, 'miles' => 500, 'pickup_state' => 'IL', 'delivery_state' => 'GA'],
    ]);

    $this->post(route('control-data.import.loads'), ['file' => File::createWithContent('loads.json', $json)]);

    expect(Load::count())->toBe(1)
        ->and(Load::first()->rate_cents)->toBe(210000);
});

it('never issues a real load number that collides with demo numbers', function () {
    // Demo loads use random TA-numbers from the factory
    DataMode::force(DataMode::DEMO, function (): void {
        $broker = Broker::factory()->create();
        $driver = Driver::factory()->companyDriver()->create();
        $truck = Truck::factory()->create();
        Load::factory()->count(5)->for($broker)->for($driver, 'driver')->for($truck, 'truck')->create();
    });

    DataMode::setMode(DataMode::REAL);

    $maxDemo = Load::withoutDataMode()->withTrashed()
        ->pluck('internal_load_number')
        ->map(fn ($n) => (int) preg_replace('/\D/', '', $n))
        ->max();

    $csv = "broker,driver,truck,rate\nAcme Freight,John Doe,T-101,1500.00\n";
    $this->post(route('control-data.import.loads'), ['file' => File::createWithContent('loads.csv', $csv)]);

    $load = Load::first();
    expect((int) preg_replace('/\D/', '', $load->internal_load_number))->toBe($maxDemo + 1)
        ->and(Load::withoutDataMode()->count())->toBe(6);
});

it('imports invoices with auto numbers, load links, payments and status logic', function () {
    DataMode::setMode(DataMode::REAL);

    // Existing broker with 15-day terms + a load to link against
    $broker = Broker::factory()->create(['name' => 'Acme Freight', 'payment_terms_days' => 15]);
    $load = Load::factory()->for($broker)->for(Driver::factory()->create())->for(Truck::factory()->create())->create(['internal_load_number' => 'TA-00001']);

    $date = now()->toDateString();
    $csv = "Number,Broker,Load,Amount,Paid,Issue Date,Status,Paid On\n"
        . ",Acme Freight,TA-00001,2450.00,2450.00,{$date},,{$date}\n"       // fully paid
        . ",Roadway,,1890.50,500.00,{$date},,\n"                            // partial
        . "INV-00001,Acme Freight,,500.00,,{$date},,\n";                     // duplicate of the auto-number

    $this->post(route('control-data.import.invoices'), [
        'file' => File::createWithContent('invoices.csv', $csv),
    ])->assertRedirect(route('control-data.index'));

    $invoices = Invoice::withoutDataMode()->where('is_demo', false)->get();
    expect($invoices)->toHaveCount(2)
        ->and(session('invoicesImport')['skipped'])->toBe(1);

    // Row 1: auto-numbered, linked to the load, paid in full with a payment row
    $paid = $invoices->firstWhere('total_cents', 245000);
    expect($paid)
        ->not->toBeNull()
        ->and($paid->number)->toBe('INV-00001')
        ->and($paid->load_id)->toBe($load->id)
        ->and($paid->status->value)->toBe('paid')
        ->and($paid->amount_paid_cents)->toBe(245000)
        ->and($paid->balance_due_cents)->toBe(0)
        ->and($paid->due_date->toDateString())->toBe(now()->addDays(15)->toDateString()) // broker's terms
        ->and($paid->payments)->toHaveCount(1)
        ->and($paid->payments->first()->amount_cents)->toBe(245000);

    // Row 2: Roadway auto-created, partial payment, balance kept
    $partial = $invoices->firstWhere('total_cents', 189050);
    expect($partial)
        ->not->toBeNull()
        ->and($partial->status->value)->toBe('partial')
        ->and($partial->balance_due_cents)->toBe(139050)
        ->and($partial->load_id)->toBeNull();

    // Row 3 was skipped: INV-00001 already used by row 1
    expect($invoices->where('number', 'INV-00001')->count())->toBe(1)
        ->and(session('invoicesImport')['errors'][0])->toContain('already exists');
});

it('rejects invoice rows where the payment exceeds the total', function () {
    DataMode::setMode(DataMode::REAL);

    $csv = "broker,amount,amount_paid\nAcme Freight,500.00,600.00\n";
    $this->post(route('control-data.import.invoices'), ['file' => File::createWithContent('invoices.csv', $csv)]);

    expect(Invoice::count())->toBe(0)
        ->and(session('invoicesImport')['imported'])->toBe(0)
        ->and(session('invoicesImport')['skipped'])->toBe(1);
});

it('bulk imports respect the active dataset', function () {
    DataMode::setMode(DataMode::DEMO);

    $csv = "broker,driver,truck,rate\nAcme Freight,John Doe,T-101,1500.00\n";
    $this->post(route('control-data.import.loads'), ['file' => File::createWithContent('loads.csv', $csv)]);

    expect(Load::withoutDataMode()->where('is_demo', true)->count())->toBe(1)
        ->and(Load::withoutDataMode()->where('is_demo', false)->count())->toBe(0);

    // Switch to real: the demo import is invisible there
    DataMode::setMode(DataMode::REAL);
    expect(Load::count())->toBe(0);
});

it('blocks non-owners from bulk imports', function () {
    $dispatcher = User::factory()->create(['role' => 'dispatcher']);
    $this->actingAs($dispatcher);

    $this->post(route('control-data.import.loads'), [
        'file' => File::createWithContent('loads.csv', "broker,driver,truck,rate\nA,B,C,100\n"),
    ])->assertForbidden();

    $this->post(route('control-data.import.invoices'), [
        'file' => File::createWithContent('invoices.csv', "broker,amount\nA,100\n"),
    ])->assertForbidden();
});

it('serves csv templates for both bulk imports', function () {
    $loads = $this->get(route('control-data.template.loads'));
    $loads->assertOk();
    expect($loads->streamedContent())->toContain('broker')->toContain('driver_pay');

    $invoices = $this->get(route('control-data.template.invoices'));
    $invoices->assertOk();
    expect($invoices->streamedContent())->toContain('amount_paid')->toContain('issue_date');
});
