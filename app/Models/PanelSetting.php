<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PanelSetting extends Model
{
    protected $connection = 'panel_mysql';
    protected $table = 'settings'; // Tablo adın farklıysa burayı güncelle
    public $timestamps = false;
}
