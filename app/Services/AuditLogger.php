<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Writes a single audit_logs row per change. Used by the Auditable trait.
 * Money fields are stored raw (integer cents) — they're already a safe type.
 */
class AuditLogger
{
    public function log(Model $model, string $action, ?array $before, ?array $after, ?string $note = null): AuditLog
    {
        $moneyFields = property_exists($model, 'moneyFields') ? ($model->moneyFields ?? []) : [];

        // Scrub the diff to only the fields we care about — never log passwords, tokens, encrypted blobs.
        $scrub = fn ($data) => collect($data ?? [])
            ->filter(fn ($_, $key) => ! in_array($key, ['password', 'remember_token', 'bank_info_encrypted'], true))
            ->map(function ($value, $key) use ($moneyFields) {
                if (in_array($key, $moneyFields, true) && is_numeric($value)) {
                    return (int) $value; // store cents as int, not float
                }
                return $value instanceof \UnitEnum ? $value->value : $value;
            })
            ->toArray();

        return AuditLog::create([
            'user_id'         => Auth::id(),
            'auditable_type'  => $model::class,
            'auditable_id'    => $model->getKey(),
            'action'          => $action,
            'before'          => $scrub($before),
            'after'           => $scrub($after),
            'note'            => $note,
            'ip_address'      => Request::ip(),
        ]);
    }
}
