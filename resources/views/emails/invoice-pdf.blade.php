<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; color: #1a1a1a; font-size: 12px; margin: 0; padding: 40px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #4f46e5; padding-bottom: 20px; margin-bottom: 30px; }
        .company { font-size: 18px; font-weight: bold; }
        .meta { text-align: right; font-size: 11px; }
        .invoice-number { font-size: 22px; font-weight: bold; color: #4f46e5; }
        .parties { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .bill-to { font-size: 11px; line-height: 1.6; }
        .bill-to h4 { margin: 0 0 4px; font-size: 10px; text-transform: uppercase; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background: #f4f7fa; text-align: left; padding: 8px; font-size: 10px; text-transform: uppercase; }
        td { padding: 10px 8px; border-bottom: 1px solid #e5e7eb; }
        .totals { width: 300px; margin-left: auto; }
        .totals td { padding: 6px 8px; border: none; }
        .total-row { border-top: 2px solid #1a1a1a; font-weight: bold; font-size: 14px; }
        .remit { margin-top: 30px; padding: 15px; background: #f4f7fa; border-radius: 4px; font-size: 11px; }
        .footer { margin-top: 40px; font-size: 10px; color: #6b7280; text-align: center; border-top: 1px solid #e5e7eb; padding-top: 15px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="company">{{ $invoice->broker?->name ? config('app.name') : 'Dispatch Co.' }}</div>
            @if ($company ?? null)
                <div style="font-size: 11px; margin-top: 4px;">MC {{ $company->mc_number }} · DOT {{ $company->dot_number }}</div>
                <div style="font-size: 11px;">{{ $company->address_line_1 }} {{ $company->city }}, {{ $company->state }} {{ $company->zip }}</div>
            @endif
        </div>
        <div class="meta">
            <div class="invoice-number">{{ $invoice->number }}</div>
            <div>Issued: {{ $invoice->issue_date->format('M j, Y') }}</div>
            <div>Due: {{ $invoice->due_date->format('M j, Y') }}</div>
        </div>
    </div>

    <div class="parties">
        <div class="bill-to">
            <h4>Bill To</h4>
            <div style="font-weight: bold;">{{ $invoice->broker?->name }}</div>
            @if ($invoice->broker?->address)<div>{{ $invoice->broker->address }}</div>@endif
            <div>MC {{ $invoice->broker?->mc_number }}</div>
        </div>
        @if ($invoice->isFactored())
            <div class="bill-to" style="text-align: right;">
                <h4>Factor</h4>
                <div style="font-weight: bold;">{{ $invoice->factoringCompany?->name }}</div>
                <div style="color: #4f46e5;">Send payment to factor per NOA</div>
            </div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th style="text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @if ($invoice->loadRecord)
                <tr>
                    <td>
                        Load {{ $invoice->loadRecord->internal_load_number }} — {{ $invoice->loadRecord->pickup_city }}, {{ $invoice->loadRecord->pickup_state }} → {{ $invoice->loadRecord->delivery_city }}, {{ $invoice->loadRecord->delivery_state }}
                        <br><span style="color: #6b7280;">{{ $invoice->loadRecord->loaded_miles }} loaded miles · {{ $invoice->loadRecord->equipment_type->label() }} · {{ $invoice->loadRecord->commodity }}</span>
                    </td>
                    <td style="text-align: right;">${{ number_format($invoice->loadRecord->rate_cents / 100, 2) }}</td>
                </tr>
                @foreach ($invoice->loadRecord->accessorials->where('paid_by', 'broker') as $acc)
                    <tr>
                        <td>{{ $acc->type->label() }}@if ($acc->description) — {{ $acc->description }}@endif</td>
                        <td style="text-align: right;">${{ number_format($acc->amount_cents / 100, 2) }}</td>
                    </tr>
                @endforeach
            @else
                <tr><td>Invoice</td><td style="text-align: right;">${{ number_format($invoice->subtotal_cents / 100, 2) }}</td></tr>
            @endif
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td style="text-align: right;">${{ number_format($invoice->subtotal_cents / 100, 2) }}</td></tr>
        @if ($invoice->tax_cents > 0)<tr><td>Tax</td><td style="text-align: right;">${{ number_format($invoice->tax_cents / 100, 2) }}</td></tr>@endif
        <tr class="total-row"><td>Total Due</td><td style="text-align: right;">${{ number_format($invoice->total_cents / 100, 2) }}</td></tr>
    </table>

    @if ($invoice->isFactored() && $invoice->factoringCompany)
        <div class="remit">
            <strong>NOTICE OF ASSIGNMENT:</strong> Payment for this invoice is assigned to {{ $invoice->factoringCompany->name }}. Please remit payment directly to the factor at the address below. Do not pay the carrier.
            <br><br>{{ $invoice->factoringCompany->remit_to }}
        </div>
    @elseif ($company ?? null)
        <div class="remit">
            <strong>Remit To:</strong><br>{{ $company->remit_to }}
        </div>
    @endif

    <div class="footer">
        Thank you for your business. Questions? Contact dispatch. · {{ config('app.name') }} · MC {{ $company->mc_number ?? '' }}
    </div>
</body>
</html>
