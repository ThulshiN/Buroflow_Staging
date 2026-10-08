<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadiusIP extends Model
{
    use HasFactory;

    protected $table = 'radius_i_p_s';
        protected $fillable = [
        'ip_address',
        'gateway_ip1',
        'gateway_ip2',
        'buroflow_reference',
        'user_id',
        'pppoe',
        'ipoe',
        'status',
        'created_at',
        'updated_at',
    ];
}
