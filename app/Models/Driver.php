<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DriverType;
use App\Enums\FeeType;
use App\Enums\PayType;
use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use HasFactory, SoftDeletes, BelongsToDataMode;

    protected $fillable = [
        'name', 'phone', 'email', 'type',
        'pay_type', 'pay_percent', 'pay_per_mile_cents', 'pay_flat_cents',
        'dispatch_fee_type', 'dispatch_fee_percent', 'dispatch_fee_flat_cents',
        'minimum_rate_per_mile_cents', 'cdl_number', 'cdl_expiry',
        'medical_card_expiry', 'state', 'active', 'notes',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'type'                       => DriverType::class,
        'pay_type'                   => PayType::class,
        'dispatch_fee_type'          => FeeType::class,
        'pay_percent'                => 'decimal:2',
        'dispatch_fee_percent'       => 'decimal:2',
        'pay_per_mile_cents'         => 'integer',
        'pay_flat_cents'             => 'integer',
        'dispatch_fee_flat_cents'    => 'integer',
        'minimum_rate_per_mile_cents'=> 'integer',
        'cdl_expiry'                 => 'date',
        'medical_card_expiry'        => 'date',
        'active'                     => 'boolean',
    ];

    public function loads(): HasMany
    {
        return $this->hasMany(Load::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(DriverDeduction::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'documentable_id')->where('documentable_type', static::class);
    }

    public function trucks(): HasMany
    {
        return $this->hasMany(Truck::class, 'assigned_driver_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function isOwnerOperator(): bool
    {
        return $this->type === DriverType::OwnerOperator;
    }

    /** Are CDL or medical card expiring within $days or already expired? */
    public function hasExpiringDocuments(int $days = 30): bool
    {
        $cutoff = now()->addDays($days);
        return ($this->cdl_expiry && $this->cdl_expiry <= $cutoff)
            || ($this->medical_card_expiry && $this->medical_card_expiry <= $cutoff);
    }

    public function hasExpiredDocuments(): bool
    {
        return ($this->cdl_expiry && $this->cdl_expiry < today())
            || ($this->medical_card_expiry && $this->medical_card_expiry < today());
    }
}
