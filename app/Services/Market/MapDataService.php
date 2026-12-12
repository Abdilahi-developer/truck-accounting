<?php

declare(strict_types=1);

namespace App\Services\Market;

use App\Models\LanePrice;
use App\Models\StateZone;
use App\Models\Zone;
use Illuminate\Support\Collection;

/**
 * Per-state aggregation for the Market page US choropleth.
 *
 *  - rpm_cents : origin-state rate per mile, weighted by market volume
 *                (lane postings + own loads), so a 500-posting lane weighs
 *                more than a 2-posting lane. LanePrice::avg_rpm is stored
 *                in DOLLARS per mile (decimal 7,3), so the weighted average
 *                is computed in dollars and converted to integer cents only
 *                at the last step. Never floats for money beyond that.
 *  - volume    : true market load volume — sum of the lane's load postings
 *                from imported board snapshots plus your own booked loads.
 *                Falls back to sample_count for lanes never rebuilt with
 *                load_count (e.g. legacy rows).
 *  - inbound / outbound / ratio : reused from LaneService::inboundOutboundByState(),
 *                which counts YOUR loads (pickup/delivery state) — the same numbers
 *                the In/Out panel on the Market page shows, so the two stay
 *                consistent (loads are not equipment-filtered there either).
 *  - zone_id   : from the state_zone table (Settings → Zones).
 *  - as_of     : freshest lane observation date in the ACTIVE dataset —
 *                the "market data as of" stamp shown on the Market page.
 *
 * Four flat queries total — no N+1.
 */
class MapDataService
{
    public function __construct(private readonly LaneService $laneService)
    {
    }

    /**
     * @return array{
     *     states: array<string, array{rpm_cents: int|null, volume: int, inbound: int, outbound: int, ratio: float|null, zone_id: int|null}>,
     *     zones: array<int, array{id: int, name: string, color: string|null}>,
     *     as_of: string|null
     * }
     */
    public function mapData(?string $equipment = null): array
    {
        $zones = Zone::query()
            ->orderBy('id')
            ->get(['id', 'name', 'color'])
            ->map(fn (Zone $zone): array => [
                'id'    => $zone->id,
                'name'  => $zone->name,
                'color' => $zone->color,
            ])
            ->values()
            ->all();

        /** @var Collection<int, mixed> $zoneIdByState state => zone_id */
        $zoneIdByState = StateZone::query()->pluck('zone_id', 'state');

        // [state => running totals]
        $states = [];

        // Origin-state lane metrics — one flat query, weighted in PHP.
        LanePrice::query()
            ->when($equipment, fn ($query, $value) => $query->where('equipment_type', $value))
            ->get(['origin_state', 'avg_rpm', 'volume', 'sample_count'])
            ->each(function (LanePrice $row) use (&$states): void {
                $code = $row->origin_state;
                $states[$code] ??= ['rpm_dollars_x_volume' => 0.0, 'volume' => 0];

                // Legacy lanes rebuilt before load_count existed have volume 0 —
                // their observation count is the best volume proxy.
                $laneVolume = max((int) $row->volume, (int) $row->sample_count, 0);

                $states[$code]['rpm_dollars_x_volume'] += ((float) $row->avg_rpm) * $laneVolume;
                $states[$code]['volume'] += $laneVolume;
            });

        // Inbound / outbound from the dispatcher's own loads (reused, not duplicated).
        foreach ($this->laneService->inboundOutboundByState() as $row) {
            $code = $row['state'];
            $states[$code] ??= ['rpm_dollars_x_volume' => 0.0, 'volume' => 0];

            $states[$code]['inbound']  = $row['inbound'];
            $states[$code]['outbound'] = $row['outbound'];
            $states[$code]['ratio']    = $row['ratio'];
        }

        // Zone-mapped states join too — the zone view must be able to colour
        // every assigned state even when it has no market/load data yet.
        foreach ($zoneIdByState as $code => $zoneId) {
            $states[$code] ??= ['rpm_dollars_x_volume' => 0.0, 'volume' => 0];
        }

        $out = [];
        foreach ($states as $code => $totals) {
            $out[$code] = [
                'rpm_cents' => $totals['volume'] > 0
                    ? (int) round($totals['rpm_dollars_x_volume'] / $totals['volume'] * 100)
                    : null,
                'volume'   => $totals['volume'],
                'inbound'  => $totals['inbound'] ?? 0,
                'outbound' => $totals['outbound'] ?? 0,
                'ratio'    => $totals['ratio'] ?? null,
                'zone_id'  => $zoneIdByState->get($code),
            ];
        }

        ksort($out);

        // Freshest observation in the ACTIVE dataset (not equipment-filtered —
        // it is a dataset freshness stamp, not a filter result). value() over
        // orderByDesc hydrates the model so the datetime cast returns Carbon.
        $asOf = LanePrice::query()->orderByDesc('last_seen_at')->value('last_seen_at');

        return [
            // Cast to stdClass so an empty map still encodes as {} instead of [].
            'states' => $out === [] ? new \stdClass() : $out,
            'zones'  => $zones,
            'as_of'  => $asOf?->toDateString(),
        ];
    }
}
