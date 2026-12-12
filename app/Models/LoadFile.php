<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DocumentType;
use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class LoadFile extends Model
{
    use HasFactory, BelongsToDataMode;

    protected $fillable = [
        'load_id', 'type', 'name', 'file_path', 'mime_type', 'size_bytes', 'uploaded_by',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'type'       => DocumentType::class,
        'size_bytes' => 'integer',
    ];

    public function loadRecord(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Download route URL — private disk is served through a controller action
     * (auth-checked), NOT temporaryUrl() which only works on S3-style disks.
     */
    public function downloadUrl(): string
    {
        return route('loads.files.download', [$this->load_id, $this->id]);
    }
}
