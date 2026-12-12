<?php

declare(strict_types=1);

use App\Models\Broker;
use App\Models\CompanySetting;
use App\Models\DieselPrice;
use App\Models\Driver;
use App\Models\Invoice;
use App\Models\Load;
use App\Models\MarketRate;
use App\Models\Truck;
use App\Models\User;
use App\Services\Backup\BackupService;
use App\Support\DataMode;
use Database\Seeders\ZoneSeeder;
use Illuminate\Http\Testing\File;

/*
|--------------------------------------------------------------------------
| Control Data — JSON backup & restore
|--------------------------------------------------------------------------
*/

/** Create one full load chain + invoice inside the given (forced) dataset. */
function backupLoadChain(?string $invoiceNumber = null): Load
{
    $broker = Broker::factory()->create(['name' => 'Chain Broker ' . uniqid()]);
    $driver = Driver::factory()->companyDriver()->create();
    $truck = Truck::factory()->create();

    $load = Load::factory()
        ->for($broker)
        ->for($driver, 'driver')
        ->for($truck, 'truck')
        ->create(['rate_cents' => 245000]);

    Invoice::create([
        'number'            => $invoiceNumber ?? ('INV-' . str_pad((string) (Invoice::withoutDataMode()->withTrashed()->count() + 1), 5, '0', STR_PAD_LEFT)),
        'load_id'           => $load->id,
        'broker_id'         => $broker->id,
        'status'            => 'sent',
        'subtotal_cents'    => 245000,
        'total_cents'       => 245000,
        'balance_due_cents' => 245000,
        'issue_date'        => today()->toDateString(),
        'due_date'          => today()->addDays(30)->toDateString(),
    ]);

    return $load;
}

it('exports a full json backup with meta, both datasets, company and zones', function () {
    DataMode::force(DataMode::DEMO, fn () => backupLoadChain());
    DataMode::force(DataMode::REAL, function (): void {
        backupLoadChain();
        MarketRate::create([
            'origin_state' => 'IL', 'destination_state' => 'GA', 'equipment_type' => 'dry_van',
            'rate_cents' => 245000, 'miles' => 717, 'seen_on' => '2026-01-05',
        ]);
        DieselPrice::create(['week_of' => '2026-01-05', 'region' => 'national', 'price_cents_per_gallon' => 387]);
    });
    $this->seed(ZoneSeeder::class);
    DataMode::setMode(DataMode::DEMO);

    $response = $this->get(route('control-data.backup.export'));

    $response->assertOk();
    $json = json_decode($response->streamedContent(), true);

    expect($json['meta']['format'])->toBe(BackupService::FORMAT)
        ->and($json['meta']['version'])->toBe(BackupService::VERSION)
        ->and($json['meta']['active_mode'])->toBe('demo')
        ->and($json['meta']['counts']['loads'])->toBe(2)
        ->and($json['meta']['counts']['invoices'])->toBe(2)
        ->and(count($json['tables']['loads']))->toBe(2)
        ->and(count($json['tables']['brokers']))->toBe(2)
        ->and($json['tables']['diesel_prices'])->not->toBeEmpty()
        ->and($json['company']['company_name'])->toBe(CompanySetting::current()->company_name)
        ->and($json['company'])->not->toHaveKey('bank_info_encrypted')
        ->and($json['zones']['zones'])->not->toBeEmpty()
        ->and($json['zones']['state_zone'])->not->toBeEmpty();
});

it('restores a backup with replace exactly — ids, dataset split and numbering', function () {
    DataMode::setMode(DataMode::REAL);
    $demoLoad = DataMode::force(DataMode::DEMO, fn () => backupLoadChain());
    $realLoad = DataMode::force(DataMode::REAL, fn () => backupLoadChain());
    MarketRate::create([
        'origin_state' => 'TX', 'destination_state' => 'TN', 'equipment_type' => 'reefer',
        'rate_cents' => 189050, 'miles' => 452, 'seen_on' => '2026-01-12',
    ]);
    DieselPrice::create(['week_of' => '2026-01-05', 'region' => 'national', 'price_cents_per_gallon' => 387]);
    $this->seed(ZoneSeeder::class);
    $maxBrokerId = (int) Broker::withoutDataMode()->max('id');

    $backup = app(BackupService::class)->exportJson();

    // Wipe everything through the real endpoint
    $this->post(route('control-data.clear'), ['scope' => 'all'])->assertRedirect();
    expect(Load::withoutDataMode()->count())->toBe(0)
        ->and(Broker::withoutDataMode()->count())->toBe(0);

    // Restore it
    $this->post(route('control-data.backup.import'), [
        'file'    => File::createWithContent('backup.json', $backup),
        'mode'    => 'replace',

    ])->assertRedirect(route('control-data.index'));

    // Everything is back, with the same ids
    expect(Load::withoutDataMode()->count())->toBe(2)
        ->and(Load::withoutDataMode()->find($demoLoad->id))->not->toBeNull()
        ->and(Load::withoutDataMode()->find($realLoad->id)->rate_cents)->toBe(245000)
        ->and(Load::withoutDataMode()->where('is_demo', true)->count())->toBe(1)
        ->and(Load::withoutDataMode()->where('is_demo', false)->count())->toBe(1)
        ->and(Broker::withoutDataMode()->count())->toBe(2)
        ->and(Invoice::withoutDataMode()->count())->toBe(2)
        ->and(MarketRate::withoutDataMode()->count())->toBe(1)
        ->and(DieselPrice::withoutDataMode()->count())->toBe(1);

    // User references were nulled (users are not part of a backup)
    expect(Load::withoutDataMode()->whereNull('booked_by')->count())->toBe(2);

    // Zones were restored
    expect(DB::table('zones')->count())->toBeGreaterThan(0)
        ->and(DB::table('state_zone')->count())->toBeGreaterThan(0);

    // Sequences continue past the restored ids — the next broker gets a fresh id
    $next = Broker::create(['name' => 'New Broker After Restore']);
    expect($next->id)->toBeGreaterThan($maxBrokerId);
});

it('keeps the exported data mode active after a replace restore', function () {
    DataMode::setMode(DataMode::DEMO);
    DataMode::force(DataMode::DEMO, fn () => backupLoadChain());
    $backup = app(BackupService::class)->exportJson();

    DataMode::setMode(DataMode::REAL);
    $this->post(route('control-data.backup.import'), [
        'file'    => File::createWithContent('backup.json', $backup),
        'mode'    => 'replace',

    ])->assertRedirect();

    expect(DataMode::mode())->toBe('demo') // what was active at export time
        ->and(Load::count())->toBe(1);     // the demo load is visible again
});

it('merges a backup without duplicating existing rows and remaps foreign keys', function () {
    DataMode::setMode(DataMode::REAL);

    // --- Build the backup on one "machine": Acme + Roadway, TA-00001/2, INV-00001 ---
    $acmeOld = Broker::factory()->create(['name' => 'Acme Freight']);
    $roadway = Broker::factory()->create(['name' => 'Roadway']);
    $driverOld = Driver::factory()->companyDriver()->create(['name' => 'John Doe']);
    $truckOld = Truck::factory()->create(['unit_number' => 'T-101']);
    $loadOne = Load::factory()->for($acmeOld)->for($driverOld, 'driver')->for($truckOld, 'truck')->create(['internal_load_number' => 'TA-00001']);
    $loadTwo = Load::factory()->for($roadway)->for($driverOld, 'driver')->for($truckOld, 'truck')->create(['internal_load_number' => 'TA-00002']);
    Invoice::create([
        'number' => 'INV-00001', 'load_id' => $loadOne->id, 'broker_id' => $acmeOld->id,
        'status' => 'sent', 'subtotal_cents' => 100000, 'total_cents' => 100000, 'balance_due_cents' => 100000,
        'issue_date' => today(), 'due_date' => today()->addDays(30),
    ]);
    DieselPrice::create(['week_of' => '2026-01-05', 'region' => 'national', 'price_cents_per_gallon' => 387]);
    $backup = app(BackupService::class)->exportJson();

    // --- "New machine": same Acme (different id), different load, no invoice ---
    app(\App\Services\DataWipeService::class)->wipeAll();
    DataMode::setMode(DataMode::REAL);
    $acmeNew = Broker::factory()->create(['name' => 'acme freight']); // same name, different case + id
    $loadExisting = Load::factory()->for($acmeNew)->for($driverOld = Driver::factory()->create())->for(Truck::factory()->create())->create(['internal_load_number' => 'TA-00009']);

    // --- Merge the backup in ---
    $this->post(route('control-data.backup.import'), [
        'file'    => File::createWithContent('backup.json', $backup),
        'mode'    => 'merge',

    ])->assertRedirect();

    // Acme matched by name — not duplicated; Roadway added
    expect(Broker::withoutDataMode()->count())->toBe(2)
        ->and(Broker::withoutDataMode()->where('name', 'acme freight')->count())->toBe(1);

    // Loads: TA-00009 kept, TA-00001/2 added — and TA-00001 points at the NEW Acme id
    $loads = Load::withoutDataMode()->get();
    expect($loads->count())->toBe(3);
    $mergedOne = $loads->firstWhere('internal_load_number', 'TA-00001');
    expect($mergedOne->broker_id)->toBe($acmeNew->id)
        ->and($mergedOne->driver->name)->toBe('John Doe')
        ->and($mergedOne->truck->unit_number)->toBe('T-101');

    // Invoice + diesel restored, linked
    $invoice = Invoice::withoutDataMode()->firstWhere('number', 'INV-00001');
    expect($invoice->load_id)->toBe($mergedOne->id)
        ->and(DieselPrice::withoutDataMode()->count())->toBe(1);

    // --- Merging the same backup again changes nothing ---
    $this->post(route('control-data.backup.import'), [
        'file'    => File::createWithContent('backup.json', $backup),
        'mode'    => 'merge',

    ])->assertRedirect();

    expect(Broker::withoutDataMode()->count())->toBe(2)
        ->and(Load::withoutDataMode()->count())->toBe(3)
        ->and(Invoice::withoutDataMode()->count())->toBe(1)
        ->and(DieselPrice::withoutDataMode()->count())->toBe(1);
});

it('rolls a failed replace restore back completely', function () {
    DataMode::setMode(DataMode::REAL);
    backupLoadChain();
    $backup = app(BackupService::class)->exportJson();

    // Corrupt the backup: a load pointing at a broker that does not exist
    $data = json_decode($backup, true);
    $data['tables']['loads'][0]['broker_id'] = 999999;
    $corrupt = json_encode($data);

    $result = app(BackupService::class)->import($corrupt, 'replace');

    expect($result['ok'])->toBeFalse()
        ->and($result['error'])->toContain('rolled back')
        // the original data survived the failed restore untouched
        ->and(Load::withoutDataMode()->count())->toBe(1)
        ->and(Broker::withoutDataMode()->count())->toBeGreaterThan(0)
        ->and(Invoice::withoutDataMode()->count())->toBe(1);
});

it('rejects files that are not app backups', function () {
    $service = app(BackupService::class);

    $notJson = $service->import('this is not json at all', 'merge');
    expect($notJson['ok'])->toBeFalse()->and($notJson['error'])->toContain('not valid JSON');

    $wrongFormat = $service->import(json_encode(['meta' => ['format' => 'something-else']]), 'merge');
    expect($wrongFormat['ok'])->toBeFalse()->and($wrongFormat['error'])->toContain('unrecognized format');

    $newerVersion = $service->import(json_encode(['meta' => ['format' => BackupService::FORMAT, 'version' => 99]]), 'merge');
    expect($newerVersion['ok'])->toBeFalse()->and($newerVersion['error'])->toContain('newer version');
});

it('blocks non-owners from backup endpoints', function () {
    $dispatcher = User::factory()->create(['role' => 'dispatcher']);
    $this->actingAs($dispatcher);

    $this->get(route('control-data.backup.export'))->assertForbidden();

    $this->post(route('control-data.backup.import'), [
        'file'    => File::createWithContent('backup.json', '{}'),
        'mode'    => 'merge',

    ])->assertForbidden();
});

it('shows the new panels on the control data page', function () {
    $this->get(route('control-data.index'))
        ->assertOk()
        ->assertSee('Bulk Import Loads & Invoices')   // escaped by assertSee -> matches &amp; in HTML
        ->assertSee('Backup & Restore (JSON)')
        ->assertSee('Download backup');
});
