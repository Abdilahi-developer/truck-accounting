<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Accessorials — detention, lumper, layover, TONU, extra stops, fuel surcharge.
 * Each carries an amount (cents), who pays (broker or dispatcher absorbs),
 * and whether it is passed through to the driver (added to driver pay).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('accessorials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('load_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // App\Enums\AccessorialType
            $table->string('description')->nullable();
            $table->unsignedInteger('amount_cents');
            $table->string('paid_by')->default('broker'); // broker | dispatcher
            $table->boolean('passes_to_driver')->default(false);
            $table->timestamps();

            $table->index(['load_id', 'type']);
        });

        Schema::create('load_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('load_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default(\App\Enums\DocumentType::Other->value); // rate_con | bol | pod | other
            $table->string('name');
            $table->string('file_path');
            $table->string('mime_type', 64);
            $table->unsignedInteger('size_bytes');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['load_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('load_files');
        Schema::dropIfExists('accessorials');
    }
};
