@extends('layouts.app')
@section('content')
<form method="POST" action="{{ $broker->exists ? route('brokers.update', $broker) : route('brokers.store') }}" class="space-y-4 max-w-3xl mx-auto">
    @csrf @if ($broker->exists) @method('PUT') @endif
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold tracking-tight">{{ $broker->exists ? 'Edit Broker' : 'New Broker' }}</h1>
        <div class="flex gap-2"><a href="{{ route('brokers.index') }}" class="btn-ghost btn-sm">Cancel</a><button class="btn-primary btn-sm">Save</button></div>
    </div>
    <x-ui.panel title="Company">
        <div class="grid grid-cols-2 gap-3">
            <div><label class="label">Name *</label><input name="name" value="{{ $broker->name }}" class="input" required></div>
            <div><label class="label">MC#</label><input name="mc_number" value="{{ $broker->mc_number }}" class="input"></div>
            <div><label class="label">DOT#</label><input name="dot_number" value="{{ $broker->dot_number }}" class="input"></div>
            <div><label class="label">Contact</label><input name="contact_name" value="{{ $broker->contact_name }}" class="input"></div>
            <div><label class="label">Phone</label><input name="phone" value="{{ $broker->phone }}" class="input"></div>
            <div><label class="label">Email</label><input name="email" value="{{ $broker->email }}" class="input"></div>
        </div>
    </x-ui.panel>
    <x-ui.panel title="Credit & Payment">
        <div class="grid grid-cols-2 gap-3">
            <div><label class="label">Payment terms (days)</label><input type="number" name="payment_terms_days" value="{{ $broker->payment_terms_days }}" class="input" min="0"></div>
            <div><label class="label">Credit limit ($)</label><input type="number" step="0.01" name="credit_limit_dollars" value="{{ $broker->credit_limit_cents ? $broker->credit_limit_cents / 100 : '' }}" class="input"></div>
            <div><label class="label">Rating</label><select name="rating" class="input"><option value="good" @selected($broker->rating?->value==='good')>Good</option><option value="watch" @selected($broker->rating?->value==='watch')>Watch</option><option value="blocked" @selected($broker->rating?->value==='blocked')>Blocked</option></select></div>
            <div class="flex items-center gap-4 pt-6">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="quick_pay_available" value="1" @checked($broker->quick_pay_available)> Quick pay</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="factoring_approved" value="1" @checked($broker->factoring_approved)> Factoring approved</label>
            </div>
        </div>
    </x-ui.panel>
    <x-ui.panel title="Notes">
        <textarea name="notes" rows="3" class="input">{{ $broker->notes }}</textarea>
        <input type="hidden" name="credit_limit_cents" value="{{ $broker->credit_limit_cents }}">
    </x-ui.panel>
</form>
@endsection
