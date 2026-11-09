<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NbnSelcommServiceOrder extends Model
{
    use HasFactory;
    protected $connection = 'mysql';

    protected $table = 'nbn_selcomm_service_orders';

    protected $fillable = [
        'service_id',
        'order_id',
        'action_type',
        'status',
        'service_reference',
        'attempt',
        'response',
        'metadata',
        'contact_code',
        'is_bu',
    ];

}
