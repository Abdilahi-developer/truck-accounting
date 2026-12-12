<?php

declare(strict_types=1);

use App\Enums\InvoiceStatus;
use App\Models\Broker;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Services\Money\AgingService;

beforeEach(function () {
    CompanySetting::factory()->create();
    $this->service = app(AgingService::class);
    $this->broker = Broker::factory()->good()->create();
});

describe('aging buckets', function () {

    it('places a fresh invoice (0–30 days) in the current bucket', function () {
        Invoice::factory()->create([
            'broker_id' => $this->broker->id,
            'status' => InvoiceStatus::Sent,
            'issue_date' => today()->subDays(10),
            'balance_due_cents' => 50000,
        ]);

        $buckets = $this->service->buckets();

        expect($buckets['current']['count'])->toBe(1)
            ->and($buckets['current']['total_cents'])->toBe(50000)
            ->and($buckets['31_60']['count'])->toBe(0)
            ->and($buckets['61_90']['count'])->toBe(0)
            ->and($buckets['90_plus']['count'])->toBe(0);
    });

    it('places a 45-day invoice in the 31–60 bucket', function () {
        Invoice::factory()->create([
            'broker_id' => $this->broker->id,
            'status' => InvoiceStatus::Sent,
            'issue_date' => today()->subDays(45),
            'balance_due_cents' => 75000,
        ]);

        expect($this->service->buckets()['31_60']['count'])->toBe(1)
            ->and($this->service->buckets()['31_60']['total_cents'])->toBe(75000);
    });

    it('places a 75-day invoice in the 61–90 bucket', function () {
        Invoice::factory()->create([
            'broker_id' => $this->broker->id,
            'status' => InvoiceStatus::Sent,
            'issue_date' => today()->subDays(75),
        ]);

        expect($this->service->buckets()['61_90']['count'])->toBe(1);
    });

    it('places a 120-day invoice in the 90+ bucket', function () {
        Invoice::factory()->create([
            'broker_id' => $this->broker->id,
            'status' => InvoiceStatus::Sent,
            'issue_date' => today()->subDays(120),
        ]);

        expect($this->service->buckets()['90_plus']['count'])->toBe(1);
    });

    it('excludes paid invoices from the aging report', function () {
        Invoice::factory()->create([
            'broker_id' => $this->broker->id,
            'status' => InvoiceStatus::Paid,
            'issue_date' => today()->subDays(120),
            'balance_due_cents' => 0,
        ]);

        $buckets = $this->service->buckets();

        expect(collect($buckets)->sum('count'))->toBe(0);
    });
});

describe('totals', function () {

    it('sums total outstanding across all unpaid invoices', function () {
        Invoice::factory()->create(['broker_id' => $this->broker->id, 'status' => InvoiceStatus::Sent,    'balance_due_cents' => 50000]);
        Invoice::factory()->create(['broker_id' => $this->broker->id, 'status' => InvoiceStatus::Partial, 'balance_due_cents' => 25000]);
        Invoice::factory()->create(['broker_id' => $this->broker->id, 'status' => InvoiceStatus::Paid,    'balance_due_cents' => 0]);

        expect($this->service->totalOutstandingCents())->toBe(75000);
    });

    it('sums only overdue balance (past due_date, unpaid)', function () {
        Invoice::factory()->create(['broker_id' => $this->broker->id, 'status' => InvoiceStatus::Sent, 'balance_due_cents' => 30000, 'due_date' => today()->subDays(5)]);
        Invoice::factory()->create(['broker_id' => $this->broker->id, 'status' => InvoiceStatus::Sent, 'balance_due_cents' => 40000, 'due_date' => today()->addDays(10)]); // not overdue yet

        expect($this->service->totalOverdueCents())->toBe(30000);
    });
});

describe('mark overdue', function () {

    it('flips Sent/Partial invoices past their due_date to Overdue', function () {
        $pastDue = Invoice::factory()->create([
            'broker_id' => $this->broker->id,
            'status' => InvoiceStatus::Sent,
            'due_date' => today()->subDays(3),
        ]);
        $notYetDue = Invoice::factory()->create([
            'broker_id' => $this->broker->id,
            'status' => InvoiceStatus::Sent,
            'due_date' => today()->addDays(3),
        ]);

        $count = $this->service->markOverdue();

        expect($count)->toBe(1)
            ->and($pastDue->fresh()->status)->toBe(InvoiceStatus::Overdue)
            ->and($notYetDue->fresh()->status)->toBe(InvoiceStatus::Sent);
    });
});
