<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Money\AgingService;
use Illuminate\Console\Command;

class MarkInvoicesOverdue extends Command
{
    protected $signature = 'invoices:mark-overdue';
    protected $description = 'Flip Sent/Partial invoices past their due_date to Overdue. Runs hourly.';

    public function handle(AgingService $aging): int
    {
        $count = $aging->markOverdue();
        $this->info("Marked {$count} invoice(s) overdue.");
        return self::SUCCESS;
    }
}
