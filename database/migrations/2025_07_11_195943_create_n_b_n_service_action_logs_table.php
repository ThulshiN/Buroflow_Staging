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
        Schema::create('n_b_n_service_action_logs', function (Blueprint $table) {
            $table->id();
            $table->string('service_id')->index();
            $table->string('username')->nullable();
        	$table->string('password')->nullable();
        	$table->string('ipAddress')->nullable();
            $table->string('service_type')->nullable();
            $table->string('action'); 
            $table->string('triggered_user');
            $table->string('tenant');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('n_b_n_service_action_logs');
    }
};
