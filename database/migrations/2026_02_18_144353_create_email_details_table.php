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
        Schema::create('email_details', function (Blueprint $table) {
            $table->id(); // bigint unsigned auto_increment primary key
            $table->bigInteger('reference'); // bigint NOT NULL
            $table->string('email_sub', 100)->nullable(); // varchar(100) NULL
            $table->string('email_address', 100)->nullable(); // varchar(100) NULL
            $table->dateTime('send_at')->nullable(); // datetime NULL
            $table->timestamps(); // created_at & updated_at
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('email_details');
    }
};