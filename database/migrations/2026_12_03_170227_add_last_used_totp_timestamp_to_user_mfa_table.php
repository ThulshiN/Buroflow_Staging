<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::connection('mysql')->table('user_mfa', function (Blueprint $table) {
            $table->unsignedBigInteger('last_used_totp_timestamp')
                ->nullable()
                ->after('confirmed_at');
        });
    }

    public function down()
    {
        Schema::connection('mysql')->table('user_mfa', function (Blueprint $table) {
            $table->dropColumn('last_used_totp_timestamp');
        });
    }
};
