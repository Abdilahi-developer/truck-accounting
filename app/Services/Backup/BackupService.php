<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Models\CompanySetting;
use App\Services\DataWipeService;
use App\Services\Market\LaneService;
use App\Support\DataMode;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Full JSON backup / restore of the app's business data — the safety net
 * behind the Control Data page.
 *
 * EXPORT (a single .json file, fully offline):
 *   - every business row of BOTH datasets (demo + real), ids and is_demo
 *     flags preserved, in FK-safe order
 *   - company profile + invoice numbering (bank details NEVER leave the app —
 *     they are encrypted with this install's APP_KEY and would be unreadable
 *     anywhere else)
 *   - the custom zone mapping for the market map
 *   - NOT included: uploaded binary files (rate cons, BOLs, PODs, receipts —
 *     their row counts are recorded in meta so nothing is silently lost) and
 *     user accounts / passwords
 *
 * IMPORT:
 *   replace — wipes all business data and restores the backup exactly
 *             (classic "restore from backup"; ids preserved)
 *   merge   — keeps current data and adds the backup's rows alongside it,
 *             remapping foreign keys and matching existing rows by natural
 *             keys (broker/driver names, truck units, load + invoice numbers)
 *             so nothing is duplicated
 */
final class BackupService
{
    public const FORMAT = 'truck-accounting-backup';
    public const VERSION = 1;

    /** Backup order = FK-safe parent-first order. */
    private const TABLES = [
        'factoring_companies',
        'brokers',
        'drivers',
        'trucks',
        'trailers',
        'loads',
        'accessorials',
        'expenses',
        'driver_deductions',
        'settlements',
        'invoices',
        'invoice_payments',
        'market_rates',
        'lane_prices',
        'diesel_prices',
    ];

    /** File-metadata tables: exported as COUNTS only (binaries aren't portable). */
    private const FILE_TABLES = ['load_files', 'documents'];

    /** User-reference columns nulled on import — users are not in the backup. */
    private const USER_COLUMNS = ['booked_by', 'created_by', 'uploaded_by'];

    /** Company columns safe to move between installs. */
    private const COMPANY_SAFE = [
        'company_name', 'mc_number', 'dot_number',
        'address_line_1', 'address_line_2', 'city', 'state', 'zip', 'phone', 'email',
        'invoice_prefix', 'invoice_padding', 'invoice_next_number',
        'default_dispatch_fee_cents', 'default_dispatch_fee_type',
        'default_payment_terms_days', 'factoring_enabled', 'remit_to', 'data_mode',
    ];

    public function __construct(
        private readonly DataWipeService $wiper,
    ) {}

    /* ================================================================== */
    /* EXPORT                                                              */
    /* ================================================================== */

    /** Build the complete backup structure. */
    public function export(): array
    {
        $tables = [];
        $counts = [];

        foreach (self::TABLES as $table) {
            $rows = DB::table($table)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
            $tables[$table] = $rows;
            $counts[$table] = count($rows);
        }
        foreach (self::FILE_TABLES as $table) {
            $counts[$table] = DB::table($table)->count(); // counted, not exported
        }

        $company = CompanySetting::current();
        $companyData = collect($company->getAttributes())
            ->only(self::COMPANY_SAFE)
            ->all();

        return [
            'meta' => [
                'format'      => self::FORMAT,
                'version'     => self::VERSION,
                'app'         => app_name(),
                'exported_at' => now()->toIso8601String(),
                'active_mode' => DataMode::mode(),
                'file_rows_not_exported' => array_sum(array_map(
                    static fn ($t) => $counts[$t],
                    self::FILE_TABLES,
                )),
                'counts' => $counts,
            ],
            'company' => $companyData,
            'zones' => [
                'zones' => DB::table('zones')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all(),
                'state_zone' => DB::table('state_zone')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all(),
            ],
            'tables' => $tables,
        ];
    }

    /** The backup as a pretty-printed JSON string. */
    public function exportJson(): string
    {
        return json_encode($this->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** Suggested download filename. */
    public function filename(): string
    {
        return 'truck-backup-' . now()->format('Y-m-d-Hi') . '.json';
    }

    /* ================================================================== */
    /* IMPORT                                                              */
    /* ================================================================== */

    /**
     * Restore a backup file.
     *
     * @param  'replace'|'merge'  $mode
     * @return array{ok: bool, error?: string, mode: string, restored: array<string, int>, skipped: array<string, int>, updated: array<string, int>, notes: array<int, string>}
     */
    public function import(string $json, string $mode = 'merge'): array
    {
        if (! in_array($mode, ['replace', 'merge'], true)) {
            return $this->fail("Unknown restore mode [{$mode}].");
        }

        $backup = json_decode($json, true);
        if (! is_array($backup)) {
            return $this->fail('The file is not valid JSON.');
        }

        $error = $this->validate($backup);
        if ($error !== null) {
            return $this->fail($error);
        }

        try {
            return DB::transaction(fn (): array => $mode === 'replace'
                ? $this->importReplace($backup)
                : $this->importMerge($backup));
        } catch (Throwable $e) {
            return $this->fail('Restore failed and was rolled back: ' . $e->getMessage());
        }
    }

    private function validate(array $backup): ?string
    {
        $meta = $backup['meta'] ?? null;
        if (! is_array($meta)) {
            return 'Not a Truck Accounting & Analyzing backup file (missing meta).';
        }
        if (($meta['format'] ?? null) !== self::FORMAT) {
            return 'Not a Truck Accounting & Analyzing backup file (unrecognized format).';
        }
        if ((int) ($meta['version'] ?? 0) > self::VERSION) {
            return 'This backup was made by a newer version of the app — update first, then restore.';
        }
        if (! is_array($backup['tables'] ?? null)) {
            return 'Backup file is missing its data tables.';
        }
        foreach (self::TABLES as $table) {
            if (array_key_exists($table, $backup['tables']) && ! is_array($backup['tables'][$table])) {
                return "Backup table [{$table}] is malformed.";
            }
        }

        return null;
    }

    /* ------------------------------------------------------------------ */
    /* REPLACE — exact restore                                            */
    /* ------------------------------------------------------------------ */

    private function importReplace(array $backup): array
    {
        $this->wiper->wipeAll();

        // A REPLACE restore also puts the zone mapping back exactly — the
        // wipe keeps zones by design, so clear them before re-inserting.
        DB::table('state_zone')->delete();
        DB::table('zones')->delete();

        // Zones (ids preserved so state_zone rows map straight back)
        if (isset($backup['zones']) && is_array($backup['zones'])) {
            foreach (['zones', 'state_zone'] as $zt) {
                foreach ($backup['zones'][$zt] ?? [] as $row) {
                    DB::table($zt)->insert($this->onlyExistingColumns($zt, $row));
                }
            }
        }

        // Company profile + invoice numbering + which dataset was active
        if (isset($backup['company']) && is_array($backup['company'])) {
            $safe = collect($backup['company'])->only(self::COMPANY_SAFE)->all();
            if ($safe !== []) {
                CompanySetting::current()->forceFill($safe)->save();
            }
        }

        $restored = [];
        foreach (self::TABLES as $table) {
            $rows = $backup['tables'][$table] ?? [];
            foreach ($rows as $row) {
                DB::table($table)->insert($this->prepareRow($table, $row));
            }
            if ($rows !== []) {
                $restored[$table] = count($rows);
            }
        }
        $this->syncSequences();
        $this->finish();

        $notes = ['Company profile, invoice numbering and zone mapping restored.'];
        if (($backup['meta']['file_rows_not_exported'] ?? 0) > 0) {
            $notes[] = (int) $backup['meta']['file_rows_not_exported']
                . ' uploaded file record(s) (rate cons, BOLs, PODs) are not part of a JSON backup — re-upload the documents you still need.';
        }

        return [
            'ok' => true,
            'mode' => 'replace',
            'restored' => $restored,
            'skipped' => [],
            'updated' => [],
            'notes' => $notes,
        ];
    }

    /* ------------------------------------------------------------------ */
    /* MERGE — add alongside current data                                 */
    /* ------------------------------------------------------------------ */

    private function importMerge(array $backup): array
    {
        $restored = [];
        $skipped = [];
        $updated = [];
        $notes = [];
        /** @var array<string, array<int, int>> $idMap table => old_id => new_id */
        $idMap = [];

        $insertMapped = function (string $table, array $row, array $fkMap = []) use (&$idMap, &$restored): int {
            $prepared = $this->prepareRow($table, $row);
            foreach ($fkMap as $column => $sourceTable) {
                if (array_key_exists($column, $prepared) && $prepared[$column] !== null) {
                    $prepared[$column] = $idMap[$sourceTable][(int) $prepared[$column]] ?? null;
                }
            }
            $oldId = (int) ($row['id'] ?? 0);
            $newId = DB::table($table)->insertGetId($prepared);
            $idMap[$table][$oldId] = $newId;
            $restored[$table] = ($restored[$table] ?? 0) + 1;

            return $newId;
        };

        $matchKey = static fn (array $row, string $column): string => mb_strtolower(trim((string) ($row[$column] ?? '')));

        foreach (['factoring_companies', 'brokers', 'drivers', 'trucks', 'trailers'] as $table) {
            $keyColumn = $table === 'factoring_companies' || $table === 'brokers' || $table === 'drivers' ? 'name' : 'unit_number';
            $existing = DB::table($table)->get()->groupBy(fn ($r) => (int) $r->is_demo . '|' . mb_strtolower(trim((string) $r->{$keyColumn})));

            foreach ($backup['tables'][$table] ?? [] as $row) {
                $key = (int) ($row['is_demo'] ?? 0) . '|' . $matchKey($row, $keyColumn);
                $match = $existing->get($key)?->first();

                if ($match) {
                    $idMap[$table][(int) ($row['id'] ?? 0)] = $match->id;
                    $skipped[$table] = ($skipped[$table] ?? 0) + 1;
                } else {
                    $insertMapped($table, $row);
                }
            }
        }

        // Factoring links on brokers weren't known when brokers were merged — fix them up now
        foreach ($backup['tables']['brokers'] ?? [] as $row) {
            if (! empty($row['factoring_company_id'])) {
                $newId = $idMap['brokers'][(int) $row['id']] ?? null;
                $newFactor = $idMap['factoring_companies'][(int) $row['factoring_company_id']] ?? null;
                if ($newId && $newFactor) {
                    DB::table('brokers')->where('id', $newId)->whereNull('factoring_company_id')->update(['factoring_company_id' => $newFactor]);
                }
            }
        }
        foreach ($backup['tables']['trucks'] ?? [] as $row) {
            if (! empty($row['assigned_driver_id'])) {
                $newId = $idMap['trucks'][(int) $row['id']] ?? null;
                $newDriver = $idMap['drivers'][(int) $row['assigned_driver_id']] ?? null;
                if ($newId && $newDriver) {
                    DB::table('trucks')->where('id', $newId)->whereNull('assigned_driver_id')->update(['assigned_driver_id' => $newDriver]);
                }
            }
        }

        // Loads — globally unique internal_load_number
        $existingLoadIds = DB::table('loads')->pluck('id', 'internal_load_number');
        foreach ($backup['tables']['loads'] ?? [] as $row) {
            $number = (string) ($row['internal_load_number'] ?? '');
            if ($number !== '' && $existingLoadIds->has($number)) {
                $idMap['loads'][(int) ($row['id'] ?? 0)] = $existingLoadIds->get($number);
                $skipped['loads'] = ($skipped['loads'] ?? 0) + 1;
                continue;
            }
            $insertMapped('loads', $row, [
                'broker_id' => 'brokers', 'driver_id' => 'drivers',
                'truck_id' => 'trucks', 'trailer_id' => 'trailers',
            ]);
        }

        // Settlements — unique number
        $existingSettlementIds = DB::table('settlements')->pluck('id', 'number');
        foreach ($backup['tables']['settlements'] ?? [] as $row) {
            $number = (string) ($row['number'] ?? '');
            if ($number !== '' && $existingSettlementIds->has($number)) {
                $idMap['settlements'][(int) ($row['id'] ?? 0)] = $existingSettlementIds->get($number);
                $skipped['settlements'] = ($skipped['settlements'] ?? 0) + 1;
                continue;
            }
            $insertMapped('settlements', $row, ['driver_id' => 'drivers']);
        }

        // Invoices — unique number
        $existingInvoiceIds = DB::table('invoices')->pluck('id', 'number');
        foreach ($backup['tables']['invoices'] ?? [] as $row) {
            $number = (string) ($row['number'] ?? '');
            if ($number !== '' && $existingInvoiceIds->has($number)) {
                $idMap['invoices'][(int) ($row['id'] ?? 0)] = $existingInvoiceIds->get($number);
                $skipped['invoices'] = ($skipped['invoices'] ?? 0) + 1;
                continue;
            }
            $insertMapped('invoices', $row, [
                'load_id' => 'loads', 'broker_id' => 'brokers', 'factoring_company_id' => 'factoring_companies',
            ]);
        }

        // Pure child rows — always inserted, parents remapped
        foreach ($backup['tables']['accessorials'] ?? [] as $row) {
            $insertMapped('accessorials', $row, ['load_id' => 'loads']);
        }
        foreach ($backup['tables']['expenses'] ?? [] as $row) {
            $insertMapped('expenses', $row, ['truck_id' => 'trucks', 'driver_id' => 'drivers', 'load_id' => 'loads']);
        }
        foreach ($backup['tables']['driver_deductions'] ?? [] as $row) {
            $insertMapped('driver_deductions', $row, ['driver_id' => 'drivers', 'load_id' => 'loads']);
        }
        foreach ($backup['tables']['invoice_payments'] ?? [] as $row) {
            $insertMapped('invoice_payments', $row, ['invoice_id' => 'invoices']);
        }

        // Market rates — skip exact duplicates only
        foreach ($backup['tables']['market_rates'] ?? [] as $row) {
            $prepared = $this->prepareRow('market_rates', $row);
            unset($prepared['id']);
            $exists = DB::table('market_rates')->where($prepared)->exists();
            if ($exists) {
                $skipped['market_rates'] = ($skipped['market_rates'] ?? 0) + 1;
            } else {
                DB::table('market_rates')->insert($prepared);
                $restored['market_rates'] = ($restored['market_rates'] ?? 0) + 1;
            }
        }

        // Diesel — same week + region = update the price, else insert
        foreach ($backup['tables']['diesel_prices'] ?? [] as $row) {
            $prepared = $this->prepareRow('diesel_prices', $row);
            unset($prepared['id']);
            $key = ['week_of' => $prepared['week_of'], 'region' => $prepared['region']];
            $current = DB::table('diesel_prices')->where($key)->first();
            if ($current === null) {
                DB::table('diesel_prices')->insert($prepared);
                $restored['diesel_prices'] = ($restored['diesel_prices'] ?? 0) + 1;
            } elseif ((int) $current->price_cents_per_gallon !== (int) $prepared['price_cents_per_gallon']) {
                DB::table('diesel_prices')->where('id', $current->id)->update(['price_cents_per_gallon' => $prepared['price_cents_per_gallon']]);
                $updated['diesel_prices'] = ($updated['diesel_prices'] ?? 0) + 1;
            } else {
                $skipped['diesel_prices'] = ($skipped['diesel_prices'] ?? 0) + 1;
            }
        }

        // lane_prices intentionally not merged — derived data, rebuilt below

        $this->bumpInvoiceCounter($backup);
        $this->finish();
        $notes[] = 'Lane prices were recalculated from the merged rates and loads.';

        return ['ok' => true, 'mode' => 'merge', 'restored' => $restored, 'skipped' => $skipped, 'updated' => $updated, 'notes' => $notes];
    }

    /* ------------------------------------------------------------------ */
    /* Helpers                                                            */
    /* ------------------------------------------------------------------ */

    /** Drop unknown columns, null user references, keep ids + is_demo. */
    private function prepareRow(string $table, array $row): array
    {
        $row = $this->onlyExistingColumns($table, $row);

        foreach (self::USER_COLUMNS as $column) {
            if (array_key_exists($column, $row)) {
                $row[$column] = null; // users are not part of a backup
            }
        }

        return $row;
    }

    /** Keep only columns that exist on this install (older backups may lack some). */
    private function onlyExistingColumns(string $table, array $row): array
    {
        $columns = collect(DB::getSchemaBuilder()->getColumnListing($table));

        return collect($row)->only($columns)->all();
    }

    /**
     * After explicit-id inserts the auto-increment counters must be pushed
     * past the restored ids, or the next new row would collide.
     */
    private function syncSequences(): void
    {
        $driver = DB::getDriverName();

        foreach (self::TABLES as $table) {
            $max = (int) (DB::table($table)->max('id') ?? 0);
            if ($max < 1) {
                continue;
            }

            try {
                if ($driver === 'sqlite') {
                    DB::statement('DELETE FROM sqlite_sequence WHERE name = ?', [$table]);
                    DB::insert('INSERT INTO sqlite_sequence (name, seq) VALUES (?, ?)', [$table, $max]);
                } elseif ($driver === 'mysql') {
                    DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = " . ($max + 1));
                }
            } catch (Throwable) {
                // Counter sync is best-effort — a failing platform simply skips it.
            }
        }
    }

    /** Keep the invoice counter ahead of any number a merge restored. */
    private function bumpInvoiceCounter(array $backup): void
    {
        $maxRestored = 0;
        foreach ($backup['tables']['invoices'] ?? [] as $row) {
            if (preg_match('/^(\d+)$/', (string) ($row['number'] ?? ''), $m)) {
                $maxRestored = max($maxRestored, (int) $m[1]);
            }
        }

        $company = CompanySetting::current();
        if ($maxRestored >= (int) $company->invoice_next_number) {
            $company->forceFill(['invoice_next_number' => $maxRestored + 1])->save();
        }
    }

    /** Post-import common work: rebuild lanes, drop mode-aware caches. */
    private function finish(): void
    {
        try {
            app(LaneService::class)->rebuild();
        } catch (Throwable) {
            // Lanes are derived data — never let a rebuild failure fail a restore.
        }
        DataMode::flush();
    }

    /** @return array{ok: false, error: string, mode: string, restored: array<string, int>, skipped: array<string, int>, updated: array<string, int>, notes: array<int, string>} */
    private function fail(string $message): array
    {
        return ['ok' => false, 'error' => $message, 'mode' => '', 'restored' => [], 'skipped' => [], 'updated' => [], 'notes' => []];
    }
}
