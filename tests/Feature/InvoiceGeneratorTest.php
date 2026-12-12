<?php

declare(strict_types=1);

use App\Enums\InvoiceStatus;
use App\Enums\LoadStatus;
use App\Models\Accessorial;
use App\Models\Broker;
use App\Models\CompanySetting;
use App\Models\Driver;
use App\Models\Load;
use App\Models\Truck;
use App\Services\Money\InvoiceGenerator;

beforeEach(function () {
    CompanySetting::factory()->create();
    $this->broker = Broker::factory()->good()->create(['payment_terms_days' => 30]);
    $this->truck = Truck::factory()->create();
    $this->driver = Driver::factory()->companyDriver()->payPercent(30)->create();
    $this->generator = app(InvoiceGenerator::class);
});

describe('invoice generation', function () {

    it('auto-generates an invoice when a load delivers + POD is uploaded', function () {
        $load = Load::factory()->for($this->broker)->for($this->driver, 'driver')->for($this->truck, 'truck')->delivered()->create([
            'rate_cents' => 250000,
            'pod_uploaded' => true,
            'status' => LoadStatus::Delivered,
        ]);

        $invoice = $this->generator->generateForLoad($load);

        expect($invoice)->not->toBeNull()
            ->and($invoice->status)->toBe(InvoiceStatus::Sent)
            ->and($invoice->subtotal_cents)->toBe(250000)
            ->and($invoice->total_cents)->toBe(250000)
            ->and($invoice->balance_due_cents)->toBe(250000)
            ->and($invoice->amount_paid_cents)->toBe(0)
            ->and($invoice->issue_date->toDateString())->toBe(today()->toDateString())
            ->and($invoice->due_date->toDateString())->toBe(today()->addDays(30)->toDateString())
            ->and($invoice->number)->toStartWith('INV-');

        // Load should now be marked invoiced
        expect($load->fresh()->status)->toBe(LoadStatus::Invoiced)
            ->and($load->fresh()->invoiced_at)->not->toBeNull();
    });

    it('includes broker-paid accessorials in the invoice subtotal', function () {
        $load = Load::factory()->for($this->broker)->for($this->driver, 'driver')->for($this->truck, 'truck')->delivered()->create([
            'rate_cents' => 250000,
            'pod_uploaded' => true,
        ]);
        Accessorial::factory()->for($load, 'loadRecord')->create(['amount_cents' => 15000, 'paid_by' => 'broker', 'passes_to_driver' => false]);
        Accessorial::factory()->for($load, 'loadRecord')->create(['amount_cents' => 20000, 'paid_by' => 'broker', 'passes_to_driver' => true]);

        $invoice = $this->generator->generateForLoad($load);

        // subtotal = 250k rate + 35k broker accessorials = 285k
        expect($invoice->subtotal_cents)->toBe(285000)
            ->and($invoice->total_cents)->toBe(285000);
    });

    it('does NOT include dispatcher-absorbed accessorials in the invoice subtotal', function () {
        $load = Load::factory()->for($this->broker)->for($this->driver, 'driver')->for($this->truck, 'truck')->delivered()->create([
            'rate_cents' => 250000,
            'pod_uploaded' => true,
        ]);
        Accessorial::factory()->for($load, 'loadRecord')->create(['amount_cents' => 10000, 'paid_by' => 'dispatcher', 'passes_to_driver' => false]);

        $invoice = $this->generator->generateForLoad($load);

        // subtotal = 250k only — dispatcher-absorbed accessorials are NOT billed
        expect($invoice->subtotal_cents)->toBe(250000);
    });

    it('refuses to generate an invoice when POD is not uploaded', function () {
        $load = Load::factory()->for($this->broker)->for($this->driver, 'driver')->for($this->truck, 'truck')->create([
            'rate_cents' => 250000,
            'pod_uploaded' => false,
            'status' => LoadStatus::Delivered,
        ]);

        expect($this->generator->generateForLoad($load))->toBeNull();
    });

    it('returns the existing invoice if already generated (idempotent)', function () {
        $load = Load::factory()->for($this->broker)->for($this->driver, 'driver')->for($this->truck, 'truck')->delivered()->create([
            'rate_cents' => 250000,
            'pod_uploaded' => true,
        ]);

        $first = $this->generator->generateForLoad($load);
        $second = $this->generator->generateForLoad($load);

        expect($second->id)->toBe($first->id);
    });

    it('increments the company invoice sequence monotonically', function () {
        $company = CompanySetting::current();
        $startingNumber = $company->invoice_next_number;

        $load1 = Load::factory()->for($this->broker)->for($this->driver, 'driver')->for($this->truck, 'truck')->delivered()->create(['rate_cents' => 250000, 'pod_uploaded' => true]);
        $load2 = Load::factory()->for($this->broker)->for($this->driver, 'driver')->for($this->truck, 'truck')->delivered()->create(['rate_cents' => 250000, 'pod_uploaded' => true]);

        $inv1 = $this->generator->generateForLoad($load1);
        $inv2 = $this->generator->generateForLoad($load2);

        expect($inv1->number)->not->toBe($inv2->number)
            ->and($company->fresh()->invoice_next_number)->toBe($startingNumber + 2);
    });
});
