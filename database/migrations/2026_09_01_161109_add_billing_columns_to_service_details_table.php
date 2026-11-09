<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_details', function (Blueprint $table) {
            $table->bigInteger('wholesale_package_id')->nullable();
            $table->bigInteger('wholesale_package_option_id')->nullable();
            $table->bigInteger('retail_package_id')->nullable();
            $table->bigInteger('retail_package_option_id')->nullable();
            $table->string('retail_account_name')->nullable();
            $table->text('retail_account_address_details')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_details', function (Blueprint $table) {
            $table->dropColumn([
                'wholesale_package_id',
                'wholesale_package_option_id',
                'retail_package_id',
                'retail_package_option_id',
                'retail_account_name',
                'retail_account_address_details',
            ]);
        });
    }
};