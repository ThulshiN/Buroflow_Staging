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
            // $table->enum('background_job_status',['Change-Plan-Pending-Add-Pending','Removed-Change-Plan-Pending','Plan-Changed-Add-Pending','Remove-Pending-Change-Plan-Pending','Change-Plan-Pending'])->nullable()->default(null);
            $table->integer('background_job_datapool_id')->nullable()->default(null);
            $table->integer('background_job_order_id')->nullable()->default(null);
            $table->integer('background_vendor_product_code')->nullable()->default(null);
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
            // $table->dropColumn('background_job_status');
            $table->dropColumn('background_job_datapool_id');
            $table->dropColumn('background_job_order_id');
            $table->dropColumn('background_vendor_product_code');
        });
    }
};
