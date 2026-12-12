<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Real market volume: load-board reports don't just give one rate — they give
 * "N loads posted on this lane this week at $X, Y miles". That N is what the
 * US map's Volume mode should show, and what weights the Rate/mile averages.
 *
 *   market_rates.load_count  how many loads one row represents (default 1 —
 *                            a single observed posting stays 1)
 *   market_rates.rpm_cents   $/mile exactly as the source reported it, when
 *                            it did (optional — rebuilt stats also derive it)
 *   lane_prices.volume       sum of load_count per lane: market postings +
 *                            your own booked loads (each of those is 1)
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('market_rates', function (Blueprint $table) {
            $table->unsignedInteger('load_count')->default(1)->after('miles');
            $table->unsignedInteger('rpm_cents')->nullable()->after('load_count');
        });

        Schema::table('lane_prices', function (Blueprint $table) {
            $table->unsignedInteger('volume')->default(0)->after('avg_rpm');
        });
    }

    public function down(): void
    {
        Schema::table('market_rates', function (Blueprint $table) {
            $table->dropColumn(['load_count', 'rpm_cents']);
        });

        Schema::table('lane_prices', function (Blueprint $table) {
            $table->dropColumn('volume');
        });
    }
};
