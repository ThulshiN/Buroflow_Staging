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
        Schema::create('n_b_n_resellers', function (Blueprint $table) {
            $table->id();
            $table->integer('reseller_id')->length(11);
            $table->string('name')->unique();
            $table->json('aapt_speeds')->nullable();
            $table->json('superloop_speeds')->nullable();
            $table->boolean('reseller_conf')->default(false);
            $table->boolean('default')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('n_b_n_resellers');
    }
};
