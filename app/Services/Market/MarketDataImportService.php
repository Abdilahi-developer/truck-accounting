<?php

declare(strict_types=1);

namespace App\Services\Market;

use App\Models\DieselPrice;
use App\Models\MarketRate;
use App\Support\DataMode;
use App\Support\ImportFileParser;

/**
 * Imports market data from an uploaded CSV (or JSON array) file on the
 * Control Data page. Rows always land in the ACTIVE dataset.
 *
 * File parsing + lenient header matching live in App\Support\ImportFileParser,
 * shared with the bulk loads / invoices imports so every upload accepts the
 * same "messy real-world file" grammar. Everything invalid is skipped and
 * reported with its row number — one bad row never blocks the rest.
 */
final class MarketDataImportService
{
    /** Max errors kept for the flash message. */
    private const MAX_ERRORS = 20;

    /** Header synonyms per logical field (keys already normalized). */
    private const RATE_HEADERS = [
        'origin_state'      => ['originstate', 'origin', 'from', 'fromstate', 'pickupstate', 'ostate', 'orig'],
        'origin_city'       => ['origincity', 'fromcity', 'pickupcity'],
        'destination_state' => ['destinationstate', 'deststate', 'destination', 'dest', 'to', 'tostate', 'deliverystate', 'dstate'],
        'destination_city'  => ['destinationcity', 'destcity', 'deliverycity', 'tocity'],
        'equipment_type'    => ['equipment', 'equipmenttype', 'trailer', 'trailertype', 'eq'],
        'rate_cents'        => ['rate', 'rateusd', 'ratedollars', 'pay', 'linehaul', 'amount', 'average', 'avgrate', 'rateperload'],
        'rate_cents_explicit' => ['ratecents', 'ratecentstotal'],
        'miles'             => ['miles', 'loadedmiles', 'distance', 'mi', 'length'],
        // How many loads one row represents — load boards report this as
        // "loads posted" per lane per week. Defaults to 1 (single posting).
        'load_count'        => ['loadcount', 'loads', 'loadvolume', 'postings', 'loadpostings', 'loadsbooked', 'trips', 'moves', 'volume'],
        // $/mile when the source reports it directly instead of (or besides)
        // rate + miles. Used to derive whichever of the two is missing.
        'rate_per_mile'     => ['ratepermile', 'rpm', 'averagerpm', 'avgrpm', 'avglinehaulratepermile', 'permile', 'ratemile', 'dollarspermile', 'dpm'],
        'source'            => ['source', 'board', 'loadboard', 'where'],
        'seen_on'           => ['seenon', 'date', 'dateseen', 'observed', 'observedon', 'week', 'weekof', 'asof'],
        'notes'             => ['notes', 'note', 'comments', 'comment'],
    ];

    private const DIESEL_HEADERS = [
        'week_of' => ['weekof', 'week', 'date', 'period', 'weekstarting', 'weekstart', 'asof'],
        'price_cents_per_gallon' => ['price', 'pricepergallon', 'diesel', 'dieselprice', 'usd', 'value', 'cpg', 'average', 'avg'],
        'price_cents_explicit' => ['centspergallon', 'pricecents', 'cpccents', 'cents'],
        'region'  => ['region', 'area'],
    ];

    /**
     * @return array{imported: int, skipped: int, duplicates: int, errors: array<int, string>}
     */
    public function importMarketRates(string $contents, string $extension = 'csv'): array
    {
        $rows = ImportFileParser::parse($contents, $extension, ImportFileParser::NEEDLES_MARKET);
        if (isset($rows['error'])) {
            return ['imported' => 0, 'skipped' => 0, 'duplicates' => 0, 'errors' => [$rows['error']]];
        }

        [$headers, $dataRows] = $rows;
        $map = ImportFileParser::mapHeaders($headers, self::RATE_HEADERS);

        $missing = [];
        foreach (['origin_state', 'destination_state', 'rate_cents'] as $required) {
            if ($map[$required] === null && $required === 'rate_cents' && $map['rate_per_mile'] === null) {
                $missing[] = 'rate (or rate_per_mile)';
            } elseif ($map[$required] === null) {
                $missing[] = $required;
            }
        }
        $missing = array_values(array_unique($missing));
        if ($missing !== []) {
            return ['imported' => 0, 'skipped' => 0, 'duplicates' => 0, 'errors' => [
                'Required column(s) not found: ' . implode(', ', $missing)
                . '. Recognized headers: origin/origin_state, destination/destination_state/dest/to, rate (or rate_per_mile), equipment, miles, load_count, source, seen_on, origin_city, destination_city, notes.',
            ]];
        }

        $result = ['imported' => 0, 'skipped' => 0, 'duplicates' => 0, 'errors' => []];

        foreach ($dataRows as $lineNumber => $row) {
            $error = $this->importRateRow($row, $map);
            if ($error === null) {
                $result['imported']++;
            } elseif ($error === 'duplicate') {
                $result['duplicates']++;
            } else {
                $result['skipped']++;
                if (count($result['errors']) < self::MAX_ERRORS) {
                    $result['errors'][] = "Line {$lineNumber}: {$error}";
                }
            }
        }

        if ($result['imported'] > 0) {
            app(LaneService::class)->rebuild(); // lanes are derived from rates
        }

        return $result;
    }

    /**
     * @return array{imported: int, skipped: int, errors: array<int, string>}
     */
    public function importDieselPrices(string $contents, string $extension = 'csv'): array
    {
        $rows = ImportFileParser::parse($contents, $extension, ImportFileParser::NEEDLES_MARKET);
        if (isset($rows['error'])) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [$rows['error']]];
        }

        [$headers, $dataRows] = $rows;
        $map = ImportFileParser::mapHeaders($headers, self::DIESEL_HEADERS);

        if ($map['week_of'] === null || $map['price_cents_per_gallon'] === null) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [
                'Required column(s) not found: week_of + price. Recognized headers: week/date/period and price/diesel/usd (or cents_per_gallon).',
            ]];
        }

        $result = ['imported' => 0, 'skipped' => 0, 'errors' => []];

        foreach ($dataRows as $lineNumber => $row) {
            $error = $this->importDieselRow($row, $map);
            if ($error === null) {
                $result['imported']++;
            } else {
                $result['skipped']++;
                if (count($result['errors']) < self::MAX_ERRORS) {
                    $result['errors'][] = "Line {$lineNumber}: {$error}";
                }
            }
        }

        DataMode::flush(); // diesel cache key depends on the active mode

        return $result;
    }

    /* ---------------------------------------------------------------- */
    /* Row-level import + validation                                     */
    /* ---------------------------------------------------------------- */

    private function importRateRow(array $row, array $map): ?string
    {
        $origin = ImportFileParser::state($row, $map['origin_state']);
        if ($origin === null) {
            return 'invalid or missing origin state (use 2-letter codes, e.g. IL)';
        }

        $destination = ImportFileParser::state($row, $map['destination_state']);
        if ($destination === null) {
            return 'invalid or missing destination state (use 2-letter codes, e.g. GA)';
        }

        $equipment = 'dry_van';
        if ($map['equipment_type'] !== null) {
            $equipment = ImportFileParser::equipment(ImportFileParser::cell($row, $map['equipment_type']));
            if ($equipment === null) {
                return 'unknown equipment type';
            }
        }

        // ---- rate, rate-per-mile and miles: take what the file gives and
        //      derive whichever of the three is missing.
        $rawRate = ImportFileParser::cell($row, $map['rate_cents']);
        $rawRateExplicit = $map['rate_cents_explicit'] !== null ? ImportFileParser::cell($row, $map['rate_cents_explicit']) : null;
        $cents = null;
        if ($rawRateExplicit !== null && $rawRateExplicit !== '') {
            $cents = ImportFileParser::moneyToCents($rawRateExplicit, true);
        } elseif ($rawRate !== null && $rawRate !== '') {
            $cents = ImportFileParser::moneyToCents($rawRate, false);
        }
        if ($cents !== null && ($cents < 100 || $cents > 2_500_000)) {
            return 'rate out of range ($1 – $25,000)';
        }

        $rpmCents = null;
        if ($map['rate_per_mile'] !== null) {
            $rawRpm = ImportFileParser::cell($row, $map['rate_per_mile']);
            if ($rawRpm !== null && $rawRpm !== '') {
                $rpmCents = ImportFileParser::moneyToCents($rawRpm, false);
                if ($rpmCents === null || $rpmCents < 25 || $rpmCents > 20_000) {
                    return 'rate per mile out of range ($0.25 – $200/mi)';
                }
            }
        }

        $miles = null;
        if ($map['miles'] !== null) {
            $milesVal = ImportFileParser::cell($row, $map['miles']);
            if ($milesVal !== null && $milesVal !== '') {
                $miles = (int) round((float) preg_replace('/[^0-9.\-]/', '', $milesVal));
                if ($miles < 0 || $miles > 10_000) {
                    return 'miles out of range';
                }
                if ($miles === 0) {
                    $miles = null;
                }
            }
        }

        // No total rate but $/mi + miles -> rate = rpm x miles.
        if ($cents === null) {
            if ($rpmCents !== null && $miles !== null && $miles > 0) {
                $cents = (int) round($rpmCents * $miles);
                if ($cents < 100 || $cents > 2_500_000) {
                    return 'rate out of range ($1 – $25,000)';
                }
            } else {
                return 'missing rate (give rate, or rate_per_mile + miles)';
            }
        }

        // No miles but rate + $/mi -> miles = rate / rpm.
        if ($miles === null && $rpmCents !== null && $rpmCents > 0) {
            $miles = (int) round($cents / $rpmCents);
            if ($miles < 1 || $miles > 10_000) {
                return 'miles out of range';
            }
        }

        // How many loads this row represents (weekly snapshot rows carry
        // the lane's postings; a single observed posting stays 1).
        $loadCount = 1;
        if ($map['load_count'] !== null) {
            $parsed = ImportFileParser::optionalInt($row, $map['load_count'], 1, 1, 1_000_000);
            if ($parsed === null) {
                return 'load_count out of range (1 – 1,000,000)';
            }
            $loadCount = $parsed;
        }

        $seenOn = today()->toDateString();
        if ($map['seen_on'] !== null) {
            $dateVal = ImportFileParser::cell($row, $map['seen_on']);
            if ($dateVal !== null && trim($dateVal) !== '') {
                $seenOn = ImportFileParser::date($dateVal);
                if ($seenOn === null) {
                    return 'unrecognized date (use YYYY-MM-DD or MM/DD/YYYY)';
                }
            }
        }

        $attributes = [
            'origin_state'      => $origin,
            'origin_city'       => ImportFileParser::optionalString($row, $map['origin_city']),
            'destination_state' => $destination,
            'destination_city'  => ImportFileParser::optionalString($row, $map['destination_city']),
            'equipment_type'    => $equipment,
            'rate_cents'        => $cents,
            'miles'             => $miles,
            'load_count'        => $loadCount,
            'rpm_cents'         => $rpmCents,
            'source'            => ImportFileParser::optionalString($row, $map['source']),
            'seen_on'           => $seenOn,
            'notes'             => ImportFileParser::optionalString($row, $map['notes']),
        ];

        // Re-uploading the same snapshot (or the same file twice) must not
        // double-count volume — an identical row already stored is skipped.
        // seen_on goes through whereDate(): the date cast stores
        // "Y-m-d 00:00:00", so a plain where() would never match.
        $duplicate = MarketRate::query()->whereDate('seen_on', $seenOn);
        foreach ($attributes as $column => $value) {
            if ($column === 'seen_on') {
                continue;
            }
            $value === null
                ? $duplicate->whereNull($column)
                : $duplicate->where($column, $value);
        }
        if ($duplicate->exists()) {
            return 'duplicate';
        }

        MarketRate::create($attributes);

        return null;
    }

    private function importDieselRow(array $row, array $map): ?string
    {
        $dateVal = ImportFileParser::cell($row, $map['week_of']);
        $weekOf = ($dateVal !== null && trim($dateVal) !== '') ? ImportFileParser::date($dateVal) : null;
        if ($weekOf === null) {
            return 'unrecognized date (use YYYY-MM-DD or MM/DD/YYYY)';
        }

        $explicit = $map['price_cents_explicit'] !== null ? ImportFileParser::cell($row, $map['price_cents_explicit']) : null;
        if ($explicit !== null && $explicit !== '') {
            $cents = ImportFileParser::moneyToCents($explicit, true);
        } else {
            $price = ImportFileParser::cell($row, $map['price_cents_per_gallon']);
            $cents = ($price !== null && $price !== '') ? ImportFileParser::moneyToCents($price, false) : null;
        }
        if ($cents === null || $cents < 50 || $cents > 2000) {
            return 'price out of range ($0.50 – $20.00/gal)';
        }

        $regionVal = ImportFileParser::optionalString($row, $map['region']);
        $region = ($regionVal !== null && $regionVal !== '') ? $regionVal : 'national';

        DieselPrice::updateOrCreate(
            ['week_of' => $weekOf, 'region' => $region],
            ['price_cents_per_gallon' => $cents],
        );

        return null;
    }
}
