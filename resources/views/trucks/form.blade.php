@extends('layouts.app')
@section('content')
<form method="POST" action="{{ $truck->exists ? route('trucks.update', $truck) : route('trucks.store') }}" class="space-y-4 max-w-3xl mx-auto">
    @csrf @if ($truck->exists) @method('PUT') @endif
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold tracking-tight">{{ $truck->exists ? 'Edit Truck' : 'New Truck' }}</h1>
        <div class="flex gap-2"><a href="{{ route('trucks.index') }}" class="btn-ghost btn-sm">Cancel</a><button class="btn-primary btn-sm">Save</button></div>
    </div>
    <x-ui.panel title="Truck">
        <div class="grid grid-cols-2 gap-3">
            <div><label class="label">Unit number *</label><input name="unit_number" value="{{ $truck->unit_number }}" class="input" required></div>
            <div><label class="label">VIN</label><input name="vin" value="{{ $truck->vin }}" class="input" maxlength="17"></div>
            <div><label class="label">Plate</label><input name="plate" value="{{ $truck->plate }}" class="input"></div>
            <div><label class="label">Make/Model</label><input name="make_model" value="{{ $truck->make_model }}" class="input"></div>
            <div><label class="label">Year</label><input type="number" name="year" value="{{ $truck->year }}" class="input" min="1980"></div>
            <div><label class="label">Assigned driver</label><select name="assigned_driver_id" class="input"><option value="">None</option>@foreach ($drivers as $d)<option value="{{ $d->id }}" @selected($truck->assigned_driver_id === $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        </div>
    </x-ui.panel>
    <x-ui.panel title="Document Expiry">
        <div class="grid grid-cols-2 gap-3">
            <div><label class="label">Registration expiry</label><input type="date" name="registration_expiry" value="{{ $truck->registration_expiry?->format('Y-m-d') }}" class="input"></div>
            <div><label class="label">Insurance expiry</label><input type="date" name="insurance_expiry" value="{{ $truck->insurance_expiry?->format('Y-m-d') }}" class="input"></div>
            <div><label class="label">IFTA expiry</label><input type="date" name="ifta_expiry" value="{{ $truck->ifta_expiry?->format('Y-m-d') }}" class="input"></div>
            <div><label class="label">IRP expiry</label><input type="date" name="irp_expiry" value="{{ $truck->irp_expiry?->format('Y-m-d') }}" class="input"></div>
        </div>
    </x-ui.panel>
    <x-ui.panel title="Notes"><textarea name="notes" rows="3" class="input">{{ $truck->notes }}</textarea></x-ui.panel>
</form>
@endsection
