<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demo vs Real datasets ("Control Data").
 *
 * Every business table gets an is_demo flag. A single global scope
 * (App\Models\Scopes\DataModeScope) hides rows that don't belong to the
 * ACTIVE dataset, so the whole app can switch between:
 *
 *   demo — realistic sample data for showcasing the tool
 *   real — the dispatcher's own records (starts at zero)
 *
 * company_settings.data_mode stores the active dataset ('demo' | 'real').
 *
 * Upgrade note: installs seeded with the old seeder contain ONLY demo
 * showcase data, so existing rows are tagged is_demo = 1 and the active
 * mode is flipped to 'demo' below. Fresh installs stay on 'real' (empty)
 * until `migrate --seed` runs, which sets 'demo' explicitly.
 */
return new class extends Migration {
    /** Tables that carry business data and get the is_demo flag. */
    private const TAGGED_TABLES = [
        'brokers',
        'drivers',
        'trucks',
        'trailers',
        'factoring_companies',
        'loads',
        'accessorials',
        'load_files',
        'documents',
        'invoices',
        'invoice_payments',
        'expenses',
        'driver_deductions',
        'settlements',
        'market_rates',
        'lane_prices',
        'diesel_prices',
    ];

    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->string('data_mode', 10)->default('real');
        });

        foreach (self::TAGGED_TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->boolean('is_demo')->default(false)->index();
            });
        }

        // Existing rows were seeded by the demo seeder — treat them as the
        // demo dataset so the owner can switch to a clean, zeroed real one.
        foreach (self::TAGGED_TABLES as $table) {
            DB::table($table)->update(['is_demo' => true]);
        }
        DB::table('company_settings')->update(['data_mode' => 'demo']);
    }

    public function down(): void
    {
        foreach (self::TAGGED_TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropIndex(['is_demo']);
                $t->dropColumn('is_demo');
            });
        }

        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn('data_mode');
        });
    }
};
