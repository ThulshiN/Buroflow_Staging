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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('end_user_first_name')->nullable();
            $table->string('end_user_last_name')->nullable();
            $table->string('end_user_type')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            table->dropColumn('end_user_first_name');
            table->dropColumn('end_user_last_name');
            table->dropColumn('end_user_type');
        });
    }
};
