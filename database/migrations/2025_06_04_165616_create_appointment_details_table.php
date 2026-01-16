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
        Schema::create('appointment_details', function (Blueprint $table) {
            $table->id();
            $table->string('current_appointment_id')->nullable();
            $table->string('order_id')->nullable();
            $table->string('qntrl_card_id')->nullable();
            $table->string('activity')->nullable();
            $table->string('status')->nullable();
            $table->string('user_name')->nullable();
            $table->string('tenant')->nullable();
            $table->string('new_appointment_id')->nullable();
            $table->json('metadata')->nullable();
            $table->integer('attempts')->default(0);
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
        Schema::dropIfExists('appointment_details');
    }
};
