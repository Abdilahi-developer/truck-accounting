<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EquipmentType;
use App\Enums\LoadStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasMoney;
use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * THE LOAD — entered once, derives invoices, settlements, expenses, profit, market data.
 * Money is integer cents throughout (never floats). Computed fields (rpm, fuel cost)
 * are stored on the row so dashboards don't recompute under load, but recalculated on save.
 */
class Load extends Model
{
    use HasFactory, SoftDeletes, Auditable, HasMoney, BelongsToDataMode;

    protected array $moneyFields = [
        'rate_cents', 'driver_pay_cents', 'my_fee_cents', 'fuel_cost_estimate_cents',
    ];

    protected $fillable = [
        'internal_load_number', 'broker_id', 'driver_id', 'truck_id', 'trailer_id',
        'broker_reference', 'equipment_type', 'commodity', 'weight_lbs',
        'pickup_city', 'pickup_state', 'pickup_zip', 'pickup_at',
        'delivery_city', 'delivery_state', 'delivery_zip', 'delivery_at',
        'loaded_miles', 'deadhead_miles',
        'rate_cents', 'driver_pay_cents', 'my_fee_cents', 'fuel_cost_estimate_cents',
        'status', 'pod_uploaded', 'delivered_at', 'invoiced_at', 'paid_at',
        'notes', 'booked_by',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'equipment_type'   => EquipmentType::class,
        'status'           => LoadStatus::class,
        'pickup_at'        => 'datetime',
        'delivery_at'      => 'datetime',
        'delivered_at'     => 'datetime',
        'invoiced_at'      => 'datetime',
        'paid_at'          => 'datetime',
        'pod_uploaded'     => 'boolean',
        'loaded_miles'     => 'integer',
        'deadhead_miles'   => 'integer',
        'weight_lbs'       => 'integer',
        'rate_cents'       => 'integer',
        'driver_pay_cents' => 'integer',
        'my_fee_cents'     => 'integer',
        'fuel_cost_estimate_cents' => 'integer',
    ];

    /* -------------------------------------------------------------------- */
    /*  Relationships                                                       */
    /* -------------------------------------------------------------------- */

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Broker::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function trailer(): BelongsTo
    {
        return $this->belongsTo(Trailer::class);
    }

    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }

    public function accessorials(): HasMany
    {
        return $this->hasMany(Accessorial::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(LoadFile::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(DriverDeduction::class);
    }

    /* -------------------------------------------------------------------- */
    /*  Scopes                                                              */
    /* -------------------------------------------------------------------- */

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereIn('status', LoadStatus::active());
    }

    public function scopeInDateRange(Builder $q, ?string $from, ?string $to): Builder
    {
        return $q->when($from, fn ($qq) => $qq->where('pickup_at', '>=', $from))
                 ->when($to, fn ($qq) => $qq->where('pickup_at', '<=', $to . ' 23:59:59'));
    }

    public function scopeForLane(Builder $q, string $originState, string $destState): Builder
    {
        return $q->where('pickup_state', $originState)->where('delivery_state', $destState);
    }

    public function scopeDuplicateOf(Builder $q, int $brokerId, string $reference): Builder
    {
        return $q->where('broker_id', $brokerId)->where('broker_reference', $reference);
    }

    /* -------------------------------------------------------------------- */
    /*  Numbering                                                           */
    /* -------------------------------------------------------------------- */

    /**
     * Next free internal load number (TA-00001…). Scans BOTH datasets —
     * internal_load_number is globally unique, and demo rows seeded with
     * random numbers must never collide with a freshly booked real load.
     */
    public static function nextLoadNumber(): string
    {
        $max = static::withoutDataMode()
            ->withTrashed()
            ->pluck('internal_load_number')
            // strip every non-digit (the "TA-" dash included) before casting
            ->map(static fn ($n) => (int) preg_replace('/\D/', '', (string) $n))
            ->max() ?? 0;

        return 'TA-' . str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
    }

    /* -------------------------------------------------------------------- */
    /*  Derived money / miles                                               */
    /* -------------------------------------------------------------------- */

    public function totalMiles(): int
    {
        return $this->loaded_miles + $this->deadhead_miles;
    }

    public function ratePerLoadedMile(): float
    {
        if ($this->loaded_miles <= 0) {
            return 0.0;
        }
        return ($this->rate_cents / 100) / $this->loaded_miles;
    }

    public function ratePerTotalMile(): float
    {
        if ($this->totalMiles() <= 0) {
            return 0.0;
        }
        return ($this->rate_cents / 100) / $this->totalMiles();
    }

    /** Sum of broker-paid accessorials (added to invoice subtotal). */
    public function brokerPaidAccessorialCents(): int
    {
        return (int) $this->accessorials()->where('paid_by', 'broker')->sum('amount_cents');
    }

    /** Accessorials passed through to the driver (added to driver pay). */
    public function driverPassThroughCents(): int
    {
        return (int) $this->accessorials()->where('passes_to_driver', true)->sum('amount_cents');
    }

    /** Net margin to the dispatcher on this load, after driver pay + dispatcher-absorbed accessorials. */
    public function netMarginCents(): int
    {
        $dispatcherAbsorbed = (int) $this->accessorials()
            ->where('paid_by', 'dispatcher')
            ->where('passes_to_driver', false)
            ->sum('amount_cents');

        return $this->rate_cents - $this->driver_pay_cents - $this->my_fee_cents - $dispatcherAbsorbed;
        // Note: my_fee only applies to OO model where driver keeps gross and dispatcher takes a fee.
        // For company drivers my_fee is 0 and dispatcher keeps (rate - driver_pay).
    }

    /** Gross rate the load actually delivers, including broker-paid accessorials. */
    public function grossCents(): int
    {
        return $this->rate_cents + $this->brokerPaidAccessorialCents();
    }
}
