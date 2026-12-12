@extends('layouts.app')
@section('content')
<div class="space-y-4">
    <div class="flex items-end justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">Invoices & Aging</h1><p class="text-sm text-ink-muted mt-0.5">{{ $totalOutstanding > 0 ? money($totalOutstanding) . ' outstanding' : 'All clear' }}</p></div>
        <a href="{{ route('invoices.aging.export') }}" class="btn-secondary btn-sm">Export CSV</a>
    </div>

    {{-- Aging buckets summary --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <a href="{{ route('invoices.index', ['bucket' => 'current']) }}" class="surface-card p-4 hover:shadow-lift transition-shadow">
            <p class="stat-label">Current (0–30)</p><p class="stat-value text-ok">{{ money($buckets['current']['total_cents']) }}</p><p class="text-xs text-ink-subtle mt-1">{{ $buckets['current']['count'] }} invoices</p>
        </a>
        <a href="{{ route('invoices.index', ['bucket' => '31_60']) }}" class="surface-card p-4 hover:shadow-lift transition-shadow">
            <p class="stat-label">31–60 days</p><p class="stat-value {{ $buckets['31_60']['total_cents'] > 0 ? 'text-warn' : '' }}">{{ money($buckets['31_60']['total_cents']) }}</p><p class="text-xs text-ink-subtle mt-1">{{ $buckets['31_60']['count'] }} invoices</p>
        </a>
        <a href="{{ route('invoices.index', ['bucket' => '61_90']) }}" class="surface-card p-4 hover:shadow-lift transition-shadow">
            <p class="stat-label">61–90 days</p><p class="stat-value {{ $buckets['61_90']['total_cents'] > 0 ? 'text-warn' : '' }}">{{ money($buckets['61_90']['total_cents']) }}</p><p class="text-xs text-ink-subtle mt-1">{{ $buckets['61_90']['count'] }} invoices</p>
        </a>
        <a href="{{ route('invoices.index', ['bucket' => '90_plus']) }}" class="surface-card p-4 hover:shadow-lift transition-shadow">
            <p class="stat-label">90+ days</p><p class="stat-value {{ $buckets['90_plus']['total_cents'] > 0 ? 'text-danger' : '' }}">{{ money($buckets['90_plus']['total_cents']) }}</p><p class="text-xs text-ink-subtle mt-1">{{ $buckets['90_plus']['count'] }} invoices</p>
        </a>
        <div class="surface-card p-4 bg-danger-bg">
            <p class="stat-label text-danger">Overdue total</p><p class="stat-value text-danger">{{ money($totalOverdue) }}</p><p class="text-xs text-ink-subtle mt-1">past due date</p>
        </div>
    </div>

    <div class="surface-card overflow-hidden">
        @if ($invoices->isEmpty())
            <x-ui.empty-state icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" title="No invoices" description="Invoices auto-generate when you mark a load delivered and upload POD." />
        @else
            <div class="overflow-x-auto"><table class="data-table">
                <thead><tr><th>Invoice</th><th>Broker</th><th>Load</th><th>Issued</th><th>Due</th><th>Age</th><th class="text-right">Total</th><th class="text-right">Balance</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($invoices as $inv)
                        <tr class="cursor-pointer" onclick="window.location='{{ route('invoices.show', $inv) }}'">
                            <td class="font-medium">{{ $inv->number }}</td>
                            <td>{{ $inv->broker?->name }}</td>
                            <td class="text-ink-muted">{{ $inv->loadRecord?->internal_load_number ?? '—' }}</td>
                            <td class="text-ink-muted">{{ $inv->issue_date->format('M j') }}</td>
                            <td class="{{ $inv->due_date < today() && $inv->status !== \App\Enums\InvoiceStatus::Paid ? 'text-danger font-medium' : 'text-ink-muted' }}">{{ $inv->due_date->format('M j') }}</td>
                            <td class="tabular-nums {{ $inv->daysOutstanding() > 90 ? 'text-danger' : ($inv->daysOutstanding() > 30 ? 'text-warn' : 'text-ink-muted') }}">{{ $inv->daysOutstanding() }}d</td>
                            <td class="text-right tabular-nums">{{ money($inv->total_cents) }}</td>
                            <td class="text-right tabular-nums font-medium">{{ money($inv->balance_due_cents) }}</td>
                            <td><x-ui.chip :variant="$inv->status->chipVariant()" dot>{{ $inv->status->label() }}</x-ui.chip></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="px-5 py-3 border-t border-border/60">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>
@endsection
