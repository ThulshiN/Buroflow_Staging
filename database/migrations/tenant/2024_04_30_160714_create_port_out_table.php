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
        Schema::create('port_out', function (Blueprint $table) {
            $table->id();
            $table->integer('service_number')->default(0)->unique();
            $table->string('order_id',8)->nullable();
            $table->string('status',50)->nullable();
            $table->integer('octane_order_id')->default(0);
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
        Schema::dropIfExists('port_out');
    }
};
