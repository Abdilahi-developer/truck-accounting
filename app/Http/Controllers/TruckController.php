<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Trailer;
use App\Models\Truck;
use Illuminate\Http\Request;

final class TruckController extends Controller
{
    public function index(Request $request)
    {
        $trucks = Truck::query()
            ->with(['assignedDriver', 'trailers'])
            ->withCount('loads')
            ->when($request->input('q'), fn ($q, $s) => $q->where('unit_number', 'like', "%{$s}%")->orWhere('vin', 'like', "%{$s}%"))
            ->orderBy('unit_number')
            ->paginate(25)
            ->withQueryString();

        $trailers = Trailer::with('assignedTruck')->orderBy('unit_number')->get();

        return view('trucks.index', ['trucks' => $trucks, 'trailers' => $trailers, 'filters' => $request->only(['q'])]);
    }

    public function create()
    {
        return view('trucks.form', ['truck' => new Truck(), 'drivers' => \App\Models\Driver::active()->get()]);
    }

    public function store(Request $request)
    {
        $truck = Truck::create($this->validateTruck($request));
        return redirect()->route('trucks.show', $truck)->with('toast', ['type' => 'success', 'message' => "Truck unit {$truck->unit_number} added."]);
    }

    public function show(Truck $truck)
    {
        $truck->load(['assignedDriver', 'trailers']);
        $loads = $truck->loads()->with('broker')->latest('pickup_at')->limit(15)->get();
        $expenses = $truck->expenses()->latest('incurred_on')->limit(10)->get();
        $yearExpenses = (int) $truck->expenses()->whereYear('incurred_on', now()->year)->sum('amount_cents');

        return view('trucks.show', compact('truck', 'loads', 'expenses', 'yearExpenses'));
    }

    public function edit(Truck $truck)
    {
        return view('trucks.form', ['truck' => $truck, 'drivers' => \App\Models\Driver::active()->get()]);
    }

    public function update(Request $request, Truck $truck)
    {
        $truck->update($this->validateTruck($request));
        return redirect()->route('trucks.show', $truck)->with('toast', ['type' => 'success', 'message' => "Truck updated."]);
    }

    public function destroy(Truck $truck)
    {
        $truck->delete();
        return redirect()->route('trucks.index')->with('toast', ['type' => 'warning', 'message' => "Truck removed."]);
    }

    private function validateTruck(Request $request): array
    {
        $data = $request->validate([
            'unit_number' => ['required', 'string', 'max:20'],
            'vin' => ['nullable', 'string', 'max:17'],
            'plate' => ['nullable', 'string', 'max:12'],
            'make_model' => ['nullable', 'string', 'max:80'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:' . (int) date('Y') + 1],
            'assigned_driver_id' => ['nullable', 'exists:drivers,id'],
            'registration_expiry' => ['nullable', 'date'],
            'insurance_expiry' => ['nullable', 'date'],
            'ifta_expiry' => ['nullable', 'date'],
            'irp_expiry' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        // $request->boolean() so an UNCHECKED "active" checkbox clears the flag.
        $data['active'] = $request->boolean('active');

        return $data;
    }
}
