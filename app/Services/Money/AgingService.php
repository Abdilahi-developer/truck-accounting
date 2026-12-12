<?php

declare(strict_types=1);

namespace App\Services\Money;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Invoice aging — buckets of 0–30, 31–60, 61–90, 90+ days past issue date.
 * Also flips invoices to Overdue via markOverdue() (scheduled daily).
 */
final class AgingService
{
    /** The 30/60/90 buckets, in days from issue date. */
    public const BUCKETS = [
        'current' => [0, 30],
        '31_60'   => [31, 60],
        '61_90'   => [61, 90],
        '90_plus' => [91, PHP_INT_MAX],
    ];

    /**
     * Outstanding invoices bucketed by age, with totals.
     *
     * @return array<string, array{count: int, total_cents: int, invoices: Collection<int, Invoice>}>
     */
    public function buckets(): array
    {
        $outstanding = Invoice::query()
            ->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Partial, InvoiceStatus::Overdue])
            ->with('broker')
            ->orderBy('issue_date')
            ->get();

        $today = today();
        $result = [];

        foreach (self::BUCKETS as $label => [$from, $to]) {
            $inBucket = $outstanding->filter(function (Invoice $inv) use ($today, $from, $to): bool {
                // Carbon 3 signed diff — abs() gives days since issue, either direction.
                $age = (int) abs($inv->issue_date->diffInDays($today));
                return $age >= $from && $age <= $to;
            });
            $result[$label] = [
                'count'      => $inBucket->count(),
                'total_cents'=> $inBucket->sum('balance_due_cents'),
                'invoices'   => $inBucket,
            ];
        }

        return $result;
    }

    /** Total outstanding balance across all unpaid invoices. */
    public function totalOutstandingCents(): int
    {
        return (int) Invoice::query()
            ->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Partial, InvoiceStatus::Overdue])
            ->sum('balance_due_cents');
    }

    /** Total overdue balance (past due_date, not yet paid). */
    public function totalOverdueCents(): int
    {
        return (int) Invoice::query()
            ->where('due_date', '<', today())
            ->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Partial, InvoiceStatus::Overdue])
            ->sum('balance_due_cents');
    }

    /**
     * Daily scheduled job: flip any Sent/Partial invoice past its due_date to Overdue.
     * Returns the count of invoices that transitioned.
     */
    public function markOverdue(): int
    {
        return Invoice::query()
            ->where('due_date', '<', today())
            ->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Partial])
            ->update(['status' => InvoiceStatus::Overdue->value]);
    }
}
