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
        Schema::create('octane_orders', function (Blueprint $table) {
            $table->id();
            $table->integer('service_id')->default(0);
            $table->integer('octane_order_id')->default(0);
            $table->string('action_type')->nullable();
            $table->string('status')->nullable();
            $table->integer('attempt')->default(0);
            $table->text('details');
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
        Schema::dropIfExists('octane_orders');
    }
};
