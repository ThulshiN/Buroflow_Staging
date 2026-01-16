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
        Schema::table('data_pools', function (Blueprint $table) {
            $table->enum('background_job_status',['DataAddon-Pending-AutoOptout-Pending','DataAddon-Added-AutoOptout-Pending','AutoOptout-Pending'])->nullable()->default(null);
            $table->integer('background_job_order_id')->nullable()->default(null);
            $table->integer('background_job_bolt_on_code')->nullable()->default(null);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('data_pools', function (Blueprint $table) {
            $table->dropColumn('background_job_status');
            $table->dropColumn('background_job_order_id');
            $table->dropColumn('background_job_bolt_on_code');
        });
    }
};
