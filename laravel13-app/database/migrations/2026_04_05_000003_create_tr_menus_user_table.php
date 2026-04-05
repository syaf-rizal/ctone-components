<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tr_menus_user', function (Blueprint $table) {
            $table->unsignedBigInteger('USER_ID');
            $table->string('MENU_ID', 8);
            $table->enum('EFFECT', ['allow', 'deny']);
            $table->dateTime('START_AT')->nullable();
            $table->dateTime('END_AT')->nullable();
            $table->string('CREATED_BY', 75)->nullable();
            $table->dateTime('CREATED_AT')->nullable();
            $table->string('UPDATED_BY', 75)->nullable();
            $table->dateTime('UPDATED_AT')->nullable();

            $table->primary(['USER_ID', 'MENU_ID']);
            $table->index(['USER_ID', 'MENU_ID', 'EFFECT', 'START_AT', 'END_AT'], 'idx_menu_user_eval');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tr_menus_user');
    }
};
