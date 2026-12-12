@extends('layouts.app')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Loads</h1>
            <p class="text-sm text-ink-muted mt-0.5">{{ $loads->total() }} loads · sortable, filterable</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('loads.kanban') }}" class="btn-secondary btn-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/>
                </svg>
                Kanban
            </a>
            <a href="{{ route('loads.create') }}" class="btn-primary btn-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                New Load
            </a>
        </div>
    </div>

    {{-- Filter bar --}}
    <form method="GET" class="surface-card p-3 flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search load #, reference, city…" class="input flex-1 min-w-[200px] h-9">
        <select name="status" class="input h-9 w-auto">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="broker_id" class="input h-9 w-auto">
            <option value="">All brokers</option>
            @foreach ($brokers as $broker)
                <option value="{{ $broker->id }}" @selected(($filters['broker_id'] ?? '') == $broker->id)>{{ $broker->name }}</option>
            @endforeach
        </select>
        <select name="driver_id" class="input h-9 w-auto">
            <option value="">All drivers</option>
            @foreach ($drivers as $driver)
                <option value="{{ $driver->id }}" @selected(($filters['driver_id'] ?? '') == $driver->id)>{{ $driver->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-secondary btn-sm">Filter</button>
        <a href="{{ route('loads.index') }}" class="btn-ghost btn-sm">Clear</a>
    </form>

    {{-- Table --}}
    <div class="surface-card overflow-hidden">
        @if ($loads->isEmpty())
            <x-ui.empty-state
                icon="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"
                title="No loads yet"
                description="Book your first load to start tracking revenue, driver pay, and profit."
                :action="null"
            />
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            @php
                                $sort = $filters['sort'] ?? 'pickup_at';
                                $dir = ($filters['dir'] ?? 'desc') === 'asc' ? 'desc' : 'asc';
                                $sortLink = fn($col) => route('loads.index', array_merge($filters, ['sort' => $col, 'dir' => $dir]));
                            @endphp
                            <th><a href="{{ $sortLink('internal_load_number') }}" class="hover:text-ink inline-flex items-center gap-1">Load @if($sort==='internal_load_number'){{ $dir === 'asc' ? '↑' : '↓' }}@endif</a></th>
                            <th>Lane</th>
                            <th>Broker</th>
                            <th>Driver</th>
                            <th>Truck</th>
                            <th class="text-right"><a href="{{ $sortLink('rate_cents') }}" class="hover:text-ink">Rate</a></th>
                            <th>RPM</th>
                            <th>Miles</th>
                            <th><a href="{{ $sortLink('pickup_at') }}" class="hover:text-ink">Pickup</a></th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($loads as $load)
                            <tr class="cursor-pointer" onclick="window.location='{{ route('loads.show', $load) }}'">
                                <td class="font-medium">
                                    {{ $load->internal_load_number }}
                                    @if ($load->broker_reference)
                                        <div class="text-xs text-ink-subtle">{{ $load->broker_reference }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-ink-muted">
                                    <div>{{ $load->pickup_state ?? '—' }} → {{ $load->delivery_state ?? '—' }}</div>
                                    @if ($load->pickup_city)
                                        <div class="text-xs text-ink-subtle">{{ $load->pickup_city }} → {{ $load->delivery_city }}</div>
                                    @endif
                                </td>
                                <td>{{ $load->broker?->name ?? '—' }}
                                    @if ($load->broker)
                                        <div class="text-xs">
                                            <x-ui.chip :variant="$load->broker->rating->chipVariant()">{{ $load->broker->rating->label() }}</x-ui.chip>
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $load->driver?->name ?? '—' }}</td>
                                <td>{{ $load->truck?->unit_number ?? '—' }}</td>
                                <td class="text-right font-medium tabular-nums">{{ money($load->rate_cents) }}</td>
                                <td class="tabular-nums">{{ $load->loaded_miles > 0 ? rpm($load->rate_cents, $load->loaded_miles) : '—' }}</td>
                                <td class="tabular-nums text-ink-muted">{{ miles($load->loaded_miles) }}</td>
                                <td class="whitespace-nowrap text-ink-muted">{{ $load->pickup_at?->format('M j') ?? '—' }}</td>
                                <td><x-ui.chip :variant="$load->status->chipVariant()" dot>{{ $load->status->label() }}</x-ui.chip></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-border/60">
                {{ $loads->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
