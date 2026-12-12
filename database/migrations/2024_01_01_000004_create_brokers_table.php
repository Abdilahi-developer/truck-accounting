<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('brokers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('mc_number')->nullable();
            $table->string('dot_number')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->unsignedSmallInteger('payment_terms_days')->default(30);
            $table->string('rating')->default(\App\Enums\BrokerRating::Good->value);
            $table->unsignedInteger('credit_limit_cents')->nullable();
            $table->boolean('quick_pay_available')->default(false);
            $table->unsignedSmallInteger('quick_pay_fee_percent')->nullable();
            $table->boolean('factoring_approved')->default(false);
            $table->foreignId('factoring_company_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('rating');
            $table->index('factoring_approved');
            $table->index('mc_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brokers');
    }
};
