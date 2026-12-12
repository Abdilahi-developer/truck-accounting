<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\Zone;
use Illuminate\Http\Request;

final class SettingsController extends Controller
{
    public function index()
    {
        $settings = CompanySetting::current();
        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $settings = CompanySetting::current();

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'mc_number' => ['nullable', 'string', 'max:20'],
            'dot_number' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:24'],
            'email' => ['nullable', 'email', 'max:120'],
            'address_line_1' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'size:2'],
            'zip' => ['nullable', 'string', 'max:10'],
            'invoice_prefix' => ['required', 'string', 'max:8'],
            'invoice_padding' => ['required', 'integer', 'min:1', 'max:8'],
            'invoice_next_number' => ['required', 'integer', 'min:1'],
            'default_payment_terms_days' => ['required', 'integer', 'min:0', 'max:120'],
            'default_dispatch_fee_type' => ['required', 'in:percent,flat'],
            'default_dispatch_fee_dollars' => ['nullable', 'numeric', 'min:0'],
            'factoring_enabled' => ['boolean'],
            'remit_to' => ['nullable', 'string'],
            'bank_info' => ['nullable', 'string'], // encrypted on save via model mutator
        ]);

        $data['default_dispatch_fee_cents'] = isset($data['default_dispatch_fee_dollars']) ? (int) round($data['default_dispatch_fee_dollars'] * 100) : 0;
        unset($data['default_dispatch_fee_dollars']);
        $data['factoring_enabled'] = $request->boolean('factoring_enabled');
        if (isset($data['bank_info'])) {
            $settings->bank_info = $data['bank_info'];
            unset($data['bank_info']);
        }

        $settings->update($data);
        return back()->with('toast', ['type' => 'success', 'message' => 'Settings saved.']);
    }

    public function zones()
    {
        $zones = Zone::with('states')->get();
        return view('settings.zones', compact('zones'));
    }

    public function updateZones(Request $request)
    {
        $data = $request->validate(['states' => ['required', 'array'], 'states.*' => ['required', 'exists:zones,id']]);
        foreach ($data['states'] as $state => $zoneId) {
            \App\Models\StateZone::updateOrCreate(['state' => $state], ['zone_id' => $zoneId]);
        }
        return back()->with('toast', ['type' => 'success', 'message' => 'Zone assignments saved.']);
    }
}
