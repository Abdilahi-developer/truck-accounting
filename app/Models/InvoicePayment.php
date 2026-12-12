<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoicePayment extends Model
{
    use HasFactory, BelongsToDataMode;

    protected $fillable = [
        'invoice_id', 'amount_cents', 'received_at', 'method', 'reference', 'notes',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'amount_cents' => 'integer',
        'received_at'  => 'date',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
