<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('type')->default(\App\Enums\DriverType::CompanyDriver->value);
            // pay_type + pay_value: how this driver is paid
            $table->string('pay_type')->default(\App\Enums\PayType::Percent->value);
            // For percent: stored as basis points? No — keep simple: pay_value holds percent (e.g. 0.30 = 30%) for percent,
            // cents-per-mile for per_mile, cents-flat for flat. Model casts to int cents for the latter two.
            $table->decimal('pay_percent', 5, 2)->nullable();        // 0–100, used only when pay_type=percent
            $table->unsignedInteger('pay_per_mile_cents')->nullable();
            $table->unsignedInteger('pay_flat_cents')->nullable();
            // Owner operator: my dispatch fee on their loads
            $table->string('dispatch_fee_type')->nullable();
            $table->decimal('dispatch_fee_percent', 5, 2)->nullable();
            $table->unsignedInteger('dispatch_fee_flat_cents')->nullable();
            // Floor — warn at load entry if booked rpm falls below
            $table->unsignedInteger('minimum_rate_per_mile_cents')->nullable();
            $table->string('cdl_number')->nullable();
            $table->date('cdl_expiry')->nullable();
            $table->date('medical_card_expiry')->nullable();
            $table->string('state', 2)->nullable(); // base of operation
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['active', 'type']);
            $table->index('cdl_expiry');
            $table->index('medical_card_expiry');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
