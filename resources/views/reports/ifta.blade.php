@extends('layouts.app')
@section('content')
<div class="space-y-4">
    <div class="flex items-end justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">IFTA Quarterly Summary</h1><p class="text-sm text-ink-muted mt-0.5">Year {{ $year }} · Q{{ $quarter }}</p></div>
        <form method="GET" class="flex gap-2">
            <input type="number" name="year" value="{{ $year }}" min="2020" class="input h-9 w-24">
            <select name="quarter" class="input h-9"><option value="1" @selected($quarter===1)>Q1</option><option value="2" @selected($quarter===2)>Q2</option><option value="3" @selected($quarter===3)>Q3</option><option value="4" @selected($quarter===4)>Q4</option></select>
            <button class="btn-secondary btn-sm">Run</button>
        </form>
    </div>

    <div class="surface-card p-4 rounded-lg bg-info-bg text-info text-sm">
        This produces the INPUTS your accountant needs for the IFTA return: miles per state and fuel gallons per state. State tax rates change quarterly and are applied by your accountant or IFTA filing software.
    </div>

    <x-ui.panel title="Miles + Fuel by State">
        @if ($summary->isEmpty())<p class="text-sm text-ink-muted">No loads or fuel expenses in this quarter.</p>@else
        <table class="data-table"><thead><tr><th>State</th><th class="text-right">Miles</th><th class="text-right">Gallons</th><th class="text-right">MPG</th><th class="text-right">Fuel Cost</th></tr></thead>
        <tbody>@foreach ($summary as $row)<tr><td class="font-medium">{{ $row['state'] }}</td><td class="text-right tabular-nums">{{ number_format($row['miles']) }}</td><td class="text-right tabular-nums">{{ $row['gallons'] ? number_format($row['gallons']) : '—' }}</td><td class="text-right tabular-nums">{{ $row['mpg'] ?? '—' }}</td><td class="text-right tabular-nums text-ink-muted">{{ $row['fuel_cost'] ? money($row['fuel_cost']) : '—' }}</td></tr>@endforeach</tbody>
            @php $totalMiles = $summary->sum('miles'); $totalGallons = $summary->sum('gallons'); $totalCost = $summary->sum('fuel_cost'); @endphp
            <tfoot><tr class="border-t-2 border-border font-semibold"><td>TOTALS</td><td class="text-right tabular-nums">{{ number_format($totalMiles) }}</td><td class="text-right tabular-nums">{{ number_format($totalGallons) }}</td><td class="text-right tabular-nums">{{ $totalGallons > 0 ? number_format($totalMiles / $totalGallons, 2) : '—' }}</td><td class="text-right tabular-nums">{{ money($totalCost) }}</td></tr></tfoot>
        </table>
        @endif
    </x-ui.panel>
</div>
@endsection
