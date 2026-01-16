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
        Schema::create('reseller_credit_control_plans', function (Blueprint $table) {
            $table->id();
            $table->string('credit_control_plan_code');
            $table->unsignedBigInteger('reseller_id');
            $table->char('default', 1);
            $table->timestamps();
            $table->foreign('reseller_id')->references('id')->on('resellers');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('reseller_credit_control_plans');
    }
};
