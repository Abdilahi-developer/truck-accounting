<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Scopes\DataModeScope;
use App\Support\DataMode;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tags every row as demo or real and hides rows from the other dataset.
 *
 *   global scope  -> queries only ever see rows of the ACTIVE dataset
 *   creating hook -> new rows inherit the active dataset automatically
 *
 * Cross-dataset access (Control Data page, seeders, lane rebuilds, wipes)
 * goes through withoutDataMode().
 *
 * The is_demo column is added by 2024_01_01_000017_add_data_mode_and_demo_flags.
 */
trait BelongsToDataMode
{
    public static function bootBelongsToDataMode(): void
    {
        static::addGlobalScope(new DataModeScope());

        static::creating(function ($model): void {
            if (! $model->isDirty('is_demo')) {
                $model->is_demo = DataMode::isDemo();
            }
        });
    }

    /**
     * Query across BOTH datasets — for the Control Data page, seeders,
     * rebuilds and wipes. The is_demo filter is simply not applied.
     */
    public static function withoutDataMode(): Builder
    {
        return static::query()->withoutGlobalScope(DataModeScope::class);
    }
}
