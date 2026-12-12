<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Settlement;
use App\Services\Money\SettlementCalculator;
use Illuminate\Http\Request;

final class DriverController extends Controller
{
    public function index(Request $request)
    {
        $drivers = Driver::query()
            ->withCount('loads')
            ->when($request->input('q'), fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->input('type'), fn ($q, $t) => $q->where('type', $t))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('drivers.index', ['drivers' => $drivers, 'filters' => $request->only(['q', 'type'])]);
    }

    public function create()
    {
        return view('drivers.form', ['driver' => new Driver()]);
    }

    public function store(Request $request)
    {
        $driver = Driver::create($this->validateDriver($request));
        return redirect()->route('drivers.show', $driver)->with('toast', ['type' => 'success', 'message' => "Driver {$driver->name} added."]);
    }

    public function show(Driver $driver)
    {
        $driver->load(['trucks', 'deductions']);
        $loads = $driver->loads()->with('broker')->latest('pickup_at')->limit(15)->get();
        $yearEarnings = (int) $driver->loads()->whereYear('pickup_at', now()->year)->sum('driver_pay_cents');

        return view('drivers.show', compact('driver', 'loads', 'yearEarnings'));
    }

    public function edit(Driver $driver)
    {
        return view('drivers.form', ['driver' => $driver]);
    }

    public function update(Request $request, Driver $driver)
    {
        $driver->update($this->validateDriver($request));
        return redirect()->route('drivers.show', $driver)->with('toast', ['type' => 'success', 'message' => "Driver updated."]);
    }

    public function destroy(Driver $driver)
    {
        $driver->delete();
        return redirect()->route('drivers.index')->with('toast', ['type' => 'warning', 'message' => "Driver removed."]);
    }

    public function settlements(Driver $driver, SettlementCalculator $calc)
    {
        $settlements = $driver->settlements()->latest('period_start')->paginate(12);
        return view('drivers.settlements', compact('driver', 'settlements'));
    }

    private function validateDriver(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:24'],
            'email' => ['nullable', 'email', 'max:120'],
            'type' => ['required', 'in:company_driver,owner_operator'],
            'pay_type' => ['required', 'in:percent,per_mile,flat'],
            'pay_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pay_per_mile_dollars' => ['nullable', 'numeric', 'min:0'],
            'pay_flat_dollars' => ['nullable', 'numeric', 'min:0'],
            'dispatch_fee_type' => ['nullable', 'in:percent,flat'],
            'dispatch_fee_percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'dispatch_fee_flat_dollars' => ['nullable', 'numeric', 'min:0'],
            'minimum_rate_per_mile_dollars' => ['nullable', 'numeric', 'min:0'],
            'cdl_number' => ['nullable', 'string', 'max:40'],
            'cdl_expiry' => ['nullable', 'date'],
            'medical_card_expiry' => ['nullable', 'date'],
            'state' => ['nullable', 'string', 'size:2'],
            'active' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        // Convert dollar inputs to integer cents — never store floats.
        $validated['pay_per_mile_cents'] = isset($validated['pay_per_mile_dollars']) ? (int) round($validated['pay_per_mile_dollars'] * 100) : null;
        $validated['pay_flat_cents'] = isset($validated['pay_flat_dollars']) ? (int) round($validated['pay_flat_dollars'] * 100) : null;
        $validated['dispatch_fee_flat_cents'] = isset($validated['dispatch_fee_flat_dollars']) ? (int) round($validated['dispatch_fee_flat_dollars'] * 100) : null;
        $validated['minimum_rate_per_mile_cents'] = isset($validated['minimum_rate_per_mile_dollars']) ? (int) round($validated['minimum_rate_per_mile_dollars'] * 100) : null;
        unset($validated['pay_per_mile_dollars'], $validated['pay_flat_dollars'], $validated['dispatch_fee_flat_dollars'], $validated['minimum_rate_per_mile_dollars']);

        $validated['active'] = ($validated['active'] ?? false) || $request->has('active');

        return $validated;
    }
}
