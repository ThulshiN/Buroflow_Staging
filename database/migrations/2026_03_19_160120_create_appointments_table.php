<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();

            $table->bigInteger('order_id');

            $table->string('appointment_slot', 100)->nullable();
            $table->dateTime('date_appointment_booked')->nullable();
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();

            $table->string('superloop_appointment_status', 100)->nullable();
            $table->bigInteger('appointment_availability_id')->nullable();

            $table->string('priority_assist', 10)->nullable();
            $table->string('appointment_type', 100)->nullable();

            $table->string('appointment_changed', 10)->nullable();
            $table->dateTime('appointment_changed_date_time')->nullable();

            $table->string('nbn_appointment_id', 100)->nullable();
            $table->string('appointment_id', 10)->nullable();

            $table->timestamps();

            // Optional indexes
            $table->index('appointment_id');
            $table->index('nbn_appointment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};