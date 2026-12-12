<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TrailerType;
use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trailer extends Model
{
    use HasFactory, SoftDeletes, BelongsToDataMode;

    protected $fillable = [
        'unit_number', 'type', 'plate', 'make_model', 'year',
        'assigned_truck_id', 'active', 'notes',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'type'   => TrailerType::class,
        'year'   => 'integer',
        'active' => 'boolean',
    ];

    public function assignedTruck(): BelongsTo
    {
        return $this->belongsTo(Truck::class, 'assigned_truck_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }
}
