<?php

declare(strict_types=1);

namespace App\Services\Money;

use App\Enums\InvoiceStatus;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\Load;
use App\Services\Money\LoadCalculator;
use Illuminate\Support\Facades\DB;

/**
 * Auto-generates invoices from delivered loads.
 *
 * Trigger: a load's status flips to Delivered AND a POD file is uploaded.
 * This service:
 *   1. Computes the invoice subtotal (rate + broker-paid accessorials)
 *   2. Allocates the next invoice number from company_settings.invoice_next_number
 *   3. Sets the due date = issue_date + broker.payment_terms_days (or company default)
 *   4. Persists the invoice with status=sent (aging clock starts here)
 *   5. Marks the load invoiced_at + status=invoiced
 *
 * All within a DB transaction — number allocation and load update must
 * commit together or roll back together.
 */
final class InvoiceGenerator
{
    public function __construct(
        private readonly LoadCalculator $calculator,
    ) {}

    public function generateForLoad(Load $load): ?Invoice
    {
        if (! $load->pod_uploaded) {
            return null;
        }
        if ($load->invoice()->exists()) {
            return $load->invoice;
        }

        $company = CompanySetting::current();
        $broker  = $load->broker;

        $analysis = $this->calculator->analyze($load);
        $subtotal = $analysis->gross; // rate + broker-paid accessorials
        $termsDays = $broker?->payment_terms_days ?? $company->default_payment_terms_days;

        return DB::transaction(function () use ($load, $company, $broker, $subtotal, $termsDays): Invoice {
            $number = $company->nextInvoiceNumber();
            $today  = today();
            $due    = $today->copy()->addDays($termsDays);

            $invoice = Invoice::create([
                'number'            => $number,
                'load_id'           => $load->id,
                'broker_id'         => $load->broker_id,
                'status'            => InvoiceStatus::Sent,
                'subtotal_cents'    => $subtotal->cents,
                'tax_cents'         => 0,
                'total_cents'       => $subtotal->cents,
                'amount_paid_cents' => 0,
                'balance_due_cents' => $subtotal->cents,
                'issue_date'        => $today,
                'due_date'          => $due,
                'sent_at'           => now(),
                'created_by'        => auth()->id(),
            ]);

            $load->update([
                'status'      => \App\Enums\LoadStatus::Invoiced,
                'invoiced_at' => now(),
            ]);

            return $invoice;
        });
    }
}
