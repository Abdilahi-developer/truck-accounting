<?php

declare(strict_types=1);

use App\Models\Broker;
use App\Models\CompanySetting;
use App\Models\DieselPrice;
use App\Models\Driver;
use App\Models\LanePrice;
use App\Models\Load;
use App\Models\MarketRate;
use App\Models\Truck;
use App\Models\User;
use App\Support\DataMode;
use Illuminate\Http\Testing\File;

/*
|--------------------------------------------------------------------------
| Control Data — dataset switch, file imports, exports, wipes
|--------------------------------------------------------------------------
*/

/** Create one full load chain inside the given (forced) dataset. */
function makeLoadInDataset(): Load
{
    $broker = Broker::factory()->create();
    $driver = Driver::factory()->companyDriver()->create();
    $truck = Truck::factory()->create();

    return Load::factory()
        ->for($broker)
        ->for($driver, 'driver')
        ->for($truck, 'truck')
        ->create();
}

it('renders the control data page for the owner', function () {
    $this->get(route('control-data.index'))
        ->assertOk()
        ->assertSee('Control Data')
        ->assertSee('Dataset Switch');
});

it('blocks non-owners from control data', function () {
    $dispatcher = User::factory()->create(['role' => 'dispatcher']);
    $this->actingAs($dispatcher);

    $this->get(route('control-data.index'))->assertForbidden();
});

it('shows the demo/real badge in the top bar', function () {
    CompanySetting::current()->forceFill(['data_mode' => DataMode::DEMO])->save();
    DataMode::flush();

    $this->get(route('dashboard'))->assertOk()->assertSee('Demo data');

    DataMode::setMode(DataMode::REAL);
    $this->get(route('dashboard'))->assertOk()->assertSee('Real data');
});

it('switching to real hides demo rows and switching back reveals them', function () {
    // Demo rows
    $load = DataMode::force(DataMode::DEMO, fn () => makeLoadInDataset());
    expect(Load::withoutDataMode()->count())->toBe(1);

    DataMode::setMode(DataMode::REAL);

    // Real mode: the demo load is invisible, loads page renders without it
    expect(Load::count())->toBe(0)
        ->and(DataMode::isDemo())->toBeFalse();
    $this->get(route('loads.index'))->assertOk()->assertDontSee($load->internal_load_number);

    DataMode::setMode(DataMode::DEMO);
    expect(Load::count())->toBe(1);
});

it('new rows land in the active dataset automatically', function () {
    DataMode::setMode(DataMode::REAL);
    MarketRate::create([
        'origin_state'      => 'IL',
        'destination_state' => 'GA',
        'equipment_type'    => 'dry_van',
        'rate_cents'        => 245000,
        'miles'             => 717,
        'seen_on'           => '2026-01-05',
    ]);

    expect(MarketRate::withoutDataMode()->where('is_demo', false)->count())->toBe(1)
        ->and(DataMode::force(DataMode::DEMO, fn () => MarketRate::count()))->toBe(0);
});

it('imports a market rates csv with lenient headers and rebuilds lanes', function () {
    DataMode::setMode(DataMode::REAL);

    $recent = now()->subDays(10)->format('Y-m-d');
    $recentSlash = now()->subDays(9)->format('n/j/Y');

    $csv = "From State,To State,Equipment,Rate USD,Miles,Board,Date Seen\n"
        . "IL,GA,Dry Van,\"$2,450.00\",717,DAT,{$recent}\n"
        . "TX,TN,reefer,1890.50,452,Truckstop,{$recentSlash}\n"
        . "XX,GA,dry_van,1000,500,DAT,{$recent}\n"       // bad origin state -> skipped
        . "TX,ZZ,dry_van,1000,500,DAT,{$recent}\n"       // bad destination -> skipped
        . "TX,FL,unobtainium,1000,500,DAT,{$recent}\n";  // bad equipment -> skipped

    $response = $this->post(route('control-data.import.rates'), [
        'file' => File::createWithContent('rates.csv', $csv),
    ]);
    $response->assertRedirect(route('control-data.index'));

    $rates = MarketRate::withoutDataMode()->where('is_demo', false)->get();
    expect($rates)->toHaveCount(2)
        ->and($rates->firstWhere('origin_state', 'IL')->rate_cents)->toBe(245000)
        ->and($rates->firstWhere('origin_state', 'TX')->destination_state)->toBe('TN')
        ->and(session('ratesImport')['skipped'])->toBe(3);

    // Lane rebuild ran for the imported rows
    expect(LanePrice::withoutDataMode()->where('is_demo', false)->count())->toBeGreaterThanOrEqual(2);
});

it('imports a diesel csv and serves it as the latest price', function () {
    DataMode::setMode(DataMode::REAL);

    $csv = "week_of,price\n2026-01-05,3.87\n2026-01-12,3.91\n";

    $this->post(route('control-data.import.diesel'), [
        'file' => File::createWithContent('diesel.csv', $csv),
    ])->assertRedirect(route('control-data.index'));

    $latest = DieselPrice::latestNational();
    expect($latest)->not->toBeNull()
        ->and($latest->price_cents_per_gallon)->toBe(391)
        ->and(DieselPrice::withoutDataMode()->where('is_demo', false)->count())->toBe(2)
        ->and(app(App\Services\Market\DieselPriceService::class)->latestCentsPerGallon())->toBe(391);
});

it('imports a weekly lane snapshot with postings and rate-per-mile, and skips re-uploads', function () {
    DataMode::setMode(DataMode::REAL);

    $week = now()->subDays(3)->format('Y-m-d');

    // Load-board style weekly snapshot: lenient headers, postings column,
    // $/mi column, one row without rate (rate = rpm x miles), one row
    // without miles (miles = rate / rpm).
    $csv = "From,To,Equipment,Avg Rate,Miles,Postings,Avg RPM,Board,Week\n"
        . "IL,GA,dry_van,2450.00,717,137,3.42,DAT,{$week}\n"
        . "TX,TN,reefer,,452,64,4.19,Truckstop,{$week}\n"
        . "OH,NC,dry_van,2440.00,,1,3.47,Broker quote,{$week}\n";

    $this->post(route('control-data.import.rates'), [
        'file' => File::createWithContent('week-snapshot.csv', $csv),
    ])->assertRedirect(route('control-data.index'));

    $rates = MarketRate::withoutDataMode()->where('is_demo', false)->get();
    expect($rates)->toHaveCount(3);

    $illinois = $rates->firstWhere('origin_state', 'IL');
    expect($illinois->load_count)->toBe(137)
        ->and($illinois->rpm_cents)->toBe(342)
        ->and($illinois->miles)->toBe(717);

    // rate derived from rpm x miles: 4.19 * 452 = 1893.88 -> 189388 cents
    $texas = $rates->firstWhere('origin_state', 'TX');
    expect($texas->rate_cents)->toBe(189388)
        ->and($texas->load_count)->toBe(64);

    // miles derived from rate / rpm: 2440 / 3.47 = 703
    $ohio = $rates->firstWhere('origin_state', 'OH');
    expect($ohio->miles)->toBe(703);

    // Lane rebuild ran: volume sums the postings per lane
    $lane = LanePrice::withoutDataMode()->where('is_demo', false)
        ->where('origin_state', 'IL')->where('destination_state', 'GA')->first();
    expect($lane)->not->toBeNull()
        ->and((int) $lane->volume)->toBe(137)
        ->and($lane->sample_count)->toBe(1);

    // Re-uploading the identical snapshot double-counts nothing
    $this->post(route('control-data.import.rates'), [
        'file' => File::createWithContent('week-snapshot.csv', $csv),
    ])->assertRedirect(route('control-data.index'));

    expect(MarketRate::withoutDataMode()->where('is_demo', false)->count())->toBe(3)
        ->and(session('ratesImport')['duplicates'])->toBe(3)
        ->and(session('ratesImport')['imported'])->toBe(0);
});

it('feeds the map volume from imported postings and stamps the data as-of date', function () {
    DataMode::setMode(DataMode::REAL);

    $fresh = now()->subDays(2)->toDateString();

    MarketRate::create([
        'origin_state' => 'IL', 'destination_state' => 'GA', 'equipment_type' => 'dry_van',
        'rate_cents' => 245000, 'miles' => 717, 'load_count' => 137,
        'seen_on' => $fresh,
    ]);
    MarketRate::create([
        'origin_state' => 'IL', 'destination_state' => 'OH', 'equipment_type' => 'dry_van',
        'rate_cents' => 138000, 'miles' => 355, 'load_count' => 50,
        'seen_on' => $fresh,
    ]);

    $this->artisan('lanes:rebuild')->assertSuccessful();

    $response = $this->get(route('market.map-data'))->assertOk();

    // 137 + 50 postings, weighted rpm = (3.417*137 + 3.887*50) / 187
    expect($response->json('states.IL.volume'))->toBe(187)
        ->and($response->json('states.IL.rpm_cents'))->toBe(354)
        ->and($response->json('as_of'))->toBe($fresh);
});

it('exports market rates of the active dataset as csv', function () {
    DataMode::force(DataMode::DEMO, function (): void {
        MarketRate::create([
            'origin_state'      => 'IL',
            'destination_state' => 'GA',
            'equipment_type'    => 'dry_van',
            'rate_cents'        => 245000,
            'miles'             => 717,
            'seen_on'           => '2026-01-05',
        ]);
    });
    DataMode::setMode(DataMode::DEMO);

    $response = $this->get(route('control-data.export.rates'));
    $response->assertOk();
    $csv = $response->streamedContent();
    expect($csv)->toContain('origin_state')
        ->and($csv)->toContain('2450.00');

    // The same export in real mode is empty of rows
    DataMode::setMode(DataMode::REAL);
    $response = $this->get(route('control-data.export.rates'));
    $response->assertOk();
    expect(substr_count($response->streamedContent(), "\n"))->toBe(1); // header only
});

it('clears only market data of the active dataset', function () {
    DataMode::force(DataMode::DEMO, function (): void {
        MarketRate::create([
            'origin_state' => 'IL', 'destination_state' => 'GA', 'equipment_type' => 'dry_van',
            'rate_cents' => 245000, 'seen_on' => '2026-01-05',
        ]);
        DieselPrice::create(['week_of' => '2026-01-05', 'region' => 'national', 'price_cents_per_gallon' => 387]);
    });

    DataMode::setMode(DataMode::REAL);
    $this->post(route('control-data.clear'), ['scope' => 'market'])->assertRedirect();

    // Real market data was already empty; demo market data survived
    expect(MarketRate::withoutDataMode()->where('is_demo', true)->count())->toBe(1)
        ->and(DieselPrice::withoutDataMode()->where('is_demo', true)->count())->toBe(1);
});

it('clears a whole dataset but keeps the other one', function () {
    DataMode::force(DataMode::DEMO, fn () => makeLoadInDataset());
    DataMode::force(DataMode::REAL, fn () => makeLoadInDataset());

    expect(Load::withoutDataMode()->count())->toBe(2);

    $this->post(route('control-data.clear'), ['scope' => 'demo'])->assertRedirect();

    expect(Load::withoutDataMode()->where('is_demo', true)->count())->toBe(0)
        ->and(Load::withoutDataMode()->where('is_demo', false)->count())->toBe(1);
});

it('wipes everything but keeps users and settings', function () {
    DataMode::force(DataMode::DEMO, fn () => makeLoadInDataset());
    DataMode::force(DataMode::REAL, fn () => makeLoadInDataset());

    $this->post(route('control-data.clear'), ['scope' => 'all'])->assertRedirect();

    expect(Load::withoutDataMode()->count())->toBe(0)
        ->and(CompanySetting::count())->toBeGreaterThanOrEqual(1)
        ->and(User::count())->toBeGreaterThanOrEqual(1)
        ->and(DataMode::mode())->toBe(DataMode::REAL);
});

it('rebuilds lanes for both datasets on the scheduled command', function () {
    DataMode::force(DataMode::DEMO, function (): void {
        MarketRate::create([
            'origin_state' => 'IL', 'destination_state' => 'GA', 'equipment_type' => 'dry_van',
            'rate_cents' => 245000, 'miles' => 717, 'seen_on' => now()->toDateString(),
        ]);
    });
    DataMode::force(DataMode::REAL, function (): void {
        MarketRate::create([
            'origin_state' => 'TX', 'destination_state' => 'TN', 'equipment_type' => 'reefer',
            'rate_cents' => 189050, 'miles' => 452, 'seen_on' => now()->toDateString(),
        ]);
    });

    $this->artisan('lanes:rebuild')->assertSuccessful();

    expect(LanePrice::withoutDataMode()->where('is_demo', true)->where('origin_state', 'IL')->count())->toBe(1)
        ->and(LanePrice::withoutDataMode()->where('is_demo', false)->where('origin_state', 'TX')->count())->toBe(1);
});

it('seeds the demo dataset tagged as demo and boots in demo mode', function () {
    $this->seed(Database\Seeders\DatabaseSeeder::class);

    expect(DataMode::isDemo())->toBeTrue()
        ->and(Load::withoutDataMode()->where('is_demo', true)->count())->toBe(30)
        ->and(MarketRate::withoutDataMode()->where('is_demo', true)->count())->toBeGreaterThan(50)
        ->and(LanePrice::withoutDataMode()->where('is_demo', true)->count())->toBeGreaterThan(20)
        ->and(DieselPrice::withoutDataMode()->where('is_demo', true)->count())->toBe(16);

    // Switching to real: business pages are empty but render fine
    DataMode::setMode(DataMode::REAL);
    $this->get(route('market.index'))->assertOk();
    expect(Load::count())->toBe(0);
});
