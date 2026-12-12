<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EquipmentType;
use App\Enums\Role;
use App\Models\DieselPrice;
use App\Models\LanePrice;
use App\Models\MarketRate;
use App\Services\Backup\BackupService;
use App\Services\DataWipeService;
use App\Services\Import\BulkImportService;
use App\Services\Market\MarketDataImportService;
use App\Support\DataMode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Control Data — one page that owns the data behind every other page:
 *
 *   - switch the whole app between the DEMO showcase dataset and the REAL
 *     dataset (which starts at zero)
 *   - update the market / analytical numbers by uploading CSV or JSON files
 *     (lane rates, diesel history)
 *   - export the active dataset's market data
 *   - clear datasets or start completely fresh
 *
 * Owner-only.
 */
final class DataControlController extends Controller
{
    public function __construct(
        private readonly MarketDataImportService $importer,
        private readonly DataWipeService $wiper,
        private readonly BackupService $backups,
        private readonly BulkImportService $bulkImporter,
    ) {}

    public function index(): View
    {
        $this->authorizeOwner();

        return view('control-data.index', [
            'mode'         => DataMode::mode(),
            'isDemo'       => DataMode::isDemo(),
            'counts'       => $this->wiper->counts(),
            'demoSize'     => $this->wiper->datasetSize(true),
            'realSize'     => $this->wiper->datasetSize(false),
            'equipment'    => EquipmentType::cases(),
        ]);
    }

    /** Switch the whole app to the demo or the real dataset. */
    public function switchMode(Request $request): RedirectResponse
    {
        $this->authorizeOwner();

        $data = $request->validate(['mode' => ['required', 'in:demo,real']]);

        DataMode::setMode($data['mode']);

        $label = $data['mode'] === DataMode::DEMO ? 'demo data' : 'real data';

        return redirect()
            ->route('control-data.index')
            ->with('toast', ['type' => 'success', 'message' => "Switched to {$label} — every page now shows that dataset."]);
    }

    /** Import market rates (CSV or JSON) into the ACTIVE dataset. */
    public function importRates(Request $request): RedirectResponse
    {
        $this->authorizeOwner();

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,json,tsv', 'max:8192'],
        ]);

        $file = $request->file('file');
        $result = $this->importer->importMarketRates(
            (string) file_get_contents($file->getRealPath()),
            (string) $file->getClientOriginalExtension(),
        );

        return redirect()
            ->route('control-data.index')
            ->with('ratesImport', $result)
            ->with('toast', ['type' => $result['imported'] > 0 ? 'success' : 'error', 'message' => $this->importToast($result)]);
    }

    /** Import diesel price history (CSV or JSON) into the ACTIVE dataset. */
    public function importDiesel(Request $request): RedirectResponse
    {
        $this->authorizeOwner();

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,json,tsv', 'max:2048'],
        ]);

        $file = $request->file('file');
        $result = $this->importer->importDieselPrices(
            (string) file_get_contents($file->getRealPath()),
            (string) $file->getClientOriginalExtension(),
        );

        return redirect()
            ->route('control-data.index')
            ->with('dieselImport', $result)
            ->with('toast', ['type' => $result['imported'] > 0 ? 'success' : 'error', 'message' => $this->importToast($result)]);
    }

    /** CSV template for the market-rate import — shaped like a weekly lane snapshot. */
    public function templateRates(): StreamedResponse
    {
        $rows = [
            ['origin_state', 'origin_city', 'destination_state', 'destination_city', 'equipment_type', 'rate', 'miles', 'load_count', 'rate_per_mile', 'source', 'seen_on', 'notes'],
            // Weekly snapshot rows from a load board: rate + miles + postings.
            ['IL', 'Chicago', 'GA', 'Atlanta', 'dry_van', '2450.00', '717', '137', '3.42', 'DAT', date('Y-m-d'), ''],
            ['TX', 'Dallas', 'TN', 'Memphis', 'reefer', '1890.50', '452', '64', '4.19', 'Truckstop', date('Y-m-d'), 'tarp required'],
            // A single observed posting — load_count stays 1, rate_per_mile optional.
            ['OH', 'Columbus', 'NC', 'Charlotte', 'dry_van', '1150.00', '429', '1', '2.68', 'Broker quote', date('Y-m-d'), ''],
        ];

        return $this->csvDownload('market-rates-template.csv', $rows);
    }

    /** CSV template for the diesel import. */
    public function templateDiesel(): StreamedResponse
    {
        $rows = [
            ['week_of', 'price'],
            [Carbon::now()->startOfWeek()->toDateString(), '3.87'],
            [Carbon::now()->subWeek()->startOfWeek()->toDateString(), '3.84'],
        ];

        return $this->csvDownload('diesel-template.csv', $rows);
    }

    /** Export the ACTIVE dataset's market rates. */
    public function exportRates(): StreamedResponse
    {
        $rows = [[
            'origin_state', 'origin_city', 'destination_state', 'destination_city',
            'equipment_type', 'rate', 'miles', 'load_count', 'rate_per_mile', 'source', 'seen_on', 'notes',
        ]];

        MarketRate::query()->orderBy('seen_on')->orderBy('origin_state')->chunk(500, function ($rates) use (&$rows) {
            foreach ($rates as $rate) {
                $rows[] = [
                    $rate->origin_state,
                    $rate->origin_city,
                    $rate->destination_state,
                    $rate->destination_city,
                    $rate->equipment_type,
                    number_format($rate->rate_cents / 100, 2, '.', ''),
                    $rate->miles,
                    $rate->load_count,
                    $rate->rpm_cents !== null ? number_format($rate->rpm_cents / 100, 2, '.', '') : '',
                    $rate->source,
                    $rate->seen_on?->toDateString(),
                    $rate->notes,
                ];
            }
        });

        return $this->csvDownload('market-rates-' . DataMode::mode() . '.csv', $rows);
    }

    /** Export the ACTIVE dataset's lane prices. */
    public function exportLanes(): StreamedResponse
    {
        $rows = [[
            'origin_state', 'destination_state', 'equipment_type',
            'avg_rate', 'min_rate', 'max_rate', 'avg_rpm', 'volume', 'sample_count', 'last_seen',
        ]];

        LanePrice::query()->orderByDesc('volume')->chunk(500, function ($lanes) use (&$rows) {
            foreach ($lanes as $lane) {
                $rows[] = [
                    $lane->origin_state,
                    $lane->destination_state,
                    $lane->equipment_type,
                    number_format($lane->avg_rate_cents / 100, 2, '.', ''),
                    number_format($lane->min_rate_cents / 100, 2, '.', ''),
                    number_format($lane->max_rate_cents / 100, 2, '.', ''),
                    number_format((float) $lane->avg_rpm, 3, '.', ''),
                    max($lane->volume, $lane->sample_count),
                    $lane->sample_count,
                    $lane->last_seen_at?->toDateString(),
                ];
            }
        });

        return $this->csvDownload('lane-prices-' . DataMode::mode() . '.csv', $rows);
    }

    /** Export the ACTIVE dataset's diesel history. */
    public function exportDiesel(): StreamedResponse
    {
        $rows = [['week_of', 'region', 'price']];

        DieselPrice::query()->orderBy('week_of')->chunk(500, function ($prices) use (&$rows) {
            foreach ($prices as $price) {
                $rows[] = [
                    $price->week_of?->toDateString(),
                    $price->region,
                    number_format($price->price_cents_per_gallon / 100, 2, '.', ''),
                ];
            }
        });

        return $this->csvDownload('diesel-prices-' . DataMode::mode() . '.csv', $rows);
    }

    /* ---------------------------------------------------------------- */
    /*  Bulk loads / invoices import                                     */
    /* ---------------------------------------------------------------- */

    /** Bulk import loads (CSV or JSON) into the ACTIVE dataset. */
    public function importLoads(Request $request): RedirectResponse
    {
        $this->authorizeOwner();

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,json,tsv', 'max:16384'],
        ]);

        $file = $request->file('file');
        $result = $this->bulkImporter->importLoads(
            (string) file_get_contents($file->getRealPath()),
            (string) $file->getClientOriginalExtension(),
        );

        return redirect()
            ->route('control-data.index')
            ->with('loadsImport', $result)
            ->with('toast', ['type' => $result['imported'] > 0 ? 'success' : 'error', 'message' => $this->bulkToast('load', $result)]);
    }

    /** Bulk import invoices (CSV or JSON) into the ACTIVE dataset. */
    public function importInvoices(Request $request): RedirectResponse
    {
        $this->authorizeOwner();

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,json,tsv', 'max:16384'],
        ]);

        $file = $request->file('file');
        $result = $this->bulkImporter->importInvoices(
            (string) file_get_contents($file->getRealPath()),
            (string) $file->getClientOriginalExtension(),
        );

        return redirect()
            ->route('control-data.index')
            ->with('invoicesImport', $result)
            ->with('toast', ['type' => $result['imported'] > 0 ? 'success' : 'error', 'message' => $this->bulkToast('invoice', $result)]);
    }

    /** CSV template for the loads bulk import. */
    public function templateLoads(): StreamedResponse
    {
        $rows = [
            ['broker', 'driver', 'truck', 'trailer', 'pickup_city', 'pickup_state', 'pickup_at', 'delivery_city', 'delivery_state', 'delivery_at', 'miles', 'deadhead_miles', 'rate', 'driver_pay', 'equipment_type', 'commodity', 'weight_lbs', 'status', 'broker_reference', 'notes'],
            ['Acme Freight', 'John Doe', 'T-101', 'TL-201', 'Chicago', 'IL', date('Y-m-d') . ' 08:00', 'Atlanta', 'GA', date('Y-m-d') . ' 17:00', '717', '35', '2450.00', '', 'dry_van', 'Paper rolls', '42000', 'delivered', 'ACME-88123', 'Detention 2h'],
            ['Roadway Logistics', 'Jane Smith', 'T-102', '', 'Dallas', 'TX', date('Y-m-d') . ' 06:30', 'Memphis', 'TN', date('Y-m-d') . ' 13:00', '452', '12', '1890.50', '700.00', 'reefer', 'Produce', '38000', 'booked', 'RL-4471', ''],
        ];

        return $this->csvDownload('loads-template.csv', $rows);
    }

    /** CSV template for the invoices bulk import. */
    public function templateInvoices(): StreamedResponse
    {
        $rows = [
            ['number', 'broker', 'load', 'amount', 'tax', 'total', 'amount_paid', 'issue_date', 'due_date', 'status', 'paid_on', 'notes'],
            ['', 'Acme Freight', 'TA-00001', '2450.00', '0', '2450.00', '2450.00', date('Y-m-d'), '', 'paid', date('Y-m-d'), 'Paid in full via ACH'],
            ['', 'Roadway Logistics', '', '1890.50', '', '', '500.00', date('Y-m-d'), '', '', '', 'Partial payment'],
        ];

        return $this->csvDownload('invoices-template.csv', $rows);
    }

    /* ---------------------------------------------------------------- */
    /*  Backup & restore (JSON)                                          */
    /* ---------------------------------------------------------------- */

    /** Download a full JSON backup (both datasets + settings + zones). */
    public function exportBackup(): StreamedResponse
    {
        $this->authorizeOwner();

        $json = $this->backups->exportJson();

        return response()->streamDownload(function () use ($json): void {
            echo $json;
        }, $this->backups->filename(), [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    /** Restore a JSON backup — replace (exact restore) or merge.
     *  Confirmation happens in the modal on the page (same as the Danger
     *  Zone actions); CSRF protects the POST itself. */
    public function importBackup(Request $request): RedirectResponse
    {
        $this->authorizeOwner();

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:json,txt', 'max:51200'],
            'mode' => ['required', 'in:replace,merge'],
        ]);

        $file = $request->file('file');
        $result = $this->backups->import(
            (string) file_get_contents($file->getRealPath()),
            (string) $data['mode'],
        );

        if (! $result['ok']) {
            return redirect()
                ->route('control-data.index')
                ->with('backupImport', $result)
                ->with('toast', ['type' => 'error', 'message' => 'Restore failed: ' . $result['error']]);
        }

        $restored = array_sum($result['restored']);
        $message = $result['mode'] === 'replace'
            ? "Backup restored — {$restored} rows put back exactly as they were."
            : "Backup merged in — {$restored} rows added, " . array_sum($result['skipped']) . ' already present.';

        return redirect()
            ->route('control-data.index')
            ->with('backupImport', $result)
            ->with('toast', ['type' => 'success', 'message' => $message]);
    }

    /** Clear data: market-only, one dataset, or everything. */
    public function clear(Request $request): RedirectResponse
    {
        $this->authorizeOwner();

        $scope = (string) $request->input('scope');

        switch ($scope) {
            case 'market':
                $this->wiper->clearMarket(DataMode::isDemo());
                $toast = ['type' => 'success', 'message' => 'Market data cleared for the ' . DataMode::mode() . ' dataset (rates, lanes, diesel).'];
                break;

            case 'demo':
                $this->wiper->clearDataset(true);
                $toast = ['type' => 'success', 'message' => 'Demo dataset cleared.'];
                break;

            case 'real':
                $this->wiper->clearDataset(false);
                $toast = ['type' => 'success', 'message' => 'Your real dataset was cleared.'];
                break;

            case 'all':
                $this->wiper->wipeAll();
                DataMode::setMode(DataMode::REAL); // nothing left to showcase — a sane active mode
                $toast = ['type' => 'success', 'message' => 'Everything cleared — brand-new start. Users, settings and zones were kept.'];
                break;

            default:
                $toast = ['type' => 'error', 'message' => 'Unknown clear scope.'];
        }

        return redirect()
            ->route('control-data.index')
            ->with('toast', $toast)
            ->with('cleared', $scope);
    }

    /* ---------------------------------------------------------------- */

    private function authorizeOwner(): void
    {
        abort_unless(auth()->user()?->role === Role::Owner, 403, 'Only the Owner can manage data.');
    }

    /** One-line summary for the import toast. */
    private function importToast(array $result): string
    {
        $message = $result['imported'] . ' row' . ($result['imported'] === 1 ? '' : 's') . ' imported';
        if ($result['skipped'] > 0) {
            $message .= ', ' . $result['skipped'] . ' skipped';
        }
        if (($result['duplicates'] ?? 0) > 0) {
            $message .= ', ' . $result['duplicates'] . ' duplicate' . ($result['duplicates'] === 1 ? '' : 's') . ' already present';
        }

        return $message . '.' . ($result['errors'] !== [] ? ' Check the file details below.' : '');
    }

    /** One-line summary for the bulk loads / invoices toast. */
    private function bulkToast(string $noun, array $result): string
    {
        $message = $result['imported'] . ' ' . $noun . ($result['imported'] === 1 ? '' : 's') . ' imported';
        if ($result['skipped'] > 0) {
            $message .= ', ' . $result['skipped'] . ' skipped';
        }
        $created = [];
        foreach ($result['created'] as $type => $n) {
            $created[] = "{$n} {$type}";
        }
        if ($created !== []) {
            $message .= ' (auto-created: ' . implode(', ', $created) . ')';
        }

        return $message . '.' . (($result['errors'] !== [] || $result['warnings'] !== []) ? ' Details below.' : '');
    }

    /** Stream an array of rows as a downloadable CSV. */
    private function csvDownload(string $filename, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, array_map(
                    static fn ($v) => $v === null ? '' : (string) $v,
                    $row,
                ));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
