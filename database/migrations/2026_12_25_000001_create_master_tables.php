<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('address')->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('treasurer_name', 150)->nullable();
            $table->string('principal_name', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('receipt_required_threshold')->default(100000);
            $table->unsignedTinyInteger('max_upload_size_mb')->default(10);
            $table->unsignedTinyInteger('max_scan_photos')->default(5);
            $table->string('cash_negative_policy', 10)->default('warn');
            $table->boolean('allow_future_transaction_date')->default(false);
            $table->boolean('ocr_enabled')->default(false);
            $table->unsignedSmallInteger('ocr_draft_retention_days')->default(14);
            $table->timestamps();
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 10);
            $table->bigInteger('opening_balance')->default(0);
            $table->date('opening_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['type', 'is_active']);
        });

        Schema::create('fund_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 10);
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
        Schema::dropIfExists('fund_sources');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('school_profiles');
    }
};
