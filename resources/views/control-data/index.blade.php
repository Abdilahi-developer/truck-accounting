@extends('layouts.app')
@section('title', 'Control Data')
@section('content')
@php
    use App\Support\DataMode;

    $activeIsDemo = $isDemo;
    $activeLabel = $activeIsDemo ? 'demo' : 'real';
    $activeVariant = $activeIsDemo ? 'warn' : 'ok';
    $equipmentValues = implode(', ', array_map(fn ($e) => $e->value, $equipment));
    $imported = fn ($result) => $result['imported'] . ' row' . ($result['imported'] === 1 ? '' : 's') . ' imported'
        . ($result['skipped'] > 0 ? ', ' . $result['skipped'] . ' skipped' : '') . '.';
@endphp
<div class="space-y-4 max-w-4xl mx-auto">

    {{-- Page header --}}
    <div class="flex items-end justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Control Data</h1>
            <p class="text-sm text-ink-muted mt-0.5">The data behind every page: switch datasets, upload market files, export or wipe — all in one place.</p>
        </div>
        <x-ui.chip :variant="$activeVariant" dot>{{ DataMode::label() }} active</x-ui.chip>
    </div>

    {{-- ============================================================ --}}
    {{-- 1. Dataset switch                                            --}}
    {{-- ============================================================ --}}
    <x-ui.panel title="Dataset Switch" subtitle="Demo shows realistic sample data for showcasing. Real shows only your actual records — it starts at zero.">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

            {{-- Demo option --}}
            <form method="POST" action="{{ route('control-data.mode') }}"
                  class="rounded-xl border {{ $activeIsDemo ? 'border-warn bg-warn-bg/50' : 'border-border bg-surface-2' }} p-4">
                @csrf
                <input type="hidden" name="mode" value="demo">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="grid h-8 w-8 place-items-center rounded-lg {{ $activeIsDemo ? 'bg-warn/20 text-warn' : 'bg-surface-3 text-ink-muted' }}">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-ink">Demo data</p>
                            <p class="text-[11px] text-ink-subtle">{{ number_format($demoSize) }} sample rows</p>
                        </div>
                    </div>
                    @if ($activeIsDemo)<x-ui.chip variant="warn">Active</x-ui.chip>@endif
                </div>
                <p class="mt-2 text-xs text-ink-muted leading-relaxed">Fake but realistic loads, brokers, rates and diesel history — for showing the tool off. Nothing here is yours.</p>
                @if ($activeIsDemo)
                    <button type="button" disabled class="mt-3 btn-secondary btn-sm opacity-60 cursor-not-allowed">Currently showing</button>
                @else
                    <button type="submit" class="mt-3 btn-secondary btn-sm">Switch to demo</button>
                @endif
            </form>

            {{-- Real option --}}
            <form method="POST" action="{{ route('control-data.mode') }}"
                  class="rounded-xl border {{ $activeIsDemo ? 'border-border bg-surface-2' : 'border-ok bg-ok-bg/40' }} p-4">
                @csrf
                <input type="hidden" name="mode" value="real">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="grid h-8 w-8 place-items-center rounded-lg {{ $activeIsDemo ? 'bg-surface-3 text-ink-muted' : 'bg-ok/20 text-ok' }}">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-ink">Real data</p>
                            <p class="text-[11px] text-ink-subtle">{{ number_format($realSize) }} of your rows</p>
                        </div>
                    </div>
                    @if (! $activeIsDemo)<x-ui.chip variant="ok">Active</x-ui.chip>@endif
                </div>
                <p class="mt-2 text-xs text-ink-muted leading-relaxed">Your own loads, invoices and market numbers. Starting at zero — exactly what happened so far.</p>
                @if ($activeIsDemo)
                    <button type="submit" class="mt-3 btn-primary btn-sm">Switch to real (zeros)</button>
                @else
                    <button type="button" disabled class="mt-3 btn-secondary btn-sm opacity-60 cursor-not-allowed">Currently showing</button>
                @endif
            </form>
        </div>

        <p class="mt-3 text-[11px] text-ink-subtle">
            Switching never deletes anything — the two datasets are kept side by side and every page (dashboard, loads, invoices, reports, market map) instantly follows the active one.
        </p>
    </x-ui.panel>

    {{-- ============================================================ --}}
    {{-- 2. Upload market data                                        --}}
    {{-- ============================================================ --}}
    <x-ui.panel title="Update Market Data by File" subtitle="Imports land in the {{ $activeLabel }} dataset (the active one) and re-rank lanes automatically.">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

            {{-- Market rates import --}}
            <div class="rounded-xl border border-border bg-surface-2 p-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-semibold text-ink">Lane / market rates</p>
                    <a href="{{ route('control-data.template.rates') }}" class="text-xs text-brand-600 dark:text-brand-300 hover:underline">CSV template</a>
                </div>
                <p class="mt-1 text-xs text-ink-muted leading-relaxed">
                    Load-board exports and spreadsheets work as-is. Columns (any order, naming is lenient):
                    <span class="text-ink">origin_state, origin_city, destination_state, destination_city, equipment_type, rate ($), miles, load_count, rate_per_mile ($/mi), source, seen_on, notes</span>.
                    CSV, TSV or JSON.
                </p>
                <p class="mt-1 text-xs text-ink-muted leading-relaxed">
                    <span class="text-ink font-medium">load_count</span> (loads / postings per lane) feeds the map’s <em>Volume</em> mode —
                    <span class="text-ink font-medium">rate_per_mile</span> (or rate + miles) feeds <em>Rate / mile</em>. Give any two of
                    rate / miles / rate-per-mile and the third is filled in. Re-uploading the same snapshot skips duplicates instead of double-counting.
                </p>
                <form method="POST" action="{{ route('control-data.import.rates') }}" enctype="multipart/form-data" class="mt-3 flex gap-2">
                    @csrf
                    <input type="file" name="file" accept=".csv,.tsv,.txt,.json" required
                           class="input flex-1 py-1.5 text-xs"
                           aria-label="Market rates file (CSV, TSV or JSON)">
                    <button type="submit" class="btn-primary btn-sm shrink-0">Import</button>
                </form>
                @if (session('ratesImport'))
                    @php $r = session('ratesImport'); @endphp
                    <div class="mt-3 rounded-lg {{ ($r['imported'] > 0 && $r['skipped'] === 0) ? 'bg-ok-bg text-ok' : (($r['imported'] > 0 && $r['skipped'] > 0) ? 'bg-warn-bg text-warn' : 'bg-danger-bg text-danger') }} px-3 py-2">
                        <p class="text-xs font-medium">{{ $imported($r) }}@if (($r['duplicates'] ?? 0) > 0){{ ', ' . $r['duplicates'] . ' duplicate' . ($r['duplicates'] === 1 ? '' : 's') . ' skipped' }}@endif</p>
                        @foreach (array_slice($r['errors'], 0, 5) as $error)
                            <p class="text-[11px] mt-0.5 opacity-90">{{ $error }}</p>
                        @endforeach
                        @if (count($r['errors']) > 5)
                            <p class="text-[11px] mt-0.5 opacity-90">… and {{ count($r['errors']) - 5 }} more.</p>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Diesel import --}}
            <div class="rounded-xl border border-border bg-surface-2 p-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-semibold text-ink">Diesel price history</p>
                    <a href="{{ route('control-data.template.diesel') }}" class="text-xs text-brand-600 dark:text-brand-300 hover:underline">CSV template</a>
                </div>
                <p class="mt-1 text-xs text-ink-muted leading-relaxed">
                    Weekly national (or regional) $/gal rows — the offline replacement for the EIA feed. Columns:
                    <span class="text-ink">week_of, price, region</span> (region optional, national assumed).
                </p>
                <form method="POST" action="{{ route('control-data.import.diesel') }}" enctype="multipart/form-data" class="mt-3 flex gap-2">
                    @csrf
                    <input type="file" name="file" accept=".csv,.tsv,.txt,.json" required
                           class="input flex-1 py-1.5 text-xs"
                           aria-label="Diesel prices file (CSV or JSON)">
                    <button type="submit" class="btn-primary btn-sm shrink-0">Import</button>
                </form>
                @if (session('dieselImport'))
                    @php $d = session('dieselImport'); @endphp
                    <div class="mt-3 rounded-lg {{ ($d['imported'] > 0 && $d['skipped'] === 0) ? 'bg-ok-bg text-ok' : (($d['imported'] > 0 && $d['skipped'] > 0) ? 'bg-warn-bg text-warn' : 'bg-danger-bg text-danger') }} px-3 py-2">
                        <p class="text-xs font-medium">{{ $imported($d) }}</p>
                        @foreach (array_slice($d['errors'], 0, 5) as $error)
                            <p class="text-[11px] mt-0.5 opacity-90">{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <p class="mt-3 text-[11px] text-ink-subtle">
            One bad row never blocks the file — invalid rows are skipped and listed with their line numbers. Equipment accepts values
            (<span class="text-ink">{{ $equipmentValues }}</span>) or labels (Dry Van, Reefer…).
        </p>
    </x-ui.panel>

    {{-- ============================================================ --}}
    {{-- 2b. Where real market data comes from + update routine      --}}
    {{-- ============================================================ --}}
    <x-ui.panel title="Keeping Market Data Real — Weekly / Monthly Routine" subtitle="The map’s Volume and Rate / mile modes are only as good as the snapshots you feed them. This is the routine.">
        <ol class="space-y-2 text-xs text-ink-muted leading-relaxed list-decimal list-inside">
            <li><span class="text-ink font-medium">Get the week’s (or month’s) lane report</span> from your load board — export the lanes you run as CSV/Excel: origin, destination, average rate, miles or $/mile, and postings / load count.</li>
            <li><span class="text-ink font-medium">Save or paste it into the template columns</span> — <a href="{{ route('control-data.template.rates') }}" class="text-brand-600 dark:text-brand-300 hover:underline">download the CSV template</a>. Naming is lenient (from/to, avg rpm, postings… all recognized); <span class="text-ink">seen_on</span> = the week’s date so history stacks week by week.</li>
            <li><span class="text-ink font-medium">Upload it above</span> while the <span class="text-ink">real</span> dataset is active. Lanes rebuild instantly, the Market page chip shows “Data as of …”, and each new week lands on top of the last.</li>
        </ol>
        <p class="mt-3 text-xs text-ink-muted leading-relaxed">
            Re-uploading the same file can’t double-count (identical rows are skipped), data older than <span class="text-ink">6&nbsp;months drops off automatically</span>, and the chip on the Market page turns amber after ~10&nbsp;days / red after ~5&nbsp;weeks — your cue that a fresh snapshot is due. Upload diesel the same way (weekly <span class="text-ink">week_of + price</span> rows).
        </p>
        <div class="mt-4 overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Source</th><th>What you get</th><th>Cost</th><th>Feeds</th></tr></thead>
                <tbody class="text-xs">
                    <tr><td class="font-medium">DAT One / Power lanes</td><td class="text-ink-muted">Lane averages, $/mile, load postings — the industry standard</td><td>subscription</td><td>rates + volume</td></tr>
                    <tr><td class="font-medium">Truckstop.com tools</td><td class="text-ink-muted">Lane rate averages and posting counts</td><td>subscription</td><td>rates + volume</td></tr>
                    <tr><td class="font-medium">Broker quotes &amp; your own board screenshots</td><td class="text-ink-muted">One row per quote you actually see — zero cost, very current</td><td>free</td><td>rates</td></tr>
                    <tr><td class="font-medium">EIA weekly on-highway diesel</td><td class="text-ink-muted">National / regional $/gal every Monday (eia.gov → Petroleum → Gasoline and Diesel Fuel Update)</td><td>free</td><td>diesel import</td></tr>
                    <tr><td class="font-medium">FHWA Freight Analysis Framework / BTS</td><td class="text-ink-muted">State-level freight flows and tonnage — good for volume context</td><td>free</td><td>volume context</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-[11px] text-ink-subtle">
            Offline by design: the app never calls these sites — you download the file where you have internet, then import it here.
            (When the app DOES run somewhere with internet, the Monday scheduler can fetch EIA diesel and rebuild lanes on its own.)
        </p>
    </x-ui.panel>

    {{-- ============================================================ --}}
    {{-- 3. Bulk import loads & invoices                             --}}
    {{-- ============================================================ --}}
    <x-ui.panel title="Bulk Import Loads & Invoices" subtitle="Bring history into the {{ $activeLabel }} dataset in one drop instead of typing load by load. Brokers, drivers and trucks are matched by name / unit and auto-created when missing.">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

            {{-- Loads bulk import --}}
            <div class="rounded-xl border border-border bg-surface-2 p-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-semibold text-ink">Loads</p>
                    <a href="{{ route('control-data.template.loads') }}" class="text-xs text-brand-600 dark:text-brand-300 hover:underline">CSV template</a>
                </div>
                <p class="mt-1 text-xs text-ink-muted leading-relaxed">
                    Columns (any order, naming is lenient):
                    <span class="text-ink">broker*, driver*, truck*, rate*, miles, deadhead_miles, pickup_city, pickup_state, pickup_at, delivery_city, delivery_state, delivery_at, driver_pay, equipment_type, commodity, weight_lbs, status, broker_reference, load_number, notes</span>.
                    * required. Duplicate broker references are skipped. CSV, TSV or JSON.
                </p>
                <form method="POST" action="{{ route('control-data.import.loads') }}" enctype="multipart/form-data" class="mt-3 flex gap-2">
                    @csrf
                    <input type="file" name="file" accept=".csv,.tsv,.txt,.json" required
                           class="input flex-1 py-1.5 text-xs"
                           aria-label="Loads file (CSV, TSV or JSON)">
                    <button type="submit" class="btn-primary btn-sm shrink-0">Import</button>
                </form>
                @if (session('loadsImport'))
                    @php $l = session('loadsImport'); @endphp
                    <div class="mt-3 rounded-lg {{ ($l['imported'] > 0 && $l['skipped'] === 0) ? 'bg-ok-bg text-ok' : (($l['imported'] > 0 && $l['skipped'] > 0) ? 'bg-warn-bg text-warn' : 'bg-danger-bg text-danger') }} px-3 py-2">
                        <p class="text-xs font-medium">{{ $imported($l) }}</p>
                        @if ($l['created'] !== [])
                            <p class="text-[11px] mt-0.5 opacity-90">Auto-created: {{ implode(', ', array_map(fn ($n, $t) => $n . ' ' . $t, $l['created'], array_keys($l['created']))) }}.</p>
                        @endif
                        @foreach (array_slice($l['warnings'], 0, 4) as $warning)
                            <p class="text-[11px] mt-0.5 opacity-90">{{ $warning }}</p>
                        @endforeach
                        @foreach (array_slice($l['errors'], 0, 5) as $error)
                            <p class="text-[11px] mt-0.5 opacity-90">{{ $error }}</p>
                        @endforeach
                        @if (count($l['errors']) > 5)
                            <p class="text-[11px] mt-0.5 opacity-90">… and {{ count($l['errors']) - 5 }} more.</p>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Invoices bulk import --}}
            <div class="rounded-xl border border-border bg-surface-2 p-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-semibold text-ink">Invoices</p>
                    <a href="{{ route('control-data.template.invoices') }}" class="text-xs text-brand-600 dark:text-brand-300 hover:underline">CSV template</a>
                </div>
                <p class="mt-1 text-xs text-ink-muted leading-relaxed">
                    Columns (any order, naming is lenient):
                    <span class="text-ink">broker*, amount* (or total), number, load, tax, amount_paid, issue_date, due_date, status, paid_on, factoring_company, factoring_fee, advance, reserve, notes</span>.
                    * required. Numbers auto-continue the INV- sequence; payments create matching payment rows. CSV, TSV or JSON.
                </p>
                <form method="POST" action="{{ route('control-data.import.invoices') }}" enctype="multipart/form-data" class="mt-3 flex gap-2">
                    @csrf
                    <input type="file" name="file" accept=".csv,.tsv,.txt,.json" required
                           class="input flex-1 py-1.5 text-xs"
                           aria-label="Invoices file (CSV, TSV or JSON)">
                    <button type="submit" class="btn-primary btn-sm shrink-0">Import</button>
                </form>
                @if (session('invoicesImport'))
                    @php $i = session('invoicesImport'); @endphp
                    <div class="mt-3 rounded-lg {{ ($i['imported'] > 0 && $i['skipped'] === 0) ? 'bg-ok-bg text-ok' : (($i['imported'] > 0 && $i['skipped'] > 0) ? 'bg-warn-bg text-warn' : 'bg-danger-bg text-danger') }} px-3 py-2">
                        <p class="text-xs font-medium">{{ $imported($i) }}</p>
                        @if ($i['created'] !== [])
                            <p class="text-[11px] mt-0.5 opacity-90">Auto-created: {{ implode(', ', array_map(fn ($n, $t) => $n . ' ' . $t, $i['created'], array_keys($i['created']))) }}.</p>
                        @endif
                        @foreach (array_slice($i['warnings'], 0, 4) as $warning)
                            <p class="text-[11px] mt-0.5 opacity-90">{{ $warning }}</p>
                        @endforeach
                        @foreach (array_slice($i['errors'], 0, 5) as $error)
                            <p class="text-[11px] mt-0.5 opacity-90">{{ $error }}</p>
                        @endforeach
                        @if (count($i['errors']) > 5)
                            <p class="text-[11px] mt-0.5 opacity-90">… and {{ count($i['errors']) - 5 }} more.</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <p class="mt-3 text-[11px] text-ink-subtle">
            Imports always land in the <span class="text-ink">{{ $activeLabel }}</span> dataset — switch above first if that is not where you want them.
        </p>
    </x-ui.panel>

    {{-- ============================================================ --}}
    {{-- 4. Backup & restore (JSON)                                  --}}
    {{-- ============================================================ --}}
    <x-ui.panel title="Backup & Restore (JSON)" subtitle="One file, everything inside — both datasets, company profile, invoice numbering and your zone mapping. Fully offline.">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

            {{-- Download backup --}}
            <div class="rounded-xl border border-border bg-surface-2 p-4">
                <p class="text-sm font-semibold text-ink">Download a full backup</p>
                <p class="mt-1 text-xs text-ink-muted leading-relaxed">
                    Everything the app knows, as a single readable JSON file: demo + real datasets (loads, invoices, payments, expenses, brokers, drivers, trucks, market rates, lanes, diesel history), company profile, invoice numbering and zones.
                    Keep it on a USB stick or cloud folder — restoring needs nothing else.
                </p>
                <p class="mt-2 text-[11px] text-ink-subtle">
                    Not inside the file: your login (passwords) and uploaded documents (rate cons, BOLs, PODs) — those are binaries, so back them up separately.
                </p>
                <a href="{{ route('control-data.backup.export') }}" class="mt-3 inline-flex btn-primary btn-sm">Download backup (.json)</a>
            </div>

            {{-- Restore backup --}}
            <div class="rounded-xl border border-warn/50 bg-warn-bg/20 p-4">
                <p class="text-sm font-semibold text-ink">Restore a backup</p>
                <form method="POST" action="{{ route('control-data.backup.import') }}" enctype="multipart/form-data"
                      x-data
                      @confirmed.window="if ($event.detail.id === 'backup-restore') $el.submit()">
                    @csrf
                    <div class="mt-2 space-y-2">
                        <input type="file" name="file" accept=".json,.txt" required
                               class="input w-full py-1.5 text-xs"
                               aria-label="Backup JSON file">
                        <label class="flex items-start gap-2 text-xs text-ink-muted">
                            <input type="radio" name="mode" value="merge" checked class="mt-0.5">
                            <span><span class="text-ink font-medium">Merge</span> — keep current data, add the backup's rows. Existing brokers/drivers/loads/invoices are matched by name, unit and number, so nothing duplicates.</span>
                        </label>
                        <label class="flex items-start gap-2 text-xs text-ink-muted">
                            <input type="radio" name="mode" value="replace" class="mt-0.5">
                            <span><span class="text-ink font-medium">Replace</span> — wipe all business data and put the backup back exactly as it was.</span>
                        </label>
                    </div>
                    <x-ui.confirm-modal id="backup-restore" title="Restore this backup?" message="With REPLACE, every load, invoice, expense and market row currently in the app is deleted first, then the backup is restored exactly. With MERGE, current data is kept and the backup is added alongside it. Both datasets are affected." confirm-label="Yes, restore">
                        <button type="button" class="mt-3 btn-danger btn-sm">Restore backup…</button>
                    </x-ui.confirm-modal>
                </form>
                @if (session('backupImport'))
                    @php $b = session('backupImport'); @endphp
                    <div class="mt-3 rounded-lg {{ ($b['ok'] ?? false) ? 'bg-ok-bg text-ok' : 'bg-danger-bg text-danger' }} px-3 py-2">
                        @if ($b['ok'] ?? false)
                            <p class="text-xs font-medium">Restore ({{ $b['mode'] }}) finished.</p>
                            @foreach ($b['restored'] as $table => $n)
                                <p class="text-[11px] mt-0.5 opacity-90">{{ $n }} {{ str_replace('_', ' ', $table) }} restored</p>
                            @endforeach
                            @foreach ($b['skipped'] as $table => $n)
                                <p class="text-[11px] mt-0.5 opacity-90">{{ $n }} {{ str_replace('_', ' ', $table) }} already present — skipped</p>
                            @endforeach
                            @foreach ($b['notes'] as $note)
                                <p class="text-[11px] mt-0.5 opacity-90">{{ $note }}</p>
                            @endforeach
                        @else
                            <p class="text-xs font-medium">{{ $b['error'] ?? 'Restore failed.' }}</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </x-ui.panel>

    {{-- ============================================================ --}}
    {{-- 5. Dataset overview + exports                                --}}
    {{-- ============================================================ --}}
    <x-ui.panel title="Manage Data" subtitle="Row counts per dataset. Exports always contain the ACTIVE dataset.">
        <div class="overflow-x-auto -mx-1">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Dataset</th>
                        <th class="text-right">Loads</th>
                        <th class="text-right">Invoices</th>
                        <th class="text-right">Expenses</th>
                        <th class="text-right">Brokers</th>
                        <th class="text-right">Drivers</th>
                        <th class="text-right">Trucks</th>
                        <th class="text-right">Market rates</th>
                        <th class="text-right">Lanes</th>
                        <th class="text-right">Diesel rows</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ([['Demo', 'demo', true], ['Real', 'real', false]] as [$label, $key, $demo])
                        <tr class="{{ $activeIsDemo === $demo ? 'font-medium' : 'opacity-70' }}">
                            <td>
                                <span class="flex items-center gap-1.5">
                                    {{ $label }}
                                    @if ($activeIsDemo === $demo)<x-ui.chip :variant="$demo ? 'warn' : 'ok'">active</x-ui.chip>@endif
                                </span>
                            </td>
                            <td class="text-right tabular-nums">{{ number_format($counts['Loads'][$key]) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($counts['Invoices'][$key]) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($counts['Expenses'][$key]) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($counts['Brokers'][$key]) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($counts['Drivers'][$key]) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($counts['Trucks'][$key]) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($counts['Market rates'][$key]) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($counts['Lane prices'][$key]) }}</td>
                            <td class="text-right tabular-nums">{{ number_format($counts['Diesel prices'][$key]) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('control-data.export.rates') }}" class="btn-secondary btn-sm">Export market rates</a>
            <a href="{{ route('control-data.export.lanes') }}" class="btn-secondary btn-sm">Export lane prices</a>
            <a href="{{ route('control-data.export.diesel') }}" class="btn-secondary btn-sm">Export diesel history</a>
        </div>
        <p class="mt-3 text-[11px] text-ink-subtle">
            Users, company settings and zone mapping belong to the app itself — they are never switched or cleared here.
        </p>
    </x-ui.panel>

    {{-- ============================================================ --}}
    {{-- 6. Danger zone                                               --}}
    {{-- ============================================================ --}}
    <div class="surface-card border-danger/40">
        <div class="px-5 pt-4 pb-3 border-b border-border/60">
            <h3 class="section-title text-danger">Danger Zone</h3>
            <p class="section-sub mt-0.5">Irreversible. Each action asks for confirmation first.</p>
        </div>
        <div class="p-5 space-y-3">

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-surface-2 px-4 py-3">
                <div>
                    <p class="text-sm font-medium text-ink">Clear market data ({{ $activeLabel }})</p>
                    <p class="text-xs text-ink-muted">Deletes rates, lane prices and diesel history of the active dataset. Loads and invoices stay.</p>
                </div>
                <x-ui.confirm-modal id="clear-market" title="Clear market data?" message="All market rates, lane prices and diesel rows of the {{ $activeLabel }} dataset will be deleted. This cannot be undone." confirm-label="Clear market data">
                    <button type="button" class="btn-danger btn-sm">Clear</button>
                </x-ui.confirm-modal>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-surface-2 px-4 py-3">
                <div>
                    <p class="text-sm font-medium text-ink">Clear demo dataset</p>
                    <p class="text-xs text-ink-muted">Every sample row disappears — real records are untouched.</p>
                </div>
                <x-ui.confirm-modal id="clear-demo" title="Clear demo dataset?" message="All demo rows (sample loads, brokers, drivers, rates…) will be permanently deleted. Your real data is not affected." confirm-label="Delete demo data">
                    <button type="button" class="btn-danger btn-sm">Clear demo</button>
                </x-ui.confirm-modal>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-surface-2 px-4 py-3">
                <div>
                    <p class="text-sm font-medium text-ink">Clear my real dataset</p>
                    <p class="text-xs text-ink-muted">Your loads, invoices, expenses, rates — gone. Demo stays for showcasing.</p>
                </div>
                <x-ui.confirm-modal id="clear-real" title="Clear your real data?" message="Every load, invoice, expense and market rate YOU recorded will be permanently deleted. Demo data is not affected." confirm-label="Delete my real data">
                    <button type="button" class="btn-danger btn-sm">Clear real</button>
                </x-ui.confirm-modal>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-danger/50 bg-danger-bg/40 px-4 py-3">
                <div>
                    <p class="text-sm font-medium text-ink">Start brand new — wipe everything</p>
                    <p class="text-xs text-ink-muted">Both datasets, both sets of uploaded files. Your login, company settings and zones survive.</p>
                </div>
                <x-ui.confirm-modal id="clear-all" title="Wipe everything?" message="ALL data — demo and real, including uploaded rate cons, BOLs and PODs — will be permanently deleted. You stay logged in; settings and zones are kept." confirm-label="Wipe everything">
                    <button type="button" class="btn-danger btn-sm">Wipe all</button>
                </x-ui.confirm-modal>
            </div>
        </div>
    </div>

    {{-- Hidden forms submitted by the confirm modals --}}
    @foreach (['market' => 'clear-market', 'demo' => 'clear-demo', 'real' => 'clear-real', 'all' => 'clear-all'] as $scope => $id)
        <form method="POST" action="{{ route('control-data.clear') }}"
              x-data
              @confirmed.window="if ($event.detail.id === '{{ $id }}') $el.submit()">
            @csrf
            <input type="hidden" name="scope" value="{{ $scope }}">
        </form>
    @endforeach
</div>
@endsection
