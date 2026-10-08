<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('service_health_check', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_id');
            $table->string('request_id')->nullable();
            $table->string('actioned_user')->nullable();
            $table->string('tenant_id', 50)->nullable();
            $table->json('result_json')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();

            // Optional indexes
            $table->index('service_id');
            $table->index('request_id');
            $table->index('tenant_id');

            // Optional foreign key if services table exists
            // $table->foreign('service_id')
            //     ->references('id')
            //     ->on('services')
            //     ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_health_check');
    }
};