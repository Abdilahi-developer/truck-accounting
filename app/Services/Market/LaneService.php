<?php

declare(strict_types=1);

namespace App\Services\Market;

use App\Enums\EquipmentType;
use App\Models\LanePrice;
use App\Models\Load;
use App\Models\MarketRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Rebuilds the lane_prices table from your own loads + manually entered /
 * imported market rates. One row per (origin_state, destination_state,
 * equipment_type).
 *
 * Stats: avg / min / max rate, avg rpm, market volume, sample count,
 * last_seen_at. Averages are weighted by load_count, so a weekly board
 * report ("137 loads posted at $2,450") weighs 137x a single observed
 * posting. volume = sum of load_count (postings + your own loads, each 1);
 * sample_count = how many observations (rows) feed the lane.
 *
 * Data older than 180 days drops out of the window and its lane is removed —
 * stale market numbers never masquerade as current. Run weekly via the
 * scheduler (lanes:rebuild) or automatically after every rate import.
 */
class LaneService
{
    public function rebuild(): int
    {
        $cutoff = Carbon::now()->subDays(180); // last 6 months

        // Combine loads + manual market rates into one stream per lane + equipment
        $loads = Load::query()
            ->whereNotNull('pickup_state')
            ->whereNotNull('delivery_state')
            ->where('pickup_at', '>=', $cutoff)
            ->where('loaded_miles', '>', 0)
            ->get();

        $marketRates = MarketRate::query()->where('seen_on', '>=', $cutoff->toDateString())->get();

        $combined = collect();

        foreach ($loads as $load) {
            $combined->push([
                'origin'      => $load->pickup_state,
                'destination' => $load->delivery_state,
                'equipment'   => $load->equipment_type->value,
                'rate_cents'  => $load->rate_cents,
                'miles'       => $load->loaded_miles,
                'load_count'  => 1, // your own loads count once each
                'seen_at'     => $load->pickup_at ?? $load->created_at,
            ]);
        }
        foreach ($marketRates as $rate) {
            $combined->push([
                'origin'      => $rate->origin_state,
                'destination' => $rate->destination_state,
                'equipment'   => $rate->equipment_type,
                'rate_cents'  => $rate->rate_cents,
                'miles'       => $rate->miles ?? 0,
                'load_count'  => max(1, (int) $rate->load_count),
                'seen_at'     => Carbon::parse($rate->seen_on),
            ]);
        }

        $count = 0;
        $freshKeys = [];
        foreach ($combined->groupBy(fn ($i) => "{$i['origin']}|{$i['destination']}|{$i['equipment']}") as $key => $items) {
            [$origin, $dest, $equipment] = explode('|', $key);
            $freshKeys[] = $key;

            // Weighted by load_count: a lane report for 137 loads weighs
            // 137x one observed posting.
            $totalLoads = $items->sum('load_count');
            $weightedRate = $items->sum(fn ($i) => $i['rate_cents'] * $i['load_count']) / max(1, $totalLoads);

            // Average of per-observation RPM (rate / miles), weighted by
            // load_count — the honest "average $/mi" across postings.
            $rpmItems = $items->filter(fn ($i) => $i['miles'] > 0);
            $weightedRpm = $rpmItems->isNotEmpty()
                ? $rpmItems->sum(fn ($i) => ($i['rate_cents'] / 100 / $i['miles']) * $i['load_count']) / max(1, $rpmItems->sum('load_count'))
                : 0.0;

            LanePrice::updateOrCreate(
                ['origin_state' => $origin, 'destination_state' => $dest, 'equipment_type' => $equipment],
                [
                    'avg_rate_cents'  => (int) round($weightedRate),
                    'min_rate_cents'  => (int) $items->min('rate_cents'),
                    'max_rate_cents'  => (int) $items->max('rate_cents'),
                    'avg_rpm'         => round($weightedRpm, 3),
                    'volume'          => (int) $totalLoads,
                    'sample_count'    => $items->count(),
                    'last_seen_at'    => $items->max('seen_at'),
                ],
            );
            $count++;
        }

        // Lanes with no data left inside the 180-day window are stale —
        // remove them so the map and tables never show expired rates.
        $freshLookup = array_flip($freshKeys);
        LanePrice::query()->chunkById(500, function ($lanes) use ($freshLookup): void {
            foreach ($lanes as $lane) {
                if (! isset($freshLookup["{$lane->origin_state}|{$lane->destination_state}|{$lane->equipment_type}"])) {
                    $lane->delete();
                }
            }
        });

        return $count;
    }

    /** Best lanes by profit per day (rate / transit days, not raw rate/mile). */
    public function bestLanes(int $limit = 10): Collection
    {
        return Load::query()
            ->whereNotNull('pickup_state')
            ->whereNotNull('delivery_state')
            ->whereNotNull('pickup_at')
            ->whereNotNull('delivery_at')
            ->where('loaded_miles', '>', 0)
            ->get()
            ->filter(fn (Load $l) => $l->delivery_at > $l->pickup_at)
            ->map(function (Load $l) {
                $transitDays = $l->delivery_at->diffInDays($l->pickup_at) ?: 1;
                return [
                    'lane'            => "{$l->pickup_state} → {$l->delivery_state}",
                    'rate_cents'      => $l->rate_cents,
                    'transit_days'    => $transitDays,
                    'profit_per_day'  => (int) ($l->rate_cents / max(1, $transitDays)),
                    'rpm'             => $l->loaded_miles > 0 ? ($l->rate_cents / 100) / $l->loaded_miles : 0,
                    'sample_count'    => 1,
                ];
            })
            ->groupBy('lane')
            ->map(function (Collection $items, $lane) {
                return [
                    'lane'           => $lane,
                    'avg_rate'       => (int) $items->avg('rate_cents'),
                    'avg_profit_day' => (int) $items->avg('profit_per_day'),
                    'avg_rpm'        => round($items->avg('rpm'), 3),
                    'sample_count'   => $items->count(),
                ];
            })
            ->sortByDesc('avg_profit_day')
            ->take($limit)
            ->values();
    }

    /** Inbound vs outbound ratio per state — are we running more out than in? */
    public function inboundOutboundByState(): Collection
    {
        $outbound = Load::query()->selectRaw('pickup_state as state, COUNT(*) as outbound')->whereNotNull('pickup_state')->groupBy('pickup_state')->pluck('outbound', 'state');
        $inbound  = Load::query()->selectRaw('delivery_state as state, COUNT(*) as inbound')->whereNotNull('delivery_state')->groupBy('delivery_state')->pluck('inbound', 'state');

        $states = $outbound->keys()->merge($inbound->keys())->unique();
        return $states->map(function ($state) use ($outbound, $inbound) {
            $out = (int) $outbound->get($state, 0);
            $in = (int) $inbound->get($state, 0);
            return [
                'state'   => $state,
                'outbound'=> $out,
                'inbound' => $in,
                'ratio'   => $out > 0 ? round($in / $out, 2) : null,
            ];
        })->sortByDesc('outbound')->values();
    }
}
