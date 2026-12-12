@extends('layouts.app')
@section('content')
<div class="space-y-4">
    <div class="flex items-end justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">Profit Report</h1><p class="text-sm text-ink-muted mt-0.5">{{ $from }} → {{ $to }}</p></div>
        <form method="GET" class="flex gap-2">
            <input type="date" name="from" value="{{ $from }}" class="input h-9">
            <input type="date" name="to" value="{{ $to }}" class="input h-9">
            <button class="btn-secondary btn-sm">Run</button>
        </form>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <x-ui.stat label="Revenue" value="{{ money($summary->revenueCents) }}" hint="{{ $summary->loadCount }} loads" />
        <x-ui.stat label="Driver Pay" value="{{ money($summary->driverPayCents) }}" />
        <x-ui.stat label="Expenses" value="{{ money($summary->expenseCents) }}" />
        <x-ui.stat label="Net Profit" value="{{ money($summary->netProfitCents) }}" hint="{{ number_format($summary->marginPercent(), 1) }}% margin" />
    </div>

    <x-ui.panel title="By Truck">
        @if ($byTruck->isEmpty())<p class="text-sm text-ink-muted">No truck data in this period.</p>@else
        <table class="data-table"><thead><tr><th>Truck</th><th class="text-right">Loads</th><th class="text-right">Margin</th><th class="text-right">Expenses</th><th class="text-right">Profit</th></tr></thead>
        <tbody>@foreach ($byTruck as $row)<tr><td class="font-medium">{{ $row['truck_label'] }}</td><td class="text-right">{{ $row['load_count'] }}</td><td class="text-right tabular-nums">{{ money($row['margin_cents']) }}</td><td class="text-right tabular-nums text-ink-muted">{{ money($row['expense_cents']) }}</td><td class="text-right tabular-nums font-semibold {{ $row['profit_cents'] >= 0 ? 'text-ok' : 'text-danger' }}">{{ money($row['profit_cents']) }}</td></tr>@endforeach</tbody></table>
        @endif
    </x-ui.panel>

    <x-ui.panel title="By Driver">
        @if ($byDriver->isEmpty())<p class="text-sm text-ink-muted">No driver data in this period.</p>@else
        <table class="data-table"><thead><tr><th>Driver</th><th class="text-right">Loads</th><th class="text-right">Margin</th><th class="text-right">Expenses</th><th class="text-right">Profit</th></tr></thead>
        <tbody>@foreach ($byDriver as $row)<tr><td class="font-medium">{{ $row['driver_name'] }}</td><td class="text-right">{{ $row['load_count'] }}</td><td class="text-right tabular-nums">{{ money($row['margin_cents']) }}</td><td class="text-right tabular-nums text-ink-muted">{{ money($row['expense_cents']) }}</td><td class="text-right tabular-nums font-semibold {{ $row['profit_cents'] >= 0 ? 'text-ok' : 'text-danger' }}">{{ money($row['profit_cents']) }}</td></tr>@endforeach</tbody></table>
        @endif
    </x-ui.panel>

    <x-ui.panel title="By Broker">
        @if ($byBroker->isEmpty())<p class="text-sm text-ink-muted">No broker data in this period.</p>@else
        <table class="data-table"><thead><tr><th>Broker</th><th class="text-right">Loads</th><th class="text-right">Gross</th><th class="text-right">Margin</th></tr></thead>
        <tbody>@foreach ($byBroker as $row)<tr><td class="font-medium">{{ $row['broker_name'] }}</td><td class="text-right">{{ $row['load_count'] }}</td><td class="text-right tabular-nums">{{ money($row['gross_cents']) }}</td><td class="text-right tabular-nums font-semibold">{{ money($row['margin_cents']) }}</td></tr>@endforeach</tbody></table>
        @endif
    </x-ui.panel>
</div>
@endsection
