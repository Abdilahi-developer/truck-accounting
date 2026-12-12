<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FeeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

/**
 * Single-row company configuration. Enforced via a boot constraint.
 * Bank/ACH info stored encrypted — never expose to frontend in plaintext.
 */
class CompanySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_name', 'mc_number', 'dot_number',
        'address_line_1', 'address_line_2', 'city', 'state', 'zip',
        'phone', 'email', 'logo_path',
        'invoice_prefix', 'invoice_padding', 'invoice_next_number',
        'default_dispatch_fee_cents', 'default_dispatch_fee_type',
        'default_payment_terms_days', 'factoring_enabled', 'remit_to',
        'bank_info_encrypted', 'data_mode',
    ];

    protected $casts = [
        'factoring_enabled'           => 'boolean',
        'invoice_padding'             => 'integer',
        'invoice_next_number'         => 'integer',
        'default_dispatch_fee_cents'  => 'integer',
        'default_payment_terms_days'  => 'integer',
        'default_dispatch_fee_type'   => FeeType::class,
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'documentable_id')->where('documentable_type', static::class);
    }

    public static function current(): static
    {
        return static::first() ?? static::create([
            'company_name' => 'My Dispatch Co.',
        ]);
    }

    /** Encrypt bank info before persistence — never store plaintext ACH. */
    public function setBankInfoAttribute(?string $value): void
    {
        $this->attributes['bank_info_encrypted'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getBankInfoAttribute(): ?string
    {
        return $this->bank_info_encrypted ? Crypt::decryptString($this->bank_info_encrypted) : null;
    }

    /**
     * Allocate and return the next invoice number, advancing the counter.
     * Called inside a DB transaction when issuing an invoice.
     */
    public function nextInvoiceNumber(): string
    {
        $number = $this->invoice_prefix . '-' . str_pad((string) $this->invoice_next_number, $this->invoice_padding, '0', STR_PAD_LEFT);
        $this->increment('invoice_next_number');
        return $number;
    }
}
