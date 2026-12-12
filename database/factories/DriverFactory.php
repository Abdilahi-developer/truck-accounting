<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DriverType;
use App\Enums\FeeType;
use App\Enums\PayType;
use Illuminate\Database\Eloquent\Factories\Factory;

class DriverFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement([DriverType::CompanyDriver, DriverType::OwnerOperator]);
        $payType = fake()->randomElement([PayType::Percent, PayType::PerMile, PayType::Flat]);

        return [
            'name'                  => fake()->name(),
            'phone'                 => fake()->phoneNumber(),
            'email'                 => fake()->safeEmail(),
            'type'                  => $type,
            'pay_type'              => $payType,
            'pay_percent'           => $payType === PayType::Percent ? fake()->randomFloat(2, 25, 40) : null,
            'pay_per_mile_cents'    => $payType === PayType::PerMile ? fake()->numberBetween(45, 70) : null,
            'pay_flat_cents'        => $payType === PayType::Flat ? fake()->numberBetween(20000, 35000) : null,
            'dispatch_fee_type'     => $type === DriverType::OwnerOperator ? FeeType::Percent->value : null,
            'dispatch_fee_percent'  => $type === DriverType::OwnerOperator ? fake()->randomFloat(2, 5, 10) : null,
            'dispatch_fee_flat_cents' => $type === DriverType::OwnerOperator ? null : null,
            // Null by default — tests and seeders set it explicitly where needed.
            'minimum_rate_per_mile_cents' => null,
            'cdl_number'            => strtoupper(fake()->bothify('??#######')),
            'cdl_expiry'            => fake()->dateTimeBetween('+1 month', '+4 years')->format('Y-m-d'),
            'medical_card_expiry'   => fake()->dateTimeBetween('+1 month', '+2 years')->format('Y-m-d'),
            'state'                 => fake()->stateAbbr(),
            'active'                => true,
            'notes'                 => fake()->optional()->sentence(),
        ];
    }

    public function companyDriver(): static
    {
        return $this->state(fn () => [
            'type'                  => DriverType::CompanyDriver,
            'dispatch_fee_type'     => null,
            'dispatch_fee_percent'  => null,
        ]);
    }

    public function ownerOperator(): static
    {
        return $this->state(fn () => [
            'type'                  => DriverType::OwnerOperator,
            'dispatch_fee_type'     => FeeType::Percent->value,
            'dispatch_fee_percent'  => 8.00,
        ]);
    }

    public function payPercent(float $pct): static
    {
        return $this->state([
            'pay_type'    => PayType::Percent,
            'pay_percent' => $pct,
            'pay_per_mile_cents' => null,
            'pay_flat_cents' => null,
        ]);
    }

    public function payPerMile(int $centsPerMile): static
    {
        return $this->state([
            'pay_type'            => PayType::PerMile,
            'pay_per_mile_cents'  => $centsPerMile,
            'pay_percent'         => null,
            'pay_flat_cents'      => null,
        ]);
    }

    public function payFlat(int $cents): static
    {
        return $this->state([
            'pay_type'       => PayType::Flat,
            'pay_flat_cents' => $cents,
            'pay_percent'    => null,
            'pay_per_mile_cents' => null,
        ]);
    }

    public function expiredDocs(): static
    {
        return $this->state([
            'cdl_expiry' => today()->subMonth()->format('Y-m-d'),
            'medical_card_expiry' => today()->subWeek()->format('Y-m-d'),
        ]);
    }
}
