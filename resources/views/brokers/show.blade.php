@extends('layouts.app')
@section('content')
<div class="space-y-4 max-w-6xl mx-auto">
    <div class="flex items-start justify-between">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold tracking-tight">{{ $broker->name }}</h1>
                <x-ui.chip :variant="$broker->rating->chipVariant()" dot>{{ $broker->rating->label() }}</x-ui.chip>
                @if ($broker->factoring_approved)<x-ui.chip variant="brand">Factoring approved</x-ui.chip>@endif
                @if ($broker->quick_pay_available)<x-ui.chip variant="ok">Quick pay</x-ui.chip>@endif
            </div>
            <p class="text-sm text-ink-muted mt-1">MC {{ $broker->mc_number ?? '—' }} · DOT {{ $broker->dot_number ?? '—' }} · {{ $broker->payment_terms_days }}-day terms</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('brokers.edit', $broker) }}" class="btn-secondary btn-sm">Edit</a>
            <a href="{{ route('brokers.scorecard', $broker) }}" class="btn-secondary btn-sm">Scorecard</a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <x-ui.stat label="Outstanding" value="{{ money($outstanding) }}" />
        <x-ui.stat label="Avg Days to Pay" value="{{ $avgDays ? number_format($avgDays, 1) : '—' }}" />
        <x-ui.stat label="Credit Limit" value="{{ $broker->credit_limit_cents ? money($broker->credit_limit_cents) : '—' }}" />
        <x-ui.stat label="Total Loads" value="{{ $broker->loads()->count() }}" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-ui.panel title="Recent Loads">
            @if ($loads->isEmpty())<p class="text-sm text-ink-muted">No loads yet.</p>@else
            <table class="data-table"><thead><tr><th>Load</th><th>Date</th><th class="text-right">Rate</th><th>Status</th></tr></thead>
            <tbody>@foreach ($loads as $load)<tr class="cursor-pointer" onclick="window.location='{{ route('loads.show', $load) }}'"><td>{{ $load->internal_load_number }}</td><td class="text-ink-muted">{{ $load->pickup_at?->format('M j') }}</td><td class="text-right tabular-nums">{{ money($load->rate_cents) }}</td><td><x-ui.chip :variant="$load->status->chipVariant()">{{ $load->status->label() }}</x-ui.chip></td></tr>@endforeach</tbody></table>
            @endif
        </x-ui.panel>
        <x-ui.panel title="Recent Invoices">
            @if ($invoices->isEmpty())<p class="text-sm text-ink-muted">No invoices yet.</p>@else
            <table class="data-table"><thead><tr><th>Invoice</th><th>Issued</th><th class="text-right">Balance</th><th>Status</th></tr></thead>
            <tbody>@foreach ($invoices as $inv)<tr class="cursor-pointer" onclick="window.location='{{ route('invoices.show', $inv) }}'"><td>{{ $inv->number }}</td><td class="text-ink-muted">{{ $inv->issue_date->format('M j') }}</td><td class="text-right tabular-nums">{{ money($inv->balance_due_cents) }}</td><td><x-ui.chip :variant="$inv->status->chipVariant()">{{ $inv->status->label() }}</x-ui.chip></td></tr>@endforeach</tbody></table>
            @endif
        </x-ui.panel>
    </div>

    @if ($broker->notes)
        <x-ui.panel title="Notes"><p class="text-sm text-ink-muted whitespace-pre-wrap">{{ $broker->notes }}</p></x-ui.panel>
    @endif
</div>
@endsection
