@extends('layouts.app')
@section('content')
<div class="space-y-4">
    <div class="flex items-end justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">Market Intelligence</h1><p class="text-sm text-ink-muted mt-0.5">From your own loads + load board rates + EIA diesel</p></div>
        <div class="flex gap-2 items-center">
            <form method="GET" action="{{ route('market.index') }}" class="flex items-center">
                <label for="market-equipment-filter" class="sr-only">Equipment filter</label>
                <select id="market-equipment-filter" name="equipment" onchange="this.form.submit()"
                        class="input h-9 w-auto py-1 text-xs"
                        title="Filter lanes and the map by equipment">
                    <option value="">All equipment</option>
                    @foreach ($equipment as $e)
                        <option value="{{ $e->value }}" @selected($e->value === $equipmentFilter)>{{ $e->label() }}</option>
                    @endforeach
                </select>
            </form>
            <button onclick="document.getElementById('add-rate').classList.toggle('hidden')" class="btn-secondary btn-sm">+ Add Market Rate</button>
        </div>
    </div>

    {{-- Add rate form (hidden by default) --}}
    <form id="add-rate" method="POST" action="{{ route('market.rates.store') }}" class="hidden surface-card p-4">
        @csrf
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div><label class="label">Origin state *</label><input name="origin_state" class="input" maxlength="2" required></div>
            <div><label class="label">Origin city</label><input name="origin_city" class="input"></div>
            <div><label class="label">Destination state *</label><input name="destination_state" class="input" maxlength="2" required></div>
            <div><label class="label">Destination city</label><input name="destination_city" class="input"></div>
            <div><label class="label">Equipment</label><select name="equipment_type" class="input">@foreach ($equipment as $e)<option value="{{ $e->value }}">{{ $e->label() }}</option>@endforeach</select></div>
            <div><label class="label">Rate ($) *</label><input type="number" step="0.01" name="rate_dollars" class="input" required></div>
            <div><label class="label">Rate / mile ($)</label><input type="number" step="0.01" min="0.25" max="200" name="rate_per_mile" class="input" title="Optional — fills Miles automatically when left blank"></div>
            <div><label class="label">Miles</label><input type="number" name="miles" class="input" title="Leave blank to derive from rate / mile"></div>
            <div><label class="label">Loads (postings)</label><input type="number" min="1" name="load_count" value="1" class="input" title="How many loads this rate represents — use the week’s postings for the lane"></div>
            <div><label class="label">Seen on</label><input type="date" name="seen_on" value="{{ today()->format('Y-m-d') }}" class="input" required></div>
            <div><label class="label">Source (DAT, Truckstop…)</label><input name="source" class="input"></div>
            <div class="col-span-4 flex justify-end"><button class="btn-primary btn-sm">Save Rate</button></div>
        </div>
        <p class="mt-2 text-[11px] text-ink-subtle">One row per observation: a single posting stays “Loads = 1”; a weekly board report for the lane uses the week’s posting count.</p>
    </form>

    {{-- Top stats --}}
    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
        <x-ui.stat label="Diesel Price" value="{{ money($dieselCpg) }}/gal" hint="latest EIA weekly" />
        <x-ui.stat label="Lanes Tracked" value="{{ $lanes->total() }}" hint="from your loads + market rates" />
        <x-ui.stat label="Best Lane Profit/Day" value="{{ $bestLanes->isNotEmpty() ? money($bestLanes->first()['avg_profit_day']) : '—' }}" hint="{{ $bestLanes->first()['lane'] ?? '' }}" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Best lanes --}}
        <x-ui.panel title="Best Lanes" subtitle="Ranked by profit per day, not raw rate/mile">
            @if ($bestLanes->isEmpty())<p class="text-sm text-ink-muted">Need delivered loads with pickup+delivery dates to rank.</p>@else
            <table class="data-table"><thead><tr><th>Lane</th><th class="text-right">Avg Rate</th><th class="text-right">$/day</th><th class="text-right">RPM</th><th class="text-right">Loads</th></tr></thead>
            <tbody>@foreach ($bestLanes as $lane)<tr><td class="font-medium">{{ $lane['lane'] }}</td><td class="text-right tabular-nums">{{ money($lane['avg_rate']) }}</td><td class="text-right tabular-nums font-semibold text-ok">{{ money($lane['avg_profit_day']) }}</td><td class="text-right tabular-nums">${{ number_format($lane['avg_rpm'], 3) }}</td><td class="text-right">{{ $lane['sample_count'] }}</td></tr>@endforeach</tbody></table>
            @endif
        </x-ui.panel>

        {{-- Inbound/Outbound --}}
        <x-ui.panel title="Inbound / Outbound by State" subtitle="Are you running more out than in?">
            @if ($inOut->isEmpty())<p class="text-sm text-ink-muted">No state data yet.</p>@else
            <table class="data-table"><thead><tr><th>State</th><th class="text-right">Out</th><th class="text-right">In</th><th>Ratio</th></tr></thead>
            <tbody>@foreach ($inOut as $row)<tr><td class="font-medium">{{ $row['state'] }}</td><td class="text-right tabular-nums">{{ $row['outbound'] }}</td><td class="text-right tabular-nums">{{ $row['inbound'] }}</td><td><x-ui.chip variant="{{ $row['ratio'] !== null && $row['ratio'] < 0.5 ? 'warn' : 'neutral' }}">{{ $row['ratio'] !== null ? number_format($row['ratio'], 2) : '—' }}</x-ui.chip></td></tr>@endforeach</tbody></table>
            @endif
        </x-ui.panel>
    </div>

    {{-- All lanes table --}}
    <div class="surface-card overflow-hidden">
        <div class="px-5 pt-4 pb-3 border-b border-border/60"><h3 class="section-title">All Lane Prices</h3><p class="section-sub mt-0.5">Auto-built from your loads + manually entered rates</p></div>
        @if ($lanes->isEmpty())
            <x-ui.empty-state icon="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.487V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" title="No lanes yet" description="Book loads or add market rates to build lane pricing." />
        @else
            <table class="data-table" id="lanes-table">
                <thead><tr><th>Lane</th><th>Equipment</th><th class="text-right">Avg Rate</th><th class="text-right">Min</th><th class="text-right">Max</th><th class="text-right">RPM</th><th class="text-right">Volume</th><th>Last Seen</th></tr></thead>
                <tbody>
                    @foreach ($lanes as $lane)
                        <tr>
                            <td class="font-medium">{{ $lane->origin_state }} → {{ $lane->destination_state }} @if ($lane->origin_city)<span class="text-ink-subtle text-xs">· {{ $lane->origin_city }} → {{ $lane->destination_city }}</span>@endif</td>
                            <td class="text-ink-muted">{{ \App\Enums\EquipmentType::from($lane->equipment_type)->label() }}</td>
                            <td class="text-right tabular-nums font-medium">{{ money($lane->avg_rate_cents) }}</td>
                            <td class="text-right tabular-nums text-ink-muted">{{ money($lane->min_rate_cents) }}</td>
                            <td class="text-right tabular-nums text-ink-muted">{{ money($lane->max_rate_cents) }}</td>
                            <td class="text-right tabular-nums">${{ number_format($lane->avg_rpm, 3) }}</td>
                            <td class="text-right tabular-nums" title="{{ $lane->sample_count }} observation(s)">{{ number_format(max($lane->volume, $lane->sample_count)) }}</td>
                            <td class="text-ink-muted text-xs">{{ $lane->last_seen_at?->format('M j') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-5 py-3 border-t border-border/60">{{ $lanes->links() }}</div>
        @endif
    </div>

    {{-- US map — interactive choropleth (Leaflet + shapes embedded in the app bundle, fully offline) --}}
    <div class="surface-card p-5" id="us-map-card">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="section-title">US Rate Map</h3>
                <p class="section-sub mt-0.5">Hover a state for its numbers · click a state to highlight its lanes in the table above</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($marketAsOf)
                    @php
                        // Weekly routine: green up to ~1.5 weeks, amber up to ~5 weeks
                        // (monthly cadence), red beyond — time to upload a fresh snapshot.
                        $freshVariant = $marketAgeDays <= 10 ? 'ok' : ($marketAgeDays <= 35 ? 'warn' : 'danger');
                        $freshLabel = $marketAsOf->format('M j, Y') . ' · ' . ($marketAgeDays === 0 ? 'today' : ($marketAgeDays === 1 ? '1 day old' : $marketAgeDays . ' days old'));
                    @endphp
                    <x-ui.chip :variant="$freshVariant" dot title="Freshest market observation in the {{ \App\Support\DataMode::mode() }} dataset">Data as of {{ $freshLabel }}</x-ui.chip>
                @else
                    <x-ui.chip variant="neutral" dot>No market data yet</x-ui.chip>
                @endif
                <div class="flex rounded-lg border border-border bg-surface-2 p-0.5" role="group" aria-label="Map colour mode">
                    <button type="button" data-us-map-mode="rpm" aria-pressed="true" class="us-map-mode-btn">Rate / mile</button>
                    <button type="button" data-us-map-mode="volume" aria-pressed="false" class="us-map-mode-btn">Volume</button>
                    <button type="button" data-us-map-mode="zones" aria-pressed="false" class="us-map-mode-btn">Zones</button>
                </div>
            </div>
        </div>

        <div id="us-map"
             class="relative mt-4 h-[28rem] sm:h-[32rem] rounded-lg border border-border overflow-hidden"
             tabindex="0"
             role="region"
             aria-label="Interactive US map coloured by state. Arrow keys pan the map when it is focused."
             data-endpoint="{{ route('market.map-data') }}">
            {{-- Loading state: fixed-height container means no layout jump --}}
            <div data-us-map-loading class="absolute inset-0 z-[1200] grid place-items-center bg-surface-2">
                <div class="flex items-center gap-2 text-sm text-ink-muted">
                    <svg class="h-4 w-4 animate-spin text-ink-subtle" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                    </svg>
                    Loading map…
                </div>
            </div>
            {{-- Error banner (shown by us-map.js when a fetch fails) --}}
            <div data-us-map-error hidden role="alert"
                 class="absolute left-1/2 top-3 z-[1150] w-[min(28rem,90%)] -translate-x-1/2 rounded-lg border border-danger/40 bg-danger-bg px-3 py-2 text-center text-xs text-danger"></div>
            {{-- Legend (rebuilt by us-map.js per mode) --}}
            <div data-us-map-legend
                 class="absolute bottom-3 left-3 z-[1150] rounded-lg border border-border bg-surface/95 px-3 py-2 shadow-pop backdrop-blur-sm"></div>
        </div>

        <p class="section-sub mt-2">
            Volume = market load postings (imported weekly / monthly from your board reports) plus your own booked loads —
            rate / mile is volume-weighted, so busy lanes count more. Data older than 6 months drops off automatically.
            Alaska, Hawaii and Puerto Rico sit at their true positions — zoom out or pan west to reach them.
            Works fully offline: the map shapes ship inside the app itself — no internet, no map tiles needed.
        </p>
    </div>
</div>
@endsection
