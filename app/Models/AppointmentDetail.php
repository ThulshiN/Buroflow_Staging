<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentDetail extends Model
{
    protected $table = 'appointment_details';

    protected $fillable = [
        'appointment_id',
        'order_id',
        'qntrl_card_id',
        'activity',
        'status',
        'user_name',
        'tenant',
        'metadata',
        'attempts',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];
}
