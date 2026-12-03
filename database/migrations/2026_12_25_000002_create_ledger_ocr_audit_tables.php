<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('fund_source_id')->constrained('fund_sources')->restrictOnDelete();
            $table->string('type', 10);
            $table->date('trx_date');
            $table->unsignedBigInteger('amount');
            $table->string('description', 500);
            $table->string('counterparty', 150)->nullable();
            $table->string('reference_no', 100)->nullable();
            $table->string('status', 15)->default('posted');
            $table->string('source', 15)->default('manual');
            $table->text('void_reason')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['trx_date', 'id']);
            $table->index(['account_id', 'trx_date', 'id']);
            $table->index(['fund_source_id', 'trx_date']);
            $table->index(['status', 'trx_date']);
        });

        Schema::create('ocr_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('uploaded');
            $table->string('engine', 50)->nullable();
            $table->string('engine_version', 50)->nullable();
            $table->string('receipt_type', 30)->nullable();
            $table->boolean('is_handwritten')->default(false);
            $table->longText('raw_text')->nullable();
            $table->json('result_json')->nullable();
            $table->json('confidence_json')->nullable();
            $table->unsignedInteger('processing_ms')->nullable();
            $table->text('error')->nullable();
            $table->foreignId('confirmed_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'status']);
            $table->index(['receipt_type']);
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->foreignId('ocr_scan_id')->nullable()->constrained('ocr_scans')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('disk', 50)->default('private_proofs');
            $table->string('path', 255);
            $table->string('original_name', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->char('sha256', 64);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['sha256']);
            $table->index(['transaction_id', 'sort_order']);
            $table->index(['ocr_scan_id', 'sort_order']);
        });

        Schema::create('ocr_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ocr_scan_id')->constrained('ocr_scans')->cascadeOnDelete();
            $table->string('field', 30);
            $table->text('ocr_value')->nullable();
            $table->text('final_value')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ocr_scan_id', 'field']);
        });

        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->char('period', 7)->unique();
            $table->string('status', 10)->default('open');
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->text('reopen_reason')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reopened_at')->nullable();
            $table->timestamps();
        });

        Schema::create('report_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->json('config');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('entity_type', 80);
            $table->unsignedBigInteger('entity_id');
            $table->string('action', 50);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('report_templates');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('ocr_corrections');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('ocr_scans');
        Schema::dropIfExists('transactions');
    }
};
