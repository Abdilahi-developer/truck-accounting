<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Single row (enforced in model) holding my dispatch company's identity:
 * MC#/DOT#, invoice numbering, default fees, factoring toggle. Encrypted
 * bank/ACH fields live here too — never exposed in plaintext to the UI.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('mc_number')->nullable();
            $table->string('dot_number')->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city')->nullable();
            $table->string('state', 2)->nullable();
            $table->string('zip', 10)->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('invoice_prefix', 8)->default('INV');
            $table->unsignedSmallInteger('invoice_padding')->default(5);
            $table->unsignedBigInteger('invoice_next_number')->default(1);
            $table->unsignedInteger('default_dispatch_fee_cents')->default(0);
            $table->string('default_dispatch_fee_type')->default(\App\Enums\FeeType::Percent->value);
            $table->unsignedSmallInteger('default_payment_terms_days')->default(30);
            $table->boolean('factoring_enabled')->default(false);
            $table->text('remit_to')->nullable(); // bank instructions shown on invoices if no factoring
            // Encrypted at rest via model casts — these hold bank/ACH details
            $table->text('bank_info_encrypted')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
