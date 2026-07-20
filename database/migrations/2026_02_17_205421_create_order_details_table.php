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
        Schema::create('order_details', function (Blueprint $table) {
            $table->id(); // id bigint unsigned auto_increment
            $table->string('order_id', 50)->nullable();
            $table->string('product_order_id', 50)->nullable();
            $table->string('plan_name', 150)->nullable();
            $table->integer('superloop_term')->nullable();
            $table->string('traffic_class', 50)->nullable();
            $table->string('nbn_qualification_id', 100)->nullable();
            $table->string('qualification_id', 100)->nullable();
            $table->string('loc_id', 100)->nullable();
            $table->string('nbn_order_id', 100)->nullable();
            $table->string('service_restoration_sla', 100)->nullable();
            $table->string('contact_name', 150)->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->string('contact_email', 150)->nullable();
            $table->string('infrastructure_id', 100)->nullable();
            $table->integer('port_id')->nullable();
            $table->string('ntd_name', 150)->nullable();
            $table->string('ntd_phone_number', 50)->nullable();
            $table->string('ntd_business_name', 150)->nullable();
            $table->string('ntd_address_line_1', 150)->nullable();
            $table->string('ntd_address_line_2', 150)->nullable();
            $table->string('ntd_suburb', 100)->nullable();
            $table->string('ntd_postcode', 10)->nullable();
            $table->string('ntd_state', 50)->nullable();
            $table->boolean('ntd_authority_to_leave')->default(false);
            $table->text('ntd_delivery_instructions')->nullable();
            $table->boolean('ntd_same_address_delivery')->default(false);
            $table->string('customer_reference', 150)->nullable();
            $table->string('aggregation_method', 100)->nullable();
            $table->decimal('subsequent_installation_fee', 10,2)->nullable();
            $table->decimal('new_development_fee', 10,2)->nullable();
            $table->decimal('technician_fee', 10,2)->nullable();
            $table->decimal('ntd_installation_fee', 10,2)->nullable();
            $table->string('access_id', 50)->nullable();
            $table->string('username', 50)->nullable();
            $table->string('password', 50)->nullable();
            $table->string('ip_address', 50)->nullable();
            $table->string('realm_id', 100)->nullable();
            $table->string('user_name', 150)->nullable();
            $table->string('user_email', 150)->nullable();
            $table->string('old_avc_id', 15)->nullable();
            $table->integer('customer_term')->nullable();
            $table->string('reseller', 50)->nullable();
            $table->integer('reseller_id')->nullable();
            $table->string('reseller_mobile_contact', 50)->nullable();
            $table->string('reseller_email', 150)->nullable();
            $table->string('end_user', 50)->nullable();
            $table->string('site_name', 150)->nullable();
            $table->string('unit_number', 50)->nullable();
            $table->string('street_number', 50)->nullable();
            $table->string('street_name', 150)->nullable();
            $table->string('suburb', 100)->nullable();
            $table->string('state', 50)->nullable();
            $table->string('post_code', 10)->nullable();
            $table->string('region', 50)->nullable();
            $table->dateTime('created_date')->nullable();
            $table->string('service_type', 50)->nullable();
            $table->string('order_status', 50)->nullable();
            $table->string('product_type', 50)->nullable();
            $table->string('address', 150)->nullable();
            $table->dateTime('schedule_date')->nullable();
            $table->string('carrier', 50)->nullable();
            $table->string('reference', 150)->nullable();
            $table->string('order_type', 50)->nullable();
            $table->unsignedBigInteger('service_id')->nullable();
            $table->string('avc_id', 15)->nullable();
            $table->boolean('dhcp1_created')->default(false);
            $table->boolean('dhcp2_created')->default(false);
            $table->boolean('radius1_created')->default(false);
            $table->boolean('radius2_created')->default(false);
            $table->string('access_type', 15)->nullable();
            $table->string('service_speed', 15)->nullable();
            $table->timestamps(); // created_at & updated_at
            $table->string('superloop_status', 50)->nullable();
            $table->string('installation_type', 50)->nullable();
            $table->string('poi', 50)->nullable();
            $table->string('poi_name', 50)->nullable();
            $table->string('cvc_inclusion', 50)->nullable();
            $table->string('retail_account', 255)->nullable();
            $table->decimal('mrc', 10,2)->nullable();
            $table->decimal('install_fee', 10,2)->nullable();
            $table->string('order_stage', 50);
            $table->string('service_class', 50);
            $table->decimal('new_installation_fee', 10,2)->nullable();
            $table->string('technology_type', 50);
            $table->string('reject_reason', 500);
            $table->boolean('radius_update_required')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('order_details');
    }
};
