<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Market\LaneService;
use App\Support\DataMode;
use Illuminate\Console\Command;

class RebuildLanes extends Command
{
    protected $signature = 'lanes:rebuild';
    protected $description = 'Rebuild lane_prices for BOTH datasets (demo + real) from loads + market rates. Runs weekly.';

    public function handle(LaneService $service): int
    {
        foreach ([DataMode::DEMO, DataMode::REAL] as $mode) {
            $count = DataMode::force($mode, fn (): int => $service->rebuild());
            $label = $mode === DataMode::DEMO ? 'demo' : 'real';
            $this->info("Rebuilt {$count} lane(s) for the {$label} dataset.");
        }

        return self::SUCCESS;
    }
}
