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
        Schema::create('tenant_configs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable();
            $table->boolean('nbn')->default(true);
            $table->boolean('mobile_services')->default(false);
            $table->boolean('retail_accounts')->default(false);
            $table->boolean('in_house_management')->default(false);
            $table->boolean('octane_trace_log')->default(false);
            $table->boolean('selcomm_trace_log')->default(false);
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
        Schema::dropIfExists('tenant_configs');
    }
};
