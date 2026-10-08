<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BulkOrder extends Model
{
    use HasFactory;
    protected $fillable = [
    	'buroflow_order_id',
        'order_id',
    	'order_type',
        'vendor_product_id',
        'reseller_id',
        'wholesale_package_id',
        'wholesale_package_option_id',
        'port_or_new_number',
        'customer_id',
        'retail_package_id',
        'retail_package_option_id',
        'order_status',
        'mobile_number',
        'retails_discount_mrc_dollar',
        'retails_discount_mrc_precentage',
    	'data_pool_id',
        'cost_centre',
        'cost_centre_name',
        'customer_reference',
        'created_by_id',
        'octane_order_id',
        'end_user_name',
        'end_user_email',
        'end_user_date_of_birth',
        'end_user_address_line_one',
        'end_user_address_line_two',
        'end_user_city',
        'end_user_country',
        'end_user_state',
        'end_user_postal_code',
        'retail_account_id',
        'retail_account_name',
        'wholesale_billing_account',
        'simcard_id',
        'end_user_title',
        'end_user_first_name',
        'end_user_last_name',
        'end_user_type',
        'losing_carrier_retail_account',
        'losing_carrier_date_of_birth',
        'street_no',
        'street_name',
        'street_type',
        'order_by_user',
        'sim_card_code',
        'rejection_reason',
        'sim_type',
        'end_user_billing_address',
    	'errors',
    ];
}
