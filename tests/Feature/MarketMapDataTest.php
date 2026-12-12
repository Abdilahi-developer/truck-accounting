<?php

declare(strict_types=1);

use App\Models\Broker;
use App\Models\Driver;
use App\Models\LanePrice;
use App\Models\Load;
use App\Models\Truck;
use App\Models\Zone;
use Database\Seeders\ZoneSeeder;

/*
|--------------------------------------------------------------------------
| Market US map — /market/map-data endpoint
|--------------------------------------------------------------------------
| The endpoint feeds the Leaflet choropleth on the Market page. It must
| share the ?equipment= filter with the page, reuse LaneService for
| in/out counts, and always return zone info so the zone view can colour
| every assigned state.
*/

it('redirects guests away from the map data endpoint', function () {
    auth()->logout();

    $this->get(route('market.map-data'))->assertRedirect(route('login'));
});

it('returns empty states and no zones when the database is empty', function () {
    $response = $this->get(route('market.map-data'))->assertOk();

    expect($response->json('states'))->toBe([])
        ->and($response->json('zones'))->toBe([]);
});

it('computes weighted rpm, volume, inbound, outbound, ratio and zone per state', function () {
    $this->seed(ZoneSeeder::class);

    // Lane prices originating in TX (dry van).
    // Weighted rpm = (2.00*10 + 3.00*30) / 40 = 2.75 $/mi -> 275 cents.
    LanePrice::create([
        'origin_state' => 'TX', 'destination_state' => 'CA', 'equipment_type' => 'dry_van',
        'avg_rate_cents' => 280000, 'avg_rpm' => 2.0, 'sample_count' => 10, 'last_seen_at' => now(),
    ]);
    LanePrice::create([
        'origin_state' => 'TX', 'destination_state' => 'NM', 'equipment_type' => 'dry_van',
        'avg_rate_cents' => 320000, 'avg_rpm' => 3.0, 'sample_count' => 30, 'last_seen_at' => now(),
    ]);

    // My own loads touching TX: 4 out, 1 in -> ratio 0.25.
    foreach (range(1, 4) as $i) {
        createLoad(['pickup_state' => 'TX', 'delivery_state' => 'CA']);
    }
    createLoad(['pickup_state' => 'OK', 'delivery_state' => 'TX']);

    $response = $this->get(route('market.map-data'))->assertOk();

    $southwest = Zone::query()->where('name', 'Southwest')->first();

    expect($response->json('states.TX'))->toBe([
        'rpm_cents' => 275,
        'volume'    => 40,
        'inbound'   => 1,
        'outbound'  => 4,
        'ratio'     => 0.25,
        'zone_id'   => $southwest->id,
    ]);
});

it('applies the equipment filter to lane metrics but not to load counts', function () {
    $this->seed(ZoneSeeder::class);

    LanePrice::create([
        'origin_state' => 'TX', 'destination_state' => 'CA', 'equipment_type' => 'dry_van',
        'avg_rate_cents' => 250000, 'avg_rpm' => 2.0, 'sample_count' => 10, 'last_seen_at' => now(),
    ]);
    LanePrice::create([
        'origin_state' => 'TX', 'destination_state' => 'FL', 'equipment_type' => 'reefer',
        'avg_rate_cents' => 400000, 'avg_rpm' => 4.0, 'sample_count' => 50, 'last_seen_at' => now(),
    ]);

    foreach (range(1, 2) as $i) {
        createLoad(['pickup_state' => 'TX', 'delivery_state' => 'CA']);
    }

    // Unfiltered: (2.00*10 + 4.00*50) / 60 = 3.6667 $/mi -> 367 cents.
    $all = $this->get(route('market.map-data'))->assertOk();
    expect($all->json('states.TX.rpm_cents'))->toBe(367)
        ->and($all->json('states.TX.volume'))->toBe(60)
        ->and($all->json('states.TX.outbound'))->toBe(2);

    // Reefer only: 4.00 $/mi -> 400 cents; volume 50.
    $reefer = $this->get(route('market.map-data', ['equipment' => 'reefer']))->assertOk();
    expect($reefer->json('states.TX.rpm_cents'))->toBe(400)
        ->and($reefer->json('states.TX.volume'))->toBe(50)
        // in/out counts come from your own loads, unfiltered — like the page panel.
        ->and($reefer->json('states.TX.outbound'))->toBe(2);
});

it('weights state rpm by market volume so a weekly snapshot outranks one posting', function () {
    // Lane A: 10 single observed postings at 2.00 $/mi.
    LanePrice::create([
        'origin_state' => 'TX', 'destination_state' => 'CA', 'equipment_type' => 'dry_van',
        'avg_rate_cents' => 280000, 'avg_rpm' => 2.0, 'volume' => 10, 'sample_count' => 10, 'last_seen_at' => now(),
    ]);
    // Lane B: ONE weekly board snapshot standing for 50 postings at 4.00 $/mi.
    LanePrice::create([
        'origin_state' => 'TX', 'destination_state' => 'FL', 'equipment_type' => 'dry_van',
        'avg_rate_cents' => 400000, 'avg_rpm' => 4.0, 'volume' => 50, 'sample_count' => 1, 'last_seen_at' => now(),
    ]);

    $response = $this->get(route('market.map-data'))->assertOk();

    // (2.00*10 + 4.00*50) / 60 = 3.6667 $/mi -> 367 cents; volume 60, not 11.
    expect($response->json('states.TX.rpm_cents'))->toBe(367)
        ->and($response->json('states.TX.volume'))->toBe(60)
        ->and($response->json('as_of'))->not->toBeNull();
});

it('returns null ratio for a state that only receives loads', function () {
    createLoad(['pickup_state' => 'CA', 'delivery_state' => 'NV']);

    $response = $this->get(route('market.map-data'))->assertOk();

    expect($response->json('states.NV'))->toBe([
        'rpm_cents' => null,
        'volume'    => 0,
        'inbound'   => 1,
        'outbound'  => 0,
        'ratio'     => null,
        'zone_id'   => null,
    ]);
});

it('exposes the five zones with id, name and color', function () {
    $this->seed(ZoneSeeder::class);

    $response = $this->get(route('market.map-data'))->assertOk();

    $zones = collect($response->json('zones'));

    expect($zones->count())->toBe(5)
        ->and($zones->pluck('name')->all())->toBe(['Northeast', 'Southeast', 'Midwest', 'Southwest', 'West'])
        ->and($zones->first())->toHaveKeys(['id', 'name', 'color'])
        ->and($zones->pluck('color')->every(fn ($c) => is_string($c) && preg_match('/^#[0-9a-f]{6}$/i', $c) === 1))->toBeTrue();
});

it('includes zone-only states so the zone view can colour every state', function () {
    $this->seed(ZoneSeeder::class);

    $response = $this->get(route('market.map-data'))->assertOk();

    $states = $response->json('states');
    $west = Zone::query()->where('name', 'West')->first();

    // 50 states + DC + PR, all zone-mapped, no market data yet.
    expect(count($states))->toBe(52)
        ->and($states['NV'])->toBe([
            'rpm_cents' => null,
            'volume'    => 0,
            'inbound'   => 0,
            'outbound'  => 0,
            'ratio'     => null,
            'zone_id'   => $west->id,
        ]);
});

it('renders the map and its controls on the market page', function () {
    // One lane so the "All Lane Prices" table (not the empty state) renders.
    LanePrice::create([
        'origin_state' => 'TX', 'destination_state' => 'CA', 'equipment_type' => 'dry_van',
        'avg_rate_cents' => 280000, 'avg_rpm' => 2.5, 'sample_count' => 10, 'last_seen_at' => now(),
    ]);

    $this->get(route('market.index'))
        ->assertOk()
        ->assertSee('id="us-map"', false)
        ->assertSee('data-endpoint="' . route('market.map-data') . '"', false)
        ->assertSee('data-us-map-mode="rpm"', false)
        ->assertSee('data-us-map-mode="volume"', false)
        ->assertSee('data-us-map-mode="zones"', false)
        ->assertSee('id="lanes-table"', false)
        ->assertSee('Loading map', false);
});

/*
 * Helpers -------------------------------------------------------------
 */

function createLoad(array $attributes): Load
{
    $broker = Broker::factory()->create();
    $driver = Driver::factory()->create();
    $truck = Truck::factory()->create();

    return Load::factory()
        ->for($broker)
        ->for($driver, 'driver')
        ->for($truck, 'truck')
        ->create($attributes);
}
