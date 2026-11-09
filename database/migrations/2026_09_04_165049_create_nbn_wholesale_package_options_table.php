<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('nbn_wholesale_package_options', function (Blueprint $table) {
            $table->id();
            $table->integer('reseller_id')->nullable();
            $table->integer('wholesale_package_id');
            $table->string('wholesale_package_option_code');
            $table->string('wholesale_package_option_name');
            $table->integer('contract_term')->nullable();
            $table->string('status', 20)->default('Active');
            $table->string('sq_speed')->nullable();
            $table->decimal('price', 10, 2)->default(0.00);
            $table->decimal('installation_fee', 10, 2)->default(0.00);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('nbn_wholesale_package_options');
    }
};