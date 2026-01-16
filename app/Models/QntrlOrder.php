<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QntrlOrder extends Model
{
    use HasFactory;

    protected $connection = 'mysql';
    protected $dateFormat = 'Y-m-d H:i:s';

    protected $fillable = [
        'card_no',
        'card_id',
        'creation_date',
        'duedate',
        'buroflow_reference',
        'reseller_id',
        'reseller',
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
        'unit',
        'street_number',
        'street_name',
        'suburb',
        'state',
        'post_code',
        'prior_service',
        'radius_user',
        'radius_password',
        'ip_address',
        'aapt_service',
        'standard_access',
        'raw'
    ];
}
