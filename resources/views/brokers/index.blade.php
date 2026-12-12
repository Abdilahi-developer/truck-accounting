@extends('layouts.app')
@section('content')
<div class="space-y-4">
    <div class="flex items-end justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">Brokers</h1><p class="text-sm text-ink-muted mt-0.5">{{ $brokers->total() }} brokers</p></div>
        <a href="{{ route('brokers.create') }}" class="btn-primary btn-sm">+ Add Broker</a>
    </div>
    <form method="GET" class="surface-card p-3 flex gap-2">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name or MC#…" class="input flex-1 h-9">
        <select name="rating" class="input h-9 w-auto"><option value="">All ratings</option><option value="good">Good</option><option value="watch">Watch</option><option value="blocked">Blocked</option></select>
        <button class="btn-secondary btn-sm">Filter</button>
    </form>
    <div class="surface-card overflow-hidden">
        @if ($brokers->isEmpty())
            <x-ui.empty-state icon="M21 13.255A35.931 35.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" title="No brokers" description="Add your first broker to start booking loads." />
        @else
            <div class="overflow-x-auto"><table class="data-table">
                <thead><tr><th>Broker</th><th>MC#</th><th>Terms</th><th>Rating</th><th class="text-right">Loads</th><th class="text-right">Outstanding</th></tr></thead>
                <tbody>
                    @foreach ($brokers as $broker)
                        <tr class="cursor-pointer" onclick="window.location='{{ route('brokers.show', $broker) }}'">
                            <td class="font-medium">{{ $broker->name }}</td>
                            <td class="text-ink-muted">{{ $broker->mc_number ?? '—' }}</td>
                            <td>{{ $broker->payment_terms_days }}d</td>
                            <td><x-ui.chip :variant="$broker->rating->chipVariant()" dot>{{ $broker->rating->label() }}</x-ui.chip></td>
                            <td class="text-right tabular-nums">{{ $broker->loads_count }}</td>
                            <td class="text-right tabular-nums">{{ money($broker->outstandingBalanceCents()) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="px-5 py-3 border-t border-border/60">{{ $brokers->links() }}</div>
        @endif
    </div>
</div>
@endsection
