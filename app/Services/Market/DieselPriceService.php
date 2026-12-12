<?php

declare(strict_types=1);

namespace App\Services\Market;

use App\Models\DieselPrice;
use App\Support\DataMode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fetches the EIA weekly US on-highway diesel price and caches it.
 *
 *  - Source: EIA API v2 (https://api.eia.gov/v2/petroleum/pri/fut/wklry/)
 *  - Refresh: weekly, via the scheduler (FetchDieselPrice job)
 *  - Cache: 7 days in the app cache, plus a diesel_prices table row for history
 *
 * Falls back to the last known price if the API is unreachable or no key set.
 */
class DieselPriceService
{
    private const CACHE_KEY = 'diesel:latest:cpg';
    private const FALLBACK_CPG = 450; // $4.50/gal sane default if no data anywhere

    public function __construct(private readonly int $cacheMinutes = 10080) {} // 7 days

    /** Latest diesel price in cents per gallon (of the ACTIVE dataset — key is mode-aware). */
    public function latestCentsPerGallon(): int
    {
        $key = self::CACHE_KEY . ':' . DataMode::mode();

        return (int) Cache::remember($key, now()->addMinutes($this->cacheMinutes), function (): int {
            $latest = DieselPrice::latestNational();
            if ($latest) {
                return $latest->price_cents_per_gallon;
            }
            // No DB row yet — try to fetch live.
            if (config('eia.api_key')) {
                try {
                    return $this->fetchFromEia();
                } catch (\Throwable $e) {
                    Log::warning('EIA diesel fetch failed, using fallback', ['error' => $e->getMessage()]);
                }
            }
            return self::FALLBACK_CPG;
        });
    }

    public function latestDollarsPerGallon(): float
    {
        return $this->latestCentsPerGallon() / 100;
    }

    /** Fetch + persist the latest national average from EIA. Returns cents/gal. */
    public function fetchAndStore(): int
    {
        if (! config('eia.api_key')) {
            throw new \RuntimeException('EIA_API_KEY not configured.');
        }

        $cpg = $this->fetchFromEia();
        $weekOf = now()->startOfWeek();

        DieselPrice::updateOrCreate(
            ['week_of' => $weekOf, 'region' => 'national'],
            ['price_cents_per_gallon' => $cpg],
        );

        Cache::forget(self::CACHE_KEY . ':' . DataMode::mode());
        return $cpg;
    }

    private function fetchFromEia(): int
    {
        // EIA v2 series for US on-highway diesel, weekly.
        $url = config('eia.diesel_series_url', 'https://api.eia.gov/v2/petroleum/pri/wlfre/wklry/data/');
        $response = Http::timeout(15)->get($url, [
            'api_key'    => config('eia.api_key'),
            'frequency'  => 'weekly',
            'data[0]'    => 'value',
            'facets[series][]' => ['RFLWWUS'],
            'sort[0][column]' => 'period',
            'sort[0][direction]' => 'desc',
            'length'     => 1,
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('EIA returned ' . $response->status());
        }
        $payload = $response->json('data.0.value')
            ?? throw new \RuntimeException('EIA payload missing value');
        return (int) round(((float) $payload) * 100);
    }
}
