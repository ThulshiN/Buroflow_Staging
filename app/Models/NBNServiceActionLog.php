<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NBNServiceActionLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'username',
    	'password',
    	'ipAddress',
        'service_type',
        'action',
        'status',
    	'delete_radius',
    	'delete_dhcp',
    	'metadata',
        'triggered_user',
        'tenant',
    	'old_values',
        'new_values',
    ];
}
