<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('nbn_retail_packages', function (Blueprint $table) {
            $table->id();
            $table->integer('reseller_id')->nullable();
            $table->string('retail_package_code');
            $table->string('retail_package_name');
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('nbn_retail_packages');
    }
};