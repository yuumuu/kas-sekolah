<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->string('sidebar_brand_mode', 12)->default('school')->after('system_name');
            $table->string('system_short_code', 4)->default('KS')->after('sidebar_brand_mode');
            $table->string('default_table_density', 15)->default('compact')->after('default_icon_pack');
            $table->boolean('table_striped')->default(true)->after('default_table_density');
            $table->boolean('auto_reference_no')->default(true)->after('allow_future_transaction_date');
        });
    }

    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->dropColumn([
                'sidebar_brand_mode',
                'system_short_code',
                'default_table_density',
                'table_striped',
                'auto_reference_no',
            ]);
        });
    }
};
