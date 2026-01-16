<?php

namespace App\Imports;

use App\Models\BulkOrder;
use App\Models\Reseller;
use App\Models\WholesalePackage;
use App\Models\WholesalePackageOption;
use App\Models\RetailPackage;
use App\Models\RetailPackageOption;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Carbon\Carbon;

class OrdersImport implements ToModel, WithHeadingRow
{
    public function headingRow(): int
    {
        return 2; 
    }

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        $reseller = Reseller::where('reseller_name', $row['reseller'])->first();

        $wholesalepackageCode = strtok($row['wholesale_package'], ' -');
        $wholesalepackage = WholesalePackage::where('wholesale_package_code', $wholesalepackageCode)->first();
        
        $packageOption = explode(' - ', $row['wholesale_package_option']);
        $optionCode = $packageOption[1] ?? null; 
        $wholesale_package_option = $wholesalepackage && $optionCode
            ? WholesalePackageOption::where('wholesale_package_id', $wholesalepackage->id)
                ->where('wholesale_package_option_code', $optionCode)
                ->first()
            : null;

        $retailpackageCode = strtok($row['retail_package'], ' -');
        $retailpackage = RetailPackage::where('retail_package_code', $retailpackageCode)->first();
        
        $retailpackageOption = explode(' - ', $row['retail_package_option']);
        $retailoptionCode = $retailpackageOption[1] ?? null;
        $retail_package_option = $retailpackage && $retailoptionCode
            ? RetailPackageOption::where('retail_package_id', $retailpackage->id)
                ->where('retail_package_option_code', $retailoptionCode)
                ->first()
            : null;
        $vendorProduct = $wholesale_package_option->getVendor($wholesale_package_option->vendor_inventory_id);
    
        $latestOrder = BulkOrder::orderBy('id')->first();
        $nextOrderNumber = $latestOrder ? ((int) substr($latestOrder->order_id, 2)) + 1 : 1;
        $order_id = 'BO' . str_pad($nextOrderNumber, 6, '0', STR_PAD_LEFT);
    
        return new BulkOrder([
            'order_id' => $order_id,
            'mobile_number' => $row['mobile_number'] ?? null,
            'reseller_id' => $reseller ? $reseller->id : null,
        	'vendor_product_id'=>$vendorProduct ? $vendorProduct ->id : null,
            'wholesale_package_id' => $wholesalepackage ? $wholesalepackage->id : null,
            'wholesale_package_option_id' => $wholesale_package_option ? $wholesale_package_option->id : null,
        	'wholesale_billing_account' => $row['wholesale_billing_account'] ?? null,    
        	'retail_package_id' => $retailpackage ? $retailpackage->id : null,
            'retail_package_option_id' => $retail_package_option ? $retail_package_option->id : null,
            'retail_billing_account' => $row['retail_billing_account'] ?? null,
        	'order_status' => 'Pending',
        	'created_by_id' => auth()->id(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
            'end_user_name' => $row['end_user_name'] ?? null,
            'end_user_email' => $row['end_user_email'] ?? null,
            'end_user_date_of_birth' => isset($row['end_user_date_of_birth']) ? Carbon::parse($row['end_user_date_of_birth'])->format('Y-m-d H:i:s')  : null,
            'end_user_address_line_one' => $row['address_line1'] ?? null,
            'end_user_address_line_two' => $row['address_line2'] ?? null,
            'city' => $row['city'] ?? null,
            'country' => $row['country'] ?? null,
            'state' => $row['state'] ?? null,
            'postal_code' => $row['postal_code'] ?? null,
            'end_user_title' => $row['title'] ?? null,
            'end_user_first_name' => $row['first_name'] ?? null,
            'end_user_last_name' => $row['last_name'] ?? null,
            'end_user_type' => $row['end_user_type'] ?? null,
            'sim_card_code' => $row['sim_number'] ?? null,
            'sim_type' => $row['sim_type'] ?? null,
        	'billing_address_line1' => $row['billing_address_line1'] ?? null,
			'billing_address_line2' => $row['billing_address_line2'] ?? null,
			'billing_state' =>  $row['billing_state'] ?? null,
			'billing_city' =>  $row['billing_city'] ?? null,
			'billing_post_code' =>  $row['billing_post_code'] ?? null,
			'billing_country' =>  $row['billing_country'] ?? null,
			'IPND_address_line1' => $row['IPND_address_line1'] ?? null,
        	'IPND_address_line2' => $row['IPND_address_line2'] ?? null,
        	'IPND_city'	=> $row['IPND_city'] ?? null,
        	'IPND_state' => $row['IPND_state'] ?? null,
        	'IPND_post_code' => $row['IPND_post_code'] ?? null,
        	'IPND_country' => $row['IPND_country'] ?? null,

        ]);
    }
}
