<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use App\Support\DataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global scope that hides rows belonging to the inactive dataset.
 *
 * Every query on a tagged model (loads, brokers, market rates, …) only ever
 * sees rows of the ACTIVE dataset, app-wide, with zero per-call changes.
 * Cross-dataset access goes through Model::withoutDataMode().
 */
class DataModeScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where($model->qualifyColumn('is_demo'), DataMode::isDemo());
    }
}
