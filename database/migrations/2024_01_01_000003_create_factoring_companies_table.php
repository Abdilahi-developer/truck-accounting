<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('factoring_companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->decimal('advance_percent', 5, 2)->default(90.00); // e.g. 90.00
            $table->decimal('reserve_percent', 5, 2)->default(10.00);
            $table->decimal('fee_percent', 5, 3)->default(2.500); // e.g. 2.5%
            $table->text('remit_to')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factoring_companies');
    }
};
