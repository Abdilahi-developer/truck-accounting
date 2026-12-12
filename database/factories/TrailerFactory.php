<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TrailerType;
use Illuminate\Database\Eloquent\Factories\Factory;

class TrailerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'unit_number' => 'T-' . fake()->numberBetween(100, 999),
            'type'        => fake()->randomElement(TrailerType::cases()),
            'plate'       => strtoupper(fake()->regexify('[A-Z0-9]{7}')),
            'make_model'  => fake()->randomElement(['Great Dane', 'Wabash', 'Utility', 'Hyundai Translead', 'Stoughton']),
            'year'        => fake()->numberBetween(2016, 2024),
            'active'      => true,
            'notes'       => fake()->optional()->sentence(),
        ];
    }
}
