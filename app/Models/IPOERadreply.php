<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IPOERadreply extends Model
{
    use HasFactory;

    protected $connection = 'radiusLive2';
    protected $table = 'radreply';
    public $incrementing = false;
    public $timestamps = false;

	protected $fillable = [
        'username',
        'attribute',
        'op',
        'value',
    ];
}
