@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Load Board</h1>
            <p class="text-sm text-ink-muted mt-0.5">Drag loads through the pipeline</p>
        </div>
        <a href="{{ route('loads.index') }}" class="btn-secondary btn-sm">Table view</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-3">
        @foreach ($statuses as $status)
            @php $laneLoads = $loads->get($status->value, collect()) @endphp
            <div class="surface-card p-3 flex flex-col" data-status="{{ $status->value }}">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <span class="chip-dot {{ [
                            'booked' => 'bg-info',
                            'in_transit' => 'bg-brand-500',
                            'delivered' => 'bg-warn',
                            'invoiced' => 'bg-ink-subtle',
                            'paid' => 'bg-ok',
                        ][$status->value] ?? 'bg-ink-subtle' }}"></span>
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-ink-muted">{{ $status->label() }}</h3>
                    </div>
                    <span class="text-xs text-ink-subtle">{{ $laneLoads->count() }}</span>
                </div>
                <div class="space-y-2 flex-1 min-h-[200px]">
                    @foreach ($laneLoads as $load)
                        <a href="{{ route('loads.show', $load) }}" class="block surface-card p-3 hover:shadow-lift transition-shadow cursor-pointer">
                            <div class="flex justify-between text-xs">
                                <span class="font-semibold">{{ $load->internal_load_number }}</span>
                                <span class="text-ink-subtle">{{ $load->pickup_at?->format('M j') }}</span>
                            </div>
                            <div class="text-xs text-ink-muted mt-1">{{ $load->pickup_state }} → {{ $load->delivery_state }}</div>
                            <div class="flex justify-between mt-2 text-xs">
                                <span class="text-ink-muted truncate">{{ $load->broker?->name }}</span>
                                <span class="font-medium tabular-nums">{{ money($load->rate_cents) }}</span>
                            </div>
                        </a>
                    @endforeach
                    @if ($laneLoads->isEmpty())
                        <div class="text-center py-8 text-xs text-ink-subtle">No loads</div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
