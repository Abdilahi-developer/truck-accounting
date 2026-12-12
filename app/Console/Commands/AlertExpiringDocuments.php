<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use App\Mail\DocumentExpiring;

class AlertExpiringDocuments extends Command
{
    protected $signature = 'documents:alert-expiring';
    protected $description = 'Send email alerts for documents expiring in 60/30/7 days, and expired. Runs daily.';

    public function handle(): int
    {
        $owners = User::where('role', \App\Enums\Role::Owner->value)->get();

        foreach ([60, 30, 7] as $days) {
            $docs = Document::query()
                ->whereNotNull('expiry_date')
                ->where('expiry_date', today()->addDays($days))
                ->get();

            foreach ($docs as $doc) {
                foreach ($owners as $owner) {
                    Mail::to($owner)->queue(new DocumentExpiring($doc, $days));
                }
                $this->line("Alerted: {$doc->name} expires in {$days}d");
            }
        }

        // Already expired
        $expired = Document::query()->whereNotNull('expiry_date')->where('expiry_date', '<', today())->get();
        foreach ($expired as $doc) {
            foreach ($owners as $owner) {
                Mail::to($owner)->queue(new DocumentExpiring($doc, 0)); // 0 = expired
            }
            $this->line("ALERT: {$doc->name} EXPIRED on {$doc->expiry_date->format('M j, Y')}");
        }

        return self::SUCCESS;
    }
}
