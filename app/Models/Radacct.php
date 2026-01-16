<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Radacct extends Model
{
    use HasFactory;

    protected $connection = 'radiusLive1';
    protected $table = 'radacct';
    public $incrementing = false;
    public $timestamps = false;
}
