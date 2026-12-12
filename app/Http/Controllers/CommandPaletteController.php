<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Broker;
use App\Models\Driver;
use App\Models\Load;
use App\Models\Truck;
use Illuminate\Http\JsonResponse;

/**
 * Builds the JSON index for the Cmd/Ctrl+K command palette.
 * Returns a flat list of searchable items across loads, brokers, drivers, trucks.
 */
final class CommandPaletteController extends Controller
{
    public function index(): JsonResponse
    {
        $items = collect()
            ->merge($this->navigation())
            ->merge($this->loads())
            ->merge($this->brokers())
            ->merge($this->drivers())
            ->merge($this->trucks());

        return response()->json($items->values()->all());
    }

    /** Owner-only destinations (Control Data). */
    private function navigation(): array
    {
        if (auth()->user()?->role !== \App\Enums\Role::Owner) {
            return [];
        }

        return [[
            'id'       => 'nav-control-data',
            'kind'     => 'Navigate',
            'icon'     => '🗄',
            'title'    => 'Control Data',
            'subtitle' => 'Switch demo/real · upload market files · clear data',
            'keywords' => 'control data import upload market rates diesel demo real dataset wipe clear csv',
            'url'      => route('control-data.index'),
        ]];
    }

    private function loads()
    {
        return Load::query()
            ->with('broker')
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (Load $load) => [
                'id'       => 'load-' . $load->id,
                'kind'     => 'Load',
                'icon'     => '📦',
                'title'    => $load->internal_load_number,
                'subtitle' => $load->broker?->name . ' · ' . $load->pickup_state . ' → ' . $load->delivery_state,
                'keywords' => implode(' ', array_filter([$load->internal_load_number, $load->broker_reference, $load->broker?->mc_number, $load->broker?->name])),
                'url'      => route('loads.show', $load),
            ]);
    }

    private function brokers()
    {
        return Broker::query()->orderBy('name')->limit(50)->get()
            ->map(fn (Broker $broker) => [
                'id'       => 'broker-' . $broker->id,
                'kind'     => 'Broker',
                'icon'     => '🏢',
                'title'    => $broker->name,
                'subtitle' => $broker->mc_number ?? 'no MC',
                'keywords' => implode(' ', array_filter([$broker->name, $broker->mc_number, $broker->dot_number])),
                'url'      => route('brokers.show', $broker),
            ]);
    }

    private function drivers()
    {
        return Driver::query()->orderBy('name')->limit(50)->get()
            ->map(fn (Driver $driver) => [
                'id'       => 'driver-' . $driver->id,
                'kind'     => 'Driver',
                'icon'     => '👤',
                'title'    => $driver->name,
                'subtitle' => $driver->type->label(),
                'keywords' => $driver->name . ' ' . $driver->cdl_number,
                'url'      => route('drivers.show', $driver),
            ]);
    }

    private function trucks()
    {
        return Truck::query()->orderBy('unit_number')->limit(50)->get()
            ->map(fn (Truck $truck) => [
                'id'       => 'truck-' . $truck->id,
                'kind'     => 'Truck',
                'icon'     => '🚛',
                'title'    => 'Unit ' . $truck->unit_number,
                'subtitle' => $truck->make_model ?? $truck->vin,
                'keywords' => $truck->unit_number . ' ' . $truck->vin . ' ' . $truck->plate,
                'url'      => route('trucks.show', $truck),
            ]);
    }
}
