@extends('layouts.app')
@section('content')
<div class="space-y-4 max-w-5xl mx-auto">
    <div class="flex items-start justify-between">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold tracking-tight">{{ $invoice->number }}</h1>
                <x-ui.chip :variant="$invoice->status->chipVariant()" dot>{{ $invoice->status->label() }}</x-ui.chip>
                @if ($invoice->isFactored())<x-ui.chip variant="brand">Factored</x-ui.chip>@endif
            </div>
            <p class="text-sm text-ink-muted mt-1">{{ $invoice->broker?->name }} · issued {{ $invoice->issue_date->format('M j, Y') }} · due {{ $invoice->due_date->format('M j, Y') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('invoices.pdf', $invoice) }}" class="btn-secondary btn-sm">PDF</a>
            <form method="POST" action="{{ route('invoices.email', $invoice) }}">@csrf<button class="btn-secondary btn-sm">Email</button></form>
            @if ($invoice->broker?->factoringCompany && ! $invoice->isFactored() && $invoice->status !== \App\Enums\InvoiceStatus::Paid)
                <form method="POST" action="{{ route('invoices.factor', $invoice) }}">@csrf<button class="btn-secondary btn-sm" onclick="return confirm('Send to {{ $invoice->broker->factoringCompany->name }}?')">Send to Factor</button></form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <x-ui.stat label="Total" value="{{ money($invoice->total_cents) }}" />
        <x-ui.stat label="Paid" value="{{ money($invoice->amount_paid_cents) }}" />
        <x-ui.stat label="Balance Due" value="{{ money($invoice->balance_due_cents) }}" />
        <x-ui.stat label="Age" value="{{ $invoice->daysOutstanding() }} days" hint="{{ $invoice->due_date < today() ? $invoice->daysOverdue() . 'd overdue' : 'not overdue' }}" />
    </div>

    @if ($invoice->isFactored())
        <x-ui.panel title="Factoring" subtitle="{{ $invoice->factoringCompany?->name }}">
            <dl class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                <div><dt class="text-ink-muted text-xs">Advance</dt><dd class="tabular-nums font-medium">{{ money($invoice->advance_cents) }}</dd></div>
                <div><dt class="text-ink-muted text-xs">Reserve</dt><dd class="tabular-nums">{{ money($invoice->reserve_cents) }}</dd></div>
                <div><dt class="text-ink-muted text-xs">Factor fee</dt><dd class="tabular-nums text-ink-muted">−{{ money($invoice->factoring_fee_cents) }}</dd></div>
                <div><dt class="text-ink-muted text-xs">Reserve released</dt><dd>{{ $invoice->reserve_released_at?->format('M j, Y') ?? 'Pending' }}</dd></div>
            </dl>
            @if (! $invoice->reserve_released_at)
                <form method="POST" action="{{ route('invoices.release-reserve', $invoice) }}" class="mt-3 flex items-end gap-2">
                    @csrf
                    <div><label class="label">Broker short-pay ($)</label><input type="number" step="0.01" name="broker_short_pay_dollars" value="0" class="input h-9 w-32"></div>
                    <button class="btn-primary btn-sm">Release Reserve</button>
                </form>
            @endif
        </x-ui.panel>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-ui.panel title="Load Details">
            @if ($invoice->loadRecord)
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-ink-muted text-xs">Load</dt><dd class="font-medium">{{ $invoice->loadRecord->internal_load_number }}</dd></div>
                    <div><dt class="text-ink-muted text-xs">Driver</dt><dd>{{ $invoice->loadRecord->driver?->name }}</dd></div>
                    <div><dt class="text-ink-muted text-xs">Pickup</dt><dd>{{ $invoice->loadRecord->pickup_city }}, {{ $invoice->loadRecord->pickup_state }}</dd></div>
                    <div><dt class="text-ink-muted text-xs">Delivery</dt><dd>{{ $invoice->loadRecord->delivery_city }}, {{ $invoice->loadRecord->delivery_state }}</dd></div>
                </dl>
            @else
                <p class="text-sm text-ink-muted">Load not linked.</p>
            @endif
        </x-ui.panel>

        <x-ui.panel title="Payments" subtitle="{{ $invoice->payments->count() }} recorded">
            @if ($invoice->payments->isEmpty())<p class="text-sm text-ink-muted">No payments yet.</p>@else
            <table class="data-table"><thead><tr><th>Date</th><th>Method</th><th class="text-right">Amount</th></tr></thead>
            <tbody>@foreach ($invoice->payments as $p)<tr><td class="text-ink-muted">{{ $p->received_at->format('M j') }}</td><td class="capitalize">{{ $p->method }}</td><td class="text-right tabular-nums">{{ money($p->amount_cents) }}</td></tr>@endforeach</tbody></table>
            @endif
            @if ($invoice->balance_due_cents > 0)
                <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" class="mt-3 grid grid-cols-3 gap-2 items-end">
                    @csrf
                    <div><label class="label">Amount ($)</label><input type="number" step="0.01" name="amount_dollars" class="input h-9" required></div>
                    <div><label class="label">Received</label><input type="date" name="received_at" value="{{ today()->format('Y-m-d') }}" class="input h-9" required></div>
                    <div><label class="label">Method</label><select name="method" class="input h-9"><option value="ach">ACH</option><option value="check">Check</option><option value="quick_pay">Quick Pay</option><option value="other">Other</option></select></div>
                    <div class="col-span-3"><button class="btn-primary btn-sm w-full">Record Payment</button></div>
                </form>
            @endif
        </x-ui.panel>
    </div>
</div>
@endsection
