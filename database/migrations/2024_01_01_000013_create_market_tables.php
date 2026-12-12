<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Market data: lane prices auto-built from loads + manual load-board entries,
 * plus EIA diesel prices cached weekly.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('lane_prices', function (Blueprint $table) {
            $table->id();
            $table->string('origin_state', 2);
            $table->string('origin_city')->nullable();
            $table->string('destination_state', 2);
            $table->string('destination_city')->nullable();
            $table->string('equipment_type')->default(\App\Enums\EquipmentType::DryVan->value);
            // Stats auto-computed from loads + manual entries
            $table->unsignedInteger('avg_rate_cents')->default(0);
            $table->unsignedInteger('min_rate_cents')->default(0);
            $table->unsignedInteger('max_rate_cents')->default(0);
            $table->decimal('avg_rpm', 7, 3)->default(0);
            $table->unsignedInteger('sample_count')->default(0);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['origin_state', 'destination_state']);
            $table->index(['equipment_type', 'last_seen_at']);
        });

        Schema::create('market_rates', function (Blueprint $table) {
            // Manual rates seen on load boards, entered by user
            $table->id();
            $table->string('origin_state', 2);
            $table->string('origin_city')->nullable();
            $table->string('destination_state', 2);
            $table->string('destination_city')->nullable();
            $table->string('equipment_type')->default(\App\Enums\EquipmentType::DryVan->value);
            $table->unsignedInteger('rate_cents');
            $table->unsignedInteger('miles')->nullable();
            $table->string('source')->nullable(); // DAT | Truckstop | etc
            $table->date('seen_on');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['origin_state', 'destination_state', 'seen_on']);
        });

        Schema::create('diesel_prices', function (Blueprint $table) {
            // EIA weekly diesel price cache — one row per week per region
            $table->id();
            $table->date('week_of');
            $table->string('region'); // national | pct_east | pct_gulf | etc.
            $table->unsignedInteger('price_cents_per_gallon');
            $table->timestamps();

            $table->unique(['week_of', 'region']);
            $table->index('week_of');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diesel_prices');
        Schema::dropIfExists('market_rates');
        Schema::dropIfExists('lane_prices');
    }
};
