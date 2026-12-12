<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Settlement extends Model
{
    use HasFactory, Auditable, BelongsToDataMode;

    protected array $moneyFields = [
        'gross_cents', 'driver_pay_cents', 'accessorial_pay_cents',
        'deductions_cents', 'net_pay_cents',
    ];

    protected $fillable = [
        'number', 'driver_id', 'year', 'week', 'period_start', 'period_end',
        'gross_cents', 'driver_pay_cents', 'accessorial_pay_cents',
        'deductions_cents', 'net_pay_cents', 'status', 'issued_at', 'paid_at', 'pdf_path',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'year'                  => 'integer',
        'week'                  => 'integer',
        'period_start'          => 'date',
        'period_end'            => 'date',
        'gross_cents'           => 'integer',
        'driver_pay_cents'      => 'integer',
        'accessorial_pay_cents' => 'integer',
        'deductions_cents'      => 'integer',
        'net_pay_cents'         => 'integer',
        'issued_at'             => 'datetime',
        'paid_at'               => 'datetime',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function loads(): HasMany
    {
        return $this->hasMany(Load::class, 'driver_id', 'driver_id')
            ->whereBetween('pickup_at', [$this->period_start, $this->period_end]);
    }

    public function scopeForWeek(Builder $q, int $year, int $week): Builder
    {
        return $q->where('year', $year)->where('week', $week);
    }
}
