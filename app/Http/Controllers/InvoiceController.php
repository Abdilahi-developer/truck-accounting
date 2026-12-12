<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Mail\InvoiceEmail;
use App\Models\Invoice;
use App\Services\Money\AgingService;
use App\Services\Money\FactoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

final class InvoiceController extends Controller
{
    public function __construct(
        private readonly AgingService $aging,
        private readonly FactoringService $factoring,
    ) {}

    public function index(Request $request)
    {
        $query = Invoice::query()->with(['broker', 'loadRecord', 'factoringCompany']);

        $query->when($request->input('status'), fn ($q, $s) => $q->where('status', $s));
        $query->when($request->input('broker_id'), fn ($q, $id) => $q->where('broker_id', $id));

        // Aging bucket filter — portable date-range logic (no DATEDIFF, works on MySQL + SQLite)
        if ($bucket = $request->input('bucket')) {
            $query->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Partial, InvoiceStatus::Overdue]);
            match ($bucket) {
                'current' => $query->where('issue_date', '>=', today()->subDays(30)),
                '31_60'   => $query->whereBetween('issue_date', [today()->subDays(60), today()->subDays(31)]),
                '61_90'   => $query->whereBetween('issue_date', [today()->subDays(90), today()->subDays(61)]),
                '90_plus' => $query->where('issue_date', '<', today()->subDays(90)),
                default   => null,
            };
        }

        $invoices = $query->latest('issue_date')->paginate(25)->withQueryString();
        $buckets = $this->aging->buckets();
        $totalOutstanding = $this->aging->totalOutstandingCents();
        $totalOverdue = $this->aging->totalOverdueCents();

        return view('invoices.index', compact('invoices', 'buckets', 'totalOutstanding', 'totalOverdue'));
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['load.driver', 'load.truck', 'load.accessorials', 'broker.factoringCompany', 'payments', 'factoringCompany']);
        return view('invoices.show', compact('invoice'));
    }

    public function storePayment(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount_dollars' => ['required', 'numeric', 'min:0.01'],
            'received_at' => ['required', 'date'],
            'method' => ['nullable', 'string', 'in:ach,check,quick_pay,factor_advance,factor_reserve,other'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string'],
        ]);

        $invoice->payments()->create([
            'amount_cents' => (int) round(((float) $data['amount_dollars']) * 100),
            'received_at'  => $data['received_at'],
            'method'       => $data['method'] ?? 'other',
            'reference'    => $data['reference'] ?? null,
            'notes'        => $data['notes'] ?? null,
        ]);
        $invoice->recomputeBalance();
        $invoice->save();

        return back()->with('toast', ['type' => 'success', 'message' => "Payment of " . money((int) round(((float) $data['amount_dollars']) * 100)) . " recorded."]);
    }

    public function factor(Invoice $invoice)
    {
        $this->factoring->factor($invoice);
        return back()->with('toast', ['type' => 'success', 'message' => "Invoice sent to factor."]);
    }

    public function releaseReserve(Request $request, Invoice $invoice)
    {
        $shortPay = (int) round(((float) $request->input('broker_short_pay_dollars', 0)) * 100);
        $this->factoring->releaseReserve($invoice, $shortPay);
        return back()->with('toast', ['type' => 'success', 'message' => "Reserve released."]);
    }

    public function downloadPdf(Invoice $invoice)
    {
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('emails.invoice-pdf', compact('invoice'));
        return $pdf->download($invoice->number . '.pdf');
    }

    public function email(Invoice $invoice)
    {
        $to = $invoice->broker?->email;
        if (! $to) {
            return back()->with('toast', ['type' => 'error', 'message' => 'Broker has no email address on file.']);
        }

        Mail::to($to)->queue(new InvoiceEmail($invoice));

        $invoice->update(['sent_at' => $invoice->sent_at ?? now()]);

        return back()->with('toast', ['type' => 'success', 'message' => "Invoice emailed to {$to}."]);
    }

    public function exportAging()
    {
        // CSV export of aging buckets
        $headers = ['Content-Type' => 'text/csv'];
        $callback = function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Invoice', 'Broker', 'Issue Date', 'Due Date', 'Age (days)', 'Status', 'Balance Due']);
            foreach ($this->aging->buckets() as $label => $bucket) {
                foreach ($bucket['invoices'] as $inv) {
                    fputcsv($out, [
                        $inv->number,
                        $inv->broker?->name,
                        $inv->issue_date->format('Y-m-d'),
                        $inv->due_date->format('Y-m-d'),
                        $inv->daysOutstanding(),
                        $inv->status->label(),
                        money($inv->balance_due_cents),
                    ]);
                }
            }
            fclose($out);
        };
        return response()->stream($callback, 200, $headers)->withHeaders([
            'Content-Disposition' => 'attachment; filename="aging-' . today()->toDateString() . '.csv"',
        ]);
    }
}
