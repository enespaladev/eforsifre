<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PanelPlcProfile extends Model
{
    protected $connection = 'panel_mysql';
    protected $table = 'plc_profiles';

    protected $fillable = ['last_used_at'];

    protected $casts = [
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
    ];
}
