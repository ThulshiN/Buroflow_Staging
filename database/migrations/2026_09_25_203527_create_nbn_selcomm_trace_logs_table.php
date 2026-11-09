<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('nbn_selcomm_trace_logs', function (Blueprint $table) {
            $table->id();
            $table->string('contact_code')->nullable();
            $table->boolean('is_bu')->default(false);
            $table->integer('order_id')->default(0);
            $table->string('action_type')->nullable();
            $table->text('request')->nullable();
            $table->text('response')->nullable();
            $table->text('metadata')->nullable();
            $table->timestamps(); 
        });
    }

    public function down()
    {
        Schema::dropIfExists('nbn_selcomm_trace_logs');
    }
};
