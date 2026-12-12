@extends('layouts.app')
@section('content')
<div class="space-y-4 max-w-5xl mx-auto">
    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">{{ $broker->name }} — Scorecard</h1>
            <p class="text-sm text-ink-muted mt-1">{{ $loads->count() }} loads all-time</p>
        </div>
        <a href="{{ route('brokers.show', $broker) }}" class="btn-secondary btn-sm">Back to broker</a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <x-ui.stat label="Avg Days to Pay" value="{{ $avgDays ? number_format($avgDays, 1) : '—' }}" hint="from paid invoices" />
        <x-ui.stat label="Avg Rate" value="{{ $avgRate ? money((int) $avgRate) : '—' }}" />
        <x-ui.stat label="Avg RPM" value="{{ $avgRpm ? '$' . number_format($avgRpm, 3) : '—' }}" />
        <x-ui.stat label="Total Loads" value="{{ $loads->count() }}" />
    </div>

    <x-ui.panel title="Load History">
        <table class="data-table">
            <thead><tr><th>Load</th><th>Date</th><th>Lane</th><th class="text-right">Rate</th><th class="text-right">RPM</th><th>Invoice</th><th>Paid</th></tr></thead>
            <tbody>
                @foreach ($loads as $load)
                    <tr>
                        <td class="font-medium">{{ $load->internal_load_number }}</td>
                        <td class="text-ink-muted">{{ $load->pickup_at?->format('M j, Y') }}</td>
                        <td>{{ $load->pickup_state }} → {{ $load->delivery_state }}</td>
                        <td class="text-right tabular-nums">{{ money($load->rate_cents) }}</td>
                        <td class="text-right tabular-nums">{{ $load->loaded_miles > 0 ? rpm($load->rate_cents, $load->loaded_miles) : '—' }}</td>
                        <td>{{ $load->invoice?->number ?? '—' }}</td>
                        <td>@if ($load->invoice && $load->invoice->paid_at)<x-ui.chip variant="ok">{{ $load->invoice->paid_at->diffInDays($load->invoice->issue_date) }}d</x-ui.chip>@elseif($load->invoice)<x-ui.chip variant="warn">Unpaid</x-ui.chip>@else — @endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.panel>
</div>
@endsection
