<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->char('transfer_group_id', 36)->nullable()->after('source');
            $table->foreignId('transfer_pair_id')
                ->nullable()
                ->after('transfer_group_id')
                ->constrained('transactions')
                ->nullOnDelete();

            $table->index('transfer_group_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['transfer_pair_id']);
            $table->dropIndex(['transfer_group_id']);
            $table->dropColumn(['transfer_group_id', 'transfer_pair_id']);
        });
    }
};
