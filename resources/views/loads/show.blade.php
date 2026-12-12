@extends('layouts.app')

@section('title'){{ $load->internal_load_number }} · Load @endsection

@section('content')

<div class="space-y-4 max-w-6xl mx-auto">
    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold tracking-tight">{{ $load->internal_load_number }}</h1>
                <x-ui.chip :variant="$load->status->chipVariant()" dot>{{ $load->status->label() }}</x-ui.chip>
            </div>
            <p class="text-sm text-ink-muted mt-1">
                {{ $load->broker?->name }} · ref {{ $load->broker_reference ?? '—' }}
                · {{ $load->pickup_city }}, {{ $load->pickup_state }} → {{ $load->delivery_city }}, {{ $load->delivery_state }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('loads.edit', $load) }}" class="btn-secondary btn-sm">Edit</a>
            @if ($load->pod_uploaded && ! $load->invoice)
                <form method="POST" action="{{ route('loads.invoice.generate', $load) }}">
                    @csrf
                    <button class="btn-primary btn-sm">Generate Invoice</button>
                </form>
            @elseif ($load->invoice)
                <a href="{{ route('invoices.show', $load->invoice) }}" class="btn-primary btn-sm">View Invoice</a>
            @endif
        </div>
    </div>

    {{-- Warnings --}}
    @if (! empty($analysis->warnings))
        @foreach ($analysis->warnings as $w)
            <div class="rounded-lg p-3 text-sm flex items-start gap-2 {{ str_contains($w, 'BLOCKED') || str_contains($w, 'EXPIRED') ? 'bg-danger-bg text-danger border border-danger/40' : 'bg-warn-bg text-warn border border-warn/40' }}">
                <svg class="h-4 w-4 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>{{ $w }}</span>
            </div>
        @endforeach
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- LEFT: load details --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- Parties + route --}}
            <x-ui.panel title="Load Details">
                <dl class="grid grid-cols-2 gap-y-3 gap-x-6 text-sm">
                    <div><dt class="text-ink-muted text-xs">Broker</dt><dd class="font-medium">{{ $load->broker?->name }} <span class="text-ink-subtle">({{ $load->broker?->mc_number }})</span></dd></div>
                    <div><dt class="text-ink-muted text-xs">Driver</dt><dd class="font-medium">{{ $load->driver?->name }} <span class="text-ink-subtle">({{ $load->driver?->type->label() }})</span></dd></div>
                    <div><dt class="text-ink-muted text-xs">Truck</dt><dd class="font-medium">Unit {{ $load->truck?->unit_number }}</dd></div>
                    <div><dt class="text-ink-muted text-xs">Trailer</dt><dd class="font-medium">{{ $load->trailer?->unit_number ?? 'Power only' }}</dd></div>
                    <div><dt class="text-ink-muted text-xs">Equipment</dt><dd>{{ $load->equipment_type->label() }}</dd></div>
                    <div><dt class="text-ink-muted text-xs">Commodity</dt><dd>{{ $load->commodity ?? '—' }} @if ($load->weight_lbs) · {{ number_format($load->weight_lbs) }} lbs @endif</dd></div>
                    <div><dt class="text-ink-muted text-xs">Pickup</dt><dd>{{ $load->pickup_at?->format('M j, Y g:i A') ?? '—' }}<br><span class="text-ink-subtle">{{ $load->pickup_city }}, {{ $load->pickup_state }} {{ $load->pickup_zip }}</span></dd></div>
                    <div><dt class="text-ink-muted text-xs">Delivery</dt><dd>{{ $load->delivery_at?->format('M j, Y g:i A') ?? '—' }}<br><span class="text-ink-subtle">{{ $load->delivery_city }}, {{ $load->delivery_state }} {{ $load->delivery_zip }}</span></dd></div>
                </dl>
            </x-ui.panel>

            {{-- Accessorials --}}
            <x-ui.panel title="Accessorials" subtitle="{{ $load->accessorials->count() }} line items">
                @if ($load->accessorials->isEmpty())
                    <p class="text-sm text-ink-muted">No accessorials on this load.</p>
                @else
                    <table class="data-table">
                        <thead><tr><th>Type</th><th class="text-right">Amount</th><th>Paid by</th><th>→ Driver</th></tr></thead>
                        <tbody>
                            @foreach ($load->accessorials as $acc)
                                <tr>
                                    <td>{{ $acc->type->label() }}</td>
                                    <td class="text-right tabular-nums">{{ money($acc->amount_cents) }}</td>
                                    <td class="capitalize">{{ $acc->paid_by }}</td>
                                    <td>{{ $acc->passes_to_driver ? 'Yes' : 'No' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-ui.panel>

            {{-- Files (rate_con, BOL, POD) --}}
            <x-ui.panel title="Documents" subtitle="Rate con · BOL · POD">
                @if ($load->files->isEmpty())
                    <x-ui.empty-state icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" title="No files yet" description="Upload rate con, BOL, and POD here. POD triggers invoice generation." />
                @else
                    <ul class="divide-y divide-border/60">
                        @foreach ($load->files as $file)
                            <li class="py-2 flex items-center justify-between text-sm">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="text-xs"><x-ui.chip variant="brand">{{ $file->type->label() }}</x-ui.chip></span>
                                    <span class="font-medium truncate">{{ $file->name }}</span>
                                </div>
                                <a href="{{ $file->downloadUrl() }}" target="_blank" class="btn-ghost btn-sm">View</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                {{-- Upload form — supports mobile camera for POD --}}
                <form method="POST" action="{{ route('loads.files.store', $load) }}" enctype="multipart/form-data" class="mt-3 flex items-center gap-2">
                    @csrf
                    <select name="type" class="input h-9 w-auto text-sm">
                        <option value="pod">POD</option>
                        <option value="rate_con">Rate Con</option>
                        <option value="bol">BOL</option>
                        <option value="other">Other</option>
                    </select>
                    <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" capture="environment" class="text-sm flex-1" required>
                    <button class="btn-secondary btn-sm">Upload</button>
                </form>
            </x-ui.panel>
        </div>

        {{-- RIGHT: money breakdown --}}
        <div class="space-y-4">
            <div class="surface-card p-4">
                <h3 class="section-title">Money Breakdown</h3>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-muted">Broker rate</dt><dd class="tabular-nums font-medium">{{ money($analysis->rate->cents) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-muted">+ Broker accessorials</dt><dd class="tabular-nums">{{ money($analysis->brokerPaidAccessorials->cents) }}</dd></div>
                    <div class="flex justify-between border-t border-border/60 pt-2"><dt class="font-medium">Gross</dt><dd class="tabular-nums font-semibold">{{ money($analysis->gross->cents) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-muted">− Driver pay</dt><dd class="tabular-nums">{{ money($analysis->driverPay->cents) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-muted">− Dispatcher absorbed</dt><dd class="tabular-nums">{{ money($analysis->dispatcherAbsorbed->cents) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-muted">+ Dispatch fee</dt><dd class="tabular-nums">{{ money($analysis->dispatchFee->cents) }}</dd></div>
                    <div class="flex justify-between border-t border-border/60 pt-2"><dt class="font-medium">Net margin</dt><dd class="tabular-nums font-bold {{ $analysis->netMargin->isNegative() ? 'text-danger' : 'text-ok' }}">{{ money($analysis->netMargin->cents) }}</dd></div>
                </dl>
            </div>

            <div class="surface-card p-4">
                <h3 class="section-title">Rate Math</h3>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-muted">Rate / loaded mile</dt><dd class="tabular-nums font-semibold">{{ rpm($load->rate_cents, $load->loaded_miles) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-muted">Rate / total mile</dt><dd class="tabular-nums">{{ '$' . number_format($analysis->ratePerTotalMile, 3) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-muted">Loaded miles</dt><dd class="tabular-nums">{{ miles($load->loaded_miles) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-muted">Deadhead</dt><dd class="tabular-nums">{{ miles($load->deadhead_miles) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-muted">Est. fuel cost</dt><dd class="tabular-nums text-ink-muted">{{ money($analysis->fuelCostEstimate->cents) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-muted">Margin %</dt><dd class="tabular-nums">{{ number_format($analysis->grossMarginPercent(), 1) }}%</dd></div>
                </dl>
            </div>

            @if ($load->notes)
                <div class="surface-card p-4">
                    <h3 class="section-title">Notes</h3>
                    <p class="text-sm text-ink-muted mt-2 whitespace-pre-wrap">{{ $load->notes }}</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
