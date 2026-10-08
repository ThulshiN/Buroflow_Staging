<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('radius_i_p_s', function (Blueprint $table) {
            $table->string('gateway_ip1', 45)->nullable()->after('ip_address');
            $table->string('gateway_ip2', 45)->nullable()->after('gateway_ip1');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radius_i_p_s', function (Blueprint $table) {
            $table->dropColumn(['gateway_ip1', 'gateway_ip2']);
        });
    }
};