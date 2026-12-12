<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invoices auto-created from loads (when POD is uploaded + status = delivered).
 * Number sequence comes from company_settings. Aging clock starts at issue_date.
 * Partial payments tracked in invoice_payments. Overdue flag flipped by scheduled job.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique(); // e.g. INV-00001
            $table->foreignId('load_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('broker_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default(\App\Enums\InvoiceStatus::Draft->value);

            $table->unsignedInteger('subtotal_cents');   // load rate + broker-paid accessorials
            $table->unsignedInteger('tax_cents')->default(0);
            $table->unsignedInteger('total_cents');      // subtotal + tax
            $table->unsignedInteger('amount_paid_cents')->default(0);
            $table->unsignedInteger('balance_due_cents'); // total - paid

            $table->date('issue_date');
            $table->date('due_date');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            // Factoring
            $table->foreignId('factoring_company_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('factored_at')->nullable();
            $table->unsignedInteger('advance_cents')->default(0);
            $table->unsignedInteger('reserve_cents')->default(0);
            $table->unsignedInteger('factoring_fee_cents')->default(0);
            $table->timestamp('reserve_released_at')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('due_date');
            $table->index('issue_date');
            $table->index('broker_id');
            $table->index('factoring_company_id');
        });

        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->date('received_at');
            $table->string('method')->nullable(); // ach | check | quick_pay | factor_advance | other
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoices');
    }
};
