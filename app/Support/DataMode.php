<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Cache;

/**
 * Which dataset the app is currently showing: DEMO (realistic sample data
 * for showcasing) or REAL (the dispatcher's own records).
 *
 * The active mode lives on the company_settings row and is cached for an
 * hour. Seeders and the lane rebuild temporarily FORCE a mode via
 * DataMode::force(), which both tags created rows and scopes queries.
 *
 * Used by:
 *   - App\Models\Scopes\DataModeScope (hides the other dataset everywhere)
 *   - App\Models\Concerns\BelongsToDataMode::creating() (auto-tags new rows)
 *   - Control Data page (switching, importing, clearing)
 */
final class DataMode
{
    public const DEMO = 'demo';
    public const REAL = 'real';

    public const MODES = [self::DEMO, self::REAL];

    private const CACHE_KEY = 'data:mode';

    /** Runtime override used by seeders / rebuilds / tests. */
    private static ?string $forced = null;

    private static ?bool $cachedIsDemo = null;

    /** True when the app is showing the demo dataset. */
    public static function isDemo(): bool
    {
        if (self::$forced !== null) {
            return self::$forced === self::DEMO;
        }

        if (self::$cachedIsDemo !== null) {
            return self::$cachedIsDemo;
        }

        try {
            $mode = Cache::remember(
                self::CACHE_KEY,
                now()->addHour(),
                static fn (): string => (string) (CompanySetting::query()->max('data_mode') ?? self::REAL),
            );
        } catch (\Throwable) {
            // Migrations not run yet / DB unreachable — assume real data.
            return self::$cachedIsDemo = false;
        }

        return self::$cachedIsDemo = ($mode === self::DEMO);
    }

    /** 'demo' or 'real' — the active dataset key. */
    public static function mode(): string
    {
        return self::isDemo() ? self::DEMO : self::REAL;
    }

    /** Label for display. */
    public static function label(): string
    {
        return self::isDemo() ? 'Demo data' : 'Real data';
    }

    /** Persist a new active mode and drop every cached value that depends on it. */
    public static function setMode(string $mode): void
    {
        if (! in_array($mode, self::MODES, true)) {
            throw new \InvalidArgumentException("Unknown data mode [{$mode}].");
        }

        CompanySetting::current()->forceFill(['data_mode' => $mode])->save();

        self::flush();
    }

    /** Forget every cache key derived from the active mode. */
    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('diesel:latest:cpg:' . self::DEMO);
        Cache::forget('diesel:latest:cpg:' . self::REAL);
        self::$cachedIsDemo = null;
    }

    /**
     * Run $callback with the mode temporarily forced — created rows are
     * tagged with the forced mode and queries are scoped to it.
     *
     *   DataMode::force(DataMode::DEMO, fn () => $seeder->run());
     */
    public static function force(string $mode, callable $callback): mixed
    {
        $previous = self::$forced;

        if (! in_array($mode, self::MODES, true)) {
            throw new \InvalidArgumentException("Unknown data mode [{$mode}].");
        }

        self::$forced = $mode;
        self::$cachedIsDemo = null;

        try {
            return $callback();
        } finally {
            self::$forced = $previous;
            self::$cachedIsDemo = null;
        }
    }

    /** Reset per-request state (used by the test bootstrap). */
    public static function reset(): void
    {
        self::$forced = null;
        self::$cachedIsDemo = null;
    }
}
