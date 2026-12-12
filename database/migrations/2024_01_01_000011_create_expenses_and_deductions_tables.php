<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('truck_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('load_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category'); // App\Enums\ExpenseCategory
            $table->string('description')->nullable();
            $table->unsignedInteger('amount_cents');
            $table->date('incurred_on');
            $table->string('receipt_path')->nullable();
            $table->string('state', 2)->nullable(); // for IFTA fuel tax
            $table->unsignedInteger('fuel_gallons')->nullable(); // for IFTA
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['truck_id', 'incurred_on']);
            $table->index(['category', 'incurred_on']);
            $table->index('state');
        });

        Schema::create('driver_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('load_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // App\Enums\DeductionType
            $table->string('description')->nullable();
            $table->unsignedInteger('amount_cents');
            $table->date('effective_date');
            $table->boolean('recurring')->default(false);
            $table->string('recurring_frequency')->nullable(); // weekly | monthly
            $table->timestamps();

            $table->index(['driver_id', 'effective_date']);
            $table->index('recurring');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_deductions');
        Schema::dropIfExists('expenses');
    }
};
