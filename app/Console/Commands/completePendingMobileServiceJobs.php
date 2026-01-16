<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Artisaninweb\SoapWrapper\SoapWrapper;
use throwable;
use App\Http\Requests\OrderQueryRequest;
use App\Http\Requests\AddServicesToPoolRequest;
use App\Http\Requests\ChangeRatePlanOfServiceRequest;
use App\Models\MobileService;
use App\Models\DataPool;
use App\Models\Reseller;
use App\Models\Tenant;
use App\Models\VendorProduct;
use App\Models\OctaneOrders;
use SimpleXMLElement;
use App\Models\SelcommServiceOrder;
use App\Models\Order;
use App\Models\WholesalePackageOption;
use App\Models\WholesalePackage;
use App\Models\RetailPackage;
use App\Models\RetailPackageOption;
use App\Models\ServicesLog;

class completePendingMobileServiceJobs extends Command
{
    protected $soapWrapper;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mobileService:completePendingMobileServiceJobs {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Artisan Command to complete pending mobile services related api jobs';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        //Initialize admin tenant
        $tenant = $this->argument('tenant');
        tenancy()->initialize("admin2");

        $current_date_ymd = now()->format('Y-m-d');
        $current_date_dmy = now()->format('d-m-Y');

        //Fixed
        //{{--Get Change-Plan-Pending Mobile Services & Update Their Pending Status --}}//
        try
        {
            $admin_records = MobileService::where('background_job_status', 'Change-Plan-Pending')->where('service_status', 'Active')->get();

            $admin_records->each(function ($admin_record) {

                try
                {
                    $mobile_number = $admin_record->mobile_number;

                    //Fetch Reseller in to select the tenant
                    $record_reseller_in_adminDB = Reseller::find($admin_record->reseller_id);
                    $record_reseller_tenant_id = $record_reseller_in_adminDB->tenant_id;

                    $curl = curl_init();
                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header/>
                                    <soapenv:Body>
                                    <ord:orderQuery>
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <request>
                                        <orderId>'.$admin_record->background_job_order_id.'</orderId>
                                    </request>
                                    </ord:orderQuery>
                                    </soapenv:Body>
                                </soapenv:Envelope>';

                    curl_setopt_array($curl, array(
                        CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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

                    foreach ($xpath as $element)
                    {
                        $errorCode_msn = (string) $element->errorCode;

                        if ($errorCode_msn === "0")
                        {
                            $internalStatus = (string) $element->orderQueryResponse->internalStatus;

                            if($internalStatus == "COMPLETE")
                            {

                                //Do changes on record reseller tenant
                                if($record_reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($record_reseller_tenant_id);

                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();

                                    //Do db operations on tenantDB
                                    $tenant_service->update([
                                    //'vendor_product_id' => $vendorProduct->id,
                                    'background_job_status' => null,
                                    'background_job_order_id' => null,
                                    'background_vendor_product_code' => null,
                                    // 'wholesale_package_id' =>  $admin_record->background_wholesale_package_id,
                                    // 'wholesale_package_option_id' => $admin_record->background_wholesale_package_option_id,
                                    // 'retail_package_id' => $admin_record->background_retail_package_id,
                                    // 'retail_package_option_id' => $admin_record->background_retail_package_option_id,
                                    // 'vendor_product_id'  => $admin_record->background_vendor_product_id,
                                    'background_wholesale_package_id' =>null,
                                    'background_wholesale_package_option_id' =>null,
                                    'background_retail_package_id' =>null,
                                    'background_retail_package_option_id' =>null,
                                    'background_vendor_product_id' =>null,
                                    'background_effective_date' => null
                                    ]);
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");

                                //Do db operations on admin tenant
                                $admin_record->update([
                                //'vendor_product_id' => $vendorProduct->id,
                                'background_job_status' => null,
                                'background_job_order_id' => null,
                                'background_vendor_product_code' => null,
                                // 'wholesale_package_id' =>  $admin_record->background_wholesale_package_id,
                                // 'wholesale_package_option_id' => $admin_record->background_wholesale_package_option_id,
                                // 'retail_package_id' => $admin_record->background_retail_package_id,
                                // 'retail_package_option_id' => $admin_record->background_retail_package_option_id,
                                // 'vendor_product_id'  => $admin_record->background_vendor_product_id,
                                'background_wholesale_package_id' =>null,
                                'background_wholesale_package_option_id' =>null,
                                'background_retail_package_id' =>null,
                                'background_retail_package_option_id' =>null,
                                'background_vendor_product_id' =>null,
                                'background_effective_date' => null
                                ]);

                            /* This functionality has been moved to update service action background job as service plan change
                                //find vendor_product using the background_vendor_product_code
                                $vendorProduct = VendorProduct::where('vendor_product_code', $record->background_vendor_product_code)->first();

                                if($vendorProduct != null)
                                {
                                    //Make Selcom Changes
                                    $buroflow_order = Order::where('order_id',$record->mobile_service_id)->first();
                                    $completed_bu_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$record->mobile_service_id)
                                        ->where('is_bu',true)
                                        ->orderBy('id', 'asc')->first();

                                    $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$record->mobile_service_id)
                                        ->where('is_bu',false)
                                        ->orderBy('id', 'asc')->first();



                                    if(isset($completed_bu_selcomm_service_order) && $completed_bu_selcomm_service_order  != null){
                                        $bu_metadata = [
                                            "service_reference" => $completed_bu_selcomm_service_order->service_reference,
                                            "effective_date" => $record->background_effective_date,
                                        ];
                                        $bu_json = json_encode($bu_metadata);
                                        $bu_base64MetaData = base64_encode($bu_json);

                                    $bu_selcom_service_order = new SelcommServiceOrder();
                                    $bu_selcom_service_order->service_id = $buroflow_order->order_id;
                                    $bu_selcom_service_order->order_id = $buroflow_order->order_id;
                                    $bu_selcom_service_order->action_type = 'update-service-bu-user';
                                    $bu_selcom_service_order->status = 'pending';
                                    $bu_selcom_service_order->attempt = 0;
                                    $bu_selcom_service_order->response = "";
                                    $bu_selcom_service_order->metadata = $bu_base64MetaData;
                                    $bu_selcom_service_order->contact_code = $buroflow_order->customer_id;
                                    $bu_selcom_service_order->is_bu = true;
                                    $bu_selcom_service_order->save();
                                    }

                                    if(isset($completed_bw_selcomm_service_order) && $completed_bw_selcomm_service_order  != null){
                                        $bw_metadata = [
                                            "service_reference" => $completed_bw_selcomm_service_order->service_reference,
                                            "effective_date" => $record->background_effective_date,
                                        ];
                                        $bw_json = json_encode($bw_metadata);
                                        $bw_base64MetaData = base64_encode($bw_json);
                                        $bw_selcom_service_order = new SelcommServiceOrder();
                                        $bw_selcom_service_order->service_id = $buroflow_order->order_id;
                                        $bw_selcom_service_order->order_id = $buroflow_order->order_id;
                                        $bw_selcom_service_order->action_type = 'update-service-bw-user';
                                        $bw_selcom_service_order->status = 'pending';
                                        $bw_selcom_service_order->attempt = 0;
                                        $bw_selcom_service_order->response = "";
                                        $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                        $bw_selcom_service_order->contact_code = $buroflow_order->reseller_id;
                                        $bw_selcom_service_order->is_bu = false;
                                        $bw_selcom_service_order->save();

                                    }


                                }*/

                            }elseif($internalStatus == "FAIL"){
                                //Do changes on record reseller tenant
                                if($record_reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($record_reseller_tenant_id);

                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();
                                    $background_job_order_id = $tenant_service->background_job_order_id;
                                    //Do db operations on tenantDB
                                    $tenant_service->update([
                                    'background_job_status' => null,
                                    'background_job_order_id' => null,
                                    ]);

                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $tenant_service->mobile_number;
                                    $service_log->octane_order_id = $background_job_order_id;
                                    $service_log->order_id =$tenant_service->order_id;
                                    $service_log->action = 'Plan Change';
                                    $service_log->notes = 'This action was failed';
                                    $service_log->performed_by = 'System';
                                    $service_log->performed_by_tenant = 'System';
                                    $service_log->save();
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");
                                $admin_background_job_order_id = $admin_record->background_job_order_id;

                                //Do db operations on admin tenant
                                $admin_record->update([
                                //'vendor_product_id' => $vendorProduct->id,
                                'background_job_status' => null,
                                'background_job_order_id' => null,
                                ]);

                                $service_log = new ServicesLog();
                                $service_log->mobile_number = $admin_record->mobile_number;
                                $service_log->octane_order_id = $admin_background_job_order_id;
                                $service_log->order_id =$admin_record->order_id;
                                $service_log->action = 'Plan Change';
                                $service_log->notes = 'This action was failed';
                                $service_log->performed_by = 'System';
                                $service_log->performed_by_tenant = 'System';
                                $service_log->save();


                            }
                        }
                    }
                }
                catch(\Exception $e)
                {
                    $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
                }

            });
        }
        catch(\Exception $e)
        {
            $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        }

        //Fixed
        //{{--Get Change-Plan-Pending-Add-Pending Mobile Services & Change Status of those to Plan-Changed-Add-Pending Status --}}//
        try
        {
            tenancy()->initialize("admin2");
            $admin_records = MobileService::where('background_job_status', 'Change-Plan-Pending-Add-Pending')->where('service_status', 'Active')->get();

            $admin_records->each(function ($admin_record) {
                try
                {
                    $mobile_number = $admin_record->mobile_number;

                    //Fetch Reseller in to select the tenant
                    $record_reseller_in_adminDB = Reseller::find($admin_record->reseller_id);
                    $record_reseller_tenant_id = $record_reseller_in_adminDB->tenant_id;

                    $curl = curl_init();
                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header/>
                                    <soapenv:Body>
                                    <ord:orderQuery>
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <request>
                                        <orderId>'.$admin_record->background_job_order_id.'</orderId>
                                    </request>
                                    </ord:orderQuery>
                                    </soapenv:Body>
                                </soapenv:Envelope>';

                    curl_setopt_array($curl, array(
                        CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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

                    foreach ($xpath as $element)
                    {
                        $errorCode_msn = (string) $element->errorCode;
                        if ($errorCode_msn === "0")
                        {
                            $internalStatus = (string) $element->orderQueryResponse->internalStatus;

                            if($internalStatus == "COMPLETE")
                            {
                                /* We dont need to update packg or vendor product id of service
                                //find vendor_product using the background_vendor_product_code
                                $vendorProduct = VendorProduct::where('vendor_product_code', $admin_record->background_vendor_product_code)->first();

                                if($vendorProduct != null)
                                {


                                    //Do db operations on admin tenant
                                    $admin_record->update(['background_job_status' => 'Plan-Changed-Add-Pending',
                                                    'vendor_product_id' => $vendorProduct->id,
                                                    'wholesale_package_id' =>  $admin_record->background_wholesale_package_id,
                                                    'wholesale_package_option_id' => $admin_record->background_wholesale_package_option_id,
                                                    'retail_package_id' => $admin_record->background_retail_package_id,
                                                    'retail_package_option_id' => $admin_record->background_retail_package_option_id,
                                                    'background_wholesale_package_id' =>null,
                                                    'background_wholesale_package_option_id' =>null,
                                                    'background_retail_package_id' =>null,
                                                    'background_retail_package_option_id' =>null,
                                                    'background_vendor_product_id' =>null
                                                    ]);

                                } */

                                //Do changes on record reseller tenant
                                if($record_reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($record_reseller_tenant_id);

                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();

                                    $tenant_service->update(['background_job_status' => 'Plan-Changed-Add-Pending'

                                    /* We dont need to update thses as package change logic in octane orders background job handle this
                                        'vendor_product_id' => $vendorProduct->id,
                                        'wholesale_package_id' =>  $admin_record->background_wholesale_package_id,
                                        'wholesale_package_option_id' => $admin_record->background_wholesale_package_option_id,
                                        'retail_package_id' => $admin_record->background_retail_package_id,
                                        'retail_package_option_id' => $admin_record->background_retail_package_option_id,
                                        'background_wholesale_package_id' =>null,
                                        'background_wholesale_package_option_id' =>null,
                                        'background_retail_package_id' =>null,
                                        'background_retail_package_option_id' =>null,
                                        'background_vendor_product_id' =>null
                                        */
                                    ]);
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");

                                $admin_record->update(['background_job_status' => 'Plan-Changed-Add-Pending'

                                /* We dont need to update thses as package change logic in octane orders background job handle this
                                    'vendor_product_id' => $vendorProduct->id,
                                    'wholesale_package_id' =>  $admin_record->background_wholesale_package_id,
                                    'wholesale_package_option_id' => $admin_record->background_wholesale_package_option_id,
                                    'retail_package_id' => $admin_record->background_retail_package_id,
                                    'retail_package_option_id' => $admin_record->background_retail_package_option_id,
                                    'background_wholesale_package_id' =>null,
                                    'background_wholesale_package_option_id' =>null,
                                    'background_retail_package_id' =>null,
                                    'background_retail_package_option_id' =>null,
                                    'background_vendor_product_id' =>null
                                    */
                                ]);
                            }elseif($internalStatus == "FAIL"){
                                //Do changes on record reseller tenant
                                if($record_reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($record_reseller_tenant_id);

                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();
                                    $background_job_order_id = $tenant_service->background_job_order_id;

                                    //Do db operations on tenantDB
                                    $tenant_service->update([
                                    'background_job_status' => null,
                                    'background_job_order_id' => null,
                                    ]);

                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $tenant_service->mobile_number;                                    
                                    $service_log->octane_order_id = $background_job_order_id;                                    
                                    $service_log->order_id =$tenant_service->order_id;
                                    $service_log->action = 'Plan Change With Add To Pool';
                                    $service_log->notes = 'This action was failed';
                                    $service_log->performed_by = 'System';
                                    $service_log->performed_by_tenant = 'System';
                                    $service_log->save();
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");
                                $admin_background_job_order_id = $admin_record->background_job_order_id;

                                //Do db operations on admin tenant
                                $admin_record->update([
                                //'vendor_product_id' => $vendorProduct->id,
                                'background_job_status' => null,
                                'background_job_order_id' => null,
                                ]);

                                $service_log = new ServicesLog();
                                $service_log->mobile_number = $admin_record->mobile_number;
                                $service_log->octane_order_id = $admin_background_job_order_id;
                                $service_log->order_id =$admin_record->order_id;
                                $service_log->action = 'Plan Change With Add To Pool';
                                $service_log->notes = 'This action was failed';
                                $service_log->performed_by = 'System';
                                $service_log->performed_by_tenant = 'System';
                                $service_log->save();


                            }
                        }
                    }
                }
                catch(\Exception $e)
                {
                    $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
                }

            });
        }
        catch(\Exception $e)
        {
            $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        }

        //Fixed
        //{{--Get Remove-Pending-Change-Plan-Pending Mobile Services & Change Status of those to Removed-Change-Plan-Pending --}}//
        try
        {
            tenancy()->initialize("admin2");
            $admin_records = MobileService::where('background_job_status', 'Remove-Pending-Change-Plan-Pending')->where('service_status', 'Active')->get();

            $admin_records->each(function ($admin_record) {
                try
                {
                    $mobile_number = $admin_record->mobile_number;

                    //Fetch Reseller in to select the tenant
                    $record_reseller_in_adminDB = Reseller::find($admin_record->reseller_id);
                    $record_reseller_tenant_id = $record_reseller_in_adminDB->tenant_id;

                    $curl = curl_init();
                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header/>
                                    <soapenv:Body>
                                    <ord:orderQuery>
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <request>
                                        <orderId>'.$admin_record->background_job_order_id.'</orderId>
                                    </request>
                                    </ord:orderQuery>
                                    </soapenv:Body>
                                </soapenv:Envelope>';

                    curl_setopt_array($curl, array(
                        CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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

                    foreach ($xpath as $element)
                    {
                        $errorCode_msn = (string) $element->errorCode;
                        if ($errorCode_msn === "0")
                        {
                            $internalStatus = (string) $element->orderQueryResponse->internalStatus;

                            if($internalStatus == "COMPLETE")
                            {
                                if($record_reseller_tenant_id != "admin2")
                                {
                                	tenancy()->initialize($record_reseller_tenant_id);
                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();

                                    $tenant_service->update([
                                                            'background_job_status' => 'Removed-Change-Plan-Pending',
                                                            'background_job_order_id' => null,
                                                            'status_in_datapool' => 4,
                                                            'data_limit' => null,
                                                            'datapool_id' => null,
                                                            ]);
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");

                                //do db operations on admin tenant
                                $admin_record->update([
                                                'background_job_status' => 'Removed-Change-Plan-Pending',
                                                'background_job_order_id' => null,
                                                'status_in_datapool' => 4,
                                                'data_limit' => null,
                                                'datapool_id' => null,
                                                ]);
                            
                            	//Remove service from datapool in Selcomm

                                $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                    ->where('order_id',$admin_record->mobile_service_id)
                                    ->where('is_bu',false)
                                    ->orderBy('id', 'asc')->first();

                                if(isset($completed_bw_selcomm_service_order) && $completed_bw_selcomm_service_order != null){
                                    $bw_metadata = [
                                        "service_reference" => $completed_bw_selcomm_service_order->service_reference
                                    ];
                                    $bw_json = json_encode($bw_metadata);
                                    $bw_base64MetaData = base64_encode($bw_json);
                                    $bw_selcom_service_order = new SelcommServiceOrder();
                                    $bw_selcom_service_order->service_id = $admin_record->order_id;
                                    $bw_selcom_service_order->order_id = $admin_record->order_id;
                                    $bw_selcom_service_order->action_type = 'remove-parent-datapool';
                                    $bw_selcom_service_order->status = 'pending';
                                    $bw_selcom_service_order->attempt = 0;
                                    $bw_selcom_service_order->response = "";
                                    $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                    $bw_selcom_service_order->contact_code = $admin_record->reseller_id;
                                    $bw_selcom_service_order->is_bu = false;
                                    $bw_selcom_service_order->save();

                                }

                            }elseif($internalStatus == "FAIL"){
                                //Do changes on record reseller tenant
                                if($record_reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($record_reseller_tenant_id);

                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();
                                    $background_job_order_id = $tenant_service->background_job_order_id;

                                    //Do db operations on tenantDB
                                    $tenant_service->update([
                                    'background_job_status' => null,
                                    'background_job_order_id' => null,
                                    'status_in_datapool' => 1,
                                    ]);

                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $tenant_service->mobile_number;
                                    $service_log->octane_order_id = $background_job_order_id;
                                    $service_log->order_id =$tenant_service->order_id;
                                    $service_log->action = 'Remove-Pending-Change-Plan-Pending';
                                    $service_log->notes = 'This action was failed';
                                    $service_log->performed_by = 'System';
                                    $service_log->performed_by_tenant = 'System';
                                    $service_log->save();
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");
                                $admin_background_job_order_id = $admin_record->background_job_order_id;

                                //Do db operations on admin tenant
                                $admin_record->update([
                                //'vendor_product_id' => $vendorProduct->id,
                                'background_job_status' => null,
                                'background_job_order_id' => null,
                                'status_in_datapool' => 1,
                                ]);

                                $service_log = new ServicesLog();
                                $service_log->mobile_number = $admin_record->mobile_number;
                                $service_log->octane_order_id = $admin_background_job_order_id;
                                $service_log->order_id =$admin_record->order_id;
                                $service_log->action = 'Remove-Pending-Change-Plan-Pending';
                                $service_log->notes = 'This action was failed';
                                $service_log->performed_by = 'System';
                                $service_log->performed_by_tenant = 'System';
                                $service_log->save();


                            }
                        }
                    }
                }
                catch(\Exception $e)
                {
                    $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
                }

            });
        }
        catch(\Exception $e)
        {
            $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        }

        //Fixed
        //{{--Get Plan-Changed-Add-Pending Mobile Services & Add Them To The Pool --}}//
        try
        {
            tenancy()->initialize("admin2");
            $admin_records = MobileService::where('background_job_status', 'Plan-Changed-Add-Pending')->where('service_status', 'Active')->get();

            foreach ($admin_records as $admin_record)
            {
                try
                {
                    $mobile_number = $admin_record->mobile_number;

                    //Fetch Reseller in to select the tenant
                    $record_reseller_in_adminDB = Reseller::find($admin_record->reseller_id);
                    $record_reseller_tenant_id = $record_reseller_in_adminDB->tenant_id;

                    //Get Data Pool ID(Provider ID)
                    $datapool = DataPool::find($admin_record->background_job_datapool_id);

                //DO API Call only in admin record
                    //Add Consumers to Pool Directly
                    $curl = curl_init();
                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                <soapenv:Header/>
                                <soapenv:Body>
                                <ord:orderCreateBulk>
                                    <!--Optional:-->
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <!--Optional:-->
                                    <orders>
                                        <!--Zero or more repetitions:-->
                                        <orderCreate>
                                            <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <orderType>SRVC_ORD</orderType>
                                            <orderAction>WME_OPT_IN_CONSUMER</orderAction>
                                            <custReqDate>'.$current_date_ymd.'</custReqDate>
                                            <orderItems>
                                            <WmeOptInConsumerReqItem>
                                                <providerId>'.$datapool->datapool_id.'</providerId>
                                                <serviceNumber>'.$admin_record->mobile_number.'</serviceNumber>
                                                </WmeOptInConsumerReqItem>
                                                </orderItems>
                                        </orderCreate>
                                    </orders>
                                </ord:orderCreateBulk>
                                </soapenv:Body>
                            </soapenv:Envelope>';

                    curl_setopt_array($curl, array(
                            CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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

                    // Register namespaces
                    $xml->registerXPathNamespace('S', 'http://schemas.xmlsoap.org/soap/envelope/');
                    $xml->registerXPathNamespace('ns2', 'http://order.frontend.ws.utilibill.com.au/');

                    // Use XPath to select the relevant node
                    $xpath = $xml->xpath('//ns2:orderCreateBulkResponse');

                    foreach ($xpath as $element)
                    {
                        $errorCode = (string) $element->ordersCreateResponse->orderResponse->errorCode;

                        if ($errorCode === "0")
                        {
                            $order_id = (string) $element->ordersCreateResponse->orderResponse->orderId;

                            //Do changes on record reseller tenant
                            if($record_reseller_tenant_id != "admin2")
                            {
                                tenancy()->initialize($record_reseller_tenant_id);

                                //Identify tenant service & update that service
                                $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();

                                $tenant_service->update(['datapool_id' => $tenant_service->background_job_datapool_id,
                                'notes' => $order_id,
                                'status_in_datapool' => 0,
 								'background_job_status' => 'Add-Pending',
                                // 'background_job_datapool_id' => null,
                                // 'background_vendor_product_code' => null,
                                'background_job_order_id' => $order_id]);
                            }

                            //Do changes on Admin DB always for any reseller
                            tenancy()->initialize("admin2");

                            //Do db operations on admin tenant
                            $admin_record->update(['datapool_id' => $admin_record->background_job_datapool_id,
                            'notes' => $order_id,
                            'status_in_datapool' => 0,
                            'background_job_status' => 'Add-Pending',
                            // 'background_job_datapool_id' => null,
                            // 'background_vendor_product_code' => null,
                            'background_job_order_id' => $order_id]);

                        }
                        else
                        {
                            //Error occurred in api call , thus go to next record
                            continue;
                        }
                    }
                }
                catch(\Exception $e)
                {
                    $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
                }

            }
        }
        catch(\Exception $e)
        {
            $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        }
    
    
    
    //{{--Get Add-Pending Mobile Services & Remove their background job status --}}//
        try
        {
            tenancy()->initialize("admin2");
            $admin_records = MobileService::where('background_job_status', 'Add-Pending')->where('service_status', 'Active')->get();

            $admin_records->each(function ($admin_record) {
                try
                {
                    $mobile_number = $admin_record->mobile_number;
                
                
                    // $this->error('record : '.$admin_record->mobile_number);

                    //Fetch Reseller in to select the tenant
                    $record_reseller_in_adminDB = Reseller::find($admin_record->reseller_id);
                    $record_reseller_tenant_id = $record_reseller_in_adminDB->tenant_id;

                    $curl = curl_init();
                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header/>
                                    <soapenv:Body>
                                    <ord:orderQuery>
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <request>
                                        <orderId>'.$admin_record->background_job_order_id.'</orderId>
                                    </request>
                                    </ord:orderQuery>
                                    </soapenv:Body>
                                </soapenv:Envelope>';

                    curl_setopt_array($curl, array(
                        CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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

                    foreach ($xpath as $element)
                    {
                        $errorCode_msn = (string) $element->errorCode;
                        if ($errorCode_msn === "0")
                        {
                            $internalStatus = (string) $element->orderQueryResponse->internalStatus;

                            if($internalStatus == "COMPLETE")
                            {
                                if($record_reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($record_reseller_tenant_id);
                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();

                                    $tenant_service->update([
                                                            'status_in_datapool' => 0,
                                                            'background_job_status' => null,
                                                            'background_job_datapool_id' => null,
                                                            'background_vendor_product_code' => null,
                                                            'background_job_order_id' => null
                                                            ]);
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");

                                //do db operations on admin tenant
                                $admin_record->update([
                                                      'status_in_datapool' => 0,
                                                      'background_job_status' => null,
                                                      'background_job_datapool_id' => null,
                                                      'background_vendor_product_code' => null,
                                                      'background_job_order_id' => null
                                                      ]);

                                //Set Selcomm Parent as Datapool in BW

                                //find admin datapool
                                $admin_datapool =  DataPool::find($admin_record->datapool_id);

                                $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                    ->where('order_id',$admin_record->mobile_service_id)
                                    ->where('is_bu',false)
                                    ->orderBy('id', 'asc')->first();

                                $completed_bw_selcomm_datapool_service_order = SelcommServiceOrder::where('status','completed')
                                    ->where('order_id',$admin_datapool->order_id)
                                    ->where('is_bu',false)
                                    ->orderBy('id', 'asc')->first();

                                if(isset($completed_bw_selcomm_service_order) && $completed_bw_selcomm_service_order != null
                                   && isset($completed_bw_selcomm_datapool_service_order) && $completed_bw_selcomm_datapool_service_order != null){
                                    $bw_metadata = [
                                        "service_reference" => $completed_bw_selcomm_service_order->service_reference,
                                        "parent_datapool_reference"  => $completed_bw_selcomm_datapool_service_order->service_reference
                                    ];
                                    $bw_json = json_encode($bw_metadata);
                                    $bw_base64MetaData = base64_encode($bw_json);
                                    $bw_selcom_service_order = new SelcommServiceOrder();
                                    $bw_selcom_service_order->service_id = $admin_record->order_id;
                                    $bw_selcom_service_order->order_id = $admin_record->order_id;
                                    $bw_selcom_service_order->action_type = 'add-parent-datapool';
                                    $bw_selcom_service_order->status = 'pending';
                                    $bw_selcom_service_order->attempt = 0;
                                    $bw_selcom_service_order->response = "";
                                    $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                    $bw_selcom_service_order->contact_code = $admin_record->reseller_id;
                                    $bw_selcom_service_order->is_bu = false;
                                    $bw_selcom_service_order->save();

                                }

                            }elseif($internalStatus == "FAIL"){
                                //Do changes on record reseller tenant
                                if($record_reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($record_reseller_tenant_id);

                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();
                                    $background_job_order_id = $tenant_service->background_job_order_id;

                                    //Do db operations on tenantDB
                                    $tenant_service->update([
                                    'background_job_status' => null,
                                    'background_job_order_id' => null,
                                    'datapool_id' => null,
                                    'status_in_datapool' => 4,
                                    ]);

                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $tenant_service->mobile_number;
                                    $service_log->octane_order_id = $background_job_order_id;
                                    $service_log->order_id =$tenant_service->order_id;
                                    $service_log->action = 'Add To Pool';
                                    $service_log->notes = 'This action was failed';
                                    $service_log->performed_by = 'System';
                                    $service_log->performed_by_tenant = 'System';
                                    $service_log->save();
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");
                                $admin_background_job_order_id = $admin_record->background_job_order_id;

                                //Do db operations on admin tenant
                                $admin_record->update([
                                //'vendor_product_id' => $vendorProduct->id,
                                'background_job_status' => null,
                                'background_job_order_id' => null,
                                'datapool_id' => null,
                                'status_in_datapool' => 4,
                                ]);

                                $service_log = new ServicesLog();
                                $service_log->mobile_number = $admin_record->mobile_number;
                                $service_log->octane_order_id = $admin_background_job_order_id;
                                $service_log->order_id =$admin_record->order_id;
                                $service_log->action = 'Add To Pool';
                                $service_log->notes = 'This action was failed';
                                $service_log->performed_by = 'System';
                                $service_log->performed_by_tenant = 'System';
                                $service_log->save();


                            }
                        }
                    }
                }
                catch(\Exception $e)
                {
                    $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
                }

            });
        }
        catch(\Exception $e)
        {
            $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        }

        //Fixed
       //{{--Get Removed-Change-Plan-Pending Mobile Services & Change Their Plan --}}//
        try
        {
           tenancy()->initialize("admin2");
           $admin_records = MobileService::where('background_job_status', 'Removed-Change-Plan-Pending')->where('service_status', 'Active')->get();

           foreach ($admin_records as $admin_record)
           {
                try
                {
                    $mobile_number = $admin_record->mobile_number;

                    //Fetch Reseller in admin DB to select the tenant
                    $record_reseller_in_adminDB = Reseller::find($admin_record->reseller_id);
                    $record_reseller_tenant_id = $record_reseller_in_adminDB->tenant_id;

                    //Change Plan Request
                    $curl = curl_init();
                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                <soapenv:Header/>
                                <soapenv:Body>
                                <ord:orderCreate>
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <createRequest>
                                        <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                        <orderType>SRVC_ORD</orderType>
                                        <orderAction>CHANGE_WME_PLAN</orderAction>
                                        <orderItems>
                                            <wmeModifyPlanReqItem>
                                            <lineSeqNo>'.$admin_record->lineSeqNo.'</lineSeqNo>
                                            <planno>'.$admin_record->background_vendor_product_code.'</planno>
                                            <custReqDate>'.$current_date_dmy.'</custReqDate>
                                            </wmeModifyPlanReqItem>
                                        </orderItems>
                                    </createRequest>
                                </ord:orderCreate>
                                </soapenv:Body>
                            </soapenv:Envelope>';

                    curl_setopt_array($curl, array(
                            CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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

                    foreach ($xpath as $element)
                    {
                        $errorCode = (string) $element->errorCode;
                        if ($errorCode === "0")
                        {
                            $order_id = (string) $element->orderId;

                            //Find new Packages
                            $wholesalePackage = WholesalePackage::find($admin_record->background_wholesale_package_id);
                            $wholesalePackageOption = WholesalePackageOption::find($admin_record->background_wholesale_package_option_id);
                            $retailPackage = RetailPackage::find($admin_record->background_retail_package_id);
                            $retailPackageOption = RetailPackageOption::find($admin_record->background_retail_package_option_id);

                            $metadata = [
                                "wholesale_package_id" => isset($wholesalePackage) ? $wholesalePackage->wholesale_package_code : null,
                                "wholesale_package_option_id" => isset($wholesalePackageOption) ? $wholesalePackageOption->wholesale_package_option_code : null,
                                "retail_package_id" => isset($retailPackage) ? $retailPackage->retail_package_code : null,
                                "retail_package_option_id" =>isset($retailPackageOption) ? $retailPackageOption->retail_package_option_code : null,
                                "effective_date" =>isset($admin_record->background_effective_date) ? $admin_record->background_effective_date : "anniversary_date",
                            ];

                            // Convert array to JSON
                            $json = json_encode($metadata);

                            // Encode JSON to Base64
                            $base64MetaData = base64_encode($json);
                            $octane_order = new OctaneOrders();
                            $octane_order->service_id = $admin_record->mobile_service_id;
                            $octane_order->octane_order_id = $order_id;
                            $octane_order->action_type = 'service-plan-change';
                            $octane_order->status = 'pending';
                            $octane_order->attempt = 0;
                            $octane_order->metadata = $base64MetaData;
                            $octane_order->save();

                            //Do changes on record reseller tenant
                            if($record_reseller_tenant_id != "admin2")
                            {
                                tenancy()->initialize($record_reseller_tenant_id);

                                //Identify tenant service & update that service
                                $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();

                                //Do db operations on tenant db
                                $tenant_service->update([
                                    'background_job_status' => 'Change-Plan-Pending',
                                    'background_job_order_id' => $order_id,
                                    'notes' => $order_id
                                    ]);
                            }

                            //Do changes on Admin DB always for any reseller
                            tenancy()->initialize("admin2");

                            //Do db operations on admin tenant
                            $admin_record->update([
                                            'background_job_status' => 'Change-Plan-Pending',
                                            'background_job_order_id' => $order_id,
                                            'notes' => $order_id
                                            ]);

                        }
                        else
                        {
                            continue;
                        }
                    }

                }
                catch(\Exception $e)
                {
                    $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
                }

           }
       }
       catch(\Exception $e)
       {
            $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
       }


       //Fixed
      //{{--Get Transfer-Pending Mobile Services and Check their Status On Pool Refresh Date(27th) --}}//

       try
       {
            tenancy()->initialize("admin2");
            $currentDayOfMonth = now()->day;
            if ($currentDayOfMonth == 27)
            {
                $admin_records = MobileService::where('background_job_status', 'Transfer-Pending')->where('service_status', 'Active')->get();

                $admin_records->each(function ($admin_record) {
                    try
                    {
                        $mobile_number = $admin_record->mobile_number;

                        //Fetch Reseller in admin DB to select the tenant
                        $record_reseller_in_adminDB = Reseller::find($admin_record->reseller_id);
                        $record_reseller_tenant_id = $record_reseller_in_adminDB->tenant_id;

                        $curl = curl_init();
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                        <soapenv:Header/>
                                        <soapenv:Body>
                                        <ord:orderQuery>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <request>
                                            <orderId>'.$admin_record->background_job_order_id.'</orderId>
                                        </request>
                                        </ord:orderQuery>
                                        </soapenv:Body>
                                    </soapenv:Envelope>';

                        curl_setopt_array($curl, array(
                            CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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

                        foreach ($xpath as $element)
                        {
                            $errorCode_msn = (string) $element->errorCode;
                            if ($errorCode_msn === "0")
                            {
                                $internalStatus = (string) $element->orderQueryResponse->internalStatus;

                                if($internalStatus == "COMPLETE")
                                {
                                    //Do changes on record reseller tenant
                                    if($record_reseller_tenant_id != "admin2")
                                    {
                                        tenancy()->initialize($record_reseller_tenant_id);

                                        //Identify tenant service & update that service
                                        $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();

                                        $tenant_service->update([
                                            'datapool_id' => $tenant_service->background_job_datapool_id,
                                            'status_in_datapool' => 0,
                                            'data_limit' => null,
                                            'background_job_status' =>null,
                                            'background_job_order_id' =>null,
                                            'background_job_datapool_id' =>null
                                            ]);
                                    }

                                    //Do changes on Admin DB always for any reseller
                                    tenancy()->initialize("admin2");

                                    //Do db operations on admin tenant
                                    $admin_record->update([
                                                    'datapool_id' => $admin_record->background_job_datapool_id,
                                                    'status_in_datapool' => 0,
                                                    'data_limit' => null,
                                                    'background_job_status' =>null,
                                                    'background_job_order_id' =>null,
                                                    'background_job_datapool_id' =>null
                                                    ]);
                                
                                    //Change service Parent Datapool in BW

                                    //find admin datapool
                                    $new_admin_datapool =  DataPool::find($admin_record->datapool_id);

                                    $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$admin_record->mobile_service_id)
                                        ->where('is_bu',false)
                                        ->orderBy('id', 'asc')->first();

                                    $completed_bw_selcomm_datapool_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$new_admin_datapool->order_id)
                                        ->where('is_bu',false)
                                        ->orderBy('id', 'asc')->first();

                                    if(isset($completed_bw_selcomm_service_order) && $completed_bw_selcomm_service_order != null
                                    && isset($completed_bw_selcomm_datapool_service_order) && $completed_bw_selcomm_datapool_service_order != null){
                                        $bw_metadata = [
                                            "service_reference" => $completed_bw_selcomm_service_order->service_reference,
                                            "parent_datapool_reference"  => $completed_bw_selcomm_datapool_service_order->service_reference
                                        ];
                                        $bw_json = json_encode($bw_metadata);
                                        $bw_base64MetaData = base64_encode($bw_json);
                                        $bw_selcom_service_order = new SelcommServiceOrder();
                                        $bw_selcom_service_order->service_id = $admin_record->order_id;
                                        $bw_selcom_service_order->order_id = $admin_record->order_id;
                                        $bw_selcom_service_order->action_type = 'change-parent-datapool';
                                        $bw_selcom_service_order->status = 'pending';
                                        $bw_selcom_service_order->attempt = 0;
                                        $bw_selcom_service_order->response = "";
                                        $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                        $bw_selcom_service_order->contact_code = $admin_record->reseller_id;
                                        $bw_selcom_service_order->is_bu = false;
                                        $bw_selcom_service_order->save();

                                    }


                                }elseif($internalStatus == "FAIL"){
                                //Do changes on record reseller tenant
                                if($record_reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($record_reseller_tenant_id);

                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();
                                    $background_job_order_id = $tenant_service->background_job_order_id;

                                    //Do db operations on tenantDB
                                    $tenant_service->update([
                                        'background_job_status' => null,
                                        'background_job_order_id' => null,
                                        'status_in_datapool' => 1,
                                    ]);

                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $tenant_service->mobile_number;
                                    $service_log->octane_order_id = $background_job_order_id;                                   
                                    $service_log->order_id =$tenant_service->order_id;
                                    $service_log->action = 'Transfer To Pool';
                                    $service_log->notes = 'This action was failed';
                                    $service_log->performed_by = 'System';
                                    $service_log->performed_by_tenant = 'System';
                                    $service_log->save();
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");
                                $admin_background_job_order_id = $admin_record->background_job_order_id;

                                //Do db operations on admin tenant
                                $admin_record->update([
                                    //'vendor_product_id' => $vendorProduct->id,
                                    'background_job_status' => null,
                                    'background_job_order_id' => null,
                                    'status_in_datapool' => 1,
                                ]);

                                $service_log = new ServicesLog();
                                $service_log->mobile_number = $admin_record->mobile_number;
                                $service_log->octane_order_id = $admin_background_job_order_id;
                                $service_log->order_id =$admin_record->order_id;
                                $service_log->action = 'Transfer To Pool';
                                $service_log->notes = 'This action was failed';
                                $service_log->performed_by = 'System';
                                $service_log->performed_by_tenant = 'System';
                                $service_log->save();


                            }
                            }
                        }
                    }
                    catch(\Exception $e)
                    {
                         $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
                    }

                });
            }

       }
       catch(\Exception $e)
       {
            $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
       }

       //Fixed
      //{{--Get Remove-Pending Mobile Services and Check their Status and Action --}}//
        try
        {
            tenancy()->initialize("admin2");
            $admin_records = MobileService::where('background_job_status', 'Remove-Pending')->where('service_status', 'Active')->get();

            $admin_records->each(function ($admin_record) {

                try
                {
                    $mobile_number = $admin_record->mobile_number;

                    //Fetch Reseller in admin DB to select the tenant
                    $record_reseller_in_adminDB = Reseller::find($admin_record->reseller_id);
                    $record_reseller_tenant_id = $record_reseller_in_adminDB->tenant_id;

                    $curl = curl_init();
                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header/>
                                    <soapenv:Body>
                                    <ord:orderQuery>
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <request>
                                        <orderId>'.$admin_record->background_job_order_id.'</orderId>
                                    </request>
                                    </ord:orderQuery>
                                    </soapenv:Body>
                                </soapenv:Envelope>';

                    curl_setopt_array($curl, array(
                        CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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

                    foreach ($xpath as $element)
                    {
                        $errorCode_msn = (string) $element->errorCode;
                        if ($errorCode_msn === "0")
                        {
                            $internalStatus = (string) $element->orderQueryResponse->internalStatus;

                            if($internalStatus == "COMPLETE")
                            {

                                //Do changes on record reseller tenant
                                if($record_reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($record_reseller_tenant_id);

                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();

                                    //Do db operations on tenantDB
                                    $tenant_service->update([
                                        'datapool_id' => null,
                                        'status_in_datapool' => 0,
                                        'data_limit' => null,
                                        // 'wholesale_package_id' =>  $record->background_wholesale_package_id,
                                        // 'wholesale_package_option_id' => $record->background_wholesale_package_option_id,
                                        // 'retail_package_id' => $record->background_retail_package_id,
                                        // 'retail_package_option_id' => $record->background_retail_package_option_id,
                                        // 'vendor_product_id'  => $record->background_vendor_product_id,
                                        'background_job_status' =>null,
                                        'background_job_order_id' =>null,
                                        'background_wholesale_package_id' =>null,
                                        'background_wholesale_package_option_id' =>null,
                                        'background_retail_package_id' =>null,
                                        'background_retail_package_option_id' =>null,
                                        'background_vendor_product_id' =>null
                                    ]);
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");

                                //Do db operations on admin tenant
                                $admin_record->update([
                                                'datapool_id' => null,
                                                'status_in_datapool' => 0,
                                                'data_limit' => null,
                                                // 'wholesale_package_id' =>  $record->background_wholesale_package_id,
                                                // 'wholesale_package_option_id' => $record->background_wholesale_package_option_id,
                                                // 'retail_package_id' => $record->background_retail_package_id,
                                                // 'retail_package_option_id' => $record->background_retail_package_option_id,
                                                // 'vendor_product_id'  => $record->background_vendor_product_id,
                                                'background_job_status' =>null,
                                                'background_job_order_id' =>null,
                                                'background_wholesale_package_id' =>null,
                                                'background_wholesale_package_option_id' =>null,
                                                'background_retail_package_id' =>null,
                                                'background_retail_package_option_id' =>null,
                                                'background_vendor_product_id' =>null
                                            ]);
                            
                                //Remove service from datapool in Selcomm

                                $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                ->where('order_id',$admin_record->mobile_service_id)
                                ->where('is_bu',false)
                                ->orderBy('id', 'asc')->first();

                                if(isset($completed_bw_selcomm_service_order) && $completed_bw_selcomm_service_order != null){
                                    $bw_metadata = [
                                        "service_reference" => $completed_bw_selcomm_service_order->service_reference
                                    ];
                                    $bw_json = json_encode($bw_metadata);
                                    $bw_base64MetaData = base64_encode($bw_json);
                                    $bw_selcom_service_order = new SelcommServiceOrder();
                                    $bw_selcom_service_order->service_id = $admin_record->order_id;
                                    $bw_selcom_service_order->order_id = $admin_record->order_id;
                                    $bw_selcom_service_order->action_type = 'remove-parent-datapool';
                                    $bw_selcom_service_order->status = 'pending';
                                    $bw_selcom_service_order->attempt = 0;
                                    $bw_selcom_service_order->response = "";
                                    $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                    $bw_selcom_service_order->contact_code = $admin_record->reseller_id;
                                    $bw_selcom_service_order->is_bu = false;
                                    $bw_selcom_service_order->save();

                                }


                            }elseif($internalStatus == "FAIL"){
                                //Do changes on record reseller tenant
                                if($record_reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($record_reseller_tenant_id);

                                    //Identify tenant service & update that service
                                    $tenant_service = MobileService::where('mobile_number',$mobile_number )->first();
                                    $background_job_order_id = $tenant_service->background_job_order_id;

                                    //Do db operations on tenantDB
                                    $tenant_service->update([
                                    'background_job_status' => null,
                                    'background_job_order_id' => null,
                                    'status_in_datapool' => 1,
                                    ]);

                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $tenant_service->mobile_number;
                                    $service_log->octane_order_id = $background_job_order_id;
                                    $service_log->order_id =$tenant_service->order_id;
                                    $service_log->action = 'Remove From Pool';
                                    $service_log->notes = 'This action was failed';
                                    $service_log->performed_by = 'System';
                                    $service_log->performed_by_tenant = 'System';
                                    $service_log->save();
                                }

                                //Do changes on Admin DB always for any reseller
                                tenancy()->initialize("admin2");
                                $admin_background_job_order_id = $admin_record->background_job_order_id;

                                //Do db operations on admin tenant
                                $admin_record->update([
                                //'vendor_product_id' => $vendorProduct->id,
                                'background_job_status' => null,
                                'background_job_order_id' => null,
                                'status_in_datapool' => 1,
                                ]);

                                $service_log = new ServicesLog();
                                $service_log->mobile_number = $admin_record->mobile_number;
                                $service_log->octane_order_id = $admin_background_job_order_id;
                                $service_log->order_id =$admin_record->order_id;
                                $service_log->action = 'Remove From Pool';
                                $service_log->notes = 'This action was failed';
                                $service_log->performed_by = 'System';
                                $service_log->performed_by_tenant = 'System';
                                $service_log->save();


                            }
                        }
                    }

                }
                catch(\Exception $e)
                {
                     $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
                }

            });

        }
        catch(\Exception $e)
        {
                $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        }


    }


}
