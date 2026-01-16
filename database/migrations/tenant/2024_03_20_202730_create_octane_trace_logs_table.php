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
        Schema::create('octane_trace_logs', function (Blueprint $table) {
            $table->id();
            $table->integer('octane_order_id')->default(0);
            $table->integer('order_id')->default(0);
            $table->string('action_type')->nullable();
            $table->text('request')->nullable();
            $table->text('response')->nullable();
            $table->text('metadata')->nullable();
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
        Schema::dropIfExists('octane_trace_logs');
    }
};
