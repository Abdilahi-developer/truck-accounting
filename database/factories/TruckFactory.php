<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TruckFactory extends Factory
{
    public function definition(): array
    {
        return [
            'unit_number'           => (string) fake()->numberBetween(100, 999),
            'vin'                   => strtoupper(fake()->regexify('[A-HJ-N-Z0-9]{17}')),
            'plate'                 => strtoupper(fake()->regexify('[A-Z0-9]{7}')),
            'make_model'            => fake()->randomElement(['Freightliner Cascadia', 'Peterbilt 579', 'Kenworth T680', 'Volvo VNL 860']),
            'year'                  => fake()->numberBetween(2018, 2024),
            'registration_expiry'   => fake()->dateTimeBetween('+1 month', '+18 months')->format('Y-m-d'),
            'insurance_expiry'      => fake()->dateTimeBetween('+2 months', '+14 months')->format('Y-m-d'),
            'ifta_expiry'           => fake()->dateTimeBetween('+1 month', '+6 months')->format('Y-m-d'),
            'irp_expiry'            => fake()->dateTimeBetween('+2 months', '+12 months')->format('Y-m-d'),
            'active'                => true,
            'notes'                 => fake()->optional()->sentence(),
        ];
    }
}
