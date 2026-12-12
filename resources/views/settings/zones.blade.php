@extends('layouts.app')
@section('content')
<div class="space-y-4 max-w-4xl mx-auto">
    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Zone Assignments</h1>
            <p class="text-sm text-ink-muted mt-0.5">Map states to your five operating zones — used by the Market map</p>
        </div>
        <a href="{{ route('settings.index') }}" class="btn-secondary btn-sm">Back to settings</a>
    </div>

    <form method="POST" action="{{ route('settings.zones.update') }}" class="surface-card overflow-hidden">
        @csrf @method('PUT')
        <div class="px-5 pt-4 pb-3 border-b border-border/60">
            <h3 class="section-title">States per Zone</h3>
            <p class="section-sub mt-0.5">Pick the zone each state belongs to. Save to apply.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>State</th><th>Zone</th></tr>
                </thead>
                <tbody>
                    @foreach ($zones as $zone)
                        @forelse ($zone->states->sortBy('state') as $stateRow)
                            <tr>
                                <td class="font-medium">{{ $stateRow->state }}</td>
                                <td>
                                    <select name="states[{{ $stateRow->state }}]" class="input h-9 w-auto">
                                        @foreach ($zones as $z)
                                            <option value="{{ $z->id }}" @selected($z->id === $stateRow->zone_id)>{{ $z->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-ink-muted">No states assigned to {{ $zone->name }} yet.</td></tr>
                        @endforelse
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-border/60 flex justify-end">
            <button class="btn-primary btn-sm">Save Zones</button>
        </div>
    </form>
</div>
@endsection
