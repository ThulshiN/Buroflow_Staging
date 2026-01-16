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
        Schema::table('mobile_services', function (Blueprint $table) {
            $table->integer('background_wholesale_package_id')->nullable()->default(null);
            $table->integer('background_wholesale_package_option_id')->nullable()->default(null);
            $table->integer('background_retail_package_id')->nullable()->default(null);
            $table->integer('background_retail_package_option_id')->nullable()->default(null);
            $table->integer('background_vendor_product_id')->nullable()->default(null);
        });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mobile_services', function (Blueprint $table) {
            $table->dropColumn('background_wholesale_package_id');
            $table->dropColumn('background_wholesale_package_option_id');
            $table->dropColumn('background_retail_package_id');
            $table->dropColumn('background_retail_package_option_id');
            $table->dropColumn('background_vendor_product_id');
        });
    }
};
