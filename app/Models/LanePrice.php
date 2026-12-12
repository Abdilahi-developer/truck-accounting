<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToDataMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LanePrice extends Model
{
    use HasFactory, BelongsToDataMode;

    protected $fillable = [
        'origin_state', 'origin_city', 'destination_state', 'destination_city',
        'equipment_type', 'avg_rate_cents', 'min_rate_cents', 'max_rate_cents',
        'avg_rpm', 'volume', 'sample_count', 'last_seen_at',
    ];

    protected $casts = [
        'is_demo' => 'boolean',
        'avg_rate_cents' => 'integer',
        'min_rate_cents' => 'integer',
        'max_rate_cents' => 'integer',
        'avg_rpm'        => 'decimal:3',
        'volume'         => 'integer',
        'sample_count'   => 'integer',
        'last_seen_at'   => 'datetime',
    ];

    public function scopeForLane(Builder $q, string $origin, string $dest): Builder
    {
        return $q->where('origin_state', $origin)->where('destination_state', $dest);
    }

    public function scopeTrending(Builder $q, int $days = 30): Builder
    {
        return $q->where('last_seen_at', '>=', now()->subDays($days))
                 ->orderByDesc('sample_count');
    }
}
