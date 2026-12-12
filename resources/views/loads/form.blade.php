@extends('layouts.app')

@section('title'){{ $load->exists ? 'Edit Load' : 'New Load' }} · {{ $nextNumber }}@endsection

@section('content')
<form
    x-data="loadForm({
        drivers: {{ $drivers->mapWithKeys(fn ($d) => [$d->id => [
            'id' => $d->id, 'name' => $d->name,
            'type' => $d->type->value,
            'pay_type' => $d->pay_type->value,
            'pay_percent' => (float) $d->pay_percent,
            'pay_per_mile_cents' => (int) $d->pay_per_mile_cents,
            'pay_flat_cents' => (int) $d->pay_flat_cents,
            'dispatch_fee_type' => $d->dispatch_fee_type?->value,
            'dispatch_fee_percent' => (float) $d->dispatch_fee_percent,
            'dispatch_fee_flat_cents' => (int) $d->dispatch_fee_flat_cents,
            'minimum_rate_per_mile_cents' => (int) $d->minimum_rate_per_mile_cents,
            'has_expired_docs' => $d->hasExpiredDocuments(),
        ]])->toJson() }},
        brokers: {{ $brokers->mapWithKeys(fn ($b) => [$b->id => [
            'id' => $b->id, 'name' => $b->name,
            'rating' => $b->rating->value,
        ]])->toJson() }},
        selectedDriver: {{ (int) $load->driver_id ?: 'null' }},
        selectedBroker: {{ (int) $load->broker_id ?: 'null' }},
        rateDollars: {{ $load->exists ? number_format($load->rate_cents / 100, 2, '.', '') : '0' }},
        loadedMiles: {{ (int) $load->loaded_miles ?: 0 }},
        deadheadMiles: {{ (int) $load->deadhead_miles ?: 0 }},
        dieselCpg: {{ (int) (app(\App\Services\Market\DieselPriceService::class)->latestCentsPerGallon()) }},
    })"
    method="POST"
    action="{{ $load->exists ? route('loads.update', $load) : route('loads.store') }}"
    enctype="multipart/form-data"
    class="space-y-4 max-w-6xl mx-auto"
>
    @csrf
    @if ($load->exists) @method('PUT') @endif

    <input type="hidden" name="internal_load_number" value="{{ $nextNumber }}">
    @if ($load->exists)
        <input type="hidden" name="status" value="{{ $load->status->value }}">
    @endif

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">{{ $load->exists ? 'Edit Load' : 'New Load' }}</h1>
            <p class="text-sm text-ink-muted mt-0.5">{{ $nextNumber }} · everything derives from this one entry</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('loads.index') }}" class="btn-ghost btn-sm">Cancel</a>
            <button type="submit" class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                {{ $load->exists ? 'Save Changes' : 'Book Load' }}
            </button>
        </div>
    </div>

    {{-- WARNING BANNERS (live, Alpine) --}}
    <template x-for="w in warnings" :key="w">
        <div
            class="rounded-lg p-3 text-sm flex items-start gap-2"
            :class="w.includes('BLOCKED') ? 'bg-danger-bg text-danger border border-danger/40' :
                     w.includes('EXPIRED') ? 'bg-danger-bg text-danger border border-danger/40' :
                     'bg-warn-bg text-warn border border-warn/40'"
        >
            <svg class="h-4 w-4 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span x-text="w"></span>
        </div>
    </template>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- LEFT: 2/3 — the form --}}
        <div class="lg:col-span-2 space-y-4">

            {{-- Parties --}}
            <x-ui.panel title="Parties" subtitle="Broker, driver, truck, trailer">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="label">Broker <span class="text-danger">*</span></label>
                        <select name="broker_id" x-model="selectedBroker" @change="recompute()" class="input" required>
                            <option value="">Select broker…</option>
                            @foreach ($brokers as $broker)
                                <option value="{{ $broker->id }}" @selected($load->broker_id === $broker->id)>
                                    {{ $broker->name }} · {{ $broker->mc_number ?? 'no MC' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Driver <span class="text-danger">*</span></label>
                        <select name="driver_id" x-model="selectedDriver" @change="recompute()" class="input" required>
                            <option value="">Select driver…</option>
                            @foreach ($drivers as $driver)
                                <option value="{{ $driver->id }}" @selected($load->driver_id === $driver->id)>
                                    {{ $driver->name }} · {{ $driver->type->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Truck <span class="text-danger">*</span></label>
                        <select name="truck_id" class="input" required>
                            <option value="">Select truck…</option>
                            @foreach ($trucks as $truck)
                                <option value="{{ $truck->id }}" @selected($load->truck_id === $truck->id)>
                                    Unit {{ $truck->unit_number }} · {{ $truck->make_model }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Trailer</label>
                        <select name="trailer_id" class="input">
                            <option value="">None / power only</option>
                            @foreach ($trailers as $trailer)
                                <option value="{{ $trailer->id }}" @selected($load->trailer_id === $trailer->id)>
                                    {{ $trailer->unit_number }} · {{ $trailer->type->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div>
                        <label class="label">Broker reference</label>
                        <input type="text" name="broker_reference" value="{{ $load->broker_reference }}" class="input" placeholder="ABC123">
                    </div>
                    <div>
                        <label class="label">Equipment</label>
                        <select name="equipment_type" class="input">
                            @foreach ($equipment as $type)
                                <option value="{{ $type->value }}" @selected($load->equipment_type === $type)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Commodity</label>
                        <input type="text" name="commodity" value="{{ $load->commodity }}" class="input" placeholder="General Freight">
                    </div>
                    <div>
                        <label class="label">Weight (lbs)</label>
                        <input type="number" name="weight_lbs" value="{{ $load->weight_lbs }}" class="input" min="0" max="80000">
                    </div>
                </div>
            </x-ui.panel>

            {{-- Route --}}
            <x-ui.panel title="Route" subtitle="Pickup → delivery, miles">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Pickup</p>
                        <input type="text" name="pickup_city" value="{{ $load->pickup_city }}" class="input" placeholder="City">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="pickup_state" value="{{ $load->pickup_state }}" class="input" placeholder="ST" maxlength="2">
                            <input type="text" name="pickup_zip" value="{{ $load->pickup_zip }}" class="input" placeholder="ZIP">
                        </div>
                        <input type="datetime-local" name="pickup_at" value="{{ $load->pickup_at?->format('Y-m-d\TH:i') }}" class="input">
                    </div>
                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Delivery</p>
                        <input type="text" name="delivery_city" value="{{ $load->delivery_city }}" class="input" placeholder="City">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="delivery_state" value="{{ $load->delivery_state }}" class="input" placeholder="ST" maxlength="2">
                            <input type="text" name="delivery_zip" value="{{ $load->delivery_zip }}" class="input" placeholder="ZIP">
                        </div>
                        <input type="datetime-local" name="delivery_at" value="{{ $load->delivery_at?->format('Y-m-d\TH:i') }}" class="input">
                    </div>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Loaded miles <span class="text-danger">*</span></label>
                        <input type="number" name="loaded_miles" x-model.number="loadedMiles" @input="recompute()" value="{{ $load->loaded_miles }}" class="input" min="0" required>
                    </div>
                    <div>
                        <label class="label">Deadhead miles</label>
                        <input type="number" name="deadhead_miles" x-model.number="deadheadMiles" @input="recompute()" value="{{ $load->deadhead_miles }}" class="input" min="0">
                    </div>
                </div>
            </x-ui.panel>

            {{-- Rate --}}
            <x-ui.panel title="Rate" subtitle="What the broker pays you">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
                    <div>
                        <label class="label">Rate (USD) <span class="text-danger">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-subtle">$</span>
                            <input type="number" name="rate_dollars" x-model.number="rateDollars" @input="recompute()" step="0.01" min="0" value="{{ $load->exists ? number_format($load->rate_cents / 100, 2, '.', '') : '' }}" class="input pl-7" placeholder="0.00" required>
                        </div>
                        {{-- Server converts rate_dollars to integer cents — never floats --}}
                    </div>
                </div>
                <div class="mt-3">
                    <label class="label">Notes</label>
                    <textarea name="notes" rows="2" class="input">{{ $load->notes }}</textarea>
                </div>
            </x-ui.panel>

            {{-- Accessorials --}}
            <x-ui.panel title="Accessorials" subtitle="Detention, lumper, TONU, fuel surcharge">
                <div class="space-y-2" x-data="{ accs: {{ \Illuminate\Support\Js::from($load->accessorials->map(fn ($a) => ['type' => $a->type->value, 'amount_dollars' => $a->amount_cents / 100, 'paid_by' => $a->paid_by, 'passes_to_driver' => (bool) $a->passes_to_driver])) }} }">
                    <template x-for="(acc, i) in accs" :key="i">
                        <div class="grid grid-cols-12 gap-2 items-end">
                            <div class="col-span-3">
                                <label class="label">Type</label>
                                <select x-model="acc.type" :name="`accessorials[${i}][type]`" class="input">
                                    @foreach (\App\Enums\AccessorialType::cases() as $t)
                                        <option value="{{ $t->value }}">{{ $t->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-3">
                                <label class="label">Amount ($)</label>
                                <input type="number" step="0.01" x-model.number="acc.amount_dollars" :name="`accessorials[${i}][amount_dollars]`" class="input" placeholder="0.00">
                            </div>
                            <div class="col-span-3">
                                <label class="label">Paid by</label>
                                <select x-model="acc.paid_by" :name="`accessorials[${i}][paid_by]`" class="input">
                                    <option value="broker">Broker</option>
                                    <option value="dispatcher">Dispatcher</option>
                                </select>
                            </div>
                            <div class="col-span-2 flex items-center gap-1 pb-2">
                                <input type="checkbox" x-model="acc.passes_to_driver" :name="`accessorials[${i}][passes_to_driver]`" :value="1" class="rounded border-border">
                                <span class="text-xs text-ink-muted">→ Driver</span>
                            </div>
                            <div class="col-span-1">
                                <button type="button" @click="accs.splice(i, 1)" class="btn-ghost btn-icon text-danger" aria-label="Remove accessorial">×</button>
                            </div>
                        </div>
                    </template>
                    <button type="button" @click="accs.push({type:'detention', amount_dollars:0, paid_by:'broker', passes_to_driver:false})" class="btn-secondary btn-sm">
                        + Add accessorial
                    </button>
                </div>
            </x-ui.panel>
        </div>

        {{-- RIGHT: 1/3 — live calculations --}}
        <div class="space-y-4">
            <div class="surface-card p-4 sticky top-20">
                <h3 class="section-title">Instant Calculations</h3>
                <p class="section-sub mt-0.5">Updates as you type</p>

                <dl class="mt-4 space-y-3">
                    <div class="flex justify-between">
                        <dt class="text-sm text-ink-muted">Rate / loaded mile</dt>
                        <dd class="text-sm font-semibold tabular-nums" x-text="'$' + (ratePerLoadedMile).toFixed(3)">—</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-sm text-ink-muted">Rate / total mile</dt>
                        <dd class="text-sm font-medium tabular-nums" x-text="'$' + (ratePerTotalMile).toFixed(3)">—</dd>
                    </div>
                    <div class="flex justify-between border-t border-border/60 pt-3">
                        <dt class="text-sm text-ink-muted">Driver pay</dt>
                        <dd class="text-sm font-semibold tabular-nums" x-text="'$' + driverPay.toFixed(2)">—</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-sm text-ink-muted">Dispatch fee</dt>
                        <dd class="text-sm font-medium tabular-nums" x-text="'$' + dispatchFee.toFixed(2)">—</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-sm text-ink-muted">Est. fuel cost</dt>
                        <dd class="text-sm font-medium tabular-nums text-ink-muted" x-text="'$' + fuelCost.toFixed(2)">—</dd>
                    </div>
                    <div class="flex justify-between border-t border-border/60 pt-3">
                        <dt class="text-sm font-medium">Net margin</dt>
                        <dd class="text-base font-bold tabular-nums" :class="netMargin < 0 ? 'text-danger' : 'text-ok'" x-text="'$' + netMargin.toFixed(2)">—</dd>
                    </div>
                </dl>

                <div class="mt-4 p-3 rounded-lg bg-surface-2 text-xs text-ink-muted space-y-1">
                    <div class="flex justify-between">
                        <span>Total miles</span>
                        <span class="tabular-nums" x-text="(loadedMiles + deadheadMiles) + ' mi'">—</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Fuel cost / mile</span>
                        <span class="tabular-nums" x-text="'$' + fuelCostPerMile.toFixed(3)">—</span>
                    </div>
                    <div class="flex justify-between" x-show="selectedDriverData?.minimum_rate_per_mile_cents > 0">
                        <span>Driver minimum</span>
                        <span class="tabular-nums" x-text="'$' + (selectedDriverData?.minimum_rate_per_mile_cents / 100 || 0).toFixed(2) + '/mi'">—</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
window.loadForm = (config) => ({
    drivers: JSON.parse(config.drivers),
    brokers: JSON.parse(config.brokers),
    selectedDriver: config.selectedDriver,
    selectedBroker: config.selectedBroker,
    rateDollars: parseFloat(config.rateDollars) || 0,
    loadedMiles: parseInt(config.loadedMiles) || 0,
    deadheadMiles: parseInt(config.deadheadMiles) || 0,
    dieselCpg: parseInt(config.dieselCpg) || 450,
    fleetMpg: 6.5,

    get selectedDriverData() {
        return this.selectedDriver ? this.drivers[this.selectedDriver] : null;
    },
    get selectedBrokerData() {
        return this.selectedBroker ? this.brokers[this.selectedBroker] : null;
    },
    get totalMiles() { return this.loadedMiles + this.deadheadMiles; },
    get rateCents() { return Math.round(this.rateDollars * 100); },

    get ratePerLoadedMile() {
        if (this.loadedMiles <= 0) return 0;
        return this.rateDollars / this.loadedMiles;
    },
    get ratePerTotalMile() {
        if (this.totalMiles <= 0) return 0;
        return this.rateDollars / this.totalMiles;
    },

    get driverPay() {
        const d = this.selectedDriverData;
        if (!d) return 0;
        switch (d.pay_type) {
            case 'percent':  return (this.rateDollars * (d.pay_percent / 100));
            case 'per_mile': return ((d.pay_per_mile_cents / 100) * this.loadedMiles);
            case 'flat':     return d.pay_flat_cents / 100;
        }
        return 0;
    },
    get dispatchFee() {
        const d = this.selectedDriverData;
        if (!d || d.type !== 'owner_operator') return 0;
        if (d.dispatch_fee_type === 'percent') return this.rateDollars * (d.dispatch_fee_percent / 100);
        if (d.dispatch_fee_type === 'flat')    return d.dispatch_fee_flat_cents / 100;
        return 0;
    },
    get fuelCost() {
        if (this.totalMiles <= 0 || this.fleetMpg <= 0) return 0;
        return (this.totalMiles / this.fleetMpg) * (this.dieselCpg / 100);
    },
    get fuelCostPerMile() {
        if (this.totalMiles <= 0) return 0;
        return this.fuelCost / this.totalMiles;
    },
    get netMargin() {
        const d = this.selectedDriverData;
        if (!d) return 0;
        if (d.type === 'owner_operator') return this.dispatchFee;
        return this.rateDollars - this.driverPay;
    },

    get warnings() {
        const w = [];
        const d = this.selectedDriverData;
        const b = this.selectedBrokerData;

        if (b?.rating === 'blocked') w.push("Broker is BLOCKED. Do not book loads with this broker.");
        else if (b?.rating === 'watch') w.push("Broker is on WATCH. Verify credit and payment history before booking.");

        if (d?.has_expired_docs) w.push("Driver's CDL or medical card is EXPIRED. Do not dispatch.");

        if (d?.minimum_rate_per_mile_cents > 0 && this.loadedMiles > 0) {
            const cpm = this.rateCents / this.loadedMiles;
            if (cpm < d.minimum_rate_per_mile_cents) {
                w.push(`Rate per loaded mile ($${this.ratePerLoadedMile.toFixed(3)}) is below ${d.name}'s minimum ($${(d.minimum_rate_per_mile_cents / 100).toFixed(3)}/mi).`);
            }
        }
        return w;
    },

    recompute() { /* getters recompute automatically on access */ },
});
</script>
@endsection
