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
        Schema::create('superloop_orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('card_no')->nullable();
            $table->bigInteger('card_id')->nullable();
            $table->timestamp('creation_date')->nullable();
            $table->string('duedate')->nullable();
            $table->string('buroflow_reference')->nullable();
            $table->integer('reseller_id')->nullable();
            $table->string('reseller')->nullable();
            $table->string('stage')->nullable();
            $table->string('order_status')->nullable();
            $table->string('location_id')->nullable();
            $table->string('cpi')->nullable();
            $table->string('ntd')->nullable();
            $table->string('technologyType')->nullable();
            $table->string('retail_account')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_reference')->nullable();
            $table->string('site_name')->nullable();
            $table->string('address')->nullable();
            $table->string('street_number')->nullable();
            $table->string('street_name')->nullable();
            $table->string('suburb')->nullable();
            $table->string('state')->nullable();
            $table->string('post_code')->nullable();
            $table->string('prior_service')->nullable();
            $table->string('radius_user')->nullable();
            $table->string('radius_password')->nullable();
            $table->string('ip_address')->nullable();
            $table->bigInteger('appt_service')->nullable();
            $table->bigInteger('standard_access')->nullable();
            $table->string('service_type')->nullable();
            $table->string('service_provider')->nullable();
            $table->longText('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('superloop_orders');
    }
};
