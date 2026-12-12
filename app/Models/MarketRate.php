<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketRate extends Model
{
    use HasFactory, BelongsToDataMode;

    protected $fillable = [
        'origin_state', 'origin_city', 'destination_state', 'destination_city',
        'equipment_type', 'rate_cents', 'miles', 'load_count', 'rpm_cents',
        'source', 'seen_on', 'notes',
    ];

    protected $casts = [
        'is_demo'    => 'boolean',
        'rate_cents' => 'integer',
        'miles'      => 'integer',
        'load_count' => 'integer',
        'rpm_cents'  => 'integer',
        'seen_on'    => 'date',
    ];
}
