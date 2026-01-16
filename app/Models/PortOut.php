<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortOut extends Model
{
    protected $table = 'port_out'; 
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'service_number',
        'order_id',
        'status',
    	'user',
        'disconnected_date'
        // Add other attributes here that are mass assignable
    ];
}
