<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Tax\Ten99Service;
use Illuminate\Console\Command;

class Generate1099 extends Command
{
    protected $signature = 'reports:generate-1099 {year?}';
    protected $description = 'Generate the year-end 1099-NEC summary for owner operators.';

    public function handle(Ten99Service $service): int
    {
        $year = (int) ($this->argument('year') ?? (now()->month <= 3 ? now()->year - 1 : now()->year));

        $summary = $service->yearlySummary($year);
        $required = $summary->where('threshold_met', true)->count();

        $this->info("Generated 1099 summary for {$year}: {$summary->count()} owner operators, {$required} over the $600 threshold.");
        return self::SUCCESS;
    }
}
