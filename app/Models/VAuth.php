<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VAuth extends Model
{
    use HasFactory;

    protected $connection = 'imsLive';
    protected $table = 'V_Auth';

    public $incrementing = false;
    public $timestamps = false;
}