<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NbnOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'card_id',
        'reseller',
    	'reseller_id',
        'card_stage',
        'order_status',
        'loc_id',
        'address',
        'created_date',
        'installation_date',
        'transfer_date',
        'service_status',
        'service_id',
        'service_type',
        'avc_id',
        'end_user',
        'carrier',
        'username',
        'password',
    	'schedule_date',
    	'order_type',
    	'contact_name',
        'contact_email',
        'contact_phone',
        'access_id',
        'ipAddress',
        'svlan',
        'cvlan',
    	'manually_updated_at',
        'manually_updated_by_user',
    ];
}
