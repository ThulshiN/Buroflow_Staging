<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BulkOrder extends Model
{
    use HasFactory;
    protected $fillable = [
        'order_id',
        'vendor_product_id',
        'reseller_id',
        'wholesale_package_id',
        'wholesale_package_option_id',
        'customer_id',
        'retail_package_id',
        'retail_package_option_id',
        'order_status',
        'mobile_number',
        'retails_discount_mrc_dollar',
        'retails_discount_mrc_precentage',
        'customer_reference',
        'created_by_id',
        'octane_order_id',
        'end_user_name',
        'end_user_email',
        'end_user_date_of_birth',
        'end_user_address_line_one',
        'end_user_address_line_two',
        'city',
        'country',
        'state',
        'postal_code',
        'retail_account_id',
        'retail_account_name',
        'wholesale_billing_account',
        'simcard_id',
        'end_user_title',
        'end_user_first_name',
        'end_user_last_name',
        'end_user_type',
        'street_no',
        'street_name',
        'street_type',
        'order_by_user',
        'sim_card_code',
        'rejection_reason',
        'sim_type',
        'end_user_billing_address',
    ];
}
