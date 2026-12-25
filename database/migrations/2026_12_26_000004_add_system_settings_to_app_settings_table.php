<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->string('system_name', 120)->default('Buku Kas Sekolah')->after('id');
            $table->string('default_theme', 10)->default('light')->after('system_name');
            $table->string('default_icon_pack', 20)->default('sticker')->after('default_theme');
            $table->string('ocr_driver', 20)->nullable()->after('ocr_enabled');
            $table->string('ocr_execution_mode', 10)->nullable()->after('ocr_driver');
            $table->decimal('ocr_confidence_threshold', 3, 2)->nullable()->after('ocr_execution_mode');
            $table->text('gemini_api_key')->nullable()->after('ocr_confidence_threshold');
            $table->string('gemini_model', 80)->nullable()->after('gemini_api_key');
            $table->unsignedTinyInteger('gemini_timeout')->nullable()->after('gemini_model');
            $table->string('maintenance_notice', 255)->nullable()->after('ocr_draft_retention_days');
        });
    }

    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->dropColumn([
                'system_name',
                'default_theme',
                'default_icon_pack',
                'ocr_driver',
                'ocr_execution_mode',
                'ocr_confidence_threshold',
                'gemini_api_key',
                'gemini_model',
                'gemini_timeout',
                'maintenance_notice',
            ]);
        });
    }
};
