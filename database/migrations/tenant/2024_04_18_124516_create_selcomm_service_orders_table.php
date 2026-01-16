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
        Schema::create('selcomm_service_orders', function (Blueprint $table) {
            $table->id();
            $table->integer('service_id')->default(0);
            $table->integer('order_id')->default(0);
            $table->string('action_type')->nullable();
            $table->string('status')->nullable();
            $table->string('service_reference')->nullable();
            $table->integer('attempt')->default(0);
            $table->text('response')->nullable();
            $table->text('metadata')->nullable();
            $table->string('contact_code')->nullable();
            $table->boolean('is_bu');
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
        Schema::dropIfExists('selcomm_service_orders');
    }
};
