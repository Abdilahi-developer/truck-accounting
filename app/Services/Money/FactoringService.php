<?php

declare(strict_types=1);

namespace App\Services\Money;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

/**
 * Factoring workflow.
 *
 * When you sell an invoice to a factoring company:
 *   - advance   = advance_percent of total   (paid to you within ~24h)
 *   - reserve   = reserve_percent of total    (held back until broker pays)
 *   - fee       = fee_percent of total        (the factor's cut)
 *
 *   advance + reserve + fee = total   (always)
 *
 * When the broker eventually pays the factor:
 *   - reserve is released to you, minus any short-pay
 *
 * This service handles: send-to-factoring, reserve release.
 */
final class FactoringService
{
    /**
     * Mark an invoice as factored — compute advance, reserve, fee from the
     * factoring company's rates and the invoice total.
     */
    public function factor(Invoice $invoice): Invoice
    {
        // Resolve the factoring company: prefer the invoice's own assignment,
        // fall back to the broker's approved factor.
        $factor = $invoice->factoringCompany ?: $invoice->broker?->factoringCompany;

        if (! $factor) {
            throw new \InvalidArgumentException('Invoice has no factoring company attached.');
        }
        if ($invoice->isFactored()) {
            return $invoice;
        }

        $total = $invoice->total_cents;

        // advance = total × advance% / 100, rounded half-up to cents
        $advanceCents = (int) round($total * ((float) $factor->advance_percent) / 100);
        // fee = total × fee% / 100
        $feeCents = (int) round($total * ((float) $factor->fee_percent) / 100);
        // reserve = total - advance - fee (residual so the equation always balances)
        $reserveCents = $total - $advanceCents - $feeCents;

        return DB::transaction(function () use ($invoice, $factor, $advanceCents, $feeCents, $reserveCents): Invoice {
            // 1. Record the advance as a payment (dashboards show cash in).
            $invoice->payments()->create([
                'amount_cents' => $advanceCents,
                'received_at'  => today(),
                'method'       => 'factor_advance',
                'reference'    => $factor->name . ' advance',
            ]);

            // 2. Recompute balances (this may set status=Partial — fixed in step 3).
            $invoice->recomputeBalance();

            // 3. Factored status wins over Partial — the invoice now lives with the factor.
            //    Must come AFTER recomputeBalance so it isn't overwritten.
            $invoice->forceFill([
                'status'               => InvoiceStatus::Factored,
                'factoring_company_id' => $factor->id,
                'factored_at'          => now(),
                'advance_cents'        => $advanceCents,
                'reserve_cents'        => $reserveCents,
                'factoring_fee_cents'  => $feeCents,
            ])->save();

            return $invoice->fresh();
        });
    }

    /**
     * Release the reserve — called when the broker pays the factor in full.
     *
     * For a factored invoice, the dispatcher's collectible amount is
     * advance + reserve only. The factoring_fee_cents is the factor's cut
     * and is never collected by us. So at reserve release time we:
     *   - record the reserve payment
     *   - zero out balance_due (the fee is "absorbed" by the factor)
     *   - mark the invoice Paid
     *
     * If the broker short-pays, the short amount is clawed from the reserve.
     */
    public function releaseReserve(Invoice $invoice, ?int $brokerShortPayCents = null): Invoice
    {
        if (! $invoice->isFactored() || $invoice->reserve_released_at) {
            return $invoice;
        }

        $reserveToRelease = $invoice->reserve_cents;
        if ($brokerShortPayCents > 0) {
            $reserveToRelease = max(0, $invoice->reserve_cents - $brokerShortPayCents);
        }

        return DB::transaction(function () use ($invoice, $reserveToRelease): Invoice {
            $invoice->update(['reserve_released_at' => now()]);

            if ($reserveToRelease > 0) {
                $invoice->payments()->create([
                    'amount_cents' => $reserveToRelease,
                    'received_at'  => today(),
                    'method'       => 'factor_reserve',
                    'reference'    => $invoice->factoringCompany?->name . ' reserve release',
                ]);
            }

            // Factored invoices are considered fully settled once advance + reserve
            // have been received. The fee portion is never collectible from us —
            // zero out balance and mark Paid.
            $invoice->update([
                'amount_paid_cents' => $invoice->advance_cents + $reserveToRelease,
                'balance_due_cents' => 0,
                'status'            => InvoiceStatus::Paid,
                'paid_at'           => $invoice->paid_at ?? now(),
            ]);

            return $invoice->fresh();
        });
    }
}
