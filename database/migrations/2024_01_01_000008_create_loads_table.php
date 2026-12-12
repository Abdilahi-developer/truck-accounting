<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * THE LOAD — the single entity everything else derives from.
 * Entered once; invoices, driver settlements, expenses, profit and market
 * data are all calculated from this row.
 *
 * All money fields are INTEGER CENTS. Never floats.
 * Lane columns (pickup_state, delivery_state) are denormalized + indexed so
 * we can build the lane price table without scanning JSON.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('loads', function (Blueprint $table) {
            $table->id();
            $table->string('internal_load_number')->unique(); // our sequence, e.g. TA-00001

            // Relationships (each required except trailer)
            $table->foreignId('broker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('truck_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trailer_id')->nullable()->constrained()->nullOnDelete();

            $table->string('broker_reference')->nullable(); // broker's load/ref #
            $table->string('equipment_type')->default(\App\Enums\EquipmentType::DryVan->value);
            $table->string('commodity')->nullable();
            $table->unsignedInteger('weight_lbs')->nullable();

            // Pickup
            $table->string('pickup_city')->nullable();
            $table->string('pickup_state', 2)->nullable();
            $table->string('pickup_zip', 10)->nullable();
            $table->dateTime('pickup_at')->nullable();

            // Delivery
            $table->string('delivery_city')->nullable();
            $table->string('delivery_state', 2)->nullable();
            $table->string('delivery_zip', 10)->nullable();
            $table->dateTime('delivery_at')->nullable();

            // Miles
            $table->unsignedInteger('loaded_miles')->default(0);
            $table->unsignedInteger('deadhead_miles')->default(0);

            // Money — all cents
            $table->unsignedInteger('rate_cents');            // what broker pays
            $table->integer('driver_pay_cents')->default(0);  // signed: can be negative for deductions
            $table->unsignedInteger('my_fee_cents')->default(0); // dispatch fee (OO model)
            $table->unsignedInteger('fuel_cost_estimate_cents')->default(0); // from EIA × miles × mpg

            // Status + audit
            $table->string('status')->default(\App\Enums\LoadStatus::Booked->value);
            $table->boolean('pod_uploaded')->default(false);
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('invoiced_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('booked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // Critical indexes — every dashboard query hits these
            $table->index('status');
            $table->index(['broker_id', 'broker_reference'], 'dup_load_check_idx'); // duplicate-load detection
            $table->index('pickup_at');
            $table->index('delivery_at');
            $table->index('pickup_state');
            $table->index('delivery_state');
            $table->index(['pickup_state', 'delivery_state'], 'lane_idx'); // lane building
            $table->index('driver_id');
            $table->index('truck_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loads');
    }
};
