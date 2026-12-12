<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Broker;
use App\Models\CompanySetting;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $total = fake()->numberBetween(50000, 500000); // $500–$5,000
        $paid = fake()->numberBetween(0, $total);

        return [
            'number'           => 'INV-' . str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'broker_id'        => Broker::factory(),
            'status'           => $paid === $total ? InvoiceStatus::Paid : ($paid > 0 ? InvoiceStatus::Partial : InvoiceStatus::Sent),
            'subtotal_cents'   => $total,
            'tax_cents'        => 0,
            'total_cents'      => $total,
            'amount_paid_cents'=> $paid,
            'balance_due_cents'=> $total - $paid,
            'issue_date'       => fake()->dateTimeBetween('-120 days', '-1 day')->format('Y-m-d'),
            'due_date'         => fn (array $attrs) => \Illuminate\Support\Carbon::parse($attrs['issue_date'])->addDays(30)->format('Y-m-d'),
            'sent_at'          => fn (array $attrs) => \Illuminate\Support\Carbon::parse($attrs['issue_date']),
        ];
    }

    public function forBroker(Broker $broker): static
    {
        return $this->for($broker, 'broker');
    }

    public function sent(int $ageDays = 10): static
    {
        return $this->state([
            'status' => InvoiceStatus::Sent,
            'amount_paid_cents' => 0,
            'issue_date' => today()->subDays($ageDays),
            'due_date' => today()->subDays($ageDays)->addDays(30),
        ]);
    }

    public function paid(): static
    {
        $total = 250000;
        return $this->state([
            'status' => InvoiceStatus::Paid,
            'subtotal_cents' => $total,
            'total_cents' => $total,
            'amount_paid_cents' => $total,
            'balance_due_cents' => 0,
            'paid_at' => now(),
        ]);
    }
}
