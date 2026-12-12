@extends('layouts.app')
@section('content')
<div class="space-y-4 max-w-6xl mx-auto">
    <div class="flex items-start justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">Unit {{ $truck->unit_number }}</h1><p class="text-sm text-ink-muted mt-1">{{ $truck->make_model }} · {{ $truck->year }} · VIN {{ $truck->vin ?? '—' }}</p></div>
        <a href="{{ route('trucks.edit', $truck) }}" class="btn-secondary btn-sm">Edit</a>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <x-ui.stat label="Driver" value="{{ $truck->assignedDriver?->name ?? 'Unassigned' }}" />
        <x-ui.stat label="Total Loads" value="{{ $truck->loads()->count() }}" />
        <x-ui.stat label="YTD Expenses" value="{{ money($yearExpenses) }}" />
        <x-ui.stat label="Trailers" value="{{ $truck->trailers->count() }}" />
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <x-ui.panel title="Registration"><p class="text-sm"><x-ui.chip variant="{{ $truck->registration_expiry && $truck->registration_expiry < today() ? 'danger' : 'ok' }}">{{ $truck->registration_expiry?->format('M j, Y') ?? '—' }}</x-ui.chip></p></x-ui.panel>
        <x-ui.panel title="Insurance"><p class="text-sm"><x-ui.chip variant="{{ $truck->insurance_expiry && $truck->insurance_expiry < today() ? 'danger' : 'ok' }}">{{ $truck->insurance_expiry?->format('M j, Y') ?? '—' }}</x-ui.chip></p></x-ui.panel>
        <x-ui.panel title="IFTA"><p class="text-sm"><x-ui.chip variant="{{ $truck->ifta_expiry && $truck->ifta_expiry < today() ? 'danger' : 'ok' }}">{{ $truck->ifta_expiry?->format('M j, Y') ?? '—' }}</x-ui.chip></p></x-ui.panel>
        <x-ui.panel title="IRP"><p class="text-sm"><x-ui.chip variant="{{ $truck->irp_expiry && $truck->irp_expiry < today() ? 'danger' : 'ok' }}">{{ $truck->irp_expiry?->format('M j, Y') ?? '—' }}</x-ui.chip></p></x-ui.panel>
    </div>
    <x-ui.panel title="Recent Loads">
        @if ($loads->isEmpty())<p class="text-sm text-ink-muted">No loads yet.</p>@else
        <table class="data-table"><thead><tr><th>Load</th><th>Date</th><th>Lane</th><th class="text-right">Rate</th><th>Status</th></tr></thead>
        <tbody>@foreach ($loads as $load)<tr class="cursor-pointer" onclick="window.location='{{ route('loads.show', $load) }}'"><td class="font-medium">{{ $load->internal_load_number }}</td><td class="text-ink-muted">{{ $load->pickup_at?->format('M j') }}</td><td>{{ $load->pickup_state }} → {{ $load->delivery_state }}</td><td class="text-right tabular-nums">{{ money($load->rate_cents) }}</td><td><x-ui.chip :variant="$load->status->chipVariant()">{{ $load->status->label() }}</x-ui.chip></td></tr>@endforeach</tbody></table>
        @endif
    </x-ui.panel>
    <x-ui.panel title="Recent Expenses">
        @if ($expenses->isEmpty())<p class="text-sm text-ink-muted">No expenses recorded.</p>@else
        <table class="data-table"><thead><tr><th>Date</th><th>Category</th><th class="text-right">Amount</th></tr></thead>
        <tbody>@foreach ($expenses as $exp)<tr><td class="text-ink-muted">{{ $exp->incurred_on->format('M j') }}</td><td>{{ $exp->category->label() }}</td><td class="text-right tabular-nums">{{ money($exp->amount_cents) }}</td></tr>@endforeach</tbody></table>
        @endif
    </x-ui.panel>
</div>
@endsection
