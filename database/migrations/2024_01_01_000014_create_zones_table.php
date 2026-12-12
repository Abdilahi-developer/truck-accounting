<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configurable five-zone US map (Northeast, Southeast, Midwest, Southwest, West).
 * Each state belongs to one zone. Defaults seeded; user can re-map in Settings.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color', 7)->nullable(); // hex for choropleth
            $table->timestamps();
        });

        Schema::create('state_zone', function (Blueprint $table) {
            $table->id();
            $table->char('state', 2)->unique();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('state_zone');
        Schema::dropIfExists('zones');
    }
};
