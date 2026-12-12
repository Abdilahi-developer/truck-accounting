<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DieselPrice extends Model
{
    use HasFactory, BelongsToDataMode;

    protected $fillable = ['week_of', 'region', 'price_cents_per_gallon'];

    protected $casts = [
        'is_demo' => 'boolean',
        'week_of'                => 'date',
        'price_cents_per_gallon' => 'integer',
    ];

    public static function latestNational(): ?self
    {
        return static::where('region', 'national')->orderByDesc('week_of')->first();
    }
}
