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
        Schema::table('wholesale_packages', function (Blueprint $table) {
            $table->renameColumn('wholesale_pakage_code', 'wholesale_package_code');
            $table->renameColumn('wholesale_pakage_name', 'wholesale_package_name');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('wholesale_packages', function (Blueprint $table) {
            $table->renameColumn('wholesale_package_code', 'wholesale_pakage_code');
            $table->renameColumn('wholesale_package_name', 'wholesale_pakage_name');
        });
    }
};
