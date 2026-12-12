<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BrokerRating;
use Illuminate\Database\Eloquent\Factories\Factory;

class BrokerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'                => fake()->company() . ' Logistics',
            'mc_number'           => 'MC-' . fake()->numberBetween(100000, 999999),
            'dot_number'          => (string) fake()->numberBetween(1000000, 9999999),
            'contact_name'        => fake()->name(),
            'phone'               => fake()->phoneNumber(),
            'email'               => fake()->companyEmail(),
            'payment_terms_days'  => fake()->randomElement([15, 30, 30, 30, 45]),
            'rating'              => fake()->randomElement([BrokerRating::Good, BrokerRating::Good, BrokerRating::Watch, BrokerRating::Blocked]),
            'credit_limit_cents'  => fake()->numberBetween(5000000, 50000000),
            'quick_pay_available' => fake()->boolean(30),
            'quick_pay_fee_percent' => fn (array $attrs) => $attrs['quick_pay_available'] ? fake()->numberBetween(1, 3) : null,
            'factoring_approved'  => fake()->boolean(60),
            'notes'               => fake()->optional()->sentence(),
            'address'             => fake()->address(),
        ];
    }

    public function good(): static { return $this->state(['rating' => BrokerRating::Good]); }
    public function watch(): static { return $this->state(['rating' => BrokerRating::Watch]); }
    public function blocked(): static { return $this->state(['rating' => BrokerRating::Blocked]); }
}
