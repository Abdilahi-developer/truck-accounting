<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\DataMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Counts, exports and clears whole datasets — the engine behind the
 * "Manage data" and "Danger zone" sections of the Control Data page.
 *
 * Deletes run through DB::table() on purpose: they bypass Eloquent global
 * scopes and soft deletes, so a cleared dataset is really gone.
 */
final class DataWipeService
{
    /** Business tables, in FK-safe delete order. */
    private const DELETE_ORDER = [
        'driver_deductions',
        'settlements',
        'invoice_payments',
        'invoices',
        'accessorials',
        'load_files',
        'expenses',
        'documents',
        'loads',
        'market_rates',
        'lane_prices',
        'diesel_prices',
        'brokers',
        'drivers',
        'trailers',
        'trucks',
        'factoring_companies',
    ];

    /** Tables shown in the dataset overview, label => table. */
    private const COUNTABLE = [
        'Loads'          => 'loads',
        'Invoices'       => 'invoices',
        'Expenses'       => 'expenses',
        'Brokers'        => 'brokers',
        'Drivers'        => 'drivers',
        'Trucks'         => 'trucks',
        'Market rates'   => 'market_rates',
        'Lane prices'    => 'lane_prices',
        'Diesel prices'  => 'diesel_prices',
    ];

    /**
     * Row counts per table for BOTH datasets — the Control Data overview.
     *
     * @return array<string, array{demo: int, real: int}>
     */
    public function counts(): array
    {
        $counts = [];

        foreach (self::COUNTABLE as $label => $table) {
            $byMode = DB::table($table)
                ->selectRaw('is_demo, COUNT(*) as total')
                ->groupBy('is_demo')
                ->pluck('total', 'is_demo');

            $counts[$label] = [
                'demo' => (int) ($byMode[1] ?? $byMode[true] ?? 0),
                'real' => (int) ($byMode[0] ?? $byMode[false] ?? 0),
            ];
        }

        return $counts;
    }

    /** Total row count of one dataset (demo or real), across business tables. */
    public function datasetSize(bool $demo): int
    {
        $total = 0;
        foreach (self::COUNTABLE as $table) {
            $total += (int) DB::table($table)->where('is_demo', $demo)->count();
        }

        return $total;
    }

    /**
     * Clear ONLY the market/analytical tables of one dataset.
     * Business records (loads, brokers…) are untouched.
     */
    public function clearMarket(bool $demo): void
    {
        foreach (['market_rates', 'lane_prices', 'diesel_prices'] as $table) {
            DB::table($table)->where('is_demo', $demo)->delete();
        }

        DataMode::flush(); // diesel cache is mode-aware
    }

    /**
     * Delete every row of one dataset, including uploaded files
     * (rate cons, BOLs, PODs, receipts, documents).
     */
    public function clearDataset(bool $demo): void
    {
        $this->deleteFiles($demo);

        foreach (self::DELETE_ORDER as $table) {
            DB::table($table)->where('is_demo', $demo)->delete();
        }

        DataMode::flush();
    }

    /** Brand-new start: both datasets gone. Users, settings and zones stay. */
    public function wipeAll(): void
    {
        $this->clearDataset(true);
        $this->clearDataset(false);
    }

    /** Remove uploaded files owned by a dataset before its rows disappear. */
    private function deleteFiles(bool $demo): void
    {
        $privateDisk = Storage::disk((string) config('filesystems.private_disk', 'local'));
        $localDisk = Storage::disk('local');

        $loadFilePaths = DB::table('load_files')->where('is_demo', $demo)->pluck('file_path');
        foreach ($loadFilePaths as $path) {
            if (is_string($path) && $path !== '') {
                $localDisk->delete($path);
            }
        }

        $documentPaths = DB::table('documents')->where('is_demo', $demo)->pluck('file_path');
        foreach ($documentPaths as $path) {
            if (is_string($path) && $path !== '') {
                $privateDisk->delete($path);
            }
        }
    }
}
