<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\StateZone;
use App\Models\Zone;
use Illuminate\Database\Seeder;

/**
 * Default five-zone US mapping for the Market map's zone view
 * (Settings → Zones re-maps states afterwards; this seeder is idempotent,
 * so it never clobbers user edits when re-run — existing zone rows keep
 * their current colour and state assignments are only inserted, never moved).
 */
class ZoneSeeder extends Seeder
{
    /** @var array<int, array{name: string, color: string, states: array<int, string>}> */
    private const ZONES = [
        // US Census-style five regions, adapted for trucking lanes.
        // Colours follow the app palette: indigo / green / amber / red / cyan.
        ['name' => 'Northeast', 'color' => '#6366f1', 'states' => [
            'CT', 'ME', 'MA', 'NH', 'RI', 'VT', 'NJ', 'NY', 'PA', 'DC',
        ]],
        ['name' => 'Southeast', 'color' => '#22c55e', 'states' => [
            'DE', 'MD', 'WV', 'VA', 'NC', 'SC', 'GA', 'FL', 'KY', 'TN',
            'AL', 'MS', 'AR', 'LA', 'PR',
        ]],
        ['name' => 'Midwest', 'color' => '#f59e0b', 'states' => [
            'OH', 'IN', 'IL', 'MI', 'WI', 'MN', 'IA', 'MO', 'ND', 'SD', 'NE', 'KS',
        ]],
        ['name' => 'Southwest', 'color' => '#ef4444', 'states' => [
            'TX', 'OK', 'NM', 'AZ',
        ]],
        ['name' => 'West', 'color' => '#06b6d4', 'states' => [
            'CO', 'UT', 'WY', 'MT', 'ID', 'NV', 'CA', 'OR', 'WA', 'AK', 'HI',
        ]],
    ];

    public function run(): void
    {
        foreach (self::ZONES as $zone) {
            $model = Zone::query()->firstWhere('name', $zone['name']);

            if ($model === null) {
                $model = Zone::query()->create(['name' => $zone['name'], 'color' => $zone['color']]);
                $this->command?->info("Zone created: {$zone['name']}");
            }

            foreach ($zone['states'] as $state) {
                StateZone::query()->firstOrCreate(
                    ['state' => $state],
                    ['zone_id' => $model->id],
                );
            }
        }
    }
}
