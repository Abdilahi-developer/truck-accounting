<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\EquipmentType;
use App\Models\DieselPrice;
use App\Models\MarketRate;
use App\Services\Market\LaneService;
use App\Support\DataMode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo dataset for the Market / analytical pages: load-board style lane
 * rates across the country, a national diesel price history, and a lane
 * price rebuild so the US map shows a rich choropleth out of the box.
 *
 * Everything is tagged is_demo = true via DataMode::force().
 */
class MarketDemoSeeder extends Seeder
{
    /** Origin hubs with weights — heavier hubs produce more outbound lanes. */
    private const ORIGINS = [
        ['Chicago', 'IL', 12], ['Dallas', 'TX', 12], ['Atlanta', 'GA', 11], ['Houston', 'TX', 9],
        ['Memphis', 'TN', 8], ['Columbus', 'OH', 8], ['Kansas City', 'MO', 8], ['Indianapolis', 'IN', 7],
        ['Charlotte', 'NC', 7], ['Nashville', 'TN', 7], ['St. Louis', 'MO', 7], ['Phoenix', 'AZ', 6],
        ['Denver', 'CO', 6], ['Jacksonville', 'FL', 6], ['Newark', 'NJ', 6], ['Detroit', 'MI', 5],
        ['Los Angeles', 'CA', 5], ['Salt Lake City', 'UT', 5], ['Omaha', 'NE', 4], ['Seattle', 'WA', 4],
        ['Harrisburg', 'PA', 4], ['Birmingham', 'AL', 4], ['Richmond', 'VA', 3], ['Minneapolis', 'MN', 3],
        ['Portland', 'OR', 3], ['Little Rock', 'AR', 3], ['Wichita', 'KS', 3], ['Fresno', 'CA', 3],
        ['Boise', 'ID', 2], ['Albany', 'NY', 2], ['Knoxville', 'TN', 2], ['Des Moines', 'IA', 2],
        ['Oklahoma City', 'OK', 2], ['Louisville', 'KY', 2], ['Savannah', 'GA', 2], ['Milwaukee', 'WI', 2],
    ];

    /** Destinations tend to be population centers. */
    private const DESTINATIONS = [
        ['Chicago', 'IL'], ['Atlanta', 'GA'], ['Dallas', 'TX'], ['Houston', 'TX'], ['Memphis', 'TN'],
        ['Indianapolis', 'IN'], ['Columbus', 'OH'], ['Charlotte', 'NC'], ['Phoenix', 'AZ'], ['Denver', 'CO'],
        ['Kansas City', 'MO'], ['Nashville', 'TN'], ['St. Louis', 'MO'], ['Detroit', 'MI'], ['Newark', 'NJ'],
        ['Jacksonville', 'FL'], ['Los Angeles', 'CA'], ['Seattle', 'WA'], ['Salt Lake City', 'UT'], ['Omaha', 'NE'],
        ['Harrisburg', 'PA'], ['Birmingham', 'AL'], ['Richmond', 'VA'], ['Minneapolis', 'MN'], ['Portland', 'OR'],
        ['Little Rock', 'AR'], ['Louisville', 'KY'], ['Milwaukee', 'WI'], ['Oklahoma City', 'OK'], ['Knoxville', 'TN'],
        ['Albany', 'NY'], ['Des Moines', 'IA'], ['Wichita', 'KS'], ['Boise', 'ID'], ['Fresno', 'CA'], ['Savannah', 'GA'],
    ];

    /** Typical $/mile band per equipment type. */
    private const RPM_BAND = [
        'dry_van'    => [2.05, 2.85],
        'reefer'     => [2.35, 3.20],
        'flatbed'    => [2.30, 3.10],
        'step_deck'  => [2.40, 3.30],
        'power_only' => [1.95, 2.60],
        'box_truck'  => [1.85, 2.50],
        'hotshot'    => [2.10, 2.95],
    ];

    private const SOURCES = ['DAT', 'DAT', 'DAT', 'Truckstop', 'Truckstop', 'Broker quote'];

    public function run(): void
    {
        DataMode::force(DataMode::DEMO, function (): void {
            $this->seedMarketRates();
            $this->seedDieselHistory();
            $this->rebuildLanes();
        });
    }

    private function seedMarketRates(): void
    {
        $rateCount = 0;
        $equipment = array_column(EquipmentType::cases(), 'value');

        $weightedOrigins = [];
        foreach (self::ORIGINS as [$city, $state, $weight]) {
            $weightedOrigins = array_merge($weightedOrigins, array_fill(0, $weight, [$city, $state]));
        }

        // Deterministic-ish variety without being repetitive: walk origins in
        // weighted order, pair each with 4-6 pseudo-random destinations.
        foreach ($weightedOrigins as [$originCity, $originState]) {
            $destinations = self::DESTINATIONS;
            shuffle($destinations);
            $destinations = array_slice(
                array_values(array_filter($destinations, fn ($d) => $d[1] !== $originState)),
                0,
                random_int(2, 4),
            );

            foreach ($destinations as [$destCity, $destState]) {
                $eq = $equipment[array_rand($equipment)];
                [$rpmLow, $rpmHigh] = self::RPM_BAND[$eq];
                $miles = random_int(180, 1900);
                $rpm = $rpmLow + mt_rand() / mt_getrandmax() * ($rpmHigh - $rpmLow);

                MarketRate::create([
                    'origin_state'      => $originState,
                    'origin_city'       => $originCity,
                    'destination_state' => $destState,
                    'destination_city'  => $destCity,
                    'equipment_type'    => $eq,
                    'rate_cents'        => (int) round($rpm * $miles * 100),
                    'miles'             => $miles,
                    // Weekly board-snapshot style: each row stands for the
                    // lane's postings that week, not just one observation —
                    // this is what makes the map's Volume mode meaningful.
                    'load_count'        => random_int(6, 320),
                    'source'            => self::SOURCES[array_rand(self::SOURCES)],
                    'seen_on'           => Carbon::now()->subDays(random_int(0, 42))->toDateString(),
                    'notes'             => null,
                ]);
                $rateCount++;
            }
        }

        $this->command?->info("Seeded (demo dataset): {$rateCount} market rates across "
            . count(array_unique(array_column(self::ORIGINS, 1))) . ' origin states.');
    }

    private function seedDieselHistory(): void
    {
        // 16 weeks of national on-highway diesel, drifting $3.42 -> $3.87.
        $base = 342;
        for ($week = 15; $week >= 0; $week--) {
            $progress = (15 - $week) / 15; // 0 -> 1
            $cents = (int) round($base + $progress * 45 + random_int(-6, 6));
            DieselPrice::updateOrCreate(
                ['week_of' => Carbon::now()->subWeeks($week)->startOfWeek()->toDateString(), 'region' => 'national'],
                ['price_cents_per_gallon' => $cents],
            );
        }

        $this->command?->info('Seeded (demo dataset): 16 weeks of national diesel prices.');
    }

    private function rebuildLanes(): void
    {
        $lanes = app(LaneService::class)->rebuild();
        $this->command?->info("Rebuilt (demo dataset): {$lanes} lane prices.");
    }
}
