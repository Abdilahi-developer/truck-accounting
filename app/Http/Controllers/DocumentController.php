<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class DocumentController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'documentable_type' => ['required', 'string'],
            'documentable_id'   => ['required', 'integer'],
            'type'              => ['required', 'string'],
            'file'              => ['required', 'file', 'max:' . (int) config('trucking.max_file_mb', 15) * 1024],
            'expiry_date'       => ['nullable', 'date'],
            'notes'             => ['nullable', 'string'],
        ]);

        $file = $request->file('file');
        $path = $file->store('documents/' . date('Y/m'), config('filesystems.private_disk', 'local'));

        $doc = Document::create([
            'documentable_type' => $this->resolveMorphClass($data['documentable_type']),
            'documentable_id'   => $data['documentable_id'],
            'type'              => $data['type'],
            'name'              => $file->getClientOriginalName(),
            'file_path'         => $path,
            'mime_type'         => $file->getMimeType(),
            'size_bytes'        => $file->getSize(),
            'expiry_date'       => $data['expiry_date'] ?? null,
            'notes'             => $data['notes'] ?? null,
            'uploaded_by'       => auth()->id(),
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => "Document uploaded."]);
    }

    public function download(Document $document)
    {
        $disk = Storage::disk(config('filesystems.private_disk', 'local'));
        if (! $disk->exists($document->file_path)) {
            abort(404);
        }
        return response($disk->get($document->file_path), 200, [
            'Content-Type'        => $document->mime_type,
            'Content-Disposition' => 'inline; filename="' . $document->name . '"',
        ]);
    }

    public function destroy(Document $document)
    {
        Storage::disk(config('filesystems.private_disk', 'local'))->delete($document->file_path);
        $document->delete();
        return back()->with('toast', ['type' => 'warning', 'message' => "Document deleted."]);
    }

    private function resolveMorphClass(string $alias): string
    {
        return match ($alias) {
            'driver'   => \App\Models\Driver::class,
            'truck'    => \App\Models\Truck::class,
            'company'  => \App\Models\CompanySetting::class,
            'load'     => \App\Models\Load::class,
            default    => $alias,
        };
    }
}
