<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NBNReseller extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'aapt_speeds',
        'superloop_speeds',
    	'old_aapt_speeds',
        'old_superloop_speeds',
    	'user',
        'reseller_conf',
        'default',
    ];

    protected $casts = [
        'aapt_speeds' => 'array',
        'superloop_speeds' => 'array',
    	'old_aapt_speeds' => 'array',
        'old_superloop_speeds' => 'array',
        'reseller_conf' => 'boolean',
        'default' => 'boolean',
    ];
}
