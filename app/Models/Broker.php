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

class Broker extends Model
{
    use HasFactory, SoftDeletes, BelongsToDataMode;

    protected $fillable = [
        'name', 'mc_number', 'dot_number', 'contact_name', 'phone', 'email',
        'payment_terms_days', 'rating', 'credit_limit_cents',
        'quick_pay_available', 'quick_pay_fee_percent', 'factoring_approved',
        'factoring_company_id', 'notes', 'address',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'payment_terms_days'      => 'integer',
        'credit_limit_cents'      => 'integer',
        'quick_pay_available'     => 'boolean',
        'quick_pay_fee_percent'   => 'integer',
        'factoring_approved'      => 'boolean',
        'rating'                  => \App\Enums\BrokerRating::class,
    ];

    /** Computed average days-to-pay, from paid invoices only. Dialect-agnostic (no DATEDIFF). */
    public function avgDaysToPay(): ?float
    {
        $rows = $this->invoices()
            ->whereNotNull('paid_at')
            ->get(['paid_at', 'issue_date']);

        if ($rows->isEmpty()) {
            return null;
        }

        return round((float) $rows->avg(fn ($i) => abs($i->paid_at->diffInDays($i->issue_date))), 1);
    }

    public function loads(): HasMany
    {
        return $this->hasMany(Load::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function factoringCompany(): BelongsTo
    {
        return $this->belongsTo(FactoringCompany::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('rating', '!=', \App\Enums\BrokerRating::Blocked->value);
    }

    /** Outstanding (unpaid) balance across all this broker's invoices. */
    public function outstandingBalanceCents(): int
    {
        return (int) $this->invoices()
            ->whereIn('status', [\App\Enums\InvoiceStatus::Sent, \App\Enums\InvoiceStatus::Partial, \App\Enums\InvoiceStatus::Overdue])
            ->sum('balance_due_cents');
    }
}
