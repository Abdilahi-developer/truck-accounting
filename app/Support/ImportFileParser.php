<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\EquipmentType;
use Illuminate\Support\Carbon;

/**
 * Shared, lenient parsing for every file uploaded on the Control Data page
 * (market rates, diesel history, bulk loads, bulk invoices, JSON backups
 * are handled elsewhere).
 *
 * Extracted from MarketDataImportService so bulk imports accept exactly the
 * same "messy real-world file" grammar:
 *
 *   - CSV, TSV, semicolon or pipe delimited (delimiter sniffed)
 *   - JSON arrays of row objects (optionally wrapped in a key)
 *   - BOM stripped, title lines before the header skipped
 *   - header names matched after lowercasing and stripping punctuation
 *   - dates: YYYY-MM-DD, M/D/YYYY, Excel serials, and common text formats
 *   - money: "$2,450.50", "2450.5", "(45)"-free plain numbers, or raw cents
 */
final class ImportFileParser
{
    /** Header-lookahead needles for each import type — used to detect the
     *  real header row when a board export starts with a title line. */
    public const NEEDLES_MARKET = ['origin', 'destination', 'dest', 'from', 'to', 'rate', 'price', 'week', 'date', 'equipment'];
    public const NEEDLES_LOADS = ['broker', 'driver', 'truck', 'pickup', 'delivery', 'rate', 'miles', 'load', 'origin', 'destination'];
    public const NEEDLES_INVOICES = ['invoice', 'number', 'broker', 'amount', 'total', 'issue', 'due', 'paid', 'subtotal', 'date'];

    public const US_STATES = [
        'AL','AK','AZ','AR','CA','CO','CT','DE','DC','FL','GA','HI','ID','IL','IN','IA','KS','KY','LA',
        'ME','MD','MA','MI','MN','MS','MO','MT','NE','NV','NH','NJ','NM','NY','NC','ND','OH','OK','OR',
        'PA','RI','SC','SD','TN','TX','UT','VT','VA','WA','WV','WI','WY','PR',
    ];

    private const EQUIPMENT_ALIASES = [
        'dryvan' => 'dry_van', 'van' => 'dry_van', 'dv' => 'dry_van',
        'reefer' => 'reefer', 'refrigerated' => 'reefer', 'reef' => 'reefer',
        'flatbed' => 'flatbed', 'flat' => 'flatbed', 'fb' => 'flatbed',
        'stepdeck' => 'step_deck', 'stepdecktrailer' => 'step_deck', 'sd' => 'step_deck',
        'poweronly' => 'power_only', 'po' => 'power_only',
        'boxtruck' => 'box_truck', 'box' => 'box_truck',
        'hotshot' => 'hotshot', 'hots' => 'hotshot',
    ];

    /* ---------------------------------------------------------------- */
    /* File-level parsing                                                */
    /* ---------------------------------------------------------------- */

    /**
     * Parse CSV or JSON into [headers, rows]. Rows are keyed by LINE NUMBER
     * (header = line 1, first data row = line 2) so errors read naturally.
     *
     * @param array<string> $headerNeedles
     * @return array{0: array<string>, 1: array<int, array<string>>}|array{error: string}
     */
    public static function parse(string $contents, string $extension = 'csv', array $headerNeedles = self::NEEDLES_MARKET): array
    {
        $contents = trim(self::stripBom($contents));

        if ($contents === '') {
            return ['error' => 'The file is empty.'];
        }

        $extension = strtolower(trim($extension, '. '));

        if ($extension === 'json' || str_starts_with($contents, '[') || str_starts_with($contents, '{')) {
            return self::parseJson($contents);
        }

        return self::parseCsv($contents, $headerNeedles);
    }

    /** @return array{0: array<string>, 1: array<int, array<string>>}|array{error: string} */
    private static function parseJson(string $contents): array
    {
        $decoded = json_decode($contents, true);

        if (! is_array($decoded)) {
            return ['error' => 'The JSON file does not contain a valid array of objects.'];
        }

        // Single object with a wrapping key, e.g. {"rates": [...]} or {"data": [...]}
        if (array_is_list($decoded) === false) {
            foreach ($decoded as $value) {
                if (is_array($value) && array_is_list($value) && $value !== [] && is_array($value[0])) {
                    $decoded = $value;
                    break;
                }
            }
        }

        if ($decoded === [] || ! array_is_list($decoded) || ! is_array($decoded[0])) {
            return ['error' => 'The JSON file does not contain an array of row objects.'];
        }

        $headers = array_values(array_unique(array_merge(...array_map(
            static fn (array $row): array => array_keys($row),
            array_slice($decoded, 0, 50),
        ))));

        $rows = [];
        foreach ($decoded as $index => $row) {
            $values = [];
            foreach ($headers as $header) {
                $value = $row[$header] ?? '';
                $values[] = is_scalar($value) || $value === null ? (string) $value : json_encode($value);
            }
            $rows[$index + 2] = $values; // +2: header line + 1-based index, matches CSV numbering
        }

        return [$headers, $rows];
    }

    /** @return array{0: array<string>, 1: array<int, array<string>>}|array{error: string} */
    private static function parseCsv(string $contents, array $headerNeedles): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $contents) ?: [];
        $lines = array_values(array_filter($lines, static fn (string $line): bool => trim($line) !== ''));
        // Strip a title line before the header (common in board exports).
        if (isset($lines[0]) && ! self::looksLikeHeader($lines[0], $headerNeedles)) {
            array_shift($lines);
        }

        if (count($lines) < 2) {
            return ['error' => 'No data rows found — expected a header line plus at least one row.'];
        }

        $delimiter = self::sniffDelimiter($lines[0]);
        $headers = array_map(
            static fn ($h) => trim((string) $h),
            str_getcsv((string) array_shift($lines), $delimiter),
        );

        $rows = [];
        $lineNumber = 2;
        foreach ($lines as $line) {
            $values = str_getcsv($line, $delimiter);
            $rows[$lineNumber] = array_map(
                static fn ($v) => is_string($v) ? trim($v) : $v,
                $values,
            );
            $lineNumber++;
        }

        return [$headers, $rows];
    }

    private static function sniffDelimiter(string $headerLine): string
    {
        $counts = [
            ',' => substr_count($headerLine, ','),
            ';' => substr_count($headerLine, ';'),
            "\t" => substr_count($headerLine, "\t"),
            '|' => substr_count($headerLine, '|'),
        ];
        arsort($counts);

        return (string) array_key_first($counts);
    }

    /** @param array<string> $needles */
    private static function looksLikeHeader(string $line, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (stripos(self::normalize($line), $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /* ---------------------------------------------------------------- */
    /* Header mapping                                                    */
    /* ---------------------------------------------------------------- */

    /**
     * Build [logical_field => column_index] from the file's header row.
     *
     * @param array<string> $headers
     */
    public static function mapHeaders(array $headers, array $synonyms): array
    {
        $normalized = [];
        foreach (array_values($headers) as $index => $header) {
            $normalized[self::normalize((string) $header)] = $index;
        }

        $map = [];
        foreach ($synonyms as $field => $candidates) {
            $map[$field] = null;
            foreach ($candidates as $candidate) {
                if (isset($normalized[$candidate]) && $map[$field] === null) {
                    $map[$field] = $normalized[$candidate];
                }
            }
        }

        return $map;
    }

    /* ---------------------------------------------------------------- */
    /* Cell / value helpers                                              */
    /* ---------------------------------------------------------------- */

    public static function normalize(string $value): string
    {
        $value = strtolower(trim($value));

        return preg_replace('/[^a-z0-9]/', '', $value) ?? $value;
    }

    public static function cell(array $row, ?int $index): ?string
    {
        if ($index === null || ! array_key_exists($index, $row)) {
            return null;
        }

        $value = $row[$index];

        return is_scalar($value) ? trim((string) $value) : null;
    }

    public static function optionalString(array $row, ?int $index, int $max = 240): ?string
    {
        $value = self::cell($row, $index);

        return ($value === null || $value === '') ? null : mb_substr($value, 0, $max);
    }

    public static function state(array $row, ?int $index): ?string
    {
        $value = strtoupper((string) self::cell($row, $index));

        return in_array($value, self::US_STATES, true) ? $value : null;
    }

    /** Lenient equipment matching: enum values, labels or common aliases. */
    public static function equipment(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return 'dry_van';
        }

        $normalized = self::normalize($value);

        foreach (EquipmentType::cases() as $case) {
            if ($normalized === self::normalize($case->value) || $normalized === self::normalize($case->label())) {
                return $case->value;
            }
        }

        return self::EQUIPMENT_ALIASES[$normalized] ?? null;
    }

    /** Dollar ("2.75", "$2,750.50") or cents ("275") value -> integer cents. */
    public static function moneyToCents(string $value, bool $isCents): ?int
    {
        $clean = preg_replace('/[^0-9.\-]/', '', $value);

        if ($clean === null || $clean === '' || $clean === '-' || $clean === '.') {
            return null;
        }

        $float = (float) $clean;

        return (int) round($isCents ? $float : $float * 100);
    }

    /** Optional integer (miles, weight…); null/empty -> $default. */
    public static function optionalInt(array $row, ?int $index, ?int $default = null, int $min = 0, int $max = PHP_INT_MAX): ?int
    {
        $value = self::cell($row, $index);
        if ($value === null || $value === '') {
            return $default;
        }

        $int = (int) round((float) preg_replace('/[^0-9.\-]/', '', $value) ?? '');

        if ($int < $min || $int > $max) {
            return null; // out of range -> treated as invalid by the caller
        }

        return $int;
    }

    /** Flexible DATE parsing -> Y-m-d string, or null when unparseable. */
    public static function date(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'n/j/Y', 'm/d/Y', 'j/n/Y', 'd/m/Y', 'Y/m/d', 'm-d-Y', 'M j, Y', 'F j, Y'] as $format) {
            try {
                if (Carbon::hasFormat($value, $format)) {
                    return Carbon::createFromFormat($format, $value)->toDateString();
                }
            } catch (\Throwable) {
                // try the next format
            }
        }

        // Excel serial date (days since 1899-12-30)
        if (preg_match('/^\d{5}(\.\d+)?$/', $value)) {
            return Carbon::create(1899, 12, 30)->addDays((int) (float) $value)->toDateString();
        }

        return null;
    }

    /**
     * Flexible DATETIME parsing (pickup / delivery timestamps) ->
     * "Y-m-d H:i:s" string, or null. Accepts date-only values (midnight),
     * "Y-m-d H:i[:s]", "M/D/YYYY H:MM AM", and ISO "Y-m-dTH:i:s".
     */
    public static function datetime(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        // Split off a trailing time part if present
        if (preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{1,2}:\d{2}(?::\d{2})?)(?:\s*[AaPp][Mm])?$/', $value, $m)) {
            $date = self::date($m[1]) ?? $m[1];
            $time = str_pad($m[2], 5, '0', STR_PAD_LEFT);

            return $date . ' ' . $time . (strlen($m[2]) > 5 ? '' : ':00');
        }

        if (preg_match('/^(\d{1,2}\/\d{1,2}\/\d{4})\s+(\d{1,2}:\d{2}(?::\d{2})?)\s*([AaPp][Mm])?$/i', $value, $m)) {
            $date = self::date($m[1]);
            if ($date === null) {
                return null;
            }
            $time = $m[2];
            if (! empty($m[3])) {
                $time = self::to24Hour($time, strtoupper($m[3]));
            }

            return $date . ' ' . str_pad($time, 8, ':00');
        }

        // Plain date -> midnight
        $date = self::date($value);

        return $date === null ? null : $date . ' 00:00:00';
    }

    private static function to24Hour(string $time, string $meridiem): string
    {
        [$h, $rest] = array_pad(explode(':', $time, 2), 2, '00');
        $h = (int) $h;
        if (strtoupper($meridiem) === 'PM' && $h < 12) {
            $h += 12;
        }
        if (strtoupper($meridiem) === 'AM' && $h === 12) {
            $h = 0;
        }

        return str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':' . $rest;
    }

    private static function stripBom(string $contents): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
    }
}
