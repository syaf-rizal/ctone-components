<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuRole extends Model
{
    protected $table = 'tr_menus_role';
    public $timestamps = false;

    protected $fillable = [
        'MENU_ID',
        'MENU_GROUP',
        'MENU_ROLE_ID',
        'ALLOW',
    ];
}
