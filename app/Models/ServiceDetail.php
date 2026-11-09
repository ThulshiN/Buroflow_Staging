<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceDetail extends Model
{
    protected $table = 'service_details'; 

    protected $fillable = [
        'order_id',
        'service_id',
        'installation_type',
        'technology_type',
        'service_class',
        'nbn_poi',
        'avc_id',
        'vlan_id',
        'cvlan',
        'svlan',
        'cvc_inclusion',
        'manually_added_service',
        'ticket_reference',
        'plan_speed',
        'reference',
        'service_status',
        'loc_id',
        'username',
        'password',
        'ip_address',
        'order_type',
        'address',
        'service_type',
        'carrier',
        'reseller',
        'reseller_id',
        'end_user',
        'access_id',
        'region',
        'service_restoration_sla',
        'billing_completed',
        'billing_completed_date',
        'service_activation_date',
        'product_id',
    	'manually_updated_at',
        'manually_updated_by_user',
    	'old_values',
        'new_values',
        'wholesale_package_id',
        'wholesale_package_option_id',	
        'retail_package_id',
        'retail_package_option_id'
    ];
}