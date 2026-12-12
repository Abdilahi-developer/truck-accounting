<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FactoringCompany extends Model
{
    use HasFactory, SoftDeletes, BelongsToDataMode;

    protected $fillable = [
        'name', 'contact_name', 'phone', 'email',
        'advance_percent', 'reserve_percent', 'fee_percent',
        'remit_to', 'active',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'advance_percent' => 'decimal:2',
        'reserve_percent' => 'decimal:2',
        'fee_percent'     => 'decimal:3',
        'active'          => 'boolean',
    ];

    public function brokers(): HasMany
    {
        return $this->hasMany(Broker::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }
}
