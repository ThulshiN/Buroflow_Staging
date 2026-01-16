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
        Schema::create('orders_log', function (Blueprint $table) {
            $table->id();
            $table->string('order_id',8)->nullable();
            $table->string('action')->nullable();
            $table->string('octane_order_id',10)->nullable();
            $table->text('notes')->nullable()->nullable();
            $table->string('performed_by',50)->nullable();
            $table->string('performed_by_tenant',50)->nullable();
            $table->string('status',30)->nullable();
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
        Schema::dropIfExists('orders_log');
    }
};
