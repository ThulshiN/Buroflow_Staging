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
            $table->boolean('call_forwarding')->nullable()->default(false);
            $table->string('call_forward_number', 12)->nullable(); 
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
            $table->dropColumn('call_forwarding');
            $table->dropColumn('call_forward_number');
        });
    }
};
