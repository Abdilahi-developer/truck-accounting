<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Enums\InvoiceStatus;
use App\Enums\LoadStatus;
use App\Models\Broker;
use App\Models\CompanySetting;
use App\Models\Driver;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Load;
use App\Models\Trailer;
use App\Models\Truck;
use App\Services\Money\LoadCalculator;
use App\Support\ImportFileParser;

/**
 * Bulk import of LOADS and INVOICES from CSV / TSV / JSON files on the
 * Control Data page — bring a season of history into the tool in one drop
 * instead of typing load by load.
 *
 * Same lenient grammar as the market imports (App\Support\ImportFileParser):
 * any column order, header naming is forgiving, delimiter sniffed.
 *
 * Loads:     broker / driver / truck are matched case-insensitively by name
 *            or unit number in the ACTIVE dataset and auto-created when
 *            missing (pay defaults to 0% — configure on the Drivers page;
 *            the import warns about every auto-created row). Internal load
 *            numbers auto-continue the TA- sequence; rows whose
 *            broker_reference was already booked are skipped as duplicates.
 *
 * Invoices:  numbers auto-continue the INV- sequence; duplicate numbers are
 *            skipped. amount_paid creates a matching payment row so aging
 *            and reports stay consistent. Due date defaults to the broker's
 *            payment terms.
 *
 * One bad row never blocks the file — every skip is reported with its line
 * number, exactly like the market imports.
 */
final class BulkImportService
{
    private const MAX_ERRORS = 20;
    private const MAX_WARNINGS = 10;

    private const LOAD_HEADERS = [
        'broker'              => ['broker', 'brokername', 'carrier', 'customer'],
        'broker_reference'    => ['brokerreference', 'brokerref', 'brokerrefnumber', 'reference', 'ref', 'refnumber', 'booking', 'confirmation', 'confirmationnumber', 'brokerload', 'brokerloadnumber', 'loadid', 'shipment', 'shipmentid', 'pro', 'ponumber', 'po'],
        'internal_load_number' => ['internalloadnumber', 'loadnumber', 'ournumber', 'internalid', 'internalreference', 'ta'],
        'driver'              => ['driver', 'drivername'],
        'truck'               => ['truck', 'trucknumber', 'unit', 'unitnumber', 'powerunit', 'tractor', 'tractorunit'],
        'trailer'             => ['trailer', 'trailernumber', 'trailerunit'],
        'pickup_city'         => ['pickupcity', 'origin', 'origincity', 'from', 'fromcity', 'shippercity', 'pickuplocation'],
        'pickup_state'        => ['pickupstate', 'originstate', 'fromstate', 'shipperstate'],
        'pickup_zip'          => ['pickupzip', 'originzip', 'fromzip'],
        'pickup_at'           => ['pickupat', 'pickupdate', 'pickuptime', 'pickupdatetime', 'pickup', 'appt', 'appointment', 'shipdate', 'pickupdateandtime'],
        'delivery_city'       => ['deliverycity', 'destination', 'destinationcity', 'tocity', 'consigneecity', 'deliverylocation', 'dropoffcity'],
        'delivery_state'      => ['deliverystate', 'destinationstate', 'tostate', 'consigneestate', 'dropoffstate'],
        'delivery_zip'        => ['deliveryzip', 'destinationzip', 'tozip'],
        'delivery_at'         => ['deliveryat', 'deliverydate', 'deliverytime', 'deliverydatetime', 'deliveryappt', 'deldate', 'deliverydateandtime'],
        'loaded_miles'        => ['loadedmiles', 'miles', 'loadmiles', 'distance', 'mi', 'length'],
        'deadhead_miles'      => ['deadheadmiles', 'deadhead', 'dh', 'dhmiles'],
        'rate_cents'          => ['rate', 'rateusd', 'ratedollars', 'pay', 'linehaul', 'gross', 'amount', 'freight', 'revenue', 'linetotal', 'allin', 'rateperload'],
        'driver_pay_cents'    => ['driverpay', 'driverpayusd', 'driverrate', 'driverpaydollars', 'payperload', 'drivercompensation'],
        'equipment_type'      => ['equipment', 'equipmenttype', 'trailertype', 'eq'],
        'commodity'           => ['commodity', 'freightdescription', 'goods', 'product', 'description'],
        'weight_lbs'          => ['weight', 'weightlbs', 'lbs', 'pounds', 'grossweight'],
        'status'              => ['status', 'loadstatus'],
        'notes'               => ['notes', 'note', 'comments', 'comment', 'remarks'],
    ];

    private const INVOICE_HEADERS = [
        'number'              => ['number', 'invoicenumber', 'invoice', 'inv', 'invno', 'invoiceno'],
        'broker'              => ['broker', 'brokername', 'customer', 'billto', 'billtoname'],
        'load'                => ['load', 'loadnumber', 'internalloadnumber', 'loadid', 'ourload', 'ourloadnumber', 'ta'],
        'subtotal_cents'      => ['subtotal', 'amount', 'linehaul', 'freight', 'rate', 'net', 'gross', 'subtotalamount'],
        'tax_cents'           => ['tax', 'taxamount', 'salestax'],
        'total_cents'         => ['total', 'totalamount', 'totaldue', 'invoicetotal', 'amountdue', 'balance', 'grandtotal'],
        'amount_paid_cents'   => ['amountpaid', 'paid', 'payment', 'paymentreceived', 'amountreceived', 'paidamount'],
        'issue_date'          => ['issuedate', 'date', 'invoicedate', 'dateissued'],
        'due_date'            => ['duedate', 'due', 'paymentdue'],
        'status'              => ['status', 'invoicestatus'],
        'paid_on'             => ['paidon', 'paiddate', 'paymentdate', 'paidat'],
        'factoring_company'   => ['factoringcompany', 'factor', 'factoring'],
        'factoring_fee_cents' => ['factoringfee', 'factorfee', 'fee', 'fees'],
        'advance_cents'       => ['advance', 'advanceamount', 'cashadvance'],
        'reserve_cents'       => ['reserve', 'reserveamount', 'reserveheld'],
        'notes'               => ['notes', 'note', 'memo', 'comments'],
    ];

    public function __construct(
        private readonly LoadCalculator $calculator,
    ) {}

    /**
     * @return array{imported: int, skipped: int, errors: array<int, string>, warnings: array<int, string>, created: array<string, int>}
     */
    public function importLoads(string $contents, string $extension = 'csv'): array
    {
        $rows = ImportFileParser::parse($contents, $extension, ImportFileParser::NEEDLES_LOADS);
        if (isset($rows['error'])) {
            return $this->emptyResult([$rows['error']]);
        }

        [$headers, $dataRows] = $rows;
        $map = ImportFileParser::mapHeaders($headers, self::LOAD_HEADERS);

        if ($map['broker'] === null || $map['rate_cents'] === null) {
            return $this->emptyResult([
                'Required column(s) not found: broker + rate. Recognized headers include: broker, driver, truck, trailer, pickup_city, pickup_state, pickup_at, delivery_city, delivery_state, delivery_at, miles, deadhead_miles, rate, driver_pay, equipment_type, commodity, weight, status, broker_reference, load_number, notes.',
            ]);
        }

        $result = $this->emptyResult();

        foreach ($dataRows as $lineNumber => $row) {
            try {
                $error = $this->importLoadRow($row, $map, $result);
                if ($error === null) {
                    $result['imported']++;
                } else {
                    $result['skipped']++;
                    $this->pushLimited($result['errors'], "Line {$lineNumber}: {$error}", self::MAX_ERRORS);
                }
            } catch (\Throwable $e) {
                $result['skipped']++;
                $this->pushLimited($result['errors'], "Line {$lineNumber}: could not import ({$e->getMessage()})", self::MAX_ERRORS);
            }
        }

        return $result;
    }

    /**
     * @return array{imported: int, skipped: int, errors: array<int, string>, warnings: array<int, string>, created: array<string, int>}
     */
    public function importInvoices(string $contents, string $extension = 'csv'): array
    {
        $rows = ImportFileParser::parse($contents, $extension, ImportFileParser::NEEDLES_INVOICES);
        if (isset($rows['error'])) {
            return $this->emptyResult([$rows['error']]);
        }

        [$headers, $dataRows] = $rows;
        $map = ImportFileParser::mapHeaders($headers, self::INVOICE_HEADERS);

        if ($map['broker'] === null || ($map['subtotal_cents'] === null && $map['total_cents'] === null)) {
            return $this->emptyResult([
                'Required column(s) not found: broker + amount (or total). Recognized headers include: number, broker, load, subtotal/amount, tax, total, amount_paid, issue_date, due_date, status, paid_on, factoring_company, factoring_fee, advance, reserve, notes.',
            ]);
        }

        $result = $this->emptyResult();

        foreach ($dataRows as $lineNumber => $row) {
            try {
                $error = $this->importInvoiceRow($row, $map, $result);
                if ($error === null) {
                    $result['imported']++;
                } else {
                    $result['skipped']++;
                    $this->pushLimited($result['errors'], "Line {$lineNumber}: {$error}", self::MAX_ERRORS);
                }
            } catch (\Throwable $e) {
                $result['skipped']++;
                $this->pushLimited($result['errors'], "Line {$lineNumber}: could not import ({$e->getMessage()})", self::MAX_ERRORS);
            }
        }

        return $result;
    }

    /* ================================================================== */
    /* Loads                                                               */
    /* ================================================================== */

    /**
     * @param array<int, string> $row
     * @param array<string, ?int> $map
     * @param array{imported: int, skipped: int, errors: array<int, string>, warnings: array<int, string>, created: array<string, int>} $result
     */
    private function importLoadRow(array $row, array $map, array &$result): ?string
    {
        // --- Validate EVERYTHING that needs no entities first, so a bad row
        //     never leaves half-created brokers / drivers / trucks behind. ---

        $brokerName = ImportFileParser::optionalString($row, $map['broker'], 120);
        if ($brokerName === null) {
            return 'missing broker name';
        }

        $driverName = ImportFileParser::optionalString($row, $map['driver'], 120);
        if ($driverName === null) {
            return 'missing driver name';
        }

        $truckUnit = ImportFileParser::optionalString($row, $map['truck'], 60);
        if ($truckUnit === null) {
            return 'missing truck / unit number';
        }

        // --- Rate (required) ---
        $rateRaw = ImportFileParser::cell($row, $map['rate_cents']);
        $rate = ($rateRaw !== null && $rateRaw !== '') ? ImportFileParser::moneyToCents($rateRaw, false) : null;
        if ($rate === null || $rate < 100 || $rate > 10_000_000) {
            return 'missing or out-of-range rate ($1 – $100,000)';
        }

        // --- Load number: use the file's, or continue the sequence ---
        $loadNumber = ImportFileParser::optionalString($row, $map['internal_load_number'], 32);
        if ($loadNumber !== null) {
            if (Load::withoutDataMode()->withTrashed()->where('internal_load_number', $loadNumber)->exists()) {
                return "load number {$loadNumber} already exists";
            }
        }

        // --- Money: explicit driver pay wins, otherwise computed from the driver's setup ---
        $driverPayRaw = $map['driver_pay_cents'] !== null ? ImportFileParser::cell($row, $map['driver_pay_cents']) : null;
        $driverPay = ($driverPayRaw !== null && $driverPayRaw !== '') ? ImportFileParser::moneyToCents($driverPayRaw, false) : null;
        if ($driverPay !== null && ($driverPay < 0 || $driverPay > 10_000_000)) {
            return 'driver pay out of range';
        }

        // --- Miles ---
        $loadedMiles = ImportFileParser::optionalInt($row, $map['loaded_miles'], 0, 0, 20_000);
        if ($map['loaded_miles'] !== null && ImportFileParser::cell($row, $map['loaded_miles']) !== null && $loadedMiles === null) {
            return 'miles out of range (0 – 20,000)';
        }
        $deadhead = ImportFileParser::optionalInt($row, $map['deadhead_miles'], 0, 0, 5_000) ?? 0;

        // --- Equipment / status ---
        $equipment = ImportFileParser::equipment(ImportFileParser::cell($row, $map['equipment_type']));
        if ($equipment === null) {
            return 'unknown equipment type';
        }
        $status = $this->loadStatus(ImportFileParser::cell($row, $map['status']));

        // --- Places + times ---
        $pickupAt = ImportFileParser::datetime(ImportFileParser::cell($row, $map['pickup_at']));
        $deliveryAt = ImportFileParser::datetime(ImportFileParser::cell($row, $map['delivery_at']));
        if ($map['pickup_at'] !== null && ($v = ImportFileParser::cell($row, $map['pickup_at'])) !== null && $v !== '' && $pickupAt === null) {
            return 'unrecognized pickup date (use YYYY-MM-DD [HH:MM] or M/D/YYYY [H:MM AM])';
        }
        if ($map['delivery_at'] !== null && ($v = ImportFileParser::cell($row, $map['delivery_at'])) !== null && $v !== '' && $deliveryAt === null) {
            return 'unrecognized delivery date';
        }

        // --- All checks passed — now resolve / create the entities ---
        $broker = $this->findOrCreateBroker($brokerName, $result);
        $driver = $this->findOrCreateDriver($driverName, $result);
        $truck = $this->findOrCreateTruck($truckUnit, $result);

        // --- Trailer (optional, matched only — never auto-created) ---
        $trailerId = null;
        $trailerUnit = ImportFileParser::optionalString($row, $map['trailer'], 60);
        if ($trailerUnit !== null) {
            $trailer = Trailer::query()->whereRaw('LOWER(unit_number) = ?', [mb_strtolower($trailerUnit)])->first();
            if ($trailer) {
                $trailerId = $trailer->id;
            } else {
                $this->pushLimited($result['warnings'], "Trailer \"{$trailerUnit}\" not found — load left without a trailer.", self::MAX_WARNINGS);
            }
        }

        // --- Duplicate detection (same broker + reference already booked) ---
        $brokerReference = ImportFileParser::optionalString($row, $map['broker_reference'], 60);
        if ($brokerReference !== null && Load::query()->where('broker_id', $broker->id)->where('broker_reference', $brokerReference)->exists()) {
            return "duplicate: broker {$broker->name} reference {$brokerReference} is already booked";
        }

        // --- Load number: continue the sequence when the file has none ---
        $loadNumber ??= Load::nextLoadNumber();

        $load = Load::create([
            'internal_load_number' => $loadNumber,
            'broker_id'            => $broker->id,
            'driver_id'            => $driver->id,
            'truck_id'             => $truck->id,
            'trailer_id'           => $trailerId,
            'broker_reference'     => $brokerReference,
            'equipment_type'       => $equipment,
            'commodity'            => ImportFileParser::optionalString($row, $map['commodity'], 120),
            'weight_lbs'           => ImportFileParser::optionalInt($row, $map['weight_lbs'], null, 0, 200_000),
            'pickup_city'          => ImportFileParser::optionalString($row, $map['pickup_city'], 120),
            'pickup_state'         => ImportFileParser::state($row, $map['pickup_state']),
            'pickup_zip'           => ImportFileParser::optionalString($row, $map['pickup_zip'], 10),
            'pickup_at'            => $pickupAt,
            'delivery_city'        => ImportFileParser::optionalString($row, $map['delivery_city'], 120),
            'delivery_state'       => ImportFileParser::state($row, $map['delivery_state']),
            'delivery_zip'         => ImportFileParser::optionalString($row, $map['delivery_zip'], 10),
            'delivery_at'          => $deliveryAt,
            'loaded_miles'         => $loadedMiles,
            'deadhead_miles'       => $deadhead,
            'rate_cents'           => $rate,
            'status'               => $status,
            'delivered_at'         => $this->deliveredAt($status, $deliveryAt),
            'invoiced_at'          => in_array($status, [LoadStatus::Invoiced, LoadStatus::Paid], true) ? now() : null,
            'paid_at'              => $status === LoadStatus::Paid ? now() : null,
            'pod_uploaded'         => in_array($status, [LoadStatus::Invoiced, LoadStatus::Paid], true),
            'notes'                => ImportFileParser::optionalString($row, $map['notes'], 2000),
            'booked_by'            => auth()->id(),
        ]);

        // Derived money (driver pay / dispatch fee / fuel estimate) — same
        // path as the load form; an explicit driver_pay column then wins.
        $this->calculator->persist($load);
        if ($driverPay !== null) {
            $load->forceFill(['driver_pay_cents' => $driverPay])->saveQuietly();
        }

        return null;
    }

    /* ================================================================== */
    /* Invoices                                                            */
    /* ================================================================== */

    /**
     * @param array<int, string> $row
     * @param array<string, ?int> $map
     * @param array{imported: int, skipped: int, errors: array<int, string>, warnings: array<int, string>, created: array<string, int>} $result
     */
    private function importInvoiceRow(array $row, array $map, array &$result): ?string
    {
        $company = CompanySetting::current();

        // --- Broker (required, auto-created) ---
        $brokerName = ImportFileParser::optionalString($row, $map['broker'], 120);
        if ($brokerName === null) {
            return 'missing broker name';
        }
        $broker = $this->findOrCreateBroker($brokerName, $result);

        // --- Number (optional; duplicates skipped) ---
        $number = ImportFileParser::optionalString($row, $map['number'], 40);
        if ($number !== null && Invoice::withoutDataMode()->withTrashed()->where('number', $number)->exists()) {
            return "invoice number {$number} already exists";
        }
        $number ??= $company->nextInvoiceNumber();

        // --- Load link (optional): TA number first, then broker reference ---
        $loadId = null;
        $loadRef = ImportFileParser::optionalString($row, $map['load'], 60);
        if ($loadRef !== null) {
            $load = Load::query()->where('internal_load_number', $loadRef)->first()
                ?? Load::query()->where('broker_id', $broker->id)->where('broker_reference', $loadRef)->first();
            if ($load) {
                $loadId = $load->id;
            } else {
                $this->pushLimited($result['warnings'], "Load \"{$loadRef}\" not found — invoice {$number} left unlinked.", self::MAX_WARNINGS);
            }
        }

        // --- Money ---
        $subtotalRaw = ImportFileParser::cell($row, $map['subtotal_cents']);
        $subtotal = ($subtotalRaw !== null && $subtotalRaw !== '') ? ImportFileParser::moneyToCents($subtotalRaw, false) : null;

        $taxRaw = $map['tax_cents'] !== null ? ImportFileParser::cell($row, $map['tax_cents']) : null;
        $tax = ($taxRaw !== null && $taxRaw !== '') ? ImportFileParser::moneyToCents($taxRaw, false) : null;

        $totalRaw = ImportFileParser::cell($row, $map['total_cents']);
        $total = ($totalRaw !== null && $totalRaw !== '') ? ImportFileParser::moneyToCents($totalRaw, false) : null;

        if ($subtotal === null && $total === null) {
            return 'missing amount';
        }
        $subtotal ??= max(0, ($total ?? 0) - ($tax ?? 0));
        $tax ??= 0;
        $total ??= $subtotal + $tax;

        if ($subtotal < 1 || $subtotal > 100_000_000 || $total < 0 || $total > 100_000_000) {
            return 'amount out of range';
        }

        $paidRaw = $map['amount_paid_cents'] !== null ? ImportFileParser::cell($row, $map['amount_paid_cents']) : null;
        $paid = ($paidRaw !== null && $paidRaw !== '') ? ImportFileParser::moneyToCents($paidRaw, false) : 0;
        if ($paid === null || $paid < 0 || $paid > $total) {
            return 'amount paid is missing or exceeds the invoice total';
        }

        // --- Dates ---
        $issueDate = ImportFileParser::date(ImportFileParser::cell($row, $map['issue_date'])) ?? today()->toDateString();
        $dueDate = ImportFileParser::date(ImportFileParser::cell($row, $map['due_date']))
            ?? \Illuminate\Support\Carbon::parse($issueDate)
                ->addDays((int) ($broker->payment_terms_days ?: $company->default_payment_terms_days))
                ->toDateString();
        $paidOn = ImportFileParser::date(ImportFileParser::cell($row, $map['paid_on']));

        // --- Status: money first, explicit status only when nothing was paid ---
        $explicitStatus = $this->invoiceStatus(ImportFileParser::cell($row, $map['status']));
        $status = match (true) {
            $paid > 0 && $paid >= $total => InvoiceStatus::Paid,
            $paid > 0                    => InvoiceStatus::Partial,
            default                      => $explicitStatus ?? InvoiceStatus::Sent,
        };

        $invoice = Invoice::create([
            'number'            => $number,
            'load_id'           => $loadId,
            'broker_id'         => $broker->id,
            'status'            => $status,
            'subtotal_cents'    => $subtotal,
            'tax_cents'         => $tax,
            'total_cents'       => $total,
            'amount_paid_cents' => $paid,
            'balance_due_cents' => max(0, $total - $paid),
            'issue_date'        => $issueDate,
            'due_date'          => $dueDate,
            'sent_at'           => $status === InvoiceStatus::Draft ? null : $issueDate . ' 00:00:00',
            'paid_at'           => $status === InvoiceStatus::Paid ? ($paidOn ?? $issueDate) . ' 00:00:00' : null,
            'notes'             => ImportFileParser::optionalString($row, $map['notes'], 2000),
            'created_by'        => auth()->id(),
        ]);

        if ($paid > 0) {
            $invoice->payments()->create([
                'amount_cents' => $paid,
                'received_at'  => $paidOn ?? $issueDate,
                'method'       => 'other',
                'reference'    => 'bulk import',
            ]);
            $invoice->recomputeBalance();
            $invoice->save();
        }

        return null;
    }

    /* ================================================================== */
    /* Shared lookups                                                      */
    /* ================================================================== */

    /** @param array{imported: int, skipped: int, errors: array<int, string>, warnings: array<int, string>, created: array<string, int>} $result */
    private function findOrCreateBroker(string $name, array &$result): Broker
    {
        $broker = Broker::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if ($broker === null) {
            $broker = Broker::create([
                'name'                 => $name,
                'payment_terms_days'   => (int) CompanySetting::current()->default_payment_terms_days,
            ]);
            $result['created']['brokers'] = ($result['created']['brokers'] ?? 0) + 1;
            $this->pushLimited($result['warnings'], "Broker \"{$name}\" auto-created — add MC#, contact and terms on the Brokers page.", self::MAX_WARNINGS);
        }

        return $broker;
    }

    /** @param array{imported: int, skipped: int, errors: array<int, string>, warnings: array<int, string>, created: array<string, int>} $result */
    private function findOrCreateDriver(string $name, array &$result): Driver
    {
        $driver = Driver::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if ($driver === null) {
            $driver = Driver::create([
                'name'     => $name,
                'pay_type' => \App\Enums\PayType::Percent->value,
                'pay_percent' => 0,
                'active'   => true,
            ]);
            $result['created']['drivers'] = ($result['created']['drivers'] ?? 0) + 1;
            $this->pushLimited($result['warnings'], "Driver \"{$name}\" auto-created with 0% pay — set their pay on the Drivers page.", self::MAX_WARNINGS);
        }

        return $driver;
    }

    /** @param array{imported: int, skipped: int, errors: array<int, string>, warnings: array<int, string>, created: array<string, int>} $result */
    private function findOrCreateTruck(string $unit, array &$result): Truck
    {
        $truck = Truck::query()->whereRaw('LOWER(unit_number) = ?', [mb_strtolower($unit)])->first();

        if ($truck === null) {
            $truck = Truck::create(['unit_number' => $unit, 'active' => true]);
            $result['created']['trucks'] = ($result['created']['trucks'] ?? 0) + 1;
            $this->pushLimited($result['warnings'], "Truck \"{$unit}\" auto-created — add VIN, plate and document dates on the Trucks page.", self::MAX_WARNINGS);
        }

        return $truck;
    }

    /** Lenient load status: value or label, with spaces/dashes tolerated. */
    private function loadStatus(?string $value): LoadStatus
    {
        if ($value === null || trim($value) === '') {
            return LoadStatus::Booked;
        }

        $normalized = ImportFileParser::normalize($value);
        foreach (LoadStatus::cases() as $case) {
            if ($normalized === ImportFileParser::normalize($case->value)
                || $normalized === ImportFileParser::normalize($case->label())) {
                return $case;
            }
        }

        return LoadStatus::Booked; // unknown status text — import anyway, as booked
    }

    /** Lenient invoice status; null when absent or unrecognized. */
    private function invoiceStatus(?string $value): ?InvoiceStatus
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $normalized = ImportFileParser::normalize($value);
        foreach (InvoiceStatus::cases() as $case) {
            if ($normalized === ImportFileParser::normalize($case->value)
                || $normalized === ImportFileParser::normalize($case->label())) {
                return $case;
            }
        }

        return null;
    }

    /** delivered_at: the file's delivery datetime when present, else now for delivered+ loads. */
    private function deliveredAt(LoadStatus $status, ?string $deliveryAt): ?string
    {
        if ($deliveryAt !== null) {
            return $deliveryAt;
        }

        return in_array($status, [LoadStatus::Delivered, LoadStatus::Invoiced, LoadStatus::Paid], true)
            ? now()->format('Y-m-d H:i:s')
            : null;
    }

    /** @return array{imported: int, skipped: int, errors: array<int, string>, warnings: array<int, string>, created: array<string, int>} */
    private function emptyResult(array $errors = []): array
    {
        return ['imported' => 0, 'skipped' => 0, 'errors' => $errors, 'warnings' => [], 'created' => []];
    }

    /** @param array<int, string> $list */
    private function pushLimited(array &$list, string $message, int $max): void
    {
        if (count($list) < $max) {
            $list[] = $message;
        }
    }
}
