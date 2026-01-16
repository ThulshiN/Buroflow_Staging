<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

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
            // Add new enum value to the column
            DB::statement("ALTER TABLE mobile_services MODIFY COLUMN background_job_status ENUM('Change-Plan-Pending-Add-Pending', 'Removed-Change-Plan-Pending', 'Plan-Changed-Add-Pending', 'Remove-Pending-Change-Plan-Pending', 'Change-Plan-Pending', 'Transfer-Pending', 'Remove-Pending', 'Add-Pending') NULL DEFAULT NULL;");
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
            DB::statement("ALTER TABLE mobile_services MODIFY COLUMN background_job_status ENUM('Change-Plan-Pending-Add-Pending', 'Removed-Change-Plan-Pending', 'Plan-Changed-Add-Pending', 'Remove-Pending-Change-Plan-Pending', 'Change-Plan-Pending', 'Transfer-Pending', 'Remove-Pending') NULL DEFAULT NULL;");
        });
    }
};
