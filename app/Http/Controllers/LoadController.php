<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EquipmentType;
use App\Enums\LoadStatus;
use App\Http\Requests\LoadRequest;
use App\Models\Accessorial;
use App\Models\Broker;
use App\Models\Driver;
use App\Models\Load;
use App\Models\LoadFile;
use App\Models\Truck;
use App\Models\Trailer;
use App\Services\Money\InvoiceGenerator;
use App\Services\Money\LoadCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class LoadController extends Controller
{
    public function __construct(
        private readonly LoadCalculator $calculator,
        private readonly InvoiceGenerator $invoiceGenerator,
    ) {}

    public function index(Request $request)
    {
        $query = Load::query()->with(['broker', 'driver', 'truck', 'accessorials']);

        $query->when($request->input('status'), fn ($q, $s) => $q->where('status', $s));
        $query->when($request->input('broker_id'), fn ($q, $id) => $q->where('broker_id', $id));
        $query->when($request->input('driver_id'), fn ($q, $id) => $q->where('driver_id', $id));
        $query->when($request->input('q'), function ($q, $search) {
            $q->where(fn ($qq) => $qq->where('internal_load_number', 'like', "%{$search}%")
                ->orWhere('broker_reference', 'like', "%{$search}%")
                ->orWhere('pickup_city', 'like', "%{$search}%")
                ->orWhere('delivery_city', 'like', "%{$search}%"));
        });

        $sort = $request->input('sort', 'pickup_at');
        $dir  = $request->input('dir', 'desc');
        $allowed = ['pickup_at', 'rate_cents', 'internal_load_number', 'delivery_at', 'created_at'];
        $sort = in_array($sort, $allowed, true) ? $sort : 'pickup_at';

        $loads = $query->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc')->paginate(25)->withQueryString();

        return view('loads.index', [
            'loads'    => $loads,
            'brokers'  => Broker::active()->orderBy('name')->get(),
            'drivers'  => Driver::active()->orderBy('name')->get(),
            'filters'  => $request->only(['status', 'broker_id', 'driver_id', 'q', 'sort', 'dir']),
            'statuses' => LoadStatus::cases(),
        ]);
    }

    public function kanban()
    {
        $loads = Load::query()->with(['broker', 'driver'])
            ->whereIn('status', LoadStatus::pipeline())
            ->orderBy('pickup_at')
            ->get()
            ->groupBy(fn (Load $l) => $l->status->value);

        return view('loads.kanban', ['loads' => $loads, 'statuses' => LoadStatus::pipeline()]);
    }

    public function create()
    {
        return view('loads.form', [
            'load'        => new Load(),
            'brokers'     => Broker::orderBy('name')->get(),
            'drivers'     => Driver::active()->orderBy('name')->get(),
            'trucks'      => Truck::active()->orderBy('unit_number')->get(),
            'trailers'    => Trailer::active()->orderBy('unit_number')->get(),
            'equipment'   => EquipmentType::cases(),
            'nextNumber'  => $this->nextLoadNumber(),
        ]);
    }

    public function store(LoadRequest $request)
    {
        [$data, $accessorials] = $this->prepareData($request);

        $load = Load::create($data);

        // Persist derived money fields from the calculator (single source of truth).
        $this->calculator->persist($load);

        foreach ($accessorials as $acc) {
            if (! empty($acc['amount_cents'])) {
                $load->accessorials()->create($acc);
            }
        }

        return redirect()->route('loads.show', $load)
            ->with('toast', ['type' => 'success', 'message' => "Load {$load->internal_load_number} booked."]);
    }

    public function show(Load $load)
    {
        $load->load(['broker', 'driver', 'truck', 'trailer', 'accessorials', 'files.uploader', 'invoice.payments', 'expenses']);

        $analysis = $this->calculator->analyze($load);

        return view('loads.show', [
            'load'      => $load,
            'analysis'  => $analysis,
        ]);
    }

    public function edit(Load $load)
    {
        $load->load(['accessorials']);

        return view('loads.form', [
            'load'        => $load,
            'brokers'     => Broker::orderBy('name')->get(),
            'drivers'     => Driver::active()->orderBy('name')->get(),
            'trucks'      => Truck::active()->orderBy('unit_number')->get(),
            'trailers'    => Trailer::active()->orderBy('unit_number')->get(),
            'equipment'   => EquipmentType::cases(),
            'nextNumber'  => $load->internal_load_number,
        ]);
    }

    public function update(LoadRequest $request, Load $load)
    {
        [$data, $accessorials] = $this->prepareData($request);
        $load->update($data);
        $this->calculator->persist($load->fresh());

        return redirect()->route('loads.show', $load)
            ->with('toast', ['type' => 'success', 'message' => "Load {$load->internal_load_number} updated."]);
    }

    public function destroy(Load $load)
    {
        $load->delete();
        return redirect()->route('loads.index')
            ->with('toast', ['type' => 'warning', 'message' => "Load {$load->internal_load_number} cancelled."]);
    }

    public function updateStatus(Request $request, Load $load)
    {
        $request->validate(['status' => ['required', 'in:' . implode(',', array_column(LoadStatus::cases(), 'value'))]]);

        $newStatus = LoadStatus::from($request->input('status'));
        $load->update([
            'status'       => $newStatus,
            'delivered_at' => $newStatus === LoadStatus::Delivered ? now() : $load->delivered_at,
            'paid_at'      => $newStatus === LoadStatus::Paid ? now() : $load->paid_at,
        ]);

        return response()->json(['status' => $load->status->label(), 'chipVariant' => $load->status->chipVariant()]);
    }

    /* ------------------------------------------------------------------ */
    /*  Files (rate_con / BOL / POD)                                      */
    /* ------------------------------------------------------------------ */

    public function uploadFile(Request $request, Load $load)
    {
        $maxKb = ((int) config('trucking.max_file_mb', 15)) * 1024;
        $data = $request->validate([
            'type' => ['required', 'in:rate_con,bol,pod,other'],
            'file' => ['required', 'file', 'max:' . $maxKb, 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $file = $request->file('file');
        $path = $file->store('load-files/' . $load->id, 'local');

        LoadFile::create([
            'load_id'     => $load->id,
            'type'        => $data['type'],
            'name'        => $file->getClientOriginalName(),
            'file_path'   => $path,
            'mime_type'   => $file->getMimeType(),
            'size_bytes'  => $file->getSize(),
            'uploaded_by' => auth()->id(),
        ]);

        // Uploading a POD on a delivered load flips the flag and may trigger invoicing
        if ($data['type'] === 'pod' && ! $load->pod_uploaded) {
            $load->update(['pod_uploaded' => true]);
        }

        return back()->with('toast', ['type' => 'success', 'message' => 'File uploaded.']);
    }

    public function downloadFile(Load $load, LoadFile $file)
    {
        abort_unless($file->load_id === $load->id, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->file_path), 404);

        return response($disk->get($file->file_path), 200, [
            'Content-Type'        => $file->mime_type,
            'Content-Disposition' => 'inline; filename="' . $file->name . '"',
        ]);
    }

    public function deleteFile(Load $load, LoadFile $file)
    {
        abort_unless($file->load_id === $load->id, 404);

        Storage::disk('local')->delete($file->file_path);
        $file->delete();

        return back()->with('toast', ['type' => 'warning', 'message' => 'File deleted.']);
    }

    /* ------------------------------------------------------------------ */
    /*  Accessorials + invoicing                                          */
    /* ------------------------------------------------------------------ */

    public function storeAccessorial(Request $request, Load $load)
    {
        $data = $request->validate([
            'type'             => ['required', 'in:' . implode(',', array_column(\App\Enums\AccessorialType::cases(), 'value'))],
            'description'      => ['nullable', 'string', 'max:120'],
            'amount_dollars'   => ['required', 'numeric', 'min:0.01'],
            'paid_by'          => ['required', 'in:broker,dispatcher'],
            'passes_to_driver' => ['boolean'],
        ]);

        $load->accessorials()->create([
            'type'             => $data['type'],
            'description'      => $data['description'] ?? null,
            'amount_cents'     => (int) round($data['amount_dollars'] * 100),
            'paid_by'          => $data['paid_by'],
            'passes_to_driver' => $request->boolean('passes_to_driver'),
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Accessorial added.']);
    }

    public function generateInvoice(Load $load)
    {
        if (! $load->pod_uploaded) {
            return back()->with('toast', ['type' => 'error', 'message' => 'Upload POD before generating invoice.']);
        }
        $invoice = $this->invoiceGenerator->generateForLoad($load);
        if (! $invoice) {
            return back()->with('toast', ['type' => 'warning', 'message' => 'Invoice already exists or load not ready.']);
        }
        return redirect()->route('invoices.show', $invoice)
            ->with('toast', ['type' => 'success', 'message' => "Invoice {$invoice->number} generated."]);
    }

    /* ------------------------------------------------------------------ */

    /**
     * Normalize request data: dollars → integer cents, pull accessorials out
     * so mass assignment never sees them, stamp the booker.
     *
     * @return array{0: array, 1: array}
     */
    private function prepareData(LoadRequest $request): array
    {
        $data = $request->validated();

        // The form collects dollars; the database stores cents. Never floats.
        $rateDollars = (float) ($data['rate_dollars'] ?? 0);
        $data['rate_cents'] = (int) round($rateDollars * 100);
        unset($data['rate_dollars']);

        $accessorials = $data['accessorials'] ?? [];
        unset($data['accessorials']);

        // Normalize each accessorial's dollar input to cents as well
        foreach ($accessorials as $i => $acc) {
            if (isset($acc['amount_dollars'])) {
                $accessorials[$i]['amount_cents'] = (int) round(((float) $acc['amount_dollars']) * 100);
                unset($accessorials[$i]['amount_dollars']);
            }
            $accessorials[$i]['passes_to_driver'] = ! empty($acc['passes_to_driver']);
        }

        $data['booked_by'] = auth()->id();

        if (empty($data['internal_load_number'])) {
            $data['internal_load_number'] = $this->nextLoadNumber();
        }

        return [$data, $accessorials];
    }

    private function nextLoadNumber(): string
    {
        return Load::nextLoadNumber();
    }
}
