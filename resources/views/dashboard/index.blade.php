@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Page header --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Dashboard</h1>
            <p class="text-sm text-ink-muted mt-0.5">
                {{ $weekStart->format('M j') }} – {{ $weekEnd->format('M j, Y') }} · the answer to "am I making money, will I get paid, who owes me what"
            </p>
        </div>
        <a href="{{ route('loads.create') }}" class="btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            New Load <kbd class="ml-1 hidden md:inline text-[10px] border border-white/30 rounded px-1">N</kbd>
        </a>
    </div>

    {{-- KPI row --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
        <x-ui.stat label="Week Revenue" value="{{ money($summary->revenueCents) }}" icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1" hint="margin {{ number_format($summary->marginPercent(), 1) }}%" />
        <x-ui.stat label="Net Profit" value="{{ money($summary->netProfitCents) }}" icon="M3 3v18h18M7 14l4-4 3 3 5-5" hint="{{ $summary->loadCount }} loads" />
        <x-ui.stat label="Cash Owed" value="{{ money($cashOwedCents) }}" icon="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
        <x-ui.stat label="Overdue" value="{{ money($overdueCents) }}" icon="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" delta="{{ $overdueCount > 0 ? '-' . $overdueCount : 0 }}" />
        <x-ui.stat label="Loads Active" value="{{ $activeLoads->count() }}" icon="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" hint="in motion" />
        <x-ui.stat label="Diesel" value="{{ money($dieselCpg) }}/gal" icon="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" hint="latest EIA" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Active loads --}}
        <div class="lg:col-span-2 surface-card overflow-hidden">
            <div class="flex items-center justify-between px-5 pt-4 pb-3 border-b border-border/60">
                <div>
                    <h3 class="section-title">Loads in Progress</h3>
                    <p class="section-sub mt-0.5">Booked, in transit, delivered — not yet invoiced or paid</p>
                </div>
                <a href="{{ route('loads.index') }}" class="text-xs font-medium text-brand-700 dark:text-brand-300 hover:underline">View all →</a>
            </div>
            @if ($activeLoads->isEmpty())
                <x-ui.empty-state
                    icon="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"
                    title="No active loads this week"
                    description="Book your first load to see it appear here."
                    :action="null"
                />
            @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Load</th>
                                <th>Lane</th>
                                <th>Driver</th>
                                <th>Broker</th>
                                <th class="text-right">Rate</th>
                                <th>RPM</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activeLoads as $load)
                                <tr class="cursor-pointer" onclick="window.location='{{ route('loads.show', $load) }}'">
                                    <td class="font-medium">{{ $load->internal_load_number }}</td>
                                    <td class="whitespace-nowrap text-ink-muted">{{ $load->pickup_state }} → {{ $load->delivery_state }}</td>
                                    <td class="whitespace-nowrap">{{ $load->driver?->name ?? '—' }}</td>
                                    <td class="whitespace-nowrap">{{ $load->broker?->name ?? '—' }}</td>
                                    <td class="text-right font-medium tabular-nums">{{ money($load->rate_cents) }}</td>
                                    <td class="tabular-nums text-ink-muted">{{ $load->loaded_miles > 0 ? rpm($load->rate_cents, $load->loaded_miles) : '—' }}</td>
                                    <td><x-ui.chip :variant="$load->status->chipVariant()" dot>{{ $load->status->label() }}</x-ui.chip></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Right column: overdue + cash --}}
        <div class="space-y-4">
            <div class="surface-card p-5">
                <h3 class="section-title">Cash Owed To Me</h3>
                <p class="text-3xl font-semibold tabular-nums mt-2">{{ money($cashOwedCents) }}</p>
                <div class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-ink-muted">Outstanding (sent + partial)</span>
                        <span class="tabular-nums">{{ money($outstandingCents) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-ink-muted text-danger">Overdue</span>
                        <span class="tabular-nums text-danger">{{ money($overdueCents) }}</span>
                    </div>
                </div>
                <a href="{{ route('invoices.index') }}" class="btn-secondary btn-sm w-full mt-4 justify-center">View aging report</a>
            </div>

            <div class="surface-card overflow-hidden">
                <div class="px-5 pt-4 pb-3 border-b border-border/60">
                    <h3 class="section-title">Overdue Invoices</h3>
                    <p class="section-sub mt-0.5">Follow up today</p>
                </div>
                @if ($overdueInvoices->isEmpty())
                    <div class="p-5 text-sm text-ink-muted">Nothing overdue. All clear.</div>
                @else
                    <ul class="divide-y divide-border/60">
                        @foreach ($overdueInvoices as $load)
                            <li class="px-5 py-3 hover:bg-surface-2/50 cursor-pointer" onclick="window.location='{{ route('invoices.show', $load->invoice) }}'">
                                <div class="flex justify-between text-sm">
                                    <span class="font-medium">{{ $load->broker?->name }}</span>
                                    <span class="tabular-nums text-danger font-medium">{{ money($load->invoice->balance_due_cents) }}</span>
                                </div>
                                <div class="flex justify-between text-xs text-ink-muted mt-0.5">
                                    <span>{{ $load->invoice->number }}</span>
                                    <span>{{ $load->invoice->due_date->diffInDays(now()) }} days late</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    {{-- Bottom row: expiring docs + top lanes --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="surface-card overflow-hidden">
            <div class="px-5 pt-4 pb-3 border-b border-border/60">
                <h3 class="section-title">Expiring Documents</h3>
                <p class="section-sub mt-0.5">60 / 30 / 7 day alerts — expired in red</p>
            </div>
            @if ($expiringDocs->isEmpty())
                <div class="p-5 text-sm text-ink-muted">All documents current.</div>
            @else
                <ul class="divide-y divide-border/60">
                    @foreach ($expiringDocs as $doc)
                        @php
                            $daysLeft = today()->diffInDays($doc->expiry_date, false);
                            $variant = $daysLeft < 0 ? 'danger' : ($daysLeft <= 7 ? 'danger' : ($daysLeft <= 30 ? 'warn' : 'ok'));
                        @endphp
                        <li class="px-5 py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium truncate">{{ $doc->type->label() }}</p>
                                <p class="text-xs text-ink-muted truncate">{{ $doc->documentable?->name ?? $doc->documentable?->unit_number ?? 'Company' }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-xs text-ink-muted">{{ $doc->expiry_date->format('M j, Y') }}</p>
                                <x-ui.chip :variant="$variant" class="mt-1">
                                    @if ($daysLeft < 0) Expired @else {{ $daysLeft }}d left @endif
                                </x-ui.chip>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="surface-card overflow-hidden">
            <div class="px-5 pt-4 pb-3 border-b border-border/60">
                <h3 class="section-title">Top Lanes This Week</h3>
                <p class="section-sub mt-0.5">From your own loads</p>
            </div>
            @if ($topLanes->isEmpty())
                <div class="p-5 text-sm text-ink-muted">No lanes to rank yet.</div>
            @else
                <ul class="divide-y divide-border/60">
                    @foreach ($topLanes as $lane)
                        <li class="px-5 py-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium">{{ $lane->pickup_state }} → {{ $lane->delivery_state }}</p>
                                <p class="text-xs text-ink-muted">{{ $lane->count }} loads</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-medium tabular-nums">{{ money((int) $lane->avg_rate) }}</p>
                                <p class="text-xs text-ink-muted">avg rate</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection
