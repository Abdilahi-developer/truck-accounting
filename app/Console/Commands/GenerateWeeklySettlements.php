<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Driver;
use App\Services\Money\SettlementCalculator;
use Illuminate\Console\Command;

class GenerateWeeklySettlements extends Command
{
    protected $signature = 'settlements:generate-weekly {--date=}';
    protected $description = 'Generate weekly driver settlements for the current ISO week. Runs Sunday 20:00.';

    public function handle(SettlementCalculator $calc): int
    {
        $date = $this->option('date') ? \Illuminate\Support\Carbon::parse($this->option('date')) : now();
        $year = $date->isoWeekYear;
        $week = $date->isoWeek;

        $drivers = Driver::active()->get();
        $count = 0;

        foreach ($drivers as $driver) {
            $settlement = $calc->build($driver, $year, $week);
            $count++;
            $this->line("Built settlement {$settlement->number}: net " . money($settlement->net_pay_cents));
        }

        $this->info("Generated {$count} settlement(s) for week {$week}/{$year}.");
        return self::SUCCESS;
    }
}
