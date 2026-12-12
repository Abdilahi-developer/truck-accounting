<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Every money-affecting model uses this trait. On save, changes are diffed
 * and pushed to audit_logs. Soft-deletes also log.
 *
 * Convention: any field ending in `_cents` is treated as money and kept as
 * integer cents in the audit trail (never serialized as a float).
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            app(AuditLogger::class)->log($model, 'created', null, $model->getAttributes());
        });

        static::updated(function (Model $model): void {
            $changes = $model->getChanges();
            $original = array_intersect_key($model->getOriginal(), $changes);
            if (! empty($changes)) {
                app(AuditLogger::class)->log($model, 'updated', $original, $changes);
            }
        });

        static::deleted(function (Model $model): void {
            app(AuditLogger::class)->log($model, $model->isForceDeleting() ? 'force_deleted' : 'deleted', null, null);
        });

        if (method_exists(static::class, 'restoring')) {
            static::restoring(function (Model $model): void {
                app(AuditLogger::class)->log($model, 'restored', null, null);
            });
        }
    }
}
