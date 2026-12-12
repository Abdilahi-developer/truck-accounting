@extends('layouts.app')
@section('content')
<div class="space-y-4">
    <div class="flex items-end justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">1099-NEC Summary</h1><p class="text-sm text-ink-muted mt-0.5">Tax year {{ $year }} · owner operators only</p></div>
        <form method="GET" class="flex gap-2">
            <input type="number" name="year" value="{{ $year }}" min="2020" class="input h-9 w-24">
            <button class="btn-secondary btn-sm">Run</button>
        </form>
    </div>

    <div class="surface-card p-4 rounded-lg bg-info-bg text-info text-sm">
        Company drivers are W-2 employees — they're not on this report. Owner operators are independent contractors who receive a 1099-NEC when you pay them $600+ in a calendar year. EIN/SSN comes from their W-9 on file.
    </div>

    <div class="surface-card overflow-hidden">
        @if ($summary->isEmpty())
            <x-ui.empty-state icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" title="No owner operators" description="Add an owner operator driver to generate 1099 data." />
        @else
            <table class="data-table">
                <thead><tr><th>Driver</th><th>State</th><th class="text-right">Loads</th><th class="text-right">Gross Paid</th><th>Threshold</th></tr></thead>
                <tbody>
                    @foreach ($summary as $row)
                        <tr>
                            <td class="font-medium">{{ $row['driver_name'] }}</td>
                            <td class="text-ink-muted">{{ $row['address'] ?? '—' }}</td>
                            <td class="text-right">{{ $row['load_count'] }}</td>
                            <td class="text-right tabular-nums font-semibold">{{ money($row['gross_cents']) }}</td>
                            <td><x-ui.chip variant="{{ $row['threshold_met'] ? 'ok' : 'neutral' }}">{{ $row['threshold_met'] ? '1099 required' : 'Below $600' }}</x-ui.chip></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
