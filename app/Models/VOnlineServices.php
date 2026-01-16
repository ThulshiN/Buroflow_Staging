<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VOnlineServices extends Model
{
    use HasFactory;

    protected $connection = 'imsLive';
    protected $table = 'V_Online_Services';

    public $incrementing = false;
    public $timestamps = false;
}