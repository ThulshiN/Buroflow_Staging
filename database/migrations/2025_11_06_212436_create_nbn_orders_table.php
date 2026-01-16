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
    Schema::create('nbn_orders', function (Blueprint $table) {
        $table->id();
        $table->string('reference')->nullable();
        $table->string('card_id')->unique();
        $table->string('reseller')->nullable();
        $table->string('card_stage')->nullable();
        $table->string('order_status')->nullable();
        $table->string('loc_id')->nullable();
        $table->text('address')->nullable();
        $table->datetime('created_date')->nullable();
        $table->datetime('installation_date')->nullable();
        $table->datetime('transfer_date')->nullable();
        $table->string('service_status')->nullable();
        $table->string('service_id')->nullable();
        $table->string('service_type')->nullable();
        $table->string('avc_id')->nullable();
        $table->string('end_user')->nullable();
        $table->string('carrier')->nullable();
        $table->string('username')->nullable();
        $table->string('password')->nullable();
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
        Schema::dropIfExists('nbn_orders');
    }
};
