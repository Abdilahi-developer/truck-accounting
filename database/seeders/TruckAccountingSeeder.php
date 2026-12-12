<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\BrokerRating;
use App\Enums\DriverType;
use App\Enums\ExpenseCategory;
use App\Enums\FeeType;
use App\Enums\LoadStatus;
use App\Enums\PayType;
use App\Models\Accessorial;
use App\Models\Broker;
use App\Models\CompanySetting;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\FactoringCompany;
use App\Models\Load;
use App\Models\Truck;
use App\Models\Trailer;
use App\Models\User;
use App\Services\Money\LoadCalculator;
use App\Support\DataMode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class TruckAccountingSeeder extends Seeder
{
    // Realistic US trucking cities + states
    private const CITIES = [
        ['Chicago', 'IL'], ['Atlanta', 'GA'], ['Dallas', 'TX'], ['Houston', 'TX'],
        ['Memphis', 'TN'], ['Indianapolis', 'IN'], ['Columbus', 'OH'], ['Charlotte', 'NC'],
        ['Phoenix', 'AZ'], ['Denver', 'CO'], ['Kansas City', 'MO'], ['Nashville', 'TN'],
        ['St. Louis', 'MO'], ['Detroit', 'MI'], ['Newark', 'NJ'], ['Jacksonville', 'FL'],
        ['Los Angeles', 'CA'], ['Seattle', 'WA'], ['Salt Lake City', 'UT'], ['Omaha', 'NE'],
    ];

    private array $companyDrivers = [];
    private array $ownerOperators = [];
    private array $brokers = [];
    private array $trucks = [];

    public function run(): void
    {
        // Everything this seeder creates is DEMO showcase data, no matter which
        // dataset is active — force() tags every row is_demo = true.
        DataMode::force(DataMode::DEMO, fn () => $this->seedDemoDataset());
    }

    private function seedDemoDataset(): void
    {
        $this->command->info('Seeding Truck Accounting & Analyzing demo data...');

        // Owner user
        User::factory()->create([
            'name' => 'Alex Dispatcher',
            'email' => 'owner@example.com',
            'password' => bcrypt('password'),
            'role' => \App\Enums\Role::Owner->value,
        ]);
        User::factory()->create(['name' => 'Jamie Dispatch', 'email' => 'dispatch@example.com', 'role' => \App\Enums\Role::Dispatcher->value]);
        User::factory()->create(['name' => 'Pat Accounting', 'email' => 'accounting@example.com', 'role' => \App\Enums\Role::Accountant->value]);

        // Company settings
        CompanySetting::factory()->create([
            'company_name' => 'Apex Dispatch LLC',
            'mc_number' => 'MC-' . fake()->numberBetween(700000, 999999),
            'dot_number' => (string) fake()->numberBetween(1000000, 9999999),
        ]);

        // Factoring company
        $factor = FactoringCompany::factory()->create(['name' => 'Triumph Business Capital', 'advance_percent' => 90, 'reserve_percent' => 10, 'fee_percent' => 2.5]);

        // 10 brokers
        $this->brokers = Broker::factory()->count(10)->create()->each(function ($b) use ($factor) {
            // 70% factoring approved, 80% good, 15% watch, 5% blocked
            $b->update([
                'factoring_approved' => fake()->boolean(70),
                'factoring_company_id' => $b->factoring_approved ? $factor->id : null,
                'rating' => fake()->randomElement([
                    BrokerRating::Good, BrokerRating::Good, BrokerRating::Good, BrokerRating::Good,
                    BrokerRating::Watch, BrokerRating::Watch, BrokerRating::Watch,
                    BrokerRating::Blocked, BrokerRating::Good, BrokerRating::Good,
                ]),
            ]);
        })->all();

        // 6 drivers: 3 company + 3 owner operators
        $this->companyDrivers = Driver::factory()->companyDriver()->count(3)->create([
            'pay_type' => fake()->randomElement([PayType::Percent, PayType::Percent, PayType::PerMile]),
        ])->each(function ($d) {
            $d->update(['pay_percent' => $d->pay_type === PayType::Percent ? fake()->randomFloat(2, 28, 35) : null]);
        })->all();

        $this->ownerOperators = Driver::factory()->ownerOperator()->count(3)->create([
            'pay_percent' => fake()->randomFloat(2, 88, 92),
            'dispatch_fee_type' => FeeType::Percent->value,
            'dispatch_fee_percent' => fake()->randomFloat(2, 6, 10),
            'minimum_rate_per_mile_cents' => fake()->numberBetween(180, 220),
        ])->all();

        // 6 trucks + 6 trailers
        $allDrivers = array_merge($this->companyDrivers, $this->ownerOperators);
        $this->trucks = Truck::factory()->count(6)->create()->each(function ($t, $i) use ($allDrivers) {
            $t->update(['assigned_driver_id' => $allDrivers[$i]->id]);
        })->all();

        foreach ($this->trucks as $truck) {
            Trailer::factory()->create(['assigned_truck_id' => $truck->id, 'unit_number' => 'T-' . $truck->unit_number]);
        }

        // 30 loads across the last 60 days, mixing statuses and drivers
        $calc = app(LoadCalculator::class);
        for ($i = 0; $i < 30; $i++) {
            $driver = fake()->randomElement($allDrivers);
            $broker = fake()->randomElement($this->brokers);
            $truck = collect($this->trucks)->firstWhere('assigned_driver_id', $driver->id);

            [$pickupCity, $pickupState] = fake()->randomElement(self::CITIES);
            [$deliveryCity, $deliveryState] = fake()->randomElement(self::CITIES);
            while ($deliveryState === $pickupState) {
                [$deliveryCity, $deliveryState] = fake()->randomElement(self::CITIES);
            }

            $loadedMiles = fake()->numberBetween(300, 1500);
            $deadhead = fake()->numberBetween(20, 150);
            $rate = (int) ($loadedMiles * fake()->numberBetween(220, 350)); // $2.20–$3.50/mi
            $pickupAt = Carbon::now()->subDays(fake()->numberBetween(0, 60))->setHour(fake()->numberBetween(6, 16));

            // Status based on how old the load is
            $ageDays = $pickupAt->diffInDays(now());
            $status = match (true) {
                $ageDays < 3 => fake()->randomElement([LoadStatus::Booked, LoadStatus::InTransit]),
                $ageDays < 10 => fake()->randomElement([LoadStatus::InTransit, LoadStatus::Delivered, LoadStatus::Invoiced]),
                $ageDays < 30 => fake()->randomElement([LoadStatus::Delivered, LoadStatus::Invoiced, LoadStatus::Invoiced, LoadStatus::Paid]),
                default => fake()->randomElement([LoadStatus::Invoiced, LoadStatus::Paid, LoadStatus::Paid]),
            };

            $load = Load::factory()->for($broker)->for($driver, 'driver')->for($truck, 'truck')->create([
                'pickup_city' => $pickupCity, 'pickup_state' => $pickupState,
                'delivery_city' => $deliveryCity, 'delivery_state' => $deliveryState,
                'loaded_miles' => $loadedMiles, 'deadhead_miles' => $deadhead,
                'rate_cents' => $rate,
                'pickup_at' => $pickupAt,
                'delivery_at' => (clone $pickupAt)->addHours(fake()->numberBetween(8, 48)),
                'status' => $status,
                'pod_uploaded' => in_array($status, [LoadStatus::Delivered, LoadStatus::Invoiced, LoadStatus::Paid]),
                'delivered_at' => in_array($status, [LoadStatus::Delivered, LoadStatus::Invoiced, LoadStatus::Paid]) ? (clone $pickupAt)->addDay() : null,
                'invoiced_at' => in_array($status, [LoadStatus::Invoiced, LoadStatus::Paid]) ? (clone $pickupAt)->addDays(2) : null,
                'paid_at' => $status === LoadStatus::Paid ? (clone $pickupAt)->addDays(fake()->numberBetween(15, 45)) : null,
            ]);

            // Persist derived money via calculator
            $calc->persist($load);

            // 40% chance of accessorials
            if (fake()->boolean(40)) {
                Accessorial::factory()->count(fake()->numberBetween(1, 2))->for($load, 'loadRecord')->create();
            }

            // Expenses per truck (fuel, mostly)
            if (fake()->boolean(80)) {
                Expense::factory()->for($truck, 'truck')->for($driver, 'driver')->create([
                    'category' => ExpenseCategory::Fuel,
                    'amount_cents' => fake()->numberBetween(30000, 80000),
                    'incurred_on' => $pickupAt->toDateString(),
                    'state' => $pickupState,
                    'fuel_gallons' => fake()->numberBetween(50, 200),
                ]);
            }
        }

        $this->command->info('Seeded (demo dataset): 3 users, 10 brokers, 6 drivers (3 company + 3 OO), 6 trucks, 6 trailers, 30 loads, ~30 expenses.');
    }
}
