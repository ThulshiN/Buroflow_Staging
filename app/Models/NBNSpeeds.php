<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NBNSpeeds extends Model
{
    use HasFactory;

    protected $table = 'n_b_n_speeds';

    protected $fillable = [
        'speed',
    ];
}
