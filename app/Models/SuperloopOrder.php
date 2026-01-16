<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuperloopOrder extends Model
{
    protected $table = 'superloop_orders';

    protected $fillable = [
        'card_no',
        'card_id',
        'creation_date',
        'duedate',
        'buroflow_reference',
        'reseller_id',
        'reseller',
    	'scheduled_time',
        'stage',
        'order_status',
        'location_id',
        'cpi',
        'ntd',
        'technologyType',
        'retail_account',
        'customer_name',
        'customer_reference',
        'site_name',
        'address',
        'street_number',
        'street_name',
        'suburb',
        'state',
        'post_code',
        'prior_service',
        'radius_user',
        'radius_password',
        'ip_address',
        'appt_service',
        'standard_access',
        'service_type',
        'service_provider',
        'notes',
    ];

    public $timestamps = true;
}
