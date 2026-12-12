<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasFactory, SoftDeletes, Auditable, BelongsToDataMode;

    protected array $moneyFields = ['amount_cents'];

    protected $fillable = [
        'truck_id', 'driver_id', 'load_id', 'category', 'description',
        'amount_cents', 'incurred_on', 'receipt_path', 'state', 'fuel_gallons', 'notes', 'created_by',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'category'     => ExpenseCategory::class,
        'amount_cents' => 'integer',
        'incurred_on'  => 'date',
        'fuel_gallons' => 'integer',
    ];

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function loadRecord(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeFuel(Builder $q): Builder
    {
        return $q->where('category', ExpenseCategory::Fuel);
    }

    public function scopeQuarter(Builder $q, int $year, int $quarter): Builder
    {
        $start = now()->setDate($year, ($quarter - 1) * 3 + 1, 1)->startOfMonth();
        $end = (clone $start)->addMonths(3)->subDay()->endOfDay();
        return $q->whereBetween('incurred_on', [$start, $end]);
    }

    public function scopeByState(Builder $q, string $state): Builder
    {
        return $q->where('state', $state);
    }
}
