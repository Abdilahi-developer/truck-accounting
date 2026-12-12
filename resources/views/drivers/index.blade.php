@extends('layouts.app')
@section('content')
<div class="space-y-4">
    <div class="flex items-end justify-between">
        <div><h1 class="text-xl font-semibold tracking-tight">Drivers</h1><p class="text-sm text-ink-muted mt-0.5">{{ $drivers->total() }} drivers</p></div>
        <a href="{{ route('drivers.create') }}" class="btn-primary btn-sm">+ Add Driver</a>
    </div>
    <form method="GET" class="surface-card p-3 flex gap-2">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name…" class="input flex-1 h-9">
        <select name="type" class="input h-9 w-auto"><option value="">All types</option><option value="company_driver">Company Driver</option><option value="owner_operator">Owner Operator</option></select>
        <button class="btn-secondary btn-sm">Filter</button>
    </form>
    <div class="surface-card overflow-hidden">
        @if ($drivers->isEmpty())
            <x-ui.empty-state icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" title="No drivers" description="Add a driver to start booking loads." />
        @else
            <div class="overflow-x-auto"><table class="data-table">
                <thead><tr><th>Driver</th><th>Type</th><th>Pay</th><th>CDL</th><th>Medical</th><th class="text-right">Loads</th></tr></thead>
                <tbody>
                    @foreach ($drivers as $driver)
                        <tr class="cursor-pointer" onclick="window.location='{{ route('drivers.show', $driver) }}'">
                            <td class="font-medium">{{ $driver->name }}</td>
                            <td><x-ui.chip variant="{{ $driver->type === \App\Enums\DriverType::OwnerOperator ? 'brand' : 'neutral' }}">{{ $driver->type->label() }}</x-ui.chip></td>
                            <td class="text-ink-muted text-xs">
                                @if ($driver->pay_type === \App\Enums\PayType::Percent){{ $driver->pay_percent }}% @elseif($driver->pay_type === \App\Enums\PayType::PerMile)${{ number_format($driver->pay_per_mile_cents / 100, 2) }}/mi @else ${{ number_format($driver->pay_flat_cents / 100, 2) }}/load @endif
                            </td>
                            <td>
                                @if ($driver->cdl_expiry)
                                    <x-ui.chip variant="{{ $driver->cdl_expiry < today() ? 'danger' : ($driver->cdl_expiry <= today()->addDays(30) ? 'warn' : 'ok') }}">{{ $driver->cdl_expiry->format('M Y') }}</x-ui.chip>
                                @else — @endif
                            </td>
                            <td>
                                @if ($driver->medical_card_expiry)
                                    <x-ui.chip variant="{{ $driver->medical_card_expiry < today() ? 'danger' : ($driver->medical_card_expiry <= today()->addDays(30) ? 'warn' : 'ok') }}">{{ $driver->medical_card_expiry->format('M Y') }}</x-ui.chip>
                                @else — @endif
                            </td>
                            <td class="text-right tabular-nums">{{ $driver->loads_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="px-5 py-3 border-t border-border/60">{{ $drivers->links() }}</div>
        @endif
    </div>
</div>
@endsection
