<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tr_menus', function (Blueprint $table) {
            $table->string('MENU_ID', 8)->primary();
            $table->string('MENU_KEY', 100)->unique();
            $table->string('MENU_PARENT', 8)->nullable()->index();
            $table->boolean('MENU_SUB_CHILD')->default(true);
            $table->string('MENU_NAME', 75)->nullable();
            $table->string('MENU_CLASS', 50)->nullable();
            $table->string('MENU_CLASS_MOBILE', 50)->nullable();
            $table->string('MENU_URL', 125)->nullable();
            $table->string('MENU_CURRENT', 75)->nullable();
            $table->string('MENU_CURRENT_GROUP', 500)->nullable();
            $table->integer('MENU_ORDER')->nullable();
            $table->integer('MENU_MOBILE')->default(0);
            $table->integer('MENU_STATUS')->nullable()->index();
            $table->string('MENU_CREATED_BY', 75)->nullable();
            $table->dateTime('MENU_CREATED_AT')->nullable();
            $table->string('MENU_UPDATED_BY', 75)->nullable();
            $table->dateTime('MENU_UPDATED_AT')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tr_menus');
    }
};
