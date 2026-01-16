<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tempTable', function (Blueprint $table) {
            $table->id();

            // Phone numbers should be string, not int
            $table->string('mobile_number', 20)->nullable();

            $table->string('ws_package_option_name', 512)->nullable();

            $table->string('retail_package_name', 1000);

            $table->string('retail_package_code', 50)->nullable();

            $table->string('retail_package_option_name', 1000)->nullable();

            $table->string('retail_package_option_code', 50)->nullable();

            $table->string('vendor_product_code', 100)->nullable();

            $table->string('reseller_name', 100)->nullable();

            $table->string('tenant_id', 50)->nullable();

            $table->timestamps();

            // Indexes for performance (used in joins)
            $table->index('mobile_number');
            $table->index('tenant_id');
            $table->index('reseller_name');
            $table->index('vendor_product_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tempTable');
    }
};
