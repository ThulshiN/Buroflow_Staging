<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NBNOrderActionLogs extends Model
{
    use HasFactory;

    protected $fillable = [
        'buroflow_reference',
        'order_id',
        'service_type',
        'action',
        'triggered_user',
        'tenant',
    ];
}
