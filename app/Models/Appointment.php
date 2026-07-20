<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $table = 'appointments';

    protected $fillable = [
        'order_id',
        'appointment_slot',
        'date_appointment_booked',
        'start_time',
        'end_time',
        'superloop_appointment_status',
        'appointment_availability_id',
        'priority_assist',
        'appointment_type',
        'appointment_changed',
        'appointment_changed_date_time',
        'nbn_appointment_id',
        'appointment_id',
    ];

    /**
     * Relationship with Order (if you have orders table)
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}