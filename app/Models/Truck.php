<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Truck extends Model
{
    use HasFactory, SoftDeletes, BelongsToDataMode;

    protected $fillable = [
        'unit_number', 'vin', 'plate', 'make_model', 'year',
        'assigned_driver_id', 'registration_expiry', 'insurance_expiry',
        'ifta_expiry', 'irp_expiry', 'active', 'notes',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'year'                => 'integer',
        'registration_expiry' => 'date',
        'insurance_expiry'    => 'date',
        'ifta_expiry'         => 'date',
        'irp_expiry'          => 'date',
        'active'              => 'boolean',
    ];

    public function assignedDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'assigned_driver_id');
    }

    public function loads(): HasMany
    {
        return $this->hasMany(Load::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function trailers(): HasMany
    {
        return $this->hasMany(Trailer::class, 'assigned_truck_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'documentable_id')->where('documentable_type', static::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function hasExpiringDocuments(int $days = 30): bool
    {
        $cutoff = now()->addDays($days);
        return collect(['registration_expiry', 'insurance_expiry', 'ifta_expiry', 'irp_expiry'])
            ->contains(fn ($f) => $this->$f && $this->$f <= $cutoff);
    }

    public function hasExpiredDocuments(): bool
    {
        return collect(['registration_expiry', 'insurance_expiry', 'ifta_expiry', 'irp_expiry'])
            ->contains(fn ($f) => $this->$f && $this->$f < today());
    }
}
