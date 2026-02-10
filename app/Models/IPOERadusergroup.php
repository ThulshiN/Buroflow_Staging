<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IPOERadusergroup extends Model
{
    use HasFactory;

    protected $connection = 'radiusLive2';
    protected $table = 'radusergroup';
    public $incrementing = false;
    public $timestamps = false;

	protected $fillable = [
        'username',
        'groupname',
        'priority',
    ];
}
