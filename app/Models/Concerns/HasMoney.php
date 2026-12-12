<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Convenience accessors that format money fields as USD strings.
 * Usage in a model:
 *
 *   protected $moneyFields = ['rate_cents', 'driver_pay_cents', ...];
 *   use HasMoney;
 *
 * Then $load->rate_dollars returns "$1,250.00".
 */
trait HasMoney
{
    public function moneyFormatted(string $fieldCents): string
    {
        $value = (int) ($this->{$fieldCents} ?? 0);
        return money($value);
    }

    protected function initializeHasMoney(): void
    {
        // Hook for any runtime init needs.
    }

    /**
     * Dynamically expose `$field_dollars` accessors for every configured
     * money field. Implemented via a single magic get so we don't need a
     * method per field.
     */
    public function getAttribute($key)
    {
        if (isset($this->moneyFields) && str_ends_with($key, '_dollars')) {
            $centsField = substr($key, 0, -8) . '_cents';
            if (in_array($centsField, $this->moneyFields, true)) {
                return money((int) parent::getAttribute($centsField));
            }
        }
        return parent::getAttribute($key);
    }
}
