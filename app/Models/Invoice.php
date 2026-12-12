<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory, SoftDeletes, Auditable, BelongsToDataMode;

    protected array $moneyFields = [
        'subtotal_cents', 'tax_cents', 'total_cents',
        'amount_paid_cents', 'balance_due_cents',
        'advance_cents', 'reserve_cents', 'factoring_fee_cents',
    ];

    protected $fillable = [
        'number', 'load_id', 'broker_id', 'status',
        'subtotal_cents', 'tax_cents', 'total_cents',
        'amount_paid_cents', 'balance_due_cents',
        'issue_date', 'due_date', 'sent_at', 'paid_at',
        'factoring_company_id', 'factored_at',
        'advance_cents', 'reserve_cents', 'factoring_fee_cents', 'reserve_released_at',
        'notes', 'created_by',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'status'               => InvoiceStatus::class,
        'issue_date'           => 'date',
        'due_date'             => 'date',
        'sent_at'              => 'datetime',
        'paid_at'              => 'datetime',
        'factored_at'          => 'datetime',
        'reserve_released_at'  => 'datetime',
        'subtotal_cents'       => 'integer',
        'tax_cents'            => 'integer',
        'total_cents'          => 'integer',
        'amount_paid_cents'    => 'integer',
        'balance_due_cents'    => 'integer',
        'advance_cents'        => 'integer',
        'reserve_cents'        => 'integer',
        'factoring_fee_cents'  => 'integer',
    ];

    public function loadRecord(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Broker::class);
    }

    public function factoringCompany(): BelongsTo
    {
        return $this->belongsTo(FactoringCompany::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /* ----------------------------- Scopes ----------------------------- */

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->where('status', InvoiceStatus::Overdue)
                 ->orWhere(fn ($qq) => $qq->where('due_date', '<', today())
                     ->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Partial]));
    }

    public function scopeAgingBucket(Builder $q, int $fromDays, int $toDays): Builder
    {
        return $q->whereRaw('DATEDIFF(?, issue_date) BETWEEN ? AND ?', [today(), $fromDays, $toDays])
                 ->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Partial, InvoiceStatus::Overdue]);
    }

    /* ----------------------------- Helpers ---------------------------- */

    public function daysOutstanding(): int
    {
        // Carbon 3 returns SIGNED diffs — abs() keeps this correct regardless of arg order.
        return (int) abs($this->issue_date->diffInDays(today()));
    }

    public function daysOverdue(): int
    {
        if ($this->due_date >= today()) {
            return 0;
        }
        return (int) abs($this->due_date->diffInDays(today()));
    }

    public function isFactored(): bool
    {
        return $this->factoring_company_id !== null && $this->factored_at !== null;
    }

    public function recomputeBalance(): void
    {
        $this->amount_paid_cents = (int) $this->payments()->sum('amount_cents');
        $this->balance_due_cents = max(0, $this->total_cents - $this->amount_paid_cents);

        if ($this->balance_due_cents === 0 && $this->amount_paid_cents > 0) {
            $this->status = InvoiceStatus::Paid;
            $this->paid_at ??= now();
        } elseif ($this->amount_paid_cents > 0 && $this->balance_due_cents > 0) {
            $this->status = InvoiceStatus::Partial;
        }
    }
}
