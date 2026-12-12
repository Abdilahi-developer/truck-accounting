@extends('layouts.app')
@section('content')
<div class="space-y-4 max-w-5xl mx-auto">
    <div class="flex items-start justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">{{ $driver->name }} — Settlements</h1><p class="text-sm text-ink-muted mt-1">Weekly pay history</p></div>
        <a href="{{ route('drivers.show', $driver) }}" class="btn-secondary btn-sm">Back to driver</a>
    </div>
    <div class="surface-card overflow-hidden">
        @if ($settlements->isEmpty())
            <x-ui.empty-state icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" title="No settlements yet" description="Settlements auto-generate every Sunday evening." />
        @else
            <table class="data-table">
                <thead><tr><th>Week</th><th>Period</th><th class="text-right">Gross</th><th class="text-right">Driver Pay</th><th class="text-right">Deductions</th><th class="text-right">Net</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($settlements as $settlement)
                        <tr>
                            <td class="font-medium">W{{ $settlement->week }} {{ $settlement->year }}</td>
                            <td class="text-ink-muted text-xs">{{ $settlement->period_start->format('M j') }} – {{ $settlement->period_end->format('M j') }}</td>
                            <td class="text-right tabular-nums">{{ money($settlement->gross_cents) }}</td>
                            <td class="text-right tabular-nums">{{ money($settlement->driver_pay_cents) }}</td>
                            <td class="text-right tabular-nums text-danger">−{{ money($settlement->deductions_cents) }}</td>
                            <td class="text-right tabular-nums font-semibold {{ $settlement->net_pay_cents >= 0 ? 'text-ok' : 'text-danger' }}">{{ money($settlement->net_pay_cents) }}</td>
                            <td><x-ui.chip variant="{{ $settlement->status === 'paid' ? 'ok' : ($settlement->status === 'issued' ? 'info' : 'neutral') }}">{{ ucfirst($settlement->status) }}</x-ui.chip></td>
                            <td><a href="{{ route('reports.settlements.pdf', $settlement) }}" class="btn-ghost btn-sm">PDF</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-5 py-3 border-t border-border/60">{{ $settlements->links() }}</div>
        @endif
    </div>
</div>
@endsection
