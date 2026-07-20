<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('service_details', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 50)->nullable();
            $table->bigInteger('service_id')->nullable();
            $table->string('installation_type', 50)->nullable();
            $table->string('technology_type', 50)->nullable();
            $table->string('service_class', 50)->nullable();
            $table->string('nbn_poi', 100)->nullable();
            $table->string('avc_id', 15)->nullable();
            $table->integer('vlan_id')->nullable();
            $table->integer('cvlan')->nullable();
            $table->integer('svlan')->nullable();
            $table->string('cvc_inclusion', 10)->nullable();
            $table->string('manually_added_service', 10)->nullable();
            $table->string('ticket_reference', 100)->nullable();
            $table->string('plan_speed', 50)->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('service_status', 50)->nullable();
            $table->string('loc_id', 100)->nullable();
            $table->string('username', 100)->nullable();
            $table->string('password', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('order_type', 50)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('service_type', 50)->nullable();
            $table->string('carrier', 50)->nullable();
            $table->string('reseller', 150)->nullable();
            $table->bigInteger('reseller_id')->nullable();
            $table->string('end_user', 150)->nullable();
            $table->string('access_id', 100)->nullable();
            $table->string('region', 50)->nullable();
            $table->string('service_restoration_sla', 100)->nullable();
            $table->string('billing_completed', 10)->nullable();
            $table->dateTime('billing_completed_date')->nullable();
            $table->timestamps();
            $table->dateTime('service_activation_date')->nullable();
            $table->string('product_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_details');
    }
};