<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Polymorphic documents: drivers, trucks, company_settings, loads.
 * Expiry alerts run via scheduler — 60/30/7 days out, then expired.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('documentable_type');
            $table->unsignedBigInteger('documentable_id');
            $table->string('type'); // App\Enums\DocumentType
            $table->string('name')->nullable();
            $table->string('file_path');
            $table->string('mime_type', 64);
            $table->unsignedInteger('size_bytes');
            $table->date('issued_at')->nullable();
            $table->date('expiry_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id']);
            $table->index('expiry_date');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
