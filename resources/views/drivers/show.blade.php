@extends('layouts.app')
@section('content')
<div class="space-y-4 max-w-6xl mx-auto">
    <div class="flex items-start justify-between">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold tracking-tight">{{ $driver->name }}</h1>
                <x-ui.chip variant="{{ $driver->isOwnerOperator() ? 'brand' : 'neutral' }}">{{ $driver->type->label() }}</x-ui.chip>
                @if (! $driver->active)<x-ui.chip variant="danger">Inactive</x-ui.chip>@endif
            </div>
            <p class="text-sm text-ink-muted mt-1">{{ $driver->phone ?? '—' }} · {{ $driver->email ?? '—' }} · CDL {{ $driver->cdl_number ?? '—' }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('drivers.settlements', $driver) }}" class="btn-secondary btn-sm">Settlements</a>
            <a href="{{ route('drivers.edit', $driver) }}" class="btn-secondary btn-sm">Edit</a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <x-ui.stat label="YTD Earnings" value="{{ money($yearEarnings) }}" />
        <x-ui.stat label="Total Loads" value="{{ $driver->loads()->count() }}" />
        <x-ui.stat label="CDL Expires" value="{{ $driver->cdl_expiry?->format('M j, Y') ?? '—' }}" />
        <x-ui.stat label="Medical Expires" value="{{ $driver->medical_card_expiry?->format('M j, Y') ?? '—' }}" />
    </div>

    @if ($driver->hasExpiringDocuments())
        <div class="rounded-lg p-3 text-sm bg-warn-bg text-warn border border-warn/40 flex items-start gap-2">
            <svg class="h-4 w-4 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <span>Driver has documents expiring within 30 days or already expired.</span>
        </div>
    @endif

    <x-ui.panel title="Pay Configuration">
        <dl class="grid grid-cols-2 md:grid-cols-3 gap-3 text-sm">
            <div><dt class="text-ink-muted text-xs">Pay type</dt><dd>{{ $driver->pay_type->label() }}</dd></div>
            @if ($driver->pay_type === \App\Enums\PayType::Percent)
                <div><dt class="text-ink-muted text-xs">Pay percent</dt><dd>{{ $driver->pay_percent }}%</dd></div>
            @elseif($driver->pay_type === \App\Enums\PayType::PerMile)
                <div><dt class="text-ink-muted text-xs">Pay per mile</dt><dd>${{ number_format($driver->pay_per_mile_cents / 100, 2) }}</dd></div>
            @else
                <div><dt class="text-ink-muted text-xs">Flat per load</dt><dd>${{ number_format($driver->pay_flat_cents / 100, 2) }}</dd></div>
            @endif
            @if ($driver->isOwnerOperator())
                <div><dt class="text-ink-muted text-xs">Dispatch fee</dt><dd>{{ $driver->dispatch_fee_type?->label() }}: {{ $driver->dispatch_fee_type === \App\Enums\FeeType::Percent ? $driver->dispatch_fee_percent . '%' : '$' . number_format($driver->dispatch_fee_flat_cents / 100, 2) }}</dd></div>
            @endif
            <div><dt class="text-ink-muted text-xs">Min rate / mile</dt><dd>{{ $driver->minimum_rate_per_mile_cents ? '$' . number_format($driver->minimum_rate_per_mile_cents / 100, 2) : '—' }}</dd></div>
        </dl>
    </x-ui.panel>

    <x-ui.panel title="Recent Loads">
        @if ($loads->isEmpty())<p class="text-sm text-ink-muted">No loads yet.</p>@else
        <table class="data-table"><thead><tr><th>Load</th><th>Date</th><th>Lane</th><th class="text-right">Rate</th><th class="text-right">Driver Pay</th><th>Status</th></tr></thead>
        <tbody>@foreach ($loads as $load)<tr class="cursor-pointer" onclick="window.location='{{ route('loads.show', $load) }}'"><td class="font-medium">{{ $load->internal_load_number }}</td><td class="text-ink-muted">{{ $load->pickup_at?->format('M j') }}</td><td>{{ $load->pickup_state }} → {{ $load->delivery_state }}</td><td class="text-right tabular-nums">{{ money($load->rate_cents) }}</td><td class="text-right tabular-nums">{{ money($load->driver_pay_cents) }}</td><td><x-ui.chip :variant="$load->status->chipVariant()">{{ $load->status->label() }}</x-ui.chip></td></tr>@endforeach</tbody></table>
        @endif
    </x-ui.panel>
</div>
@endsection
