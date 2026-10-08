<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IPOERadcheck extends Model
{
    use HasFactory;

    protected $connection = 'radiusLive2';
    protected $table = 'radcheck';
    public $incrementing = false;
    public $timestamps = false;

	protected $fillable = [
        'username',
        'attribute',
        'op',
        'value',
    ];
}
