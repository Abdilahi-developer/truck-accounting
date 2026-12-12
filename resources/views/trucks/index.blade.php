@extends('layouts.app')
@section('content')
<div class="space-y-4">
    <div class="flex items-end justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">Trucks & Trailers</h1><p class="text-sm text-ink-muted mt-0.5">{{ $trucks->total() }} trucks, {{ $trailers->count() }} trailers</p></div>
        <a href="{{ route('trucks.create') }}" class="btn-primary btn-sm">+ Add Truck</a>
    </div>
    <form method="GET" class="surface-card p-3 flex gap-2">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search unit #, VIN, plate…" class="input flex-1 h-9">
        <button class="btn-secondary btn-sm">Filter</button>
    </form>
    <div class="surface-card overflow-hidden">
        @if ($trucks->isEmpty())
            <x-ui.empty-state icon="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" title="No trucks" description="Add a truck to start assigning loads." />
        @else
            <div class="overflow-x-auto"><table class="data-table">
                <thead><tr><th>Unit</th><th>Make/Model</th><th>Year</th><th>Driver</th><th>Reg</th><th>Ins</th><th class="text-right">Loads</th></tr></thead>
                <tbody>
                    @foreach ($trucks as $truck)
                        <tr class="cursor-pointer" onclick="window.location='{{ route('trucks.show', $truck) }}'">
                            <td class="font-medium">{{ $truck->unit_number }}</td>
                            <td class="text-ink-muted">{{ $truck->make_model ?? '—' }}</td>
                            <td>{{ $truck->year ?? '—' }}</td>
                            <td>{{ $truck->assignedDriver?->name ?? '—' }}</td>
                            <td><x-ui.chip variant="{{ $truck->registration_expiry && $truck->registration_expiry < today() ? 'danger' : ($truck->registration_expiry && $truck->registration_expiry <= today()->addDays(30) ? 'warn' : 'ok') }}">{{ $truck->registration_expiry?->format('M Y') ?? '—' }}</x-ui.chip></td>
                            <td><x-ui.chip variant="{{ $truck->insurance_expiry && $truck->insurance_expiry < today() ? 'danger' : ($truck->insurance_expiry && $truck->insurance_expiry <= today()->addDays(30) ? 'warn' : 'ok') }}">{{ $truck->insurance_expiry?->format('M Y') ?? '—' }}</x-ui.chip></td>
                            <td class="text-right tabular-nums">{{ $truck->loads_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="px-5 py-3 border-t border-border/60">{{ $trucks->links() }}</div>
        @endif
    </div>

    @if ($trailers->isNotEmpty())
        <div class="surface-card overflow-hidden">
            <div class="px-5 pt-4 pb-3 border-b border-border/60"><h3 class="section-title">Trailers</h3></div>
            <table class="data-table"><thead><tr><th>Unit</th><th>Type</th><th>Plate</th><th>Assigned to</th></tr></thead>
            <tbody>@foreach ($trailers as $trailer)<tr><td class="font-medium">{{ $trailer->unit_number }}</td><td>{{ $trailer->type->label() }}</td><td>{{ $trailer->plate ?? '—' }}</td><td class="text-ink-muted">{{ $trailer->assignedTruck?->unit_number ?? '—' }}</td></tr>@endforeach</tbody></table>
        </div>
    @endif
</div>
@endsection
