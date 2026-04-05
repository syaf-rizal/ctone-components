<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $table = 'tr_menus';
    protected $primaryKey = 'MENU_ID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'MENU_ID',
        'MENU_KEY',
        'MENU_PARENT',
        'MENU_SUB_CHILD',
        'MENU_NAME',
        'MENU_CLASS',
        'MENU_CLASS_MOBILE',
        'MENU_URL',
        'MENU_CURRENT',
        'MENU_CURRENT_GROUP',
        'MENU_ORDER',
        'MENU_MOBILE',
        'MENU_STATUS',
        'MENU_CREATED_BY',
        'MENU_CREATED_AT',
        'MENU_UPDATED_BY',
        'MENU_UPDATED_AT',
    ];

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'MENU_PARENT', 'MENU_ID')->orderBy('MENU_ORDER');
    }
}
