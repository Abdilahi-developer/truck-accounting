<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeductionType;
use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverDeduction extends Model
{
    use HasFactory, BelongsToDataMode;

    protected $fillable = [
        'driver_id', 'load_id', 'type', 'description',
        'amount_cents', 'effective_date', 'recurring', 'recurring_frequency',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'type'                => DeductionType::class,
        'amount_cents'        => 'integer',
        'effective_date'      => 'date',
        'recurring'           => 'boolean',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function loadRecord(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function scopeInPeriod(Builder $q, string $start, string $end): Builder
    {
        return $q->whereBetween('effective_date', [$start, $end]);
    }

    public function scopeRecurring(Builder $q): Builder
    {
        return $q->where('recurring', true);
    }
}
