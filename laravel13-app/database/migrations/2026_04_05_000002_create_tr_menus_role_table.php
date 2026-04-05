<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tr_menus_role', function (Blueprint $table) {
            $table->string('MENU_ID', 8);
            $table->string('MENU_GROUP', 6);
            $table->unsignedTinyInteger('MENU_ROLE_ID');
            $table->boolean('ALLOW')->default(true);

            $table->primary(['MENU_ID', 'MENU_GROUP', 'MENU_ROLE_ID']);
            $table->index(['MENU_GROUP', 'MENU_ROLE_ID', 'MENU_ID'], 'idx_menu_role_group_role_menu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tr_menus_role');
    }
};
