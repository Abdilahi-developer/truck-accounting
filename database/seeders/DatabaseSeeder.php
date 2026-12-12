<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\DataMode;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ZoneSeeder::class,           // configuration — shared by both datasets
            TruckAccountingSeeder::class, // demo business data (loads, brokers, drivers…)
            MarketDemoSeeder::class,      // demo market rates + diesel history + lane rebuild
        ]);

        // A seeded install boots in DEMO mode so it showcases out of the box.
        // Switch to your real (empty) dataset any time on the Control Data page.
        DataMode::setMode(DataMode::DEMO);
    }
}
