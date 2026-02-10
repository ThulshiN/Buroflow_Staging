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
        Schema::create('n_b_n_order_action_logs', function (Blueprint $table) {
            $table->id();
            $table->string('buroflow_reference')->index(); 
            $table->string('order_id')->nullable();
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
        Schema::dropIfExists('n_b_n_order_action_logs');
    }
};
