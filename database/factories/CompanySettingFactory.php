<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CompanySettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_name'                => fake()->company() . ' Dispatch',
            'mc_number'                   => 'MC-' . fake()->numberBetween(100000, 999999),
            'dot_number'                  => (string) fake()->numberBetween(1000000, 9999999),
            'address_line_1'              => fake()->streetAddress(),
            'city'                        => fake()->city(),
            'state'                       => fake()->stateAbbr(),
            'zip'                         => fake()->postcode(),
            'phone'                       => fake()->phoneNumber(),
            'email'                       => fake()->companyEmail(),
            'invoice_prefix'              => 'INV',
            'invoice_padding'             => 5,
            'invoice_next_number'         => 1,
            'default_dispatch_fee_cents'  => 0,
            'default_dispatch_fee_type'   => \App\Enums\FeeType::Percent->value,
            'default_payment_terms_days'  => 30,
            'factoring_enabled'           => false,
            'remit_to'                    => fake()->address(),
        ];
    }
}
