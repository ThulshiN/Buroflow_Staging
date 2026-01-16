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
            $table->string('end_user_name',255)->nullable();
            $table->string('end_user_email',255)->nullable();
            $table->string('end_user_date_of_birth',255)->nullable();
            $table->string('end_user_address_line_one',255)->nullable();
            $table->string('end_user_address_line_two',255)->nullable();
            $table->string('city',255)->nullable();
            $table->string('country',255)->nullable();
            $table->string('state',255)->nullable();
            $table->string('postal_code',255)->nullable();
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
            $table->dropColumn('end_user_name');
            $table->dropColumn('end_user_email');
            $table->dropColumn('end_user_date_of_birth');
            $table->dropColumn('end_user_address_line_one');
            $table->dropColumn('end_user_address_line_two');
            $table->dropColumn('city');
            $table->dropColumn('country');
            $table->dropColumn('state');
            $table->dropColumn('postal_code');
        });
    }
};
