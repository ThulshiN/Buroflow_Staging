<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnostics_tests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_id')->nullable();
            $table->string('carrier', 50)->nullable();
            $table->string('test_type', 100);
            $table->dateTime('started_date')->nullable();
            $table->dateTime('ended_date')->nullable();
            $table->string('status', 50)->nullable();
            $table->json('result_json')->nullable();
            $table->string('actioned_user', 100)->nullable();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->timestamps();
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostics_test');
    }
};