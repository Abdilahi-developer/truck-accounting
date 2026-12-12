<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ExpenseCategory;
use App\Models\Truck;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'truck_id'    => Truck::factory(),
            'category'    => fake()->randomElement(ExpenseCategory::cases()),
            'description' => fake()->optional()->sentence(),
            'amount_cents'=> fake()->numberBetween(5000, 80000),
            'incurred_on' => fake()->dateTimeBetween('-60 days', 'now')->format('Y-m-d'),
            'state'       => fake()->stateAbbr(),
            'fuel_gallons' => fn (array $attrs) => $attrs['category'] === ExpenseCategory::Fuel->value ? fake()->numberBetween(50, 300) : null,
        ];
    }
}
