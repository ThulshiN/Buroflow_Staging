<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VStatus extends Model
{
    use HasFactory;

    protected $connection = 'imsLive';
    protected $table = 'V_Status';

    public $incrementing = false;
    public $timestamps = false;
}