<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('mobile_services', function (Blueprint $table) {
            $table->string('data_remaining')->nullable();
            $table->date('data_expire_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mobile_services', function (Blueprint $table) {
            table->dropColumn('data_remaining');
            table->dropColumn('data_expire_date');
        });
    }
};
