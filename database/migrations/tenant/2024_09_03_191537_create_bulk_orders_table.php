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
        Schema::create('bulk_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 8)->nullable();
            $table->string('order_type', 50)->nullable();
            $table->string('port_or_new_number', 12)->nullable();
            $table->integer('customer_id')->nullable();
            $table->integer('vendor_product_id')->nullable();
            $table->integer('reseller_id')->nullable();
            $table->integer('wholesale_package_id')->nullable();
            $table->integer('wholesale_package_option_id')->nullable();
            $table->string('wholesale_billing_account')->nullable();
            $table->integer('retail_package_id')->nullable();
            $table->integer('retail_package_option_id')->nullable();
            $table->string('retail_billing_account')->nullable();
            $table->string('order_status', 50)->nullable();
            $table->string('mobile_number', 12)->nullable();
            $table->string('retails_discount_mrc_dollar', 20)->nullable();
            $table->string('retails_discount_mrc_precentage', 20)->nullable();
            $table->string('customer_reference', 100)->nullable();
            $table->string('created_by_id', 36)->nullable();
            $table->string('octane_order_id', 10)->nullable();
            $table->string('cost_centre', 20)->nullable();
            $table->string('cost_centre_name')->nullable();
            $table->string('end_user_name')->nullable();
            $table->string('end_user_email')->nullable();
            $table->string('end_user_date_of_birth')->nullable();
            $table->string('end_user_address_line_one')->nullable();
            $table->string('end_user_address_line_two')->nullable();
            $table->string('end_user_city')->nullable();
            $table->string('end_user_country')->nullable();
            $table->string('end_user_state')->nullable();
            $table->string('end_user_postal_code')->nullable();
            $table->string('losing_carrier_retail_account', 50)->nullable();
            $table->string('losing_carrier_date_of_birth')->nullable();
            $table->integer('retail_account_id')->nullable();
            $table->string('retail_account_name')->nullable();
            $table->integer('simcard_id')->nullable();
            $table->string('end_user_title', 30)->nullable();
            $table->string('end_user_first_name')->nullable();
            $table->string('end_user_last_name')->nullable();
            $table->string('end_user_type')->nullable();
            $table->string('unit_no', 50)->nullable();
            $table->string('unit_type', 50)->nullable();
            $table->string('street_no')->nullable();
            $table->string('street_name')->nullable();
            $table->string('street_type')->nullable();
            $table->string('order_by_user')->nullable();
            $table->string('sim_card_code')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('sim_type')->nullable();
            $table->string('end_user_billing_address', 500)->nullable();
            $table->string('billing_address_line1')->nullable();
            $table->string('billing_address_line2')->nullable();
            $table->string('billing_state')->nullable();
            $table->string('billing_city')->nullable();
            $table->string('billing_post_code')->nullable();
            $table->string('billing_country')->nullable();
            $table->string('IPND_address_line1')->nullable();
            $table->string('IPND_address_line2')->nullable();
            $table->string('IPND_city')->nullable();
            $table->string('IPND_state')->nullable();
            $table->string('IPND_post_code')->nullable();
            $table->string('IPND_country')->nullable();
            $table->string('errors', 500)->nullable();
            $table->string('data_pool_id', 12)->nullable();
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
        Schema::dropIfExists('bulk_orders');
    }
};
