<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('trucks', function (Blueprint $table) {
            $table->id();
            $table->string('unit_number');
            $table->string('vin', 17)->nullable();
            $table->string('plate')->nullable();
            $table->string('make_model')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->foreignId('assigned_driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->date('registration_expiry')->nullable();
            $table->date('insurance_expiry')->nullable();
            $table->date('ifta_expiry')->nullable();
            $table->date('irp_expiry')->nullable();
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('unit_number');
            $table->index(['active', 'assigned_driver_id']);
            $table->index('registration_expiry');
            $table->index('insurance_expiry');
        });

        Schema::create('trailers', function (Blueprint $table) {
            $table->id();
            $table->string('unit_number');
            $table->string('type')->default(\App\Enums\TrailerType::DryVan->value);
            $table->string('plate')->nullable();
            $table->string('make_model')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->foreignId('assigned_truck_id')->nullable()->constrained('trucks')->nullOnDelete();
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['active', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trailers');
        Schema::dropIfExists('trucks');
    }
};
