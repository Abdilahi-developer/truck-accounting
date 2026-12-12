<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DocumentType;
use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    use HasFactory, BelongsToDataMode;

    protected $fillable = [
        'documentable_type', 'documentable_id', 'type', 'name',
        'file_path', 'mime_type', 'size_bytes', 'issued_at', 'expiry_date', 'notes',
        'uploaded_by',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'type'        => DocumentType::class,
        'issued_at'   => 'date',
        'expiry_date' => 'date',
        'size_bytes'  => 'integer',
    ];

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopeExpiringWithin(Builder $q, int $days): Builder
    {
        return $q->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now()->addDays($days))
            ->where('expiry_date', '>=', today());
    }

    public function scopeExpired(Builder $q): Builder
    {
        return $q->whereNotNull('expiry_date')->where('expiry_date', '<', today());
    }

    /** Auth-checked download URL — private disk is streamed by DocumentController. */
    public function downloadUrl(): string
    {
        return route('documents.download', $this);
    }

    public function isExpired(): bool
    {
        return $this->expiry_date && $this->expiry_date < today();
    }
}
