@extends('layouts.app')
@section('content')
<div class="space-y-4 max-w-3xl mx-auto">
    <div><h1 class="text-xl font-semibold tracking-tight">Settings</h1><p class="text-sm text-ink-muted mt-0.5">Company info, MC/DOT, invoice numbering, fee defaults</p></div>

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PUT')

        <x-ui.panel title="Company Identity">
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2"><label class="label">Company name *</label><input name="company_name" value="{{ $settings->company_name }}" class="input" required></div>
                <div><label class="label">MC#</label><input name="mc_number" value="{{ $settings->mc_number }}" class="input"></div>
                <div><label class="label">DOT#</label><input name="dot_number" value="{{ $settings->dot_number }}" class="input"></div>
                <div><label class="label">Phone</label><input name="phone" value="{{ $settings->phone }}" class="input"></div>
                <div><label class="label">Email</label><input name="email" value="{{ $settings->email }}" class="input"></div>
                <div class="col-span-2"><label class="label">Address</label><input name="address_line_1" value="{{ $settings->address_line_1 }}" class="input"></div>
                <div><label class="label">City</label><input name="city" value="{{ $settings->city }}" class="input"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">State</label><input name="state" value="{{ $settings->state }}" class="input" maxlength="2"></div>
                    <div><label class="label">ZIP</label><input name="zip" value="{{ $settings->zip }}" class="input"></div>
                </div>
            </div>
        </x-ui.panel>

        <x-ui.panel title="Invoice Numbering">
            <div class="grid grid-cols-3 gap-3">
                <div><label class="label">Prefix</label><input name="invoice_prefix" value="{{ $settings->invoice_prefix }}" class="input"></div>
                <div><label class="label">Padding</label><input type="number" name="invoice_padding" value="{{ $settings->invoice_padding }}" class="input" min="1" max="8"></div>
                <div><label class="label">Next #</label><input type="number" name="invoice_next_number" value="{{ $settings->invoice_next_number }}" class="input" min="1"></div>
            </div>
        </x-ui.panel>

        <x-ui.panel title="Defaults">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Default payment terms (days)</label><input type="number" name="default_payment_terms_days" value="{{ $settings->default_payment_terms_days }}" class="input"></div>
                <div><label class="label">Default dispatch fee type</label><select name="default_dispatch_fee_type" class="input"><option value="percent" @selected($settings->default_dispatch_fee_type?->value === 'percent')>Percent</option><option value="flat" @selected($settings->default_dispatch_fee_type?->value === 'flat')>Flat</option></select></div>
                <div><label class="label">Default dispatch fee ($)</label><input type="number" step="0.01" name="default_dispatch_fee_dollars" value="{{ $settings->default_dispatch_fee_cents / 100 }}" class="input"></div>
                <div class="flex items-center pt-6"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="factoring_enabled" value="1" @checked($settings->factoring_enabled)> Factoring enabled</label></div>
            </div>
        </x-ui.panel>

        <x-ui.panel title="Remit To (shown on invoices)">
            <textarea name="remit_to" rows="3" class="input">{{ $settings->remit_to }}</textarea>
        </x-ui.panel>

        <div class="flex justify-end"><button class="btn-primary">Save Settings</button></div>
    </form>
</div>
@endsection
