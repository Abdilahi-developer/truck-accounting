@extends('layouts.app')
@section('content')
<form method="POST" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}" enctype="multipart/form-data" class="space-y-4 max-w-3xl mx-auto">
    @csrf @if ($expense->exists) @method('PUT') @endif
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold tracking-tight">{{ $expense->exists ? 'Edit Expense' : 'New Expense' }}</h1>
        <div class="flex gap-2"><a href="{{ route('expenses.index') }}" class="btn-ghost btn-sm">Cancel</a><button class="btn-primary btn-sm">Save</button></div>
    </div>
    <x-ui.panel title="Expense">
        <div class="grid grid-cols-2 gap-3">
            <div><label class="label">Category *</label><select name="category" class="input">@foreach ($categories as $c)<option value="{{ $c->value }}" @selected($expense->category?->value === $c->value)>{{ $c->label() }}</option>@endforeach</select></div>
            <div><label class="label">Amount ($) *</label><div class="relative"><span class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-subtle">$</span><input type="number" step="0.01" name="amount_dollars" value="{{ $expense->exists ? number_format($expense->amount_cents / 100, 2, '.', '') : '' }}" class="input pl-7" required></div></div>
            <div><label class="label">Date *</label><input type="date" name="incurred_on" value="{{ $expense->incurred_on?->format('Y-m-d') ?? today()->format('Y-m-d') }}" class="input" required></div>
            <div><label class="label">Truck</label><select name="truck_id" class="input"><option value="">None</option>@foreach ($trucks as $t)<option value="{{ $t->id }}" @selected($expense->truck_id === $t->id)>Unit {{ $t->unit_number }}</option>@endforeach</select></div>
            <div><label class="label">Driver</label><select name="driver_id" class="input"><option value="">None</option>@foreach ($drivers as $d)<option value="{{ $d->id }}" @selected($expense->driver_id === $d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div><label class="label">State (for IFTA)</label><input name="state" value="{{ $expense->state }}" class="input" maxlength="2"></div>
            <div class="col-span-2"><label class="label">Description</label><input name="description" value="{{ $expense->description }}" class="input"></div>
            <div><label class="label">Fuel gallons (for IFTA)</label><input type="number" step="0.01" name="fuel_gallons" value="{{ $expense->fuel_gallons }}" class="input"></div>
            <div><label class="label">Receipt</label><input type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png" class="input"></div>
        </div>
    </x-ui.panel>
    <x-ui.panel title="Notes"><textarea name="notes" rows="3" class="input">{{ $expense->notes }}</textarea></x-ui.panel>
</form>
@endsection
