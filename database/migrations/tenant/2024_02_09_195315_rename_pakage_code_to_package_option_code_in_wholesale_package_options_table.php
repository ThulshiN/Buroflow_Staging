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
        Schema::table('wholesale_package_options', function (Blueprint $table) {
            $table->renameColumn('wholesale_pakage_id', 'wholesale_package_id');
            $table->renameColumn('wholesale_pakage_code', 'wholesale_package_option_code');
            $table->renameColumn('wholesale_pakage_option_name', 'wholesale_package_option_name');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('wholesale_package_options', function (Blueprint $table) {
            $table->renameColumn('wholesale_package_id', 'wholesale_pakage_id');
            $table->renameColumn('wholesale_package_option_code', 'wholesale_pakage_code');
            $table->renameColumn('wholesale_package_option_name', 'wholesale_pakage_option_name');
        });
    }
};
