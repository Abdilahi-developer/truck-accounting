<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccessorialType;
use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Accessorial extends Model
{
    use HasFactory, BelongsToDataMode;

    protected $fillable = [
        'load_id', 'type', 'description', 'amount_cents',
        'paid_by', 'passes_to_driver',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'type'             => AccessorialType::class,
        'amount_cents'     => 'integer',
        'passes_to_driver' => 'boolean',
    ];

    // Named loadRecord (not load) — "load" collides with Model::load() and is a PHP fatal.
    public function loadRecord(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }
}
