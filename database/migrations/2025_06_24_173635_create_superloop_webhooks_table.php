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
        Schema::create('superloop_webhooks', function (Blueprint $table) {
            $table->id();
        	$table->string('service_id')->nullable();
        	$table->string('order_id')->nullable();
            $table->string('event_type')->nullable();
            $table->string('notification_model')->nullable();
            $table->string('notification_type')->nullable();
            $table->json('payload')->nullable();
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
        Schema::dropIfExists('superloop_webhooks');
    }
};
