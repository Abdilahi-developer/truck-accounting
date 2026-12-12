<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EquipmentType;
use App\Models\LanePrice;
use App\Models\MarketRate;
use App\Services\Market\DieselPriceService;
use App\Services\Market\LaneService;
use App\Services\Market\MapDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MarketController extends Controller
{
    public function __construct(
        private readonly LaneService $laneService,
        private readonly DieselPriceService $diesel,
        private readonly MapDataService $mapData,
    ) {}

    public function index(Request $request)
    {
        $lanes = LanePrice::query()
            ->when($request->input('equipment'), fn ($q, $e) => $q->where('equipment_type', $e))
            ->orderByDesc('volume')
            ->orderByDesc('sample_count')
            ->paginate(25, ['*'], 'lanes')
            ->withQueryString();

        $bestLanes = $this->laneService->bestLanes(10);
        $inOut = $this->laneService->inboundOutboundByState();
        $dieselCpg = $this->diesel->latestCentsPerGallon();
        $equipmentFilter = is_string($request->input('equipment')) ? $request->input('equipment') : null;

        // Freshness of the market data behind the map: the freshest lane
        // observation in the ACTIVE dataset, whatever equipment filter is on.
        $asOf = LanePrice::query()->orderByDesc('last_seen_at')->value('last_seen_at');
        $ageDays = $asOf?->startOfDay()->diffInDays(today());

        return view('market.index', [
            'lanes'      => $lanes,
            'bestLanes'  => $bestLanes,
            'inOut'      => $inOut,
            'dieselCpg'  => $dieselCpg,
            'equipment'  => EquipmentType::cases(),
            'equipmentFilter' => $equipmentFilter,
            'marketAsOf' => $asOf,
            'marketAgeDays' => $ageDays !== null ? (int) $ageDays : null,
        ]);
    }

    /**
     * JSON feed for the US choropleth on the Market page.
     * Shares the ?equipment= filter with index().
     */
    public function mapData(Request $request): JsonResponse
    {
        $equipment = $request->input('equipment');

        return response()->json(
            $this->mapData->mapData(is_string($equipment) ? $equipment : null)
        );
    }

    public function storeRate(Request $request)
    {
        $data = $request->validate([
            'origin_state'      => ['required', 'string', 'size:2'],
            'origin_city'       => ['nullable', 'string', 'max:80'],
            'destination_state' => ['required', 'string', 'size:2'],
            'destination_city'  => ['nullable', 'string', 'max:80'],
            'equipment_type'    => ['required', 'string'],
            'rate_dollars'      => ['required', 'numeric', 'min:0.01'],
            'rate_per_mile'     => ['nullable', 'numeric', 'min:0.25', 'max:200'],
            'miles'             => ['nullable', 'integer', 'min:0', 'max:10000'],
            'load_count'        => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'source'            => ['nullable', 'string', 'max:60'],
            'seen_on'           => ['required', 'date'],
            'notes'             => ['nullable', 'string'],
        ]);
        $data['rate_cents'] = (int) round($data['rate_dollars'] * 100);
        unset($data['rate_dollars']);

        // $/mi given without miles -> miles = rate / rpm (keeps RPM exact).
        if (! empty($data['rate_per_mile']) && empty($data['miles'])) {
            $data['miles'] = (int) round($data['rate_cents'] / max(1, (int) round($data['rate_per_mile'] * 100)));
        }
        if (! empty($data['rate_per_mile'])) {
            $data['rpm_cents'] = (int) round($data['rate_per_mile'] * 100);
        }
        unset($data['rate_per_mile']);
        $data['load_count'] = $data['load_count'] ?? 1;

        MarketRate::create($data);

        app(LaneService::class)->rebuild();

        return back()->with('toast', ['type' => 'success', 'message' => 'Market rate recorded — lanes and the map are up to date.']);
    }
}
