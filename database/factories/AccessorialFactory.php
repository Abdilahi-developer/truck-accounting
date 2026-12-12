<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccessorialType;
use Illuminate\Database\Eloquent\Factories\Factory;

class AccessorialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type'             => fake()->randomElement(AccessorialType::cases()),
            'description'      => fake()->optional()->sentence(),
            'amount_cents'     => fake()->numberBetween(2500, 50000), // $25–$500
            'paid_by'          => 'broker',
            'passes_to_driver' => fake()->boolean(40),
        ];
    }
}
