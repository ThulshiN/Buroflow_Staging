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
        Schema::table('retail_packages', function (Blueprint $table) {
            $table->renameColumn('retail_pakage_code', 'retail_package_code');
            $table->renameColumn('retail_pakage_name', 'retail_package_name');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('retail_packages', function (Blueprint $table) {
            $table->renameColumn('retail_package_code', 'retail_pakage_code');
            $table->renameColumn('retail_package_name', 'retail_pakage_name');
        });
    }
};
