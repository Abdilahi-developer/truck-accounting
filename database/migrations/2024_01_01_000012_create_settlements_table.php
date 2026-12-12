<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Weekly driver settlements — one per driver per ISO week.
 * Lines break down each load: gross, driver pay, deductions, net.
 * Generated automatically every weekend by the settlement scheduler.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique(); // e.g. SET-2024-W12-DRV-3
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('week'); // ISO week 1-53
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('gross_cents');           // sum of load rates
            $table->unsignedInteger('driver_pay_cents');      // what driver earned pre-deductions
            $table->unsignedInteger('accessorial_pay_cents')->default(0); // pass-through accessorials
            $table->unsignedInteger('deductions_cents')->default(0);
            $table->integer('net_pay_cents');                 // signed — net owed to driver (could be negative if advances > earnings)
            $table->string('status')->default('draft'); // draft | issued | paid
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->unique(['driver_id', 'year', 'week'], 'uniq_driver_week');
            $table->index('status');
            $table->index('period_start');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlements');
    }
};
