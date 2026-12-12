<?php

declare(strict_types=1);

use App\Enums\InvoiceStatus;
use App\Models\Broker;
use App\Models\CompanySetting;
use App\Models\FactoringCompany;
use App\Models\Invoice;
use App\Services\Money\FactoringService;

beforeEach(function () {
    CompanySetting::factory()->create();
    $this->factor = FactoringCompany::factory()->create([
        'advance_percent' => 90.00,
        'reserve_percent' => 10.00,
        'fee_percent'     => 2.500,
    ]);
    $this->broker = Broker::factory()->good()->create(['factoring_company_id' => $this->factor->id]);
    $this->service = app(FactoringService::class);
});

describe('factoring reserve math', function () {

    it('advance + reserve + fee always equals the invoice total', function () {
        $invoice = Invoice::factory()->forBroker($this->broker)->sent()->create([
            'total_cents' => 500000, // $5,000
        ]);

        $factored = $this->service->factor($invoice);

        // advance = 90% of 500k = 450,000
        // fee     = 2.5% of 500k = 12,500
        // reserve = 500k − 450k − 12.5k = 37,500  (residual so the equation balances)
        expect($factored->advance_cents)->toBe(450000)
            ->and($factored->factoring_fee_cents)->toBe(12500)
            ->and($factored->reserve_cents)->toBe(37500)
            ->and($factored->advance_cents + $factored->reserve_cents + $factored->factoring_fee_cents)->toBe(500000)
            ->and($factored->status)->toBe(InvoiceStatus::Factored)
            ->and($factored->factored_at)->not->toBeNull();
    });

    it('records the advance as a payment (so cash-in reflects immediately)', function () {
        $invoice = Invoice::factory()->forBroker($this->broker)->sent()->create(['total_cents' => 500000]);

        $factored = $this->service->factor($invoice);

        $payment = $factored->payments()->where('method', 'factor_advance')->first();
        expect($payment)->not->toBeNull()
            ->and($payment->amount_cents)->toBe(450000)
            ->and($factored->fresh()->amount_paid_cents)->toBe(450000)
            ->and($factored->fresh()->balance_due_cents)->toBe(50000); // 500k − 450k advance
    });

    it('releases the reserve when the broker pays the factor in full', function () {
        $invoice = Invoice::factory()->forBroker($this->broker)->sent()->create(['total_cents' => 500000]);
        $factored = $this->service->factor($invoice);

        // Broker pays the factor the full $5,000. Factor releases the $37,500 reserve to us.
        $released = $this->service->releaseReserve($factored, brokerShortPayCents: 0);

        // The dispatcher's collectible = advance (450k) + reserve (37.5k) = 487.5k.
        // The 12.5k factoring fee is the factor's cut — never collected by us.
        // Invoice is considered fully settled.
        expect($released->reserve_released_at)->not->toBeNull()
            ->and($released->fresh()->status)->toBe(InvoiceStatus::Paid)
            ->and($released->fresh()->amount_paid_cents)->toBe(487500) // 450k + 37.5k
            ->and($released->fresh()->balance_due_cents)->toBe(0);      // settled, fee absorbed
    });

    it('reduces reserve release by broker short-pay', function () {
        $invoice = Invoice::factory()->forBroker($this->broker)->sent()->create(['total_cents' => 500000]);
        $factored = $this->service->factor($invoice);

        // Broker short-pays by $5,000 — factor claws that out of our reserve
        $released = $this->service->releaseReserve($factored, brokerShortPayCents: 5000);

        // reserve = 37,500, short = 5,000 → released = 32,500
        $reservePayment = $released->payments()->where('method', 'factor_reserve')->first();
        expect($reservePayment->amount_cents)->toBe(32500);
    });

    it('is idempotent — factor() twice does not double the advance', function () {
        $invoice = Invoice::factory()->forBroker($this->broker)->sent()->create(['total_cents' => 500000]);

        $first  = $this->service->factor($invoice);
        $second = $this->service->factor($first);

        expect($second->id)->toBe($first->id)
            ->and($second->payments()->where('method', 'factor_advance')->count())->toBe(1);
    });

    it('throws if the invoice has no factoring company attached', function () {
        $noFactorInvoice = Invoice::factory()->forBroker(Broker::factory()->create(['factoring_company_id' => null]))->sent()->create(['total_cents' => 500000]);

        $this->service->factor($noFactorInvoice);
    })->throws(\InvalidArgumentException::class);
});
