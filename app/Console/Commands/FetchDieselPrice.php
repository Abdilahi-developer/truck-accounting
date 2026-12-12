<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Market\DieselPriceService;
use Illuminate\Console\Command;

class FetchDieselPrice extends Command
{
    protected $signature = 'diesel:fetch';
    protected $description = 'Fetch the latest EIA weekly diesel price and cache it. Runs weekly.';

    public function handle(DieselPriceService $service): int
    {
        try {
            $cpg = $service->fetchAndStore();
            $this->info('Diesel price cached: $' . number_format($cpg / 100, 2) . '/gal');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->warn("Could not fetch diesel price: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
