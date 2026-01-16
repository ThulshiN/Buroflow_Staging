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
            $table->integer('customer_id')->default(0);
            $table->integer('vendor_product_id')->default(0);
            $table->integer('reseller_id')->default(0);
            $table->integer('wholesale_package_id')->default(0);
            $table->integer('wholesale_package_option_id')->default(0);
            $table->string('wholesale_billing_account', 255)->nullable();
            $table->integer('retail_package_id')->default(0);
            $table->integer('retail_package_option_id')->default(0);
            $table->string('retail_billing_account', 255)->nullable();
            $table->string('order_status', 50)->nullable();
            $table->string('mobile_number', 12)->nullable();
            $table->string('retails_discount_mrc_dollar', 20)->nullable();
            $table->string('retails_discount_mrc_precentage', 20)->nullable();
            $table->string('customer_reference', 100)->nullable();
            $table->string('created_by_id', 36)->nullable();
            $table->string('octane_order_id', 10)->nullable();
            $table->string('end_user_name', 255)->nullable();
            $table->string('end_user_email', 255)->nullable();
            $table->string('end_user_date_of_birth', 255)->nullable();
            $table->string('end_user_address_line_one', 255)->nullable();
            $table->string('end_user_address_line_two', 255)->nullable();
            $table->string('city', 255)->nullable();
            $table->string('country', 255)->nullable();
            $table->string('state', 255)->nullable();
            $table->string('postal_code', 255)->nullable();
            $table->integer('retail_account_id')->default(0);
            $table->string('retail_account_name', 255)->nullable();
            $table->integer('simcard_id')->default(0);
            $table->string('end_user_title', 30)->nullable();
            $table->string('end_user_first_name', 255)->nullable();
            $table->string('end_user_last_name', 255)->nullable();
            $table->string('end_user_type', 255)->nullable();
            $table->string('street_no', 255)->nullable();
            $table->string('street_name', 255)->nullable();
            $table->string('street_type', 255)->nullable();
            $table->string('order_by_user', 255)->nullable();
            $table->string('sim_card_code', 255)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('sim_type', 255)->nullable();
            $table->string('end_user_billing_address', 500)->nullable();
            $table->string('billing_address_line1', 255)->nullable();
            $table->string('billing_address_line2', 255)->nullable();
            $table->string('billing_state', 255)->nullable();
            $table->string('billing_city', 255)->nullable();
            $table->string('billing_post_code', 255)->nullable();
            $table->string('billing_country', 255)->nullable();
            $table->string('IPND_address_line1', 255)->nullable();
            $table->string('IPND_address_line2', 255)->nullable();
            $table->string('IPND_city', 255)->nullable();
            $table->string('IPND_state', 255)->nullable();
            $table->string('IPND_post_code', 255)->nullable();
            $table->string('IPND_country', 255)->nullable();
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
