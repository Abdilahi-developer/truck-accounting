<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EquipmentType;
use App\Enums\LoadStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class LoadFactory extends Factory
{
    public function definition(): array
    {
        $loaded = fake()->numberBetween(200, 1200);
        $rate = $loaded * fake()->numberBetween(200, 350); // $2.00–$3.50/loaded mile
        $pickup = fake()->city();
        $pickupState = fake()->stateAbbr();
        $delivery = fake()->city();
        $deliveryState = fake()->stateAbbr();

        return [
            'internal_load_number' => 'TA-' . str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'broker_reference'     => strtoupper(fake()->bothify('??####')),
            'equipment_type'       => fake()->randomElement(EquipmentType::cases()),
            'commodity'            => fake()->randomElement(['General Freight', 'Building Materials', 'Food Products', 'Machinery', 'Paper Goods']),
            'weight_lbs'           => fake()->numberBetween(10000, 45000),

            'pickup_city'          => $pickup,
            'pickup_state'         => $pickupState,
            'pickup_zip'           => fake()->postcode(),
            'pickup_at'            => fake()->dateTimeBetween('-10 days', '+5 days'),

            'delivery_city'        => $delivery,
            'delivery_state'       => $deliveryState,
            'delivery_zip'         => fake()->postcode(),
            'delivery_at'          => fn (array $attrs) => (clone \Illuminate\Support\Carbon::parse($attrs['pickup_at']))->addHours(fake()->numberBetween(8, 48)),

            'loaded_miles'         => $loaded,
            'deadhead_miles'       => fake()->numberBetween(20, 150),

            'rate_cents'           => $rate,
            'driver_pay_cents'     => 0, // filled by LoadCalculator on save
            'my_fee_cents'         => 0,
            'fuel_cost_estimate_cents' => 0,

            'status'               => fake()->randomElement(LoadStatus::cases()),
            'pod_uploaded'         => fake()->boolean(50),
            'notes'                => fake()->optional()->sentence(),
        ];
    }

    public function booked(): static { return $this->state(['status' => LoadStatus::Booked, 'pod_uploaded' => false]); }
    public function delivered(): static { return $this->state(['status' => LoadStatus::Delivered, 'pod_uploaded' => true, 'delivered_at' => now()]); }
    public function cancelled(): static { return $this->state(['status' => LoadStatus::Cancelled]); }
    public function paid(): static { return $this->state(['status' => LoadStatus::Paid, 'pod_uploaded' => true, 'paid_at' => now()]); }

    public function forLane(string $originState, string $destState, int $rateCents, int $loadedMiles): static
    {
        return $this->state([
            'pickup_state' => $originState, 'delivery_state' => $destState,
            'rate_cents' => $rateCents, 'loaded_miles' => $loadedMiles, 'deadhead_miles' => 0,
        ]);
    }
}
