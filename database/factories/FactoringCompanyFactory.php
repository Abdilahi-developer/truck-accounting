<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class FactoringCompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'             => fake()->company() . ' Factoring',
            'contact_name'     => fake()->name(),
            'phone'            => fake()->phoneNumber(),
            'email'            => fake()->companyEmail(),
            'advance_percent'  => fake()->randomFloat(2, 85, 95),
            'reserve_percent'  => fn (array $attrs) => round(100 - $attrs['advance_percent'], 2),
            'fee_percent'      => fake()->randomFloat(3, 1.5, 3.5),
            'remit_to'         => fake()->address(),
            'active'           => true,
        ];
    }
}
