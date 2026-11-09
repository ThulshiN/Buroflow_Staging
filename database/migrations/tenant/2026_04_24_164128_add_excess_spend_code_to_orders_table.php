<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Skip if table doesn't exist
        if (!Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('excess_spend_limit', 5)->nullable();
        });

        DB::table('orders')
            ->whereNull('excess_spend_limit')
            ->update(['excess_spend_limit' => '80700']);

        Schema::table('orders', function (Blueprint $table) {
            $table->string('excess_spend_limit', 5)
                  ->default('80700')
                  ->nullable(false)
                  ->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('excess_spend_limit');
        });
    }
};
