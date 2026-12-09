<?php

namespace App\Http\Livewire\Port;

use App\Exports\CreateOrdersErrorsExport;
use App\Exports\OrdersReportExport;
use App\Imports\BulkActivationImport;
use App\Models\ReportFile;
use Livewire\Component;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms;
use Filament\Forms\Components;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use App\Imports\OrdersImport;
use App\Imports\PortOrdersImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\File;
use Filament\Notifications\Notification;
use App\Models\BulkOrder;
use App\Models\DataPool;
use App\Models\Reseller;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\WholesalePackage;
use App\Models\WholesalePackageOption;
use App\Models\RetailPackage;
use App\Models\RetailPackageOption;
use App\Models\Order;
use App\Models\PortingDetails;
use Carbon\Carbon;
use SimpleXMLElement;
use App\Models\OctaneTraceLog;
use App\Models\SimCard;
use App\Models\VendorProduct;
use Illuminate\Support\Str;

class Bulkporting extends Component implements HasForms
{

    use InteractsWithForms;
    public $bulk_actions = 'bulk_orders';
    public $action = 'Download';
    public $file;
	public $processing = false;

    public function getFormSchema():array{
        return [
            Wizard::make([
                Wizard\Step::make('Bulk Actions')
                    ->icon('gmdi-dataset-o')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('bulk_actions')
                            ->label('Action Type')
                    		->default('bulk_orders')
                            ->options(['bulk_orders' => 'Bulk Order Creation','bulk_activation' => 'Bulk Activation'])
                            ->required()
                            ->autofocus()
                            ->reactive()
                            ->columnSpan(1),
                        Forms\Components\Radio::make('action')
                            ->label('Select Option')
                            ->options(['Download' => 'Download Template','Upload Data'=> 'Upload Data'])
                            ->reactive()
                            ->required(),
                        Forms\Components\FileUpload::make('file')
                            ->label('Upload CSV/Excel File')
                            ->acceptedFileTypes([
                                'application/vnd.ms-excel',
                                'application/ms-excel',
                                'application/msexcel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'text/csv',
                                'text/plain',
                                'application/csv',
                                'excel/*'
                            ])
                            ->reactive()
                            ->required()
                            ->columnSpan(1)
                            ->visible(fn($get) => $get('action') !== 'Download'),
                    ])
            ])
        ];
    }

    public function downloadTemplate()
    {
        $data = $this->form->getState();

        if ($data['bulk_actions'] == 'bulk_orders') {
            $filePath = 'public/Bulk_Orders_Template.xlsx';

            if (!Storage::exists($filePath)) {
                $this->dispatchBrowserEvent('alert', ['type' => 'error', 'message' => 'File not found.']);
                return;
            }

            return Storage::download($filePath, 'Bulk_Orders_Template.xlsx');
        } elseif ($data['bulk_actions'] == 'bulk_activation') {
            $filePath = 'public/Bulk_Activation_Template.xlsx';

            if (!Storage::exists($filePath)) {
                $this->dispatchBrowserEvent('alert', ['type' => 'error', 'message' => 'File not found.']);
                return;
            }

            return Storage::download($filePath, 'Bulk_Activation_Template.xlsx');
        }
    }

    public function submit()
	{

        if ($this->processing) {
        	return;
    	}

    	$this->processing = true;

    	$data = $this->form->getState();

    	if ($data['file']) {
        	$filePath = storage_path('app/public/' . $data['file']);

        	if (!file_exists($filePath)) {

            	return redirect()->route('bulkporting');
        	}

        	try {
            	if ($data['bulk_actions'] == 'bulk_orders') {
                	$ordersImport = new OrdersImport();
                	Excel::import($ordersImport, $filePath);
                	
                	$reportData = $ordersImport->report;
					$timestamp = date('Ymd_His');
    				$reportFileName = 'Bulk_Upload_Status_Report_' . $timestamp . '.xlsx';
    				$reportFilePath = $reportFileName;

    				Excel::store(
        				new OrdersReportExport($reportData),
        				$reportFilePath,
        				'public'
    				);

    				ReportFile::create([
        				'file_unique_id' => $reportFileName,
        				'file_name' => $reportFileName,
        				'file_path' => storage_path('app/public/' . $reportFilePath),
        				'added_date' => now(),
    				]);

            		$this->createOrders();
                
                	Notification::make()
        				->title('Bulk Orders Submitted')
        				->body('Bulk orders have been successfully submitted.')
        				->success()
        				->send();
                
            	} elseif ($data['bulk_actions'] == 'bulk_activation') {                
                	$bulkActivationImport  = new BulkActivationImport();
                	Excel::import($bulkActivationImport , $filePath);
            		// $this->bulkactivation();
                
					Notification::make()
    					->title('Bulk Activation Submitted')
    					->body('Bulk activation has been submitted successfully. Activation processing may take approximately 15–20 minutes.')
    					->success()
    					->send();         		
            	}

            	unlink($filePath);

        	} catch (\Exception $e) {
            	Notification::make()
                	->title('Error')
                	->body('Error during import: ' . $e->getMessage())
                	->danger()
            	    ->send();
        	} finally {
        		$this->processing = false;
    		}

        	return redirect()->route('bulkporting');
    	}
	}

	public function createOrders()
    {

        $tenant = tenant()->id;
        tenancy()->initialize($tenant);
        $records = BulkOrder::where('order_status','Pending')->get();
        $successCount = 0;
        $unsuccessCount = 0;
        $failedRecords = [];
    	$createdOrders = [];
        foreach($records as $record){
            try{
                    
                tenancy()->initialize($tenant);
                $reseller = Reseller::where('id',$record->reseller_id)->get()->first();

                $cardResponseData = $this->orderCreateCard($record->toArray());

                if($cardResponseData['order_id'] !== 0){

                    if($record->port_or_new_number == "New"){
                        $mobile_number = "N/A";
                    }else{
                        $mobile_number = $record->mobile_number;
                    }
                    $octaneResponse['reserve_mobile_number'] =  $mobile_number;

                    if($octaneResponse['reserve_mobile_number'] !== 0){

                        $checkRes = $this->generateLuhnCheckDigit($cardResponseData['order_id']);
                        $orderid_with_checkres = $cardResponseData['order_id'].$checkRes;
						
                    	$record->buroflow_order_id = $orderid_with_checkres;
                    	$record->save();
                    	
                        $address_line_1 = isset($record->end_user_address_line_one) ? trim($record->end_user_address_line_one) : "";
                        $address_line_2 = isset($record->end_user_address_line_two) ? trim($record->end_user_address_line_two) :"";

                        $street_type  = $this->getStreetTypeKey($record->street_type );
                        $unit_type = $this->getUnitTypeKey($record->unit_type);

                        $retail_account_billing_address= $record->billing_address_line_one." ". $record->billing_address_line_two." ". $record->billing_address_city." ". $record->billing_address_state." ". $record->billing_address_postal_code;

                        // need to get correct wholesale and reatails data from tenant DB
                        tenancy()->initialize("admin2");
                        //first collect admin data
                        $admin_wholesale_package = WholesalePackage::where('wholesale_package_code', $record->wholesale_package_id)
                                            ->where('reseller_id', $reseller->id)
                                            ->first();
                        $admin_wholesale_package_option = WholesalePackageOption::where('wholesale_package_option_code', $record->wholesale_package_option_id)
                                            ->where('wholesale_package_id', $admin_wholesale_package->id)
                                            ->first();                    
                        if(isset($record->retail_package_id)){
                            $admin_retail_package = RetailPackage::where('retail_package_code', $record->retail_package_id)
                                            ->where('reseller_id', $reseller->id)
                                            ->first();

                        }
                        if(isset($record->retail_package_option_id)){
                            $admin_retail_package_option = RetailPackageOption::where('retail_package_option_code', $record->retail_package_option_id)
                                                        ->where('retail_package_id', $admin_retail_package->id)
                                                        ->first();
                        }
                        if(isset($record->data_pool_id)){
                            $admin_data_pool_id = DataPool::where('datapool_id', $record->data_pool_id)->where('reseller_id', $reseller->id)->first();
                        	// dd($admin_data_pool_id);
                        }

                        if($reseller->tenant_id != "admin2"){
                        	if($reseller->tenant_id == null){
                                throw new \Exception("Reseller Tenant ID is not set for reseller: ".$reseller->name);
                            }
                            tenancy()->initialize($reseller->tenant_id);
                            // collect tenant data
                            $tenant_wholesale_package = WholesalePackage::where('wholesale_package_code',$record->wholesale_package_id)->where('status','active')->first();
                        	
                        	if($tenant_wholesale_package){
                            	$tenant_wholesale_package_option = WholesalePackageOption::where('wholesale_package_option_code', $record->wholesale_package_option_id)
                                	                ->where('wholesale_package_id', $tenant_wholesale_package->id)
                                    	            ->first();   
                            
                            	$selected_wholesale_id = $tenant_wholesale_package->id;
                            	if($tenant_wholesale_package_option){
                            		$selected_wholesale_optioin_id = $tenant_wholesale_package_option->id;
                                }
                            }                      	
                        

                            if(!empty($record->retail_package_id)){
                                $tenant_retail_package = RetailPackage::where('retail_package_code',$record->retail_package_id)->where('status','active')->first();
                                $selected_retail_id = $tenant_retail_package->id;
                            }
                            if(!empty($record->retail_package_option_id)){
                                $tenant_retail_package_option = RetailPackageOption::where('retail_package_id',$tenant_retail_package->id)
                                				->where('retail_package_option_code',$record->retail_package_option_id)
                                				->first();
                                $selected_retail_optioin_id = $tenant_retail_package_option->id;
                            }
                            if(!empty($record->data_pool_id)){
                                $tenant_datapool = DataPool::where('datapool_id', $record->data_pool_id)->first();
                                $selected_datapool_id = $tenant_datapool->id;
                            }


                            tenancy()->initialize($reseller->tenant_id);
                            $order = new Order();
                            $order->company_id = 1; 
                            $order->order_id = $orderid_with_checkres;
                            $order->octane_order_id = 0;
                            $order->order_status = "new-order";
                            $order->mobile_number = $mobile_number;
                            $order->retail_account_name = "";
                            $order->cost_centre = $record->cost_centre;
                            $order->cost_centre_name = $record->cost_centre_name;
                            $order->credit_control_plan_name = $record->credit_control_plan_name;
                            $order->credit_control_plan_id = $record->credit_control_plan_id;
                            $order->customer_id = $record->customer_id;
                            $order->wholesale_package_id = isset($selected_wholesale_id) ? $selected_wholesale_id : 0;
                            $order->wholesale_package_option_id = isset($selected_wholesale_optioin_id) ? $selected_wholesale_optioin_id : 0;
                            $order->retail_package_id = isset($selected_retail_id) ? $selected_retail_id : 0;
                            $order->retail_package_option_id = isset($selected_retail_optioin_id) ? $selected_retail_optioin_id : 0;
                            $order->retails_discount_mrc_dollar = isset($record->retails_discount_mrc_dollar) ? $record->retails_discount_mrc_dollar : 0;
                            $order->retails_discount_mrc_precentage = isset($record->retails_discount_mrc_precentage) ? $record->retails_discount_mrc_precentage : 0;
                            $order->reseller_id = 1;
                            $order->data_pool_id = isset($selected_datapool_id) ? $selected_datapool_id : null;
                            $order->end_user_name = isset($record->end_user_name) ? $record->end_user_name : $record->end_user_first_name." ".$record->end_user_last_name;
                            $order->end_user_first_name = $record->end_user_first_name;
                            $order->end_user_last_name = $record->end_user_last_name;
                            $order->end_user_type = $record->end_user_type;
                            $order->end_user_email = $record->end_user_email;
                            $order->end_user_date_of_birth = isset($record->end_user_date_of_birth) ? $record->end_user_date_of_birth : "";
                            $order->end_user_address_line_one = $address_line_1;
                            $order->end_user_address_line_two = $address_line_2;
                            $order->city = $record->end_user_city;
                            $order->state = $record->end_user_state;
                            $order->country = $record->end_user_country;
                            $order->unit_type = isset($record->unit_type) ? $record->unit_type : "";
                            $order->unit_no = isset($record->unit_no) ? $record->unit_no : "";
                            $order->street_no = isset($record->street_no) ? $record->street_no : "";
                            $order->street_name = isset($record->street_name) ? $record->street_name : "";
                            $order->street_type = isset($record->street_type) ? $record->street_type : "";
                            $order->postal_code = $record->end_user_postal_code;
                            $order->created_by_id = $record -> created_by_id;
                            $order->order_by_user = auth()->user()->name;
                            $order->customer_reference = $record->reseller_referance_number;
                            $order->sim_type=$record->sim_type;
                            $order->vendor_product_id = $tenant_wholesale_package_option->vendor_inventory_id;
                            $order->end_user_billing_address = isset($retail_account_billing_address) ? $retail_account_billing_address : "";
                            $order->save();

                            if(isset($record->port_or_new_number)){
                                //need to implement enums
                                if($record->port_or_new_number === "Port"){
                                    $order_id = Order::latest()->first()->id;
                                    $porting_details = new PortingDetails();
                                    $porting_details->mobile_number = $mobile_number;
                                    $porting_details->order_id = $order_id;
                                    $porting_details->port_payment_type = isset($record->order_type) ? $record->order_type : '';
                                    $porting_details->loosing_carrier = isset($record->loosing_carrier) ? $record->loosing_carrier : '';
                                    $porting_details->loosing_carrier_address = "";
                                    $porting_details->loosing_carrier_account = isset($record->losing_carrier_retail_account) ? $record->losing_carrier_retail_account : null;
                                    $porting_details->date_of_birth = isset($record->losing_carrier_date_of_birth) ? $record->losing_carrier_date_of_birth : '1970-01-01';
                                    $porting_details->save();
                                    // $
                                }
                            }

                            tenancy()->initialize("admin2");
                            $order = new Order();
                            $order->company_id = 1; //set correct company ID
                            $order->order_id = $orderid_with_checkres;
                            $order->octane_order_id = 0;
                            $order->order_status = "new-order";
                            $order->mobile_number = $mobile_number;
                            $order->retail_account_name = "";
                            $order->cost_centre = $record->cost_centre;
                            $order->cost_centre_name = $record->cost_centre_name;
                            $order->credit_control_plan_name = $record->credit_control_plan_name;
                            $order->credit_control_plan_id = $record->credit_control_plan_id;
                            $order->customer_id = $record->customer_id;
                            $order->wholesale_package_id = isset($admin_wholesale_package->id) ? $admin_wholesale_package->id : 0;
                            $order->wholesale_package_option_id = isset($admin_wholesale_package_option->id) ? $admin_wholesale_package_option->id : 0;
                            $order->retail_package_id = isset($admin_retail_package->id) ? $admin_retail_package->id : 0;
                            $order->retail_package_option_id = isset($admin_retail_package_option->id) ? $admin_retail_package_option->id : 0;
                            $order->retails_discount_mrc_dollar = isset($record->retails_discount_mrc_dollar) ? $record->retails_discount_mrc_dollar : 0;
                            $order->retails_discount_mrc_precentage = isset($record->retails_discount_mrc_precentage) ? $record->retails_discount_mrc_precentage : 0;
                            $order->reseller_id = $reseller->id;
                            $order->data_pool_id = isset($admin_data_pool_id->id) ? $admin_data_pool_id->id : null;
                            $order->end_user_name = isset($record->end_user_name) ? $record->end_user_name : $record->end_user_first_name." ".$record->end_user_last_name;
                            $order->end_user_first_name = $record->end_user_first_name;
                            $order->end_user_last_name = $record->end_user_last_name;
                            $order->end_user_type = $record->end_user_type;
                            $order->end_user_email = $record->end_user_email;
                            $order->end_user_date_of_birth = isset($record->end_user_date_of_birth) ? $record->end_user_date_of_birth : "";
                            $order->end_user_address_line_one = $address_line_1;
                            $order->end_user_address_line_two = $address_line_2;
                            $order->city = $record->end_user_city;
                            $order->state = $record->end_user_state;
                            $order->country = $record->end_user_country;
                            $order->unit_type = isset($record->unit_type) ? $record->unit_type : "";
                            $order->unit_no = isset($record->unit_no) ? $record->unit_no : "";
                            $order->street_no = isset($record->street_no) ? $record->street_no : "";
                            $order->street_name = isset($record->street_name) ? $record->street_name : "";
                            $order->street_type = isset($record->street_type) ? $record->street_type : "";
                            $order->postal_code = $record->end_user_postal_code;
                            $order->created_by_id = $record->created_by_id;
                            $order->order_by_user = auth()->user()->name;
                            $order->customer_reference = $record->reseller_referance_number;
                            $order->sim_type=$record->sim_type;
                            $order->vendor_product_id = $admin_wholesale_package_option->vendor_inventory_id;
                            $order->end_user_billing_address = isset($retail_account_billing_address) ? $retail_account_billing_address : "";
                            $order->save();

                            if(isset($record->port_or_new_number)){
                                //need to implement enums
                                if($record->port_or_new_number === "Port"){
                                    $order_id = Order::latest()->first()->id;
                                    $porting_details = new PortingDetails();
                                    $porting_details->mobile_number = $mobile_number;
                                    $porting_details->order_id = $order_id;
                                    $porting_details->port_payment_type = isset($record->order_type) ? $record->order_type : '';
                                    $porting_details->loosing_carrier = isset($record->loosing_carrier) ? $record->loosing_carrier : '';
                                    $porting_details->loosing_carrier_address = "";
                                    $porting_details->loosing_carrier_account = isset($record->losing_carrier_retail_account) ? $record->losing_carrier_retail_account : null;
                                    $porting_details->date_of_birth = isset($record->losing_carrier_date_of_birth) ? $record->losing_carrier_date_of_birth : '1970-01-01';
                                    $porting_details->save();
                                    // $
                                }
                            }
                        }

                        // When tenant reseller place the order need to compare the admin wholesale and retails packages and options

                        elseif($reseller->tenant_id == "admin2"){

                            tenancy()->initialize("admin2");
                            $order = new Order();
                            $order->company_id = 1; //set correct company ID
                            $order->order_id = $orderid_with_checkres;
                            $order->octane_order_id = 0;
                            $order->order_status = "new-order";
                            $order->mobile_number = $mobile_number;
                            $order->retail_account_name = "";
                            $order->cost_centre = $record->cost_centre;
                            $order->cost_centre_name = $record->cost_centre_name;
                            $order->credit_control_plan_name = $record->credit_control_plan_name;
                            $order->credit_control_plan_id = $record->credit_control_plan_id;
                            $order->customer_id = $record->customer_id;
                            $order->wholesale_package_id = isset($admin_wholesale_package->id) ? $admin_wholesale_package->id : 0;
                            $order->wholesale_package_option_id = isset($admin_wholesale_package_option->id) ? $admin_wholesale_package_option->id : 0;
                            $order->retail_package_id = isset($admin_retail_package->id) ? $admin_retail_package->id : 0;
                            $order->retail_package_option_id = isset($admin_retail_package_option->id) ? $admin_retail_package_option->id : 0;
                            $order->retails_discount_mrc_dollar = isset($record->retails_discount_mrc_dollar) ? $record->retails_discount_mrc_dollar : 0;
                            $order->retails_discount_mrc_precentage = isset($record->retails_discount_mrc_precentage) ? $record->retails_discount_mrc_precentage : 0;
                            $order->reseller_id = $reseller->id;
                            $order->data_pool_id = isset($admin_data_pool_id->id) ? $admin_data_pool_id->id : null;
                            $order->end_user_name = isset($record->end_user_name) ? $record->end_user_name : $record->end_user_first_name." ".$record->end_user_last_name;
                            $order->end_user_first_name = $record->end_user_first_name;
                            $order->end_user_last_name = $record->end_user_last_name;
                            $order->end_user_type = $record->end_user_type;
                            $order->end_user_email = $record->end_user_email;
                            $order->end_user_date_of_birth = isset($record->end_user_date_of_birth) ? $record->end_user_date_of_birth : "";
                            $order->end_user_address_line_one = $address_line_1;
                            $order->end_user_address_line_two = $address_line_2;
                            $order->city = $record->end_user_city;
                            $order->state = $record->end_user_state;
                            $order->country = $record->end_user_country;
                            $order->unit_type = isset($record->unit_type) ? $record->unit_type : "";
                            $order->unit_no = isset($record->unit_no) ? $record->unit_no : "";
                            $order->street_no = isset($record->street_no) ? $record->street_no : "";
                            $order->street_name = isset($record->street_name) ? $record->street_name : "";
                            $order->street_type = isset($record->street_type) ? $record->street_type : "";
                            $order->postal_code = $record->end_user_postal_code;
                            $order->created_by_id = $record->created_by_id;
                            $order->order_by_user = auth()->user()->name;
                            $order->customer_reference = $record->reseller_referance_number;
                            $order->sim_type=$record->sim_type;
                            $order->vendor_product_id = $admin_wholesale_package_option->vendor_inventory_id;
                            $order->end_user_billing_address = isset($retail_account_billing_address) ? $retail_account_billing_address : "";
                            $order->save();

                            if(isset($record->port_or_new_number)){
                                //need to implement enums
                                if($record->port_or_new_number === "Port"){
                                    $order_id = Order::latest()->first()->id;
                                    $porting_details = new PortingDetails();
                                    $porting_details->mobile_number = $mobile_number;
                                    $porting_details->order_id = $order_id;
                                    $porting_details->port_payment_type = isset($record->order_type) ? $record->order_type : '';
                                    $porting_details->loosing_carrier = isset($record->loosing_carrier) ? $record->loosing_carrier : '';
                                    $porting_details->loosing_carrier_address = "";
                                    $porting_details->loosing_carrier_account = isset($record->losing_carrier_retail_account) ? $record->losing_carrier_retail_account : null;
                                    $porting_details->date_of_birth = isset($record->losing_carrier_date_of_birth) ? $record->losing_carrier_date_of_birth : '1970-01-01';
                                    $porting_details->save();
                                }
                            }
                        }

                    }
                    tenancy()->initialize("admin2");
                    if($record){
                        $bulk_record = BulkOrder::where('order_id',$record->order_id)->first();
                        $bulk_record->order_status = 'Completed';
                        $bulk_record->save();
                        }
                	$createdOrders[] = array_merge(
                        $record->toArray(),
                        [
                            'buroflow_order_id' => $orderid_with_checkres,
                        ]
                    );
                    tenancy()->end();

                    $successCount++;
                    
                }

            }
        	catch (\Exception $e) {
                BulkOrder::where('order_id', $record->order_id)
                ->update([
                    'order_status' => 'Failed',
                ]);
                $failedRecords[] = [
                    'order_id' => $record->order_id ?? 'N/A',
                    'error' => $e->getMessage(),
                ];

                $unsuccessCount++;
                continue;
            }
        }
    
        $timestamp = date('Ymd_His');
        $reportFileName = 'Created_Orders_' . $timestamp . '.xlsx';
        $reportFilePath = $reportFileName;
        Excel::store(
            new OrdersReportExport($createdOrders),
            $reportFilePath,
            'public'
        );
        
    	tenancy()->initialize("admin2");
    	ReportFile::create([
        		'file_unique_id' => $reportFileName,
        		'file_name' => $reportFileName,
        		'file_path' => storage_path('app/public/' . $reportFilePath),
        		'added_date' => now(),
    		]);
    	
		if (!empty($failedRecords)) {

    		$timestamp = date('Ymd_His');
    		$file_name = 'Create_Orders_Error_Report_' . $timestamp . '.xlsx';
    		$filePath = $file_name;

    		Excel::store(
        		new CreateOrdersErrorsExport($failedRecords),
        		$filePath,
        		'public'
    		);

    		ReportFile::create([
        		'file_unique_id' => $file_name,
        		'file_name' => $file_name,
        		'file_path' => storage_path('app/public/' . $filePath),
        		'added_date' => now(),
    		]);
		}

        Notification::make()
                    ->title('Bulk Order Creation Completed')
                    ->body("Total Records: ".($successCount + $unsuccessCount).", Successful: ".$successCount.", Failed: ".$unsuccessCount)
                    ->success()
                    ->send();
    }

    public function orderCreateCard(array $data)
    {
    try {
        $token = ZohoOauth::on('mysql')->orderBy('id', 'desc')->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $reseller = Reseller::where('id', $data['reseller_id'])
                            ->select('tenant_id')
                            ->first();

        if ($data['port_or_new_number'] == "new") {
            $mobile_number = "N/A";
        } else {
            $number_to_port = $data['mobile_number'];
        }

        $cardData = [
            'title' => 'New Mobile Order - ' . $data['end_user_first_name'] . " " . $data['end_user_last_name'],
            'first_name' => $data['end_user_first_name'] ?? "",
            'last_name' => $data['end_user_last_name'] ?? "",
            'phone_number' => "N/A",
            'job_title' => "N/A",
        	'user_title' => $data['end_user_title'] ?? "",
            'email' => $data['end_user_email'] ?? "",
            'date_of_birth' => $data['end_user_date_of_birth'] ?? "",
            'line_one' => $data['end_user_address_line_one'] ?? "",
            'line_two' => $data['end_user_address_line_two'] ?? "",
            'line_three' => $data['end_user_address_line_two'] ?? "",
            'city' => $data['end_user_city'] ?? "",
            'gender' => "N/A",
            'state' => $data['end_user_state'] ?? "",
            'postal_code' => $data['end_user_postal_code'] ?? "",
            'port_or_new' => $data['port_or_new_number'] ?? "",
            'new_mobile_number' => "NOT ALLOCATED",
            'mobile_number_to_port' => $data['mobile_number'] ?? $number_to_port,
            'simcard_number' => 'NOT ALLOCATED',
            'loosing_carrier' => $data['loosing_carrier'] ?? "",
            'loosing_carrier_account' => $data['losing_carrier_retail_account'] ?? "",
            'site' => $data['cost_centre'] ?? "",
            'port_payment_type' => $data['port_payment_type'] ?? "postpaid",
            'loosing_carrier_date_of_birth' => $data['losing_carrier_date_of_birth'] ?? "",
            'sim_type' => $data['sim_type'] ?? "",
            'reseller_tenant_id' => isset($reseller) ? $reseller->tenant_id : "",
        ];

        $postData = $this->mapCardData($cardData);

        $response = Http::asForm()->withHeaders([
            'Authorization' => $accessToken
        ])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job', $postData);

        if ($response->successful()) {
            $return_card = json_decode($response, true);
            $order_id = substr($return_card['id'], -7);
            $data = [
                'order_id' => $order_id,
                'simcard_code' => 'NOT ALLOCATED',
            ];
            $this->handleSuccessfulResponse($response, $accessToken);
            return $data;
        } else {
            Log::error("Order creation failed with response: " . $response->body());
            return [
                'order_id' => 0,
                'simcard_code' => 'NOT ALLOCATED',
            ];
        }
        } catch (\Exception $e) {
    		
            Log::error("An error occurred during order creation: " . $e->getMessage());
            return [
                'order_id' => 0,
                'simcard_code' => 'NOT ALLOCATED',
            ];
        }

    }

    public function mapCardData(array $data){

        $account_name = $data['first_name']." ".$data['last_name'];
        $account_address = $data['line_one']." ".$data['line_two']." ".$data['city']." ".$data['state']." ".$data['postal_code'];

       $postData = [
            'title' => $data['title'],
            'layout_id' => '31914000003282799',
            'customfield_shorttext88' =>$data['first_name'],
            'customfield_shorttext90' =>$data['last_name'],
            'customfield_longtext6' => "",
            'customfield_shorttext93' => $data['user_title'],
            'customfield_shorttext72' => $data['email'],
            'customfield_shorttext75' => $data['loosing_carrier_date_of_birth'],
            'customfield_shorttext80' => $data['line_one'],
            'customfield_shorttext78' => $data['line_two'],
            'customfield_shorttext81' => $data['city'],
            'customfield_shorttext89' => $data['state'],
            'customfield_shorttext92' => 'AUS',
            'customfield_shorttext91' => $data['gender'],
            'customfield_shorttext87' => $data['postal_code'],
            'customfield_shorttext76' => $data['phone_number'],
            'customfield_shorttext65' => $data['port_or_new'],
            'customfield_shorttext66' => $data['new_mobile_number'],
            'customfield_shorttext64' => $data['mobile_number_to_port'],
            'customfield_shorttext67' => $data['simcard_number'],
            'customfield_shorttext69' => $data['loosing_carrier'],
            'customfield_shorttext68' => $data['loosing_carrier_account'],
            'customfield_shorttext96' => $data['site'],
            'customfield_shorttext71' => $data['port_payment_type'],
            'customfield_longtext5' => $account_address,
            'customfield_shorttext70' => $account_name,
            'customfield_shorttext97' => $data['sim_type'],
            'customfield_shorttext98' => $data['reseller_tenant_id'],
        ];
        return $postData;
    }

    private function generateLuhnCheckDigit($number)
    {
        $number = strrev($number);
        $sum = 0;

        for ($i = 0, $length = strlen($number); $i < $length; $i++) {
            $digit = (int)$number[$i];
            if ($i % 2 === 0) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
        }

        $checkDigit = (10 - ($sum % 10)) % 10;

        return $checkDigit;
    }

    private function handleSuccessfulResponse($responseData,$accessToken)
    {
        $responseData = json_decode($responseData, true);
        $orderid = substr($responseData['id'], -7);
        $checkRes = $this->generateLuhnCheckDigit($orderid);
        $orderid_with_checkres = $orderid.$checkRes;
        $jobID = $responseData['id'];

        $headers = [
            'Authorization' => $accessToken,
        ];

        $data['customfield_shorttext83'] = $orderid_with_checkres;

        $url = "https://orchestly.zoho.com/blueprint/api/buroserv/job/{$jobID}";
        $response = Http::asForm()->withHeaders($headers)->post($url, $data);

        $responseBody = $response->body();
        if ($response->successful()) {
            return 1;
        } else {
            return 0;
        }
    }

    protected static $streetTypes = [
        'ACCS' => 'ACCESS',
        'ALLY' => 'ALLEY',
        'ALWY' => 'ALLEYWAY',
        'AMBL' => 'AMBLE',
        'ANCG' => 'ANCHORAGE',
        'APP' => 'APPROACH',
        'ARC' => 'ARCADE',
        'ARTL' => 'ARTERIAL',
        'ART' => 'ARTERY',
        'AVE' => 'AVENUE',
        'BA' => 'BANAN',
        'BNK' => 'BANK',
        'BRCKS' => 'BARRACKS',
        'BASN' => 'BASIN',
        'BY' => 'BAY',
        'BCH' => 'BEACH',
        'BEND' => 'BEND',
        'BLK' => 'BLOCK',
        'BWLK' => 'BOARDWALK',
        'BVD' => 'BOULEVARD',
        'BNDRY' => 'BOUNDARY',
        'BWL' => 'BOWL',
        'BRCE' => 'BRACE',
        'BRAE' => 'BRAE',
        'BRCH' => 'BRANCH',
        'BRK' => 'BREAK',
        'BDGE' => 'BRIDGE',
        'BDWY' => 'BROADWAY',
        'BROW' => 'BROW',
        'BLDG' => 'BUILDING',
        'BYPA' => 'BYPASS',
        'BYWY' => 'BYWAY',
        'CAUS' => 'CAUSEWAY',
        'CNWY' => 'CENREWAY',
        'CTR' => 'CENTRE',
        'CHMBRS' => 'CHAMBERS',
        'CH' => 'CHASE',
        'CIR' => 'CIRCLE',
        'CLT' => 'CIRCLET',
        'CCT' => 'CIRCUIT',
        'CRT' => 'CIRCUIT',
        'CRCS' => 'CIRCUS',
        'CL' => 'CLOSE',
        'CLDE' => 'COLONNADE',
        'CMMN' => 'COMMON',
        'COMM' => 'COMMUNITY',
        'CMPLX' => 'COMPLEX',
        'CON' => 'CONCOURSE',
        'CNNCTN' => 'CONNECTION',
        'CPS' => 'COPSE',
        'CNR' => 'CORNER',
        'CSO' => 'CORSO',
        'CORS' => 'COURSE',
        'CT' => 'COURT',
        'CTYD' => 'COURTYARD',
        'COVE' => 'COVE',
        'CK' => 'CREEK',
        'CRES' => 'CRESCENT',
        'CRST' => 'CREST',
        'CRF' => 'CRIEF',
        'CRSS' => 'CROSS',
        'CRSG' => 'CROSSING',
        'CRD' => 'CROSSROAD',
        'COWY' => 'CROSSWAY',
        'CUWY' => 'CRUISEWAY',
        'CDS' => 'CUL-DE-SAC',
        'CTTG' => 'CUTTING',
        'DALE' => 'DALE',
        'DELL' => 'DELL',
        'DEVN' => 'DEVIATION',
        'DIP' => 'DIP',
        'DSTR' => 'DISTRIBUTOR',
        'DWNS' => 'DOWNS',
        'DR' => 'DRIVE',
        'DRWY' => 'DRIVEWAY',
        'EASMNT' => 'EASEMENT',
        'EDGE' => 'EDGE',
        'ELB' => 'ELBOW',
        'END' => 'END',
        'ENT' => 'ENTRANCE',
        'ESP' => 'ESPLANADE',
        'ESTB' => 'ESTABLISHMENT',
        'EST' => 'ESTATE',
        'EXP' => 'EXPRESSWAY',
        'FAIR' => 'FAIR',
        'FAWY' => 'FAIRWAY',
        'FTRK' => 'FIRETRACK',
        'FITR' => 'FIRETRAIL',
        'FLAT' => 'FLAT',
        'FOLW' => 'FOLLOW',
        'FTWY' => 'FOOTWAY',
        'FSHR' => 'FORESHORE',
        'FORM' => 'FORMATION',
        'FWY' => 'FREEWAY',
        'FRNT' => 'FRONT',
        'FRNG' => 'FRONTAGE',
        'GAP' => 'GAP',
        'GDN(S)' => 'GARDEN',
        'GDNS' => 'GARDENS',
        'GTE(S)' => 'GATE',
        'GTES' => 'GATES',
        'GTWY' => 'GATEWAY',
        'GLD' => 'GLADE',
        'GLEN' => 'GLEN',
        'GRA' => 'GRANGE',
        'GRN' => 'GREEN',
        'GRND' => 'GROUND',
        'GR' => 'GROVE',
        'GLY' => 'GULLY',
        'HTH' => 'HEATH',
        'HTS' => 'HEIGHTS',
        'HRD' => 'HIGHROAD',
        'HWY' => 'HIGHWAY',
        'HILL' => 'HILL',
        'HLSD' => 'HILLSIDE',
        'HM' => 'HOME',
        'HMS' => 'HOMES',
        'HSE' => 'HOUSE',
        'INTG' => 'INTERCHANGE',
        'INTN' => 'INTERSECTION',
        'IS' => 'ISLAND',
        'JNC' => 'JUNCTION',
        'KEY' => 'KEY',
        'KNOLL' => 'KNOLL',
        'LDG' => 'LANDING',
        'LANE' => 'LANE',
        'LNWY' => 'LANEWAY',
        'LEES' => 'LEES',
        'LVL' => 'LEVEL',
        'LINE' => 'LINE',
        'LINK' => 'LINK',
        'LT' => 'LITTLE',
        'LCN' => 'LOCATION',
        'LKT' => 'LOOKOUT',
        'LOOP' => 'LOOP',
        'MALL' => 'MALL',
        'MRKT' => 'MARKET',
        'MRKTLND' => 'MARKETLAND',
        'MRKTWN' => 'MARKETTOWN',
        'MNDR' => 'MEANDER',
        'MEW' => 'MEW',
        'MEWS' => 'MEWS',
        'MWY' => 'MOTORWAY',
        'MT' => 'MOUNT',
        'MTN' => 'MOUNTAIN',
        'NW' => 'NEW',
        'NOOK' => 'NOOK',
        'NR' => 'NOT REQUIRED',
        'OTLK' => 'OUTLOOK',
        'OVAL' => 'OVAL',
        'PDE' => 'PARADE',
        'PDSE' => 'PARADISE',
        'PARK' => 'PARK',
        'PKLD' => 'PARKLANDS',
        'PKWY' => 'PARKWAY',
        'PART' => 'PART',
        'PASS' => 'PASS',
        'PSGE' => 'PASSAGE',
        'PATH' => 'PATH',
        'PHWY' => 'PATHWAY',
        'PNSLA' => 'PENINSULA',
        'PIAZ' => 'PIAZZA',
        'PR' => 'PIER',
        'PL' => 'PLACE',
        'PLAT' => 'PLATEAU',
        'PLZA' => 'PLAZA',
        'PKT' => 'POCKET',
        'PNT' => 'POINT',
        'PORT' => 'PORT',
        'PROM' => 'PROMENADE',
        'PUR' => 'PURSUIT',
        'QUAD' => 'QUAD',
        'QDGL' => 'QUADRANGLE',
        'QDRT' => 'QUADRANT',
        'QY(S)' => 'QUAY',
        'QYS' => 'QUAYS',
        'RACECRSE' => 'RACECOURSE',
        'RLYSDNG' => 'RAILWAY SIDING',
        'RMBL' => 'RAMBLE',
        'RAMP' => 'RAMP',
        'RNGE' => 'RANGE',
        'RCH' => 'REACH',
        'RES' => 'RESERVE',
        'REST' => 'REST',
        'RTT' => 'RETREAT',
        'RTRN' => 'RETURN',
        'RIDE' => 'RIDE',
        'RDGE' => 'RIDGE',
        'RGWY' => 'RIDGEWAY',
        'ROWY' => 'RIGHT OF WAY',
        'RING' => 'RING',
        'RISE' => 'RISE',
        'RVR' => 'RIVER',
        'RVWY' => 'RIVERWAY',
        'RVRA' => 'RIVIERA',
        'RD' => 'ROAD',
        'RDS' => 'ROADS',
        'RDSD' => 'ROADSIDE',
        'RDWY' => 'ROADWAY',
        'RNDE' => 'RONDE',
        'RSBL' => 'ROSEBOWL',
        'RTY' => 'ROTARY',
        'RND' => 'ROUND',
        'RTE' => 'ROUTE',
        'ROW' => 'ROW',
        'RWE' => 'ROWE',
        'RUE' => 'RUE',
        'RUN' => 'RUN',
        'SECTN' => 'SECTION',
        'SWY' => 'SERVICE WAY',
        'SVWY' => 'SERVICEWAY',
        'SHUN' => 'SHUNT',
        'SDNG' => 'SIDING',
        'SLPE' => 'SLOPE',
        'SND' => 'SOUND',
        'SPUR' => 'SPUR',
        'SQ' => 'SQUARE',
        'STRS' => 'STAIRS',
        'SHWY' => 'STATE HIGHWAY',
        'STN' => 'STATION',
        'STPS' => 'STEPS',
        'STRGHT' => 'STRAIGHT',
        'STRA' => 'STRAND',
        'ST' => 'STREET',
        'STRP' => 'STRIP',
        'SBWY' => 'SUBWAY',
        'TARN' => 'TARN',
        'TCE' => 'TERRACE',
        'THOR' => 'THOROUGHFARE',
        'TLWY' => 'TOLLWAY',
        'TOP' => 'TOP',
        'TOR' => 'TOR',
        'TWR' => 'TOWER',
        'TWRS' => 'TOWERS',
        'TRK' => 'TRACK',
        'TRL' => 'TRAIL',
        'TRLR' => 'TRAILER',
    ];

    public function getStreetTypeKey($value)
    {
        // Convert the value to uppercase to ensure case-insensitive matching
        $value = strtoupper($value);

        // Search for the key based on the value
        $key = array_search($value, self::$streetTypes);

        // Return the key if found, otherwise return null 
        return $key !== false ? $key : null;
    }

    protected static $unitTypes = [
        'APT' => 'APARTMENT',
        'ATC' => 'ATCO PORTABLE DWELLING',
        'BS' => 'BARRACKS',
        'B' => 'BASEMENT',
        'BAY' => 'BAY',
        'BT' => 'BERTH',
        'BLK' => 'BLOCK',
        'BG' => 'BUILDING',
        'BG' => 'BUILDING',
        'CRV' => 'CARAVAN',
        'CPO' => 'CARE PO',
        'CB' => 'CHAMBERS',
        'CMA' => 'Community Mail Agent',
        'CMB' => 'Community Mail Bag',
        'CX' => 'COMPLEX',
        'CTGE' => 'COTTAGE',
        'CN' => 'COUNTER',
        'DUP' => 'DUPLEX',
        'ENT' => 'ENTRANCE',
        'FY' => 'FACTORY',
        'FAR' => 'FARM',
        'F' => 'FLAT',
        'FL' => 'FLOOR',
        'GATE' => 'GATE',
        'GPO' => 'GPO BOX',
        'G' => 'GROUND FLOOR',
        'HR' => 'HANGAR',
        'HSE' => 'HOUSE',
        'IG' => 'IGLOO',
        'JY' => 'JETTY',
        'KSK' => 'KIOSK',
        'LN' => 'LANE',
        'L' => 'LEVEL',
        'LB' => 'LOCKED BAG',
        'LOT' => 'LOT',
        'LG' => 'LOWER GROUND FLOOR',
        'MS' => 'Mail Service',
        'MSNT' => 'MAISONETTE',
        'M' => 'MEZZANINE',
        'MB' => 'MARINE BERTH',
        'OFF' => 'OFFICE',
        'PTHS' => 'PENTHOUSE',
        'PIER' => 'PIER',
        'POB' => 'PO BOX',
        'RM' => 'ROOM',
        'RE' => 'RESIDENCE',
        'SHED' => 'SHED',
        'SHOP' => 'SHOP',
        'SITE' => 'SITE',
        'SL' => 'STALL',
        'STU' => 'STUDIO',
        'SE' => 'SUITE',
        'TR' => 'TIER',
        'TW' => 'TOWER',
        'TNHS' => 'TOWNHOUSE',
        'U' => 'UNIT',
        'UG' => 'UPPER GROUND FLOOR',
        'VLLA' => 'VILLA',
        'WARD' => 'WARD',
        'WE' => 'WAREHOUSE',
        'WF' => 'WHARF',
    ];

    public function getUnitTypeKey($value)
    {
        // Convert the value to uppercase to ensure case-insensitive matching
        $value = strtoupper($value);

        // Search for the key based on the value
        $key = array_search($value, self::$unitTypes);

        // Return the key if found, otherwise return null
        return $key !== false ? $key : null;
    }

    public function bulkactivation()
    {
		$records = Order::where('sim_activation', 'Pending')->get();
		
    	if ($records->isEmpty()) {
    		return;
		}
    
        $successCount = 0;
        $activationRecords = [];

    	foreach ($records as $record) {
            $reseller = Reseller::where('id',$record->reseller_id)->first();

            if($record->sim_type == 'eSIM')
            {
                //Get Email
				$email = $record->end_user_email;
                if(isset($record->portingdetails) && $record->portingdetails != null)
                {

                    try
                    {
                        $res = $this->activateService($record->order_id,$record->sim_number,null,null,$record->retail_account_id,$reseller->tenant_id,$record->end_user_email);
                        if ($res['success'])
                        {
                            $record->sim_activation = 'Completed';
                            $record->save();
                            $successCount++;
                            $activationRecords[] = [
                                'order_id' => $record->order_id ?? 'N/A',
                                'error' => 'No Errors',
                            ];

                        } else {
                            $record->sim_activation = 'Failed';
                            $record->save();

                            $activationRecords[] = [
                                'order_id' => $record->order_id ?? 'N/A',
                                'error' => 'Activation failed',
                            ];

                            continue; // Move to the next order
                        }                       

                    }
                    catch (\Exception $e) {
                    	$record->sim_activation = 'Failed';
                        $record->save();
                        $activationRecords[] = [
                                    'order_id' => $record->order_id ?? 'N/A',
                                    'error' => $e->getMessage()."    on line".$e->getLine(),
                                ];
                        $trace_log = new OctaneTraceLog();
                        $trace_log->order_id = $record->order_id;
                        $trace_log->octane_order_id = 0;
                        //$trace_log->sim_card_code = $sim_number;
                        $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                        $trace_log->response = $e->getMessage()."    on line".$e->getLine();
                        $trace_log->save();

                        continue;

                    }

                }

                //Esim New Number Activation
                else if(!isset($record->portingdetails) || $record->portingdetails == null)
                {
                    try
                    {
                        //Fetch a New number from Octane
                        $response = $this->octaneReserveMobileNumbertwo();

                        $data1 = $response->getData(true);

                        if (isset($data1['success'])) {

                            $new_mobile_number = $data1['res']['reservedPooledResources']['resourceValue'];
                            $reserv_mobile_res = $this->octaneSelectReserveNumbertwo($new_mobile_number);
                            $data = $reserv_mobile_res->getData(true);

                            if (isset($data['success'])) {
                                $res = $this->activateService($record->order_id,$record->sim_number,$new_mobile_number,null,null,$reseller->tenant_id,$record->end_user_email);

                                if ($res['success'])
                                {
                                    $record->sim_activation = 'Completed';
                                    $record->save();
                                    $successCount++;
                                    $activationRecords[] = [
                                        'order_id' => $record->order_id ?? 'N/A',
                                        'error' => 'No Errors',
                                    ];

                                } else {
                                    $record->sim_activation = 'Failed';
                                    $record->save();

                                    $activationRecords[] = [
                                        'order_id' => $record->order_id ?? 'N/A',
                                        'error' => 'Activation failed',
                                    ];

                                    continue; // Move to the next order
                                }
                            }
                            else
                            {
                            	$record->sim_activation = 'Failed';
                        		$record->save();
                                $activationRecords[] = [
                                    'order_id' => $record->order_id ?? 'N/A',
                                    'error' => "Reserve Selected Mobile Number Api call failed",
                                ];
                                $trace_log = new OctaneTraceLog();
                                $trace_log->order_id = $record->order_id;
                                $trace_log->octane_order_id = 0;
                                //$trace_log->sim_card_code = $sim_number;
                                $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                                $trace_log->response = "Reserve Selected Mobile Number Api call failed";
                                $trace_log->save();
                            }

                        }
                        else
                        {
                        	
                            $record->sim_activation = 'Failed';
                        	$record->save();
                            $activationRecords[] = [
                                    'order_id' => $record->order_id ?? 'N/A',
                                    'error' => "Reserve Mobile Number Api call failed",
                                ];

                            $trace_log = new OctaneTraceLog();
                            $trace_log->order_id = $record->order_id;
                            $trace_log->octane_order_id = 0;
                            //$trace_log->sim_card_code = $sim_number;
                            $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                            $trace_log->response = "Reserve Mobile Number Api call failed";
                            $trace_log->save();

                            continue;
                        }

                    }
                    catch (\Exception $e) {
                    	$record->sim_activation = 'Failed';
                        $record->save();
                            
                        $activationRecords[] = [
                                    'order_id' => $record->order_id ?? 'N/A',
                                    'error' => $e->getMessage()."    on line".$e->getLine(),
                                ];
                        $trace_log = new OctaneTraceLog();
                        $trace_log->order_id = $record->order_id;
                        $trace_log->octane_order_id = 0;
                        //$trace_log->sim_card_code = $sim_number;
                        $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                        $trace_log->response = $e->getMessage()."    on line".$e->getLine();
                        $trace_log->save();

                        continue;

                    }

                }

            }
            //Physical
            else
            {
                //Get Sim No.
                $input_sim_no = $record->sim_card_code;

                //Physical Porting Order Activation
                if(isset($record->portingdetails) && $record->portingdetails != null)
                {
                    try
                    {
                        $res = $this->activateService($record->order_id,$input_sim_no,null,null,$record->retail_account_id,$reseller->tenant_id,null);

                        if ($res['success'])
                        {
                            $record->sim_activation = 'Completed';
                            $record->save();
                            
                            $successCount++;
                            $activationRecords[] = [
                                'order_id' => $record->order_id ?? 'N/A',
                                'error' => 'No Errors',
                            ];

                        } else {
                            $record->sim_activation = 'Failed';
                            $record->save();

                            $activationRecords[] = [
                                'order_id' => $record->order_id ?? 'N/A',
                                'error' => 'Activation failed',
                            ];

                            continue; // Move to the next order
                        }
                    }
                    catch (\Exception $e) {
                    
                        	$record->sim_activation = 'Failed';
                        	$record->save();
                            $activationRecords[] = [
                                    'order_id' => $record->order_id ?? 'N/A',
                                    'error' => $e->getMessage()."    on line".$e->getLine(),
                                ];
                        $trace_log = new OctaneTraceLog();
                        $trace_log->order_id = $record->order_id;
                        $trace_log->octane_order_id = 0;
                        //$trace_log->sim_card_code = $sim_number;
                        $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                        $trace_log->response = $e->getMessage()."    on line".$e->getLine();
                        $trace_log->save();

                        continue;

                    }

                }

                else
                {
                    //Physical New Order Activation
                    try
                    {
                        //Fetch a New number from Octane
                        $response = $this->octaneReserveMobileNumbertwo();

                        $data1 = $response->getData(true);
                        $new_mobile_number = $data1['res']['reservedPooledResources']['resourceValue'];

                        $reserv_mobile_res = $this->octaneSelectReserveNumbertwo($new_mobile_number);
                        $data = $reserv_mobile_res->getData(true);

                        if (isset($data['success'])) {
                            $res = $this->activateService($record->order_id,$input_sim_no,$new_mobile_number,null,null,$reseller->tenant_id,null);

                            if ($res['success'])
                            {
                        		$record->sim_activation = 'Completed';
                        		$record->save();
                                $successCount++;
                                $activationRecords[] = [
                                    'order_id' => $record->order_id ?? 'N/A',
                                    'error' => 'No Errors',
                                ];
                            	
                            } else {
                                $record->sim_activation = 'Failed';
                                $record->save();

                                $activationRecords[] = [
                                    'order_id' => $record->order_id ?? 'N/A',
                                    'error' => 'Activation failed',
                                ];

                                continue; // Move to the next order
                            }
                        }
                        else
                        {
                            $record->sim_activation = 'Failed';
                        	$record->save();
                            $activationRecords[] = [
                                    'order_id' => $record->order_id ?? 'N/A',
                                    'error' => "Reserve Mobile Number Api call failed",
                                ];
                            $trace_log = new OctaneTraceLog();
                            $trace_log->order_id = $record->order_id;
                            $trace_log->octane_order_id = 0;
                            //$trace_log->sim_card_code = $sim_number;
                            $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                            $trace_log->response = "Reserve Mobile Number Api call failed";
                            $trace_log->save();
                        }

                    }
                    catch (\Exception $e) {

                        $record->sim_activation = 'Failed';
                        $record->save();
                        $activationRecords[] = [
                                'order_id' => $record->order_id ?? 'N/A',
                                'error' => $e->getMessage()."    on line".$e->getLine(),
                            ];

                        $trace_log = new OctaneTraceLog();
                        $trace_log->order_id = $record->order_id;
                        $trace_log->octane_order_id = 0;
                        //$trace_log->sim_card_code = $sim_number;
                        $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                        $trace_log->response = $e->getMessage()."    on line".$e->getLine();
                        $trace_log->save();

                        continue;

                    }
                }

            }
        }

        if (!empty($activationRecords)) {
            $timestamp = date('Ymd_His');
            $file_name = 'Activation_Report_' . $timestamp . '.xlsx';
            $filePath = $file_name;

            Excel::store(
                new CreateOrdersErrorsExport($activationRecords),
                $filePath,
                'public'
            );

            ReportFile::create([
                'file_unique_id' => $file_name,
                'file_name' => $file_name,
                'file_path' => $filePath,
                'added_date' => now(),
            ]);
        }

        Notification::make()
                    ->title('Bulk Activation Completed')
                    ->body(($successCount . " orders have been activated successfully."))
                    ->success()
                    ->send();
    // dd($successCount);
    }

    public function activateService($order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$tenant_id,$new_email)
    {
        if($tenant_id != null && $tenant_id != "admin2"){
            $tenant_service_response = $this->tenantServiceActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$new_email);
            if($tenant_service_response['success'] && (isset($tenant_service_response['type']) && isset($tenant_service_response['type']) == "octane-order-create")){
                $admin_service_response = $this->adminServieActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$tenant_service_response['octane_order_id'],$new_email);
                return $admin_service_response;
            }else{
                $res= [
                    'success'=>false,
                    'id' => 'UnSuccessfull'
                ];

                return $res;
            }

        }else{
            $admin_service_response = $this->adminServieActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,0,$new_email);

            return $admin_service_response;
        }

    }


    public function tenantServiceActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$new_email){
        tenancy()->initialize($tenant_id);
        $order = Order::where('order_id', $order_id)
        ->where(function ($query) {
             $query->where('order_status', 'new-order')
                   ->orWhere('order_status', 'pending');
        })
            ->with('customer')
            ->with('reseller')
            ->with('wholesalepackage')
            ->with('wholesalepackageoption')
            ->with('portingdetails')
            ->first();

        if(is_null($sim_number)){

                if(isset($order->portingdetails) && $order->portingdetails != null){

                    //$statusResponse = $this->octaneSimcardStatus($order_id);

                        if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                            $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                        }

                        if($dob != null){
                            $order->portingdetails->date_of_birth = $dob;
                            $order->portingdetails->save();
                        }

                        if($loosing_carrier_account != null){
                            $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                            $order->portingdetails->save();
                        }

                            $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number,$new_email);
                            if($orderCreateResponse['errorCode']==0){
                                if($order)
                                {

                                    $octaneOrderID = $orderCreateResponse['value'];
                                    //$simcard = SimCard::where('sim_card_code', $sim_number)->first();

                                    // dd($octaneOrderID);
                                    Order::where('order_id', $order_id) ->update([
                                        'order_status' => 'order-lodged',
                                        'mobile_number' => $order->portingdetails->mobile_number,
                                        'octane_order_id' => $octaneOrderID,
                                        //'simcard_id' => $simcard->id,
                                        //'sim_card_code' => $simcard->sim_card_code,
                                    ]);

                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull',
                                        'type'=>'octane-order-create',
                                        'octane_order_id' => $octaneOrderID,
                                    ];

                                    return $res;
                                    // return response()->json(['success' => true, 'id' => 'Successfull']);
                                }
                            }else{

                                $trace_log = new OctaneTraceLog();
                                $trace_log->order_id = $order_id;
                                $trace_log->octane_order_id = 0;
                                //$trace_log->sim_card_code = $sim_number;
                                $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                                $trace_log->response = $orderCreateResponse['message'];
                                $trace_log->save();
                                $res= [
                                    'success'=>false,
                                    'body' => $orderCreateResponse['message']
                                ];

                                return $res;
                            }


                }else{

                        //reserve mobible number when simcard status success


                            $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number,$new_email);
                            if($orderCreateResponse['errorCode']==0){
                                if($order)
                                {

                                    $octaneOrderID = $orderCreateResponse['value'];
                                    //$simcard = SimCard::where('sim_card_code', $sim_number)->first();
                                    // dd($octaneOrderID);
                                    Order::where('order_id', $order_id) ->update([
                                        'order_status' => 'order-lodged',
                                        'mobile_number' => $new_mobile_number,
                                        'octane_order_id' => $octaneOrderID,
                                        //'simcard_id' => $simcard->id,
                                        //'sim_card_code' => $simcard->sim_card_code,
                                    ]);


                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull',
                                        'type'=>'octane-order-create',
                                        'octane_order_id' => $octaneOrderID,
                                    ];

                                    return $res;
                                    // return response()->json(['success' => true, 'id' => 'Successfull']);
                                }
                            }else{
                                        $trace_log = new OctaneTraceLog();
                                        $trace_log->order_id = $order_id;
                                        $trace_log->octane_order_id = 0;
                                        //$trace_log->sim_card_code = $sim_number;
                                        $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                        $trace_log->response = $orderCreateResponse['message'];
                                        $trace_log->save();
                                        $res= [
                                            'success'=>false,
                                            'body' => $orderCreateResponse['message']
                                        ];

                                        return $res;
                                        // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                            }

                }

        }else{
            if(isset($order->portingdetails) && $order->portingdetails != null){

                $statusResponse = $this->octaneSimcardStatus($sim_number);
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                        $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                    }

                    if($dob != null){
                        $order->portingdetails->date_of_birth = $dob;
                        $order->portingdetails->save();
                    }

                    if($loosing_carrier_account != null){
                        $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                        $order->portingdetails->save();
                    }

                    $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number,null);
//dd($orderCreateResponse);
                        //Send selcomm request and save customer data in DB
                    if($orderCreateResponse['errorCode']==0){
                        if($order)
                        {

                            $octaneOrderID = $orderCreateResponse['value'];
                            $simcard = SimCard::where('sim_card_code', $sim_number)->first();
                            // dd($octaneOrderID);
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $order->portingdetails->mobile_number,
                                'octane_order_id' => $octaneOrderID,
                                'simcard_id' => $simcard->id,
                                'sim_card_code' => $simcard->sim_card_code,
                            ]);

                            SimCard::where('sim_card_code', $sim_number)
                                ->update([
                                    'mobile_number' =>$order->portingdetails->mobile_number,
                                    'status' => 'Allocated',
                                    'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                ]);

                                $res= [
                                    'success'=>true,
                                    'id'=> 'Successfull',
                                    'type'=>'octane-order-create',
                                    'octane_order_id' => $octaneOrderID,
                                    'sim_card_code' => $simcard->sim_card_code
                                ];

                            return $res;
                        }
                    }else{

                        $trace_log = new OctaneTraceLog();
                        $trace_log->order_id = $order_id;
                        $trace_log->octane_order_id = 0;
                        $trace_log->sim_card_code = $sim_number;
                        $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                        $trace_log->response = $orderCreateResponse['message'];
                        $trace_log->save();
                        $res= [
                            'success'=>false,
                            'body'=> $orderCreateResponse['message']
                        ];

                        return $res;
                        // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                        // Notification::make()
                        //     ->title('Error')
                        //     ->duration(20000)
                        //     ->body('Order not created, an error occurred: ' . $orderCreateResponse['message'])
                        //     ->status('danger') // This sets the notification to be an error notification
                        //     ->send();
                    }


                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        'body'=> $statusResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }else{
                $statusResponse = $this->octaneSimcardStatus($sim_number);
                    //reserve mobible number when simcard status success
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number,null);


                    if($orderCreateResponse['errorCode']==0){
                        if($order)
                        {

                            $octaneOrderID = $orderCreateResponse['value'];
                            $simcard = SimCard::where('sim_card_code', $sim_number)->first();
                            // dd($octaneOrderID);
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $new_mobile_number,
                                'octane_order_id' => $octaneOrderID,
                                'simcard_id' => $simcard->id,
                                'sim_card_code' => $simcard->sim_card_code,
                            ]);

                            SimCard::where('sim_card_code', $sim_number)
                                ->update([
                                    'mobile_number' =>$new_mobile_number,
                                    'status' => 'Allocated',
                                    'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                ]);
                                $res= [
                                    'success'=>true,
                                    'id'=> 'Successfull',
                                    'type'=>'octane-order-create',
                                    'octane_order_id' => $octaneOrderID,
                                    'sim_card_code' => $simcard->sim_card_code
                                ];

                                return $res;
                            // return response()->json(['success' => true, 'id' => 'Successfull']);
                        }
                    }else{
                                $trace_log = new OctaneTraceLog();
                                $trace_log->order_id = $order_id;
                                $trace_log->octane_order_id = 0;
                                $trace_log->sim_card_code = $sim_number;
                                $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                $trace_log->response = $orderCreateResponse['message'];
                                $trace_log->save();
                                $res= [
                                    'success'=>false,
                                    'body' => $orderCreateResponse['message']
                                ];

                                return $res;
                                // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                    }

                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        'body' => $statusResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }
        }

    }

    public function adminServieActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$octane_order_id,$new_email){
        tenancy()->initialize("admin2");
        $order = Order::where('order_id', $order_id)
        ->where(function ($query) {
             $query->where('order_status', 'new-order')
                   ->orWhere('order_status', 'pending');
        })
            ->with('customer')
            ->with('reseller')
            ->with('wholesalepackage')
            ->with('wholesalepackageoption')
            ->with('portingdetails')
            ->first();

        if(is_null($sim_number)){

            if(isset($order->portingdetails) && $order->portingdetails != null){

                //$statusResponse = $this->octaneSimcardStatus($order_id);

                    if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                        $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                    }

                    if($dob != null){
                        $order->portingdetails->date_of_birth = $dob;
                        $order->portingdetails->save();
                    }

                    if($loosing_carrier_account != null){
                        $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                        $order->portingdetails->save();
                    }
                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number,$new_email);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                //$simcard = SimCard::where('sim_card_code', $sim_number)->first();

                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $order->portingdetails->mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    //'simcard_id' => $simcard->id,
                                    //'sim_card_code' => $simcard->sim_card_code,
                                ]);

                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{

                            $trace_log = new OctaneTraceLog();
                            $trace_log->order_id = $order_id;
                            $trace_log->octane_order_id = 0;
                            //$trace_log->sim_card_code = $sim_number;
                            $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                            $trace_log->response = $orderCreateResponse['message'];
                            $trace_log->save();
                            $res= [
                                'success'=>false,
                                'body' => $orderCreateResponse['message']
                            ];

                            return $res;
                        }
                    }else{

                        /// do the reset without admin
                        if($octane_order_id != 0  ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $order->portingdetails->mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                //'sim_card_code' => $sim_number,
                            ]);

                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }


                    }

            }else{

                    //reserve mobible number when simcard status success

                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number,$new_email);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                //$simcard = SimCard::where('sim_card_code', $sim_number)->first();
                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $new_mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    //'simcard_id' => $simcard->id,
                                    //'sim_card_code' => $simcard->sim_card_code,
                                ]);


                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{
                                    $trace_log = new OctaneTraceLog();
                                    $trace_log->order_id = $order_id;
                                    $trace_log->octane_order_id = 0;
                                    //$trace_log->sim_card_code = $sim_number;
                                    $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                    $trace_log->response = $orderCreateResponse['message'];
                                    $trace_log->save();
                                    $res= [
                                        'success'=>false,
                                        'body' => $orderCreateResponse['message']
                                    ];

                                    return $res;
                                    // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                        }
                    }else{

                        //do the rest for reseller
                        if($octane_order_id != 0 ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $new_mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                //'sim_card_code' => $sim_number,
                            ]);
                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }

                    }
            }

        }else{

            if(isset($order->portingdetails) && $order->portingdetails != null){

                $statusResponse = $this->octaneSimcardStatus($sim_number);
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                        $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                    }

                    if($dob != null){
                        $order->portingdetails->date_of_birth = $dob;
                        $order->portingdetails->save();
                    }

                    if($loosing_carrier_account != null){
                        $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                        $order->portingdetails->save();
                    }
                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number,null);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                $simcard = SimCard::where('sim_card_code', $sim_number)->first();

                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $order->portingdetails->mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    'simcard_id' => $simcard->id,
                                    'sim_card_code' => $simcard->sim_card_code,
                                ]);

                                if($tenant_id == "admin2"){
                                    SimCard::where('sim_card_code', $sim_number)
                                    ->update([
                                        'mobile_number' =>$order->portingdetails->mobile_number,
                                        'status' => 'Allocated',
                                        'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                    ]);
                                }



                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{

                            $trace_log = new OctaneTraceLog();
                            $trace_log->order_id = $order_id;
                            $trace_log->octane_order_id = 0;
                            $trace_log->sim_card_code = $sim_number;
                            $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                            $trace_log->response = $orderCreateResponse['message'];
                            $trace_log->save();
                            $res= [
                                'success'=>false,
                                'body' => $orderCreateResponse['message']
                            ];

                            return $res;
                        }
                    }else{

                        /// do the reset without admin
                        if($octane_order_id != 0  ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $order->portingdetails->mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                'sim_card_code' => $sim_number,
                            ]);

                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }


                    }




                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        //'body' => $orderCreateResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }else{
                $statusResponse = $this->octaneSimcardStatus($sim_number);
                    //reserve mobible number when simcard status success
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number,null);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                $simcard = SimCard::where('sim_card_code', $sim_number)->first();
                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $new_mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    'simcard_id' => $simcard->id,
                                    'sim_card_code' => $simcard->sim_card_code,
                                ]);

                                SimCard::where('sim_card_code', $sim_number)
                                    ->update([
                                        'mobile_number' =>$new_mobile_number,
                                        'status' => 'Allocated',
                                        'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                    ]);
                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{
                                    $trace_log = new OctaneTraceLog();
                                    $trace_log->order_id = $order_id;
                                    $trace_log->octane_order_id = 0;
                                    $trace_log->sim_card_code = $sim_number;
                                    $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                    $trace_log->response = $orderCreateResponse['message'];
                                    $trace_log->save();
                                    $res= [
                                        'success'=>false,
                                        'body' => $orderCreateResponse['message']
                                    ];

                                    return $res;
                                    // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                        }
                    }else{

                        //do the rest for reseller
                        if($octane_order_id != 0 ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $new_mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                'sim_card_code' => $sim_number,
                            ]);
                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }

                    }


                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        'body' => $statusResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }
        }
    }
    public function octaneSimcardStatus($sim_number){

        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:queryResources>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <queryPooledResourcesRequest>
                     <queryValue>'.$sim_number.'</queryValue>
                  </queryPooledResourcesRequest>
               </pr:queryResources>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: text/xml;charset=utf-8',
                'Accept: application/xml',
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);
        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            if((string) $element->errorCode === "0"){
                if($element->success && $element->errorCode==0 && $element->queryPooledResources->internalStatus === "AVAILABLE" && $element->queryPooledResources->providerStatus === "r"){
                    $res = [
                        'errorCode'=> 0,
                        'message'=>'status sucess',
                    ];
                    return $res;
                }else{
                    $res = [
                        'errorCode'=> 1,
                        'message'=>$element->errorMessage
                    ];
                    return $res;
                }
            }
        }


        } catch (\Throwable $th) {
            return $th;
        }
    }

    public function octaneMobileOrderCreate($mobile_number,$order,$sim_number,$new_email){
        if($order->street_name == null){
            $street_name = $this->setOctaneStreetName($order->end_user_address_line_one,$order->end_user_address_line_two);
        }else{
            $street_name = $order->street_name;
        }

        if($order->street_no == null){
            $street_no = "";
        }else{
            $street_no = $order->street_no;
        }

        if($order->street_type == null){
            $street_type = "";
        }else{
            $street_type = $order->street_type;
        }


        if($order->unit_type == null){
            $unit_type = "";
        }else{
            $unit_type = $order->unit_type;
        }

        if($order->unit_no == null){
            $unit_no = "";
        }else{
            $unit_no = $order->unit_no;
        }

        $option = WholesalePackageOption::find($order->wholesale_package_option_id);
        $vendor_product = VendorProduct::find($option->vendor_inventory_id);

        try {
            $curl = curl_init();
            if($order->sim_type != 'eSIM')
            {
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                            <soapenv:Header />
                            <soapenv:Body>
                            <ord:orderCreate>
                                <login>
                                    <password>'.env('OCTANE_PASSWORD').'</password>
                                    <userName>'.env('OCTANE_USERNAME').'</userName>
                                </login>
                                <createRequest>
                                    <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                    <orderType>SRVC_ORD</orderType>
                                    <orderAction>ADD_WME_NEW</orderAction>
                                    <orderItems>
                                        <wmeNewReqItem>
                                        <lineType>R</lineType>
                                        <lineName>'.$order->order_id.'</lineName>
                                        <department>'.$order->order_id.'</department>
                                        <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                        <orderNotes>Test Order Notes</orderNotes>
                                        <serviceNotes>Bulk Order Service</serviceNotes>
                                        <orderItemAddress>
                                            <locality>'.$order->city.'</locality>
                                            <postcode>'.$order->postal_code.'</postcode>
                                            <streetName>'.$street_name.'</streetName>
                                                <streetNumber>'.$street_no.'</streetNumber>
                                                <streetType>'.$street_type.'</streetType>
                                                <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                <subAddressType>'.$unit_type.'</subAddressType>
                                        </orderItemAddress>
                                        <msn>'.$mobile_number.'</msn>
                                        <simNo>'.$sim_number.'</simNo>
                                        <cycleNo>1</cycleNo>
                                        <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                        <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                        </wmeNewReqItem>
                                    </orderItems>
                                </createRequest>
                            </ord:orderCreate>
                            </soapenv:Body>
                        </soapenv:Envelope>';
            }
            else
            {
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                            <soapenv:Header />
                            <soapenv:Body>
                            <ord:orderCreate>
                                <login>
                                    <password>'.env('OCTANE_PASSWORD').'</password>
                                    <userName>'.env('OCTANE_USERNAME').'</userName>
                                </login>
                                <createRequest>
                                    <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                    <orderType>SRVC_ORD</orderType>
                                    <orderAction>ADD_WME_NEW</orderAction>
                                    <orderItems>
                                        <wmeNewReqItem>
                                        <lineType>R</lineType>
                                        <lineName>'.$order->order_id.'</lineName>
                                        <department>'.$order->order_id.'</department>
                                        <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                        <orderNotes>Test Order Notes</orderNotes>
                                        <serviceNotes>Bulk Order Service</serviceNotes>
                                        <orderItemAddress>
                                            <locality>'.$order->city.'</locality>
                                            <postcode>'.$order->postal_code.'</postcode>
                                            <streetName>'.$street_name.'</streetName>
                                                <streetNumber>'.$street_no.'</streetNumber>
                                                <streetType>'.$street_type.'</streetType>
                                                <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                <subAddressType>'.$unit_type.'</subAddressType>
                                        </orderItemAddress>
                                        <msn>'.$mobile_number.'</msn>
                                        <isEsim>true</isEsim>
                                        <isQRcode>true</isQRcode>
                                        <cycleNo>1</cycleNo>
                                        <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                        <notificationEmail>'.$new_email.'</notificationEmail>
                                        </wmeNewReqItem>
                                    </orderItems>
                                </createRequest>
                            </ord:orderCreate>
                            </soapenv:Body>
                        </soapenv:Envelope>';
            }
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder?wsdl',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: text/xml;charset=utf-8',
                'Accept: application/xml',
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            if($element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'order create success',
                    'value' => $element->orderId
                ];
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return $res;
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }

    }

    public function octaneMobilePortOrderCreate($mobile_number,$order,$sim_number,$new_email){
        // $street_name = $this->setOctaneStreetName($order->end_user_address_line_one,$order->end_user_address_line_two);

        if($order->street_name == null){
            $street_name = $this->setOctaneStreetName($order->end_user_address_line_one,$order->end_user_address_line_two);
        }else{
            $street_name = $order->street_name;
        }

        if($order->street_no == null){
            $street_no = "";
        }else{
            $street_no = $order->street_no;
        }

        if($order->street_type == null){
            $street_type = "";
        }else{
            $street_type = $order->street_type;
        }

        if($order->unit_type == null){
            $unit_type = "";
        }else{
            $unit_type = $order->unit_type;
        }

        if($order->unit_no == null){
            $unit_no = "";
        }else{
            $unit_no = $order->unit_no;
        }

        $option = WholesalePackageOption::find($order->wholesale_package_option_id);
        $vendor_product = VendorProduct::find($option->vendor_inventory_id);

        if($order->portingdetails != null){
            if($order->portingdetails->loosing_carrier_account != null){
                $lossing_carrier_account = $order->portingdetails->loosing_carrier_account;
            }else{
                $lossing_carrier_account = " ";
            }
        }
        if($order->portingdetails->date_of_birth != null){
            $lossing_carrier_dob = Carbon::parse($order->portingdetails->date_of_birth)->format('d/m/Y');
        }else{
            $lossing_carrier_dob = "01/01/1970";
        }
        try {
            $curl = curl_init();
            if($order->portingdetails != null){
                if($order->portingdetails->port_payment_type == "postpaid"){
                    if($order->sim_type != 'eSIM')
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header />
                                    <soapenv:Body>
                                    <ord:orderCreate>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <createRequest>
                                                <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <orderType>SRVC_ORD</orderType>
                                            <orderAction>ADD_WME_PORT</orderAction>
                                            <orderItems>
                                                <wmePortInReqItem>
                                                <lineType>R</lineType>
                                                <lineName>'.$order->order_id.'</lineName>
                                                <department>'.$order->order_id.'</department>
                                                <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                                <serviceTerm>0</serviceTerm>
                                                <orderNotes>Port In Service</orderNotes>
                                                <serviceNotes>Other Notes</serviceNotes>
                                                <orderItemAddress>
                                                        <locality>'.$order->city.'</locality>
                                                        <postcode>'.$order->postal_code.'</postcode>
                                                        <streetName>'.$street_name.'</streetName>
                                                        <streetNumber>'.$street_no.'</streetNumber>
                                                        <streetType>'.$street_type.'</streetType>
                                                        <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                        <subAddressType>'.$unit_type.'</subAddressType>
                                                </orderItemAddress>
                                                <msn>'.$mobile_number.'</msn>
                                                <simNo>'.$sim_number.'</simNo>
                                                <cycleNo>1</cycleNo>
                                                <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                                <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                                <arn>'.$lossing_carrier_account.'</arn>
                                                </wmePortInReqItem>
                                            </orderItems>
                                        </createRequest>
                                    </ord:orderCreate>
                                    </soapenv:Body>
                                </soapenv:Envelope>';
                    }
                    else
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header />
                                    <soapenv:Body>
                                    <ord:orderCreate>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <createRequest>
                                                <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <orderType>SRVC_ORD</orderType>
                                            <orderAction>ADD_WME_PORT</orderAction>
                                            <orderItems>
                                                <wmePortInReqItem>
                                                <lineType>R</lineType>
                                                <lineName>'.$order->order_id.'</lineName>
                                                <department>'.$order->order_id.'</department>
                                                <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                                <serviceTerm>0</serviceTerm>
                                                <orderNotes>Port In Service</orderNotes>
                                                <serviceNotes>Other Notes</serviceNotes>
                                                <orderItemAddress>
                                                        <locality>'.$order->city.'</locality>
                                                        <postcode>'.$order->postal_code.'</postcode>
                                                        <streetName>'.$street_name.'</streetName>
                                                        <streetNumber>'.$street_no.'</streetNumber>
                                                        <streetType>'.$street_type.'</streetType>
                                                        <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                        <subAddressType>'.$unit_type.'</subAddressType>
                                                </orderItemAddress>
                                                <msn>'.$mobile_number.'</msn>
                                                <isEsim>true</isEsim>
                                                <isQRcode>true</isQRcode>
                                                <cycleNo>1</cycleNo>
                                                <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                                <notificationEmail>'.$new_email.'</notificationEmail>
                                                <arn>'.$lossing_carrier_account.'</arn>
                                                </wmePortInReqItem>
                                            </orderItems>
                                        </createRequest>
                                    </ord:orderCreate>
                                    </soapenv:Body>
                                </soapenv:Envelope>';
                    }

                }
                else
                {
                    if($order->sim_type != 'eSIM')
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                <soapenv:Header />
                                <soapenv:Body>
                                <ord:orderCreate>
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <createRequest>
                                            <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                        <orderType>SRVC_ORD</orderType>
                                        <orderAction>ADD_WME_PORT</orderAction>
                                        <orderItems>
                                            <wmePortInReqItem>
                                            <lineType>R</lineType>
                                            <lineName>'.$order->order_id.'</lineName>
                                            <department>'.$order->order_id.'</department>
                                            <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                            <serviceTerm>0</serviceTerm>
                                            <orderNotes>Port In Service</orderNotes>
                                            <serviceNotes>Other Notes</serviceNotes>
                                            <orderItemAddress>
                                                    <locality>'.$order->city.'</locality>
                                                    <postcode>'.$order->postal_code.'</postcode>
                                                    <streetName>'.$street_name.'</streetName>
                                                    <streetNumber>'.$street_no.'</streetNumber>
                                                    <streetType>'.$street_type.'</streetType>
                                                    <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                    <subAddressType>'.$unit_type.'</subAddressType>
                                            </orderItemAddress>
                                            <msn>'.$mobile_number.'</msn>
                                            <simNo>'.$sim_number.'</simNo>
                                            <cycleNo>1</cycleNo>
                                            <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                            <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                            <dob>'.$lossing_carrier_dob.'</dob>
                                            </wmePortInReqItem>
                                        </orderItems>
                                    </createRequest>
                                </ord:orderCreate>
                                </soapenv:Body>
                            </soapenv:Envelope>';
                    }
                    else
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header />
                                    <soapenv:Body>
                                    <ord:orderCreate>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <createRequest>
                                                <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <orderType>SRVC_ORD</orderType>
                                            <orderAction>ADD_WME_PORT</orderAction>
                                            <orderItems>
                                                <wmePortInReqItem>
                                                <lineType>R</lineType>
                                                <lineName>'.$order->order_id.'</lineName>
                                                <department>'.$order->order_id.'</department>
                                                <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                                <serviceTerm>0</serviceTerm>
                                                <orderNotes>Port In Service</orderNotes>
                                                <serviceNotes>Other Notes</serviceNotes>
                                                <orderItemAddress>
                                                        <locality>'.$order->city.'</locality>
                                                        <postcode>'.$order->postal_code.'</postcode>
                                                        <streetName>'.$street_name.'</streetName>
                                                        <streetNumber>'.$street_no.'</streetNumber>
                                                        <streetType>'.$street_type.'</streetType>
                                                        <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                        <subAddressType>'.$unit_type.'</subAddressType>
                                                </orderItemAddress>
                                                <msn>'.$mobile_number.'</msn>
                                                <isEsim>true</isEsim>
                                                <isQRcode>true</isQRcode>
                                                <cycleNo>1</cycleNo>
                                                <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                                <notificationEmail>'.$new_email.'</notificationEmail>
                                                <dob>'.$lossing_carrier_dob.'</dob>
                                                </wmePortInReqItem>
                                            </orderItems>
                                        </createRequest>
                                    </ord:orderCreate>
                                    </soapenv:Body>
                    </soapenv:Envelope>';
                    }

                }
            }

// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder?wsdl',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: text/xml;charset=utf-8',
                'Accept: application/xml',
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            if($element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'order create success',
                    'value' => $element->orderId
                ];
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return $res;
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }

    }

    public function octaneReserveMobileNumbertwo(){


        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:reserveResources>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <reservePooledResourcesRequest>
                     <resourceType>WME_MSN</resourceType>
                     <numResources>1</numResources>
                     <customerRequestedDate>
                        <date>'.Carbon::now()->format('Y-m-d').'</date>
                     </customerRequestedDate>
                  </reservePooledResourcesRequest>
               </pr:reserveResources>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: text/xml;charset=utf-8',
                'Accept: application/xml',
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            if($element->success && $element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'reserve sucess',
                    'value' => $element->reservedPooledResources->resourceValue
                ];
                return response()->json(['success' => 'API call successful','res' =>$element]);
                //return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return response()->json(['success' => 'API call unsuccessful','res' =>$res]);
                //return $res;
            }
            break;
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }
    }

    public function octaneSelectReserveNumbertwo($mobile_number){

        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:selectResource>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <selectPooledResourceRequest>
                     <resource>'.$mobile_number.'</resource>
                     <resourceType>WME_MSN</resourceType>
                  </selectPooledResourceRequest>
               </pr:selectResource>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: text/xml;charset=utf-8',
                'Accept: application/xml',
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            if($element->success && $element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'reserve sucess',
                    'value' => $mobile_number
                ];
                return response()->json(['success' => 'API call successful','res' =>$element]);
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return response()->json(['success' => 'API call successful','res' =>$element]);
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }



    }
    public function setOctaneStreetName($line_one,$line_two){
        return substr($line_one . $line_two, 0, 40);
    }
    public function render()
    {

        return view('livewire.port.bulkporting', [
            'action' => $this->action
        ]);
    }

}