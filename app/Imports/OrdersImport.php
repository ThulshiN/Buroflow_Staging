<?php

namespace App\Imports;

use App\Models\BulkOrder;
use App\Models\Reseller;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Carbon\Carbon;
use App\Models\DataPool;
use Illuminate\Support\Facades\Log;
use App\Models\WholesalePackage;
use App\Models\WholesalePackageOption;
use App\Models\RetailPackage;
use App\Models\RetailPackageOption;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class OrdersImport implements ToModel, WithHeadingRow
{
    public $report = [];

    public function headingRow(): int
    {
        return 2;
    }

    public function model(array $row)
    {
        $row = array_map(function ($value) {
            return is_string($value) ? trim($value) : $value;
        }, $row);

        if (empty(array_filter($row))) {
            return null;
        }
        $errors = [];

        try {

            // VALIDATION

            // Reseller
            $reseller = null;
            if (empty($row['reseller'])) {
                $errors[] = 'Reseller is required';
            } else {
                $reseller = Reseller::where('reseller_short_name', $row['reseller'])->first();
                if (!$reseller) {
                    $errors[] = "Reseller not found";
                }
            }

            // Wholesale Package
            $wholesalePackage = null;
            if (!empty($row['wholesale_package']) && $reseller) {
                $wholesalePackage = WholesalePackage::where('wholesale_package_code', $row['wholesale_package'])
                    ->where('reseller_id', $reseller->id)
                    ->where('status', 'active')
                    ->first();

                if (!$wholesalePackage) {
                    $errors[] = 'Invalid Wholesale Package';
                }
            } else {
                $errors[] = 'Wholesale Package is required';
            }

            // Wholesale Option
            $optionCode = null;
            if (!empty($row['wholesale_package_option']) && $wholesalePackage) {
                $optionCode = WholesalePackageOption::where('wholesale_package_option_code', $row['wholesale_package_option'])
                    ->where('wholesale_package_id', $wholesalePackage->id)
                    ->first();

                if (!$optionCode) {
                    $errors[] = 'Invalid Wholesale Package Option';
                }
            } else {
                $errors[] = 'Wholesale Package Option is required';
            }
        	
            // Retail (only if needed)
            $retailpackageCode = null;
            $retailoptionCode = null;

            if ($reseller && $reseller->retail_billing == 'yes') {

                if (empty($row['retail_package'])) {
                    $errors[] = 'Retail Package is required';
                } else {
                    $retailpackageCode = RetailPackage::where('retail_package_code', $row['retail_package'])
                        ->where('reseller_id', $reseller->id)
                        ->where('status', 'active')
                        ->first();

                    if (!$retailpackageCode) {
                        $errors[] = 'Invalid Retail Package';
                    }
                }

                if (empty($row['retail_package_option'])) {
                    $errors[] = 'Retail Package Option is required';
                } else if ($retailpackageCode) {
                    $retailoptionCode = RetailPackageOption::where('retail_package_option_code', $row['retail_package_option'])
                        ->where('retail_package_id', $retailpackageCode->id)
                        ->first();

                    if (!$retailoptionCode) {
                        $errors[] = 'Invalid Retail Package Option';
                    }
                }
            }


			// DOB
			$endUserDob = null;

			if (!empty($row['end_user_date_of_birth'])) {

				try {
					$dob = $row['end_user_date_of_birth'];

					// Excel serial date
					if (is_numeric($dob)) {
						$endUserDob = Carbon::instance(
							Date::excelToDateTimeObject($dob)
						)->format('Y-m-d H:i:s');
					} else {
						// Normal date string
						$endUserDob = Carbon::parse($dob)->format('Y-m-d H:i:s');
					}

				} catch (\Exception $e) {
					$errors[] = 'Invalid End User DOB format: ' . $row['end_user_date_of_birth'];
				}
			}


			// Losing Carrier DOB
			$losingendUserDob = null;

			if (!empty($row['losing_carrier_date_of_birth'])) {

				try {
					$dob = $row['losing_carrier_date_of_birth'];

					// Excel serial date
					if (is_numeric($dob)) {
						$losingendUserDob = Carbon::instance(
							Date::excelToDateTimeObject($dob)
						)->format('Y-m-d H:i:s');
					} else {
						// Normal date string
						$losingendUserDob = Carbon::parse($dob)->format('Y-m-d H:i:s');
					}

				} catch (\Exception $e) {
					$errors[] = 'Invalid Losing Carrier DOB format: ' . $row['losing_carrier_date_of_birth'];
				}
			}


            // ORDER ID GENERATION
            $latestOrder = BulkOrder::orderBy('order_id', 'desc')->first();
            $nextOrderNumber = $latestOrder ? ((int) substr($latestOrder->order_id, 2)) + 1 : 1;
            $order_id = 'BO' . str_pad($nextOrderNumber, 6, '0', STR_PAD_LEFT);

            $datapool_code = null;
            if (!empty($row['data_pool_service_number'])) {
                $datapool = DataPool::where('service_no', $row['data_pool_service_number'])->first();
                $datapool_code = $datapool ? $datapool->datapool_id : null;
            }
            // CREATE ORDER
            BulkOrder::create([
                'order_id' => $order_id, // Order ID
                'order_type' => $row['payment_type'] ?? null, // Order Type
                'customer_id' => $row['retail_billing_account'] ?? 0, // Customer ID (using retail billing account as a reference)
            	'vendor_product_id' => !empty($optionCode) ? $optionCode->vendor_inventory_id : null, // Vendor Product ID from Wholesale Package Option
                'reseller_id' => !empty($reseller) ? $reseller->id : null, //Reseller
                'wholesale_package_id' => $row['wholesale_package'], //Wholesale Package
                'wholesale_package_option_id' => $row['wholesale_package_option'], // Wholesale Package Option
                'wholesale_billing_account' => $row['wholesale_billing_account'] ?? null, // Wholesale Billing Account
                'retail_package_id' => $row['retail_package'], // Retail Package
                'retail_package_option_id' => $row['retail_package_option'], // Retail Package Option
                'retail_billing_account' => $row['retail_billing_account'] ?? null, // Retail Billing Account
                'order_status' => !empty($errors) ? 'Error':'Pending', // Status
                'mobile_number' => !empty($row['mobile_number_to_port']) ? (str_starts_with($row['mobile_number_to_port'], '0') ? $row['mobile_number_to_port'] : '0' . $row['mobile_number_to_port']) : null, // Mobile Number
                'port_or_new_number' => $row['port_or_new_number'] ?? null, // Port or New Number
                'cost_centre' => $row['cost_centre'] ?? null, // Cost Centre
                'cost_centre_name' => $row['cost_centre_name'] ?? null, // Cost Centre Name
                'retails_discount_mrc_dollar' => isset($row['retail_override_mrc_dollar']) ? $row['retail_override_mrc_dollar'] : 0, // Retail Discount Dollar
                'retails_discount_mrc_precentage' => isset($row['retail_override_mrc_precentage']) ? $row['retail_override_mrc_precentage'] : 0, // Retail Discount Percentage
                'created_by_id' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
                'data_pool_id' => $datapool_code, // Data Pool ID
                'end_user_title' => $row['end_user_title'] ?? null, // End User Title
                'end_user_first_name' => $row['end_user_first_name'] ?? null, // End User First Name
                'end_user_last_name' => $row['end_user_last_name'] ?? null, // End User Last Name
                'end_user_name' => $row['end_user_first_name'] . ' ' . $row['end_user_last_name'] ?? null, // End User Name
                'end_user_type' => $row['end_user_type'] ?? null, // End User Type
                'end_user_email' => $row['end_user_email'] ?? null, // End User Email
                'end_user_date_of_birth' => $endUserDob, // End User DOB
                'end_user_address_line_one' => $row['end_user_address_line_one'] ?? null, // End User Address Line 1
                'end_user_address_line_two' => $row['end_user_address_line_two'] ?? null, // End User Address Line 2
                'end_user_state' => $row['end_user_state'] ?? null, // End User State
                'end_user_city' => $row['end_user_city'] ?? null, // End User City
                'end_user_postal_code' => $row['end_user_post_code'] ?? null, // End User Postal Code
            	'losing_carrier_retail_account' => $row['losing_carrier_retail_account'] ?? null, // Losing Carrier Retail Account 
            	'losing_carrier_date_of_birth' => $losingendUserDob, // Losing Carrier Date of Birth
                'end_user_country' => 'Australia',
                'sim_card_code' => $row['sim_card_code'] ?? null, //Sim Number
                'sim_type' => $row['sim_type'] ?? null, //Sim Type
                'billing_address_line1' => $row['billing_address_line1'] ?? null, // Billing Address Line 1
                'billing_address_line2' => $row['billing_address_line2'] ?? null, // Billing Address Line 2
                'billing_city' => $row['billing_city'] ?? null, // Billing City
                'billing_state' => $row['billing_state'] ?? null, // Billing State
                'billing_post_code' => $row['billing_post_code'] ?? null, // Billing Postal Code
                'billing_country' => 'Australia', // Billing Country
                'unit_no' => $row['unit_no'] ?? null, // Unit Number
                'unit_type' => $row['unit_type'] ?? null, // Unit Type
                'street_no' => $row['street_no'] ?? null, // Street Number
                'street_name' => $row['street_name'] ?? null, // Street Name
                'street_type' => $row['street_type'] ?? null, // Street Type
                'errors' => !empty($errors) ? json_encode($errors) : null, // Store errors as JSON if any
            ]);
        
			// Create Excel
			$row['remarks'] = !empty($errors) ? json_encode($errors) : 'Uploaded Successfully';
            $this->report[] = $row;

        } catch (\Exception $e) {

            Log::error('Import Crash', [
                'row' => $row,
                'error' => $e->getMessage()
            ]);
        }

        return null;
    }
}