<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuUser extends Model
{
    protected $table = 'tr_menus_user';
    public $timestamps = false;

    protected $fillable = [
        'USER_ID',
        'MENU_ID',
        'EFFECT',
        'START_AT',
        'END_AT',
        'CREATED_BY',
        'CREATED_AT',
        'UPDATED_BY',
        'UPDATED_AT',
    ];
}
