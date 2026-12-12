@extends('layouts.app')
@section('content')
<form method="POST" action="{{ $driver->exists ? route('drivers.update', $driver) : route('drivers.store') }}" class="space-y-4 max-w-3xl mx-auto" x-data="{ type: '{{ $driver->type?->value ?? 'company_driver' }}', payType: '{{ $driver->pay_type?->value ?? 'percent' }}', feeType: '{{ $driver->dispatch_fee_type?->value ?? 'percent' }}' }">
    @csrf @if ($driver->exists) @method('PUT') @endif
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold tracking-tight">{{ $driver->exists ? 'Edit Driver' : 'New Driver' }}</h1>
        <div class="flex gap-2"><a href="{{ route('drivers.index') }}" class="btn-ghost btn-sm">Cancel</a><button class="btn-primary btn-sm">Save</button></div>
    </div>

    <x-ui.panel title="Driver">
        <div class="grid grid-cols-2 gap-3">
            <div><label class="label">Name *</label><input name="name" value="{{ $driver->name }}" class="input" required></div>
            <div><label class="label">Phone</label><input name="phone" value="{{ $driver->phone }}" class="input"></div>
            <div><label class="label">Email</label><input name="email" value="{{ $driver->email }}" class="input"></div>
            <div><label class="label">Home state</label><input name="state" value="{{ $driver->state }}" class="input" maxlength="2"></div>
            <div><label class="label">Type *</label><select name="type" x-model="type" class="input"><option value="company_driver">Company Driver</option><option value="owner_operator">Owner Operator</option></select></div>
            <div class="flex items-center pt-6"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked($driver->active ?? true)> Active</label></div>
        </div>
    </x-ui.panel>

    <x-ui.panel title="Pay Configuration">
        <div class="grid grid-cols-2 gap-3">
            <div><label class="label">Pay type *</label><select name="pay_type" x-model="payType" class="input"><option value="percent">Percent of gross</option><option value="per_mile">Per loaded mile</option><option value="flat">Flat per load</option></select></div>
            <div x-show="payType === 'percent'"><label class="label">Pay percent (%)</label><input type="number" step="0.01" name="pay_percent" value="{{ $driver->pay_percent }}" class="input"></div>
            <div x-show="payType === 'per_mile'" x-cloak><label class="label">Pay per mile ($)</label><input type="number" step="0.01" name="pay_per_mile_dollars" value="{{ $driver->pay_per_mile_cents ? $driver->pay_per_mile_cents / 100 : '' }}" class="input"></div>
            <div x-show="payType === 'flat'" x-cloak><label class="label">Flat per load ($)</label><input type="number" step="0.01" name="pay_flat_dollars" value="{{ $driver->pay_flat_cents ? $driver->pay_flat_cents / 100 : '' }}" class="input"></div>
            <div><label class="label">Minimum rate / mile ($)</label><input type="number" step="0.01" name="minimum_rate_per_mile_dollars" value="{{ $driver->minimum_rate_per_mile_cents ? $driver->minimum_rate_per_mile_cents / 100 : '' }}" class="input"></div>
        </div>
        <div x-show="type === 'owner_operator'" x-cloak class="mt-4 pt-4 border-t border-border/60">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted mb-2">Dispatch Fee (owner operator only)</p>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Fee type</label><select name="dispatch_fee_type" x-model="feeType" class="input"><option value="percent">Percent of gross</option><option value="flat">Flat per load</option></select></div>
                <div x-show="feeType === 'percent'"><label class="label">Fee percent (%)</label><input type="number" step="0.01" name="dispatch_fee_percent" value="{{ $driver->dispatch_fee_percent }}" class="input"></div>
                <div x-show="feeType === 'flat'" x-cloak><label class="label">Flat fee ($)</label><input type="number" step="0.01" name="dispatch_fee_flat_dollars" value="{{ $driver->dispatch_fee_flat_cents ? $driver->dispatch_fee_flat_cents / 100 : '' }}" class="input"></div>
            </div>
        </div>
        {{-- Dollar inputs are converted to cents server-side in DriverController --}}
    </x-ui.panel>

    <x-ui.panel title="Credentials">
        <div class="grid grid-cols-2 gap-3">
            <div><label class="label">CDL number</label><input name="cdl_number" value="{{ $driver->cdl_number }}" class="input"></div>
            <div><label class="label">CDL expiry</label><input type="date" name="cdl_expiry" value="{{ $driver->cdl_expiry?->format('Y-m-d') }}" class="input"></div>
            <div><label class="label">Medical card expiry</label><input type="date" name="medical_card_expiry" value="{{ $driver->medical_card_expiry?->format('Y-m-d') }}" class="input"></div>
        </div>
    </x-ui.panel>

    <x-ui.panel title="Notes"><textarea name="notes" rows="3" class="input">{{ $driver->notes }}</textarea></x-ui.panel>
</form>
<style>[x-cloak]{display:none}</style>
@endsection
