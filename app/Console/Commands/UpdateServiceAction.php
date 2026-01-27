<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OctaneOrders;
use App\Models\Order;
use App\Models\Reseller;
use App\Http\Requests\OrderQueryRequest;
use App\Http\Requests\GetServiceDetailRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Models\Tenant;
use App\Models\OctaneTraceLog;
use App\Models\MobileService;
use App\Models\RetailPackage;
use App\Models\WholesalePackage;
use App\Models\ServicesLog;
use App\Models\RetailPackageOption;
use App\Models\WholesalePackageOption;
use App\Models\SimCard;
use SimpleXMLElement;
use Carbon\Carbon;
use App\Models\SelcommTraceLog;
use App\Models\SelcommServiceOrder;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Intervention\Image\ImageManagerStatic as Image;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Models\SimBatchOrder;
use App\Models\DataPool;

class UpdateServiceAction extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'services:completeactions {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backgroud Job for complete the service actions';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tenant = $this->argument('tenant');
        tenancy()->initialize($tenant);
        try {

            $orders = OctaneOrders::where('status','pending')
                ->where('attempt', '<', 5)
                ->orderBy('id', 'desc')->get();
                // $orders = OctaneOrders::where('id','6')
                // ->orderBy('id', 'desc')->get();
            foreach ($orders as $order) {
                try
                {
                	tenancy()->initialize($tenant);
                    $element = $this->orderQuery($order->octane_order_id);
                    $service = MobileService::where('mobile_service_id',$order->service_id)->first();


                    foreach ($element['value']->orderQueryResponse->action as $e1) {
                        $action = (string) $e1;
                        break;
                    }
                    foreach ($element['value']->orderQueryResponse->internalStatus as $e2) {
                        $value = (string) $e2;
                        break;
                    }
                    if($element['errorCode']==0){
                        if($value === "COMPLETE" || $value === "Completed"){

                            //Update order attempt
                            $order->attempt = $order->attempt+1;
                            $order->save();

                            if($order->action_type == "service-suspend"){
                                tenancy()->initialize("admin2");
                                $admin_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                //get tenant from reseller table agains service reseller_id
                                $reseller = Reseller::where('id',$admin_service->reseller_id)->first();
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                    $tenant_service->service_status =  'Suspended';
                                    $tenant_service->save();
                                }
                                tenancy()->initialize("admin2");
                                $admin_service->service_status =  'Suspended';
                                $admin_service->save();

                                $order->status = "completed";
                                $order->save();
                            }elseif($order->action_type == "service-reactivate"){
                                tenancy()->initialize("admin2");
                                $admin_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                //get tenant from reseller table agains service reseller_id
                                $reseller = Reseller::where('id',$admin_service->reseller_id)->first();
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                    $tenant_service->service_status =  'Active';
                                    $tenant_service->save();
                                }
                                tenancy()->initialize("admin2");
                                $admin_service->service_status =  'Active';
                                $admin_service->save();

                                $order->status = "completed";
                                $order->save();
                            }elseif($order->action_type == "service-plan-change"){
                                if(isset($order->metadata)){
                                    tenancy()->initialize("admin2");
                                    $admin_mobile_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                    //get tenant from reseller table agains service reseller_id
                                    $reseller = Reseller::where('id',$admin_mobile_service->reseller_id)->first();
                                    $admin_buroflow_order = Order::where('order_id',$admin_mobile_service->mobile_service_id)->first();
                                    $completed_bu_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$admin_mobile_service->mobile_service_id)
                                        ->where('is_bu',true)
                                        ->orderBy('id', 'asc')->first();

                                    $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$admin_mobile_service->mobile_service_id)
                                        ->where('is_bu',false)
                                        ->orderBy('id', 'asc')->first();

                                        $jsonString =  base64_decode($order->metadata);
                                        $data = json_decode($jsonString, true);

                                    if(isset($completed_bu_selcomm_service_order) && $completed_bu_selcomm_service_order  != null){
                                        $bu_metadata = [
                                            "service_reference" => $completed_bu_selcomm_service_order->service_reference,
                                            "effective_date" =>isset($data['effective_date']) ? $data['effective_date'] : "anniversary_date",
                                        ];
                                        $bu_json = json_encode($bu_metadata);
                                        $bu_base64MetaData = base64_encode($bu_json);

                                    $bu_selcom_service_order = new SelcommServiceOrder();
                                    $bu_selcom_service_order->service_id = $admin_buroflow_order->order_id;
                                    $bu_selcom_service_order->order_id = $admin_buroflow_order->order_id;
                                    $bu_selcom_service_order->action_type = 'update-service-bu-user';
                                    $bu_selcom_service_order->status = 'pending';
                                    $bu_selcom_service_order->attempt = 0;
                                    $bu_selcom_service_order->response = "";
                                    $bu_selcom_service_order->metadata = $bu_base64MetaData;
                                    $bu_selcom_service_order->contact_code = $admin_buroflow_order->customer_id;
                                    $bu_selcom_service_order->is_bu = true;
                                    $bu_selcom_service_order->save();
                                    }

                                    if(isset($completed_bw_selcomm_service_order) && $completed_bw_selcomm_service_order  != null){
                                        $bw_metadata = [
                                            "service_reference" => $completed_bw_selcomm_service_order->service_reference,
                                            "effective_date" =>isset($data['effective_date']) ? $data['effective_date'] : "anniversary_date",
                                        ];
                                        $bw_json = json_encode($bw_metadata);
                                        $bw_base64MetaData = base64_encode($bw_json);
                                        $bw_selcom_service_order = new SelcommServiceOrder();
                                        $bw_selcom_service_order->service_id = $admin_buroflow_order->order_id;
                                        $bw_selcom_service_order->order_id = $admin_buroflow_order->order_id;
                                        $bw_selcom_service_order->action_type = 'update-service-bw-user';
                                        $bw_selcom_service_order->status = 'pending';
                                        $bw_selcom_service_order->attempt = 0;
                                        $bw_selcom_service_order->response = "";
                                        $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                        $bw_selcom_service_order->contact_code = $admin_buroflow_order->reseller_id;
                                        $bw_selcom_service_order->is_bu = false;
                                        $bw_selcom_service_order->save();

                                    }





                                    $jsonString =  base64_decode($order->metadata);
                                    $data = json_decode($jsonString, true);

                                    if(isset($data['wholesale_package_id'])){
                                        $new_wholesale_package = WholesalePackage::where('wholesale_package_code',$data['wholesale_package_id'])->first();
                                    }

                                    if(isset($data['wholesale_package_option_id'])){
                                        $new_wholesale_package_options = WholesalePackageOption::where('wholesale_package_id', $new_wholesale_package->id)
                                                                                                ->where('wholesale_package_option_code', $data['wholesale_package_option_id'])
                                                                                                ->first();
                                        if($new_wholesale_package_options != null)
                                        {
                                            $new_vendor_product_id = $new_wholesale_package_options->vendor_inventory_id;
                                        }
                                        else
                                        {
                                            $new_vendor_product_id = null;
                                        }

                                    }

                                    if(isset($data['retail_package_id'])){
                                        $new_retail_package = RetailPackage::where('retail_package_code',$data['retail_package_id'])->first();
                                    }

                                    if(isset($data['retail_package_option_id'])){
                                        $new_retail_package_option = RetailPackageOption::where('retail_package_id', $new_retail_package->id)
                                                                                        ->where('retail_package_option_code', $data['retail_package_option_id'])
                                                                                        ->first();
                                    }

                                    $admin_mobile_service->wholesale_package_id = $new_wholesale_package->id;
                                    $admin_mobile_service->wholesale_package_option_id = $new_wholesale_package_options->id;
                                    $admin_mobile_service->retail_package_id = isset($new_retail_package) ? $new_retail_package->id : 0;
                                    $admin_mobile_service->retail_package_option_id = isset($new_retail_package_option) ? $new_retail_package_option->id : 0;
                                    $admin_mobile_service->vendor_product_id = isset($new_vendor_product_id) ? $new_vendor_product_id : 0;
                                    $admin_mobile_service->save();

                                    if($reseller != null && $reseller->tenant_id != "admin2"){
                                        tenancy()->initialize($reseller->tenant_id);

                                        if(isset($data['wholesale_package_id'])){
                                            $new_wholesale_package = WholesalePackage::where('wholesale_package_code',$data['wholesale_package_id'])->first();
                                        }

                                        if(isset($data['wholesale_package_option_id'])){
                                            $new_wholesale_package_options = WholesalePackageOption::where('wholesale_package_id', $new_wholesale_package->id)
                                                                                                    ->where('wholesale_package_option_code', $data['wholesale_package_option_id'])
                                                                                                    ->first();

                                            if($new_wholesale_package_options != null)
                                            {
                                                $new_vendor_product_id = $new_wholesale_package_options->vendor_inventory_id;
                                            }
                                            else
                                            {
                                                $new_vendor_product_id = null;
                                            }
                                        }

                                        if(isset($data['retail_package_id'])){
                                            $new_retail_package = RetailPackage::where('retail_package_code',$data['retail_package_id'])->first();
                                        }

                                        if(isset($data['retail_package_option_id'])){
                                            $new_retail_package_option = RetailPackageOption::where('retail_package_id', $new_retail_package->id)
                                                                                            ->where('retail_package_option_code', $data['retail_package_option_id'])
                                                                                            ->first();
                                        }
                                        $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                        $tenant_service->wholesale_package_id = $new_wholesale_package->id;
                                        $tenant_service->wholesale_package_option_id = $new_wholesale_package_options->id;
                                        $tenant_service->retail_package_id = isset($new_retail_package) ? $new_retail_package->id : 0;
                                        $tenant_service->retail_package_option_id = isset($new_retail_package_option) ? $new_retail_package_option->id : 0;
                                        $tenant_service->vendor_product_id = isset($new_vendor_product_id) ? $new_vendor_product_id : 0;
                                        $tenant_service->save();
                                    }

                                    tenancy()->initialize("admin2");

                                    $order->status = "completed";
                                    $order->save();

                                }


                            }elseif($order->action_type == "service-sim-change"){
                                if(isset($order->metadata)){
                                    $jsonString =  base64_decode($order->metadata);
                                    $data = json_decode($jsonString, true);

                                    tenancy()->initialize("admin2");
                                    $admin_mobile_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                    //get tenant from reseller table agains service reseller_id
                                    $reseller = Reseller::where('id',$admin_mobile_service->reseller_id)->first();
                                    $admin_buroflow_order = Order::where('order_id',$admin_mobile_service->mobile_service_id)->first();

                                    if($reseller != null && $reseller->tenant_id != "admin2"){
                                        tenancy()->initialize($reseller->tenant_id);

                                        $new_simcard = SimCard::where('sim_card_code',$data['new_simcard_id'])->first();
                                        $new_simcard->status = 'Allocated';
                                        $new_simcard->mobile_number = $data['mobile_number'];
                                        $new_simcard->save();

                                        $old_simcard = SimCard::where('sim_card_code',$data['old_simcard_id'])->first();
                                        $old_simcard->status = 'Terminated';
                                        $old_simcard->mobile_number = "N/A";
                                        $old_simcard->save();

                                        $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                        $tenant_service->sim_card_code =  $data['new_simcard_id'];
                                        $tenant_service->save();

										$tenant_order = $tenant_service->orders;
                                        if($tenant_order != null)
                                        {
                                            $tenant_order->sim_card_code =  $data['new_simcard_id'];
                                            $tenant_order->sim_type = 'Physical';
                                            $tenant_order->save();
                                        }

                                        tenancy()->end();
                                    }
                                        tenancy()->initialize("admin2");
                                        $new_simcard = SimCard::where('sim_card_code',$data['new_simcard_id'])->first();
                                        $new_simcard->status = 'Allocated';
                                        $new_simcard->mobile_number = $data['mobile_number'];
                                        $new_simcard->save();

                                        $old_simcard = SimCard::where('sim_card_code',$data['old_simcard_id'])->first();
                                        $old_simcard->status = 'Terminated';
                                        $old_simcard->mobile_number = "N/A";
                                        $old_simcard->save();

                                        tenancy()->end();



                                    tenancy()->initialize("admin2");

                                    $admin_mobile_service->sim_card_code = $data['new_simcard_id'];
                                    $admin_mobile_service->save();

                                	if($admin_buroflow_order != null)
                                      {
                                         $admin_buroflow_order->sim_type = 'Physical';
                                         $admin_buroflow_order->sim_card_code = $data['new_simcard_id'];
                                         $admin_buroflow_order->save();
                                      }

                                    $order->status = "completed";
                                    $order->save();
                                }

                            }
                            elseif($order->action_type == "service-sim-change-esim")
                            {
                                try
                                {
                                    if(isset($order->metadata)){
                                        $jsonString =  base64_decode($order->metadata);
                                        $data = json_decode($jsonString, true);

                                        tenancy()->initialize("admin2");
                                        $admin_mobile_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                        //get tenant from reseller table agains service reseller_id
                                        $reseller = Reseller::where('id',$admin_mobile_service->reseller_id)->first();

                                        $admin_buroflow_order = Order::where('order_id',$admin_mobile_service->mobile_service_id)->first();

                                        //Get EsimDetails and fetch new sim number
                                        $newEsimNumber = $this->getEsimDetails($admin_mobile_service->lineSeqNo);
                                        $resourceValue = $newEsimNumber['resourceValue'];
                                        $activationCode = $newEsimNumber['activationCode'];
                                        if($newEsimNumber != null)
                                        {
                                            if($reseller != null && $reseller->tenant_id != "admin2"){
                                                tenancy()->initialize($reseller->tenant_id);

                                                $new_simcard = SimCard::where('sim_card_code',$resourceValue)->first();
                                                if($new_simcard != null)
                                                {
                                                    $new_simcard->status = 'Allocated';
                                                    $new_simcard->mobile_number = $data['mobile_number'];
                                                    $new_simcard->save();
                                                }
                                                else{
                                                    $last_batch_order_id = SimBatchOrder::latest()->first()->id;
                                                    $simcard = new SimCard();
                                                    $simcard->puk_code = rand(100000, 999999);
                                                    $simcard->sim_card_code = $resourceValue;
                                                    $simcard->batch_number = $last_batch_order_id+1;
                                                    $simcard->mobile_number = $data['mobile_number'];
                                                    $simcard->status = 'Allocated';
                                                    $simcard->shipvia_id = 1;
                                                    $simcard->reseller_id = $reseller->reseller_id;
                                                    $simcard->company_id = 1;
                                                    $simcard->save();

                                                }

                                                $old_simcard = SimCard::where('sim_card_code',$data['old_simcard_id'])->first();
                                                if($old_simcard != null)
                                                {
                                                    $old_simcard->status = 'Terminated';
                                                    $old_simcard->mobile_number = "N/A";
                                                    $old_simcard->save();
                                                }

                                                $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                                $tenant_service->sim_card_code =  $resourceValue;
                                                $tenant_service->save();

                                                $tenant_order = $tenant_service->orders;
                                                if($tenant_order != null)
                                                {
                                                	$tenant_order->sim_card_code =  $resourceValue;
                                                    $tenant_order->sim_type = $data['sim_type'];
                                                    $tenant_order->save();
                                                }



                                                tenancy()->end();
                                            }
                                                tenancy()->initialize("admin2");
                                                $new_simcard = SimCard::where('sim_card_code',$resourceValue)->first();
                                                if($new_simcard != null)
                                                {
                                                    $new_simcard->status = 'Allocated';
                                                    $new_simcard->mobile_number = $data['mobile_number'];
                                                    $new_simcard->save();

                                                    $admin_buroflow_order->sim_card_code = $resourceValue;
                                                    $admin_buroflow_order->save();
                                                }
                                                else{
                                                    $last_batch_order_id = SimBatchOrder::latest()->first()->id;
                                                    $simcard = new SimCard();
                                                    $simcard->puk_code = rand(100000, 999999);
                                                    $simcard->sim_card_code = $resourceValue;
                                                    $simcard->batch_number = $last_batch_order_id+1;
                                                    $simcard->mobile_number = $data['mobile_number'];
                                                    $simcard->status = 'Allocated';
                                                    $simcard->shipvia_id = 1;
                                                    $simcard->reseller_id = $reseller->reseller_id;
                                                    $simcard->company_id = 1;
                                                    $simcard->save();

                                                    $admin_buroflow_order->sim_card_code = $resourceValue;
                                                    $admin_buroflow_order->save();
                                                }

                                                $old_simcard = SimCard::where('sim_card_code',$data['old_simcard_id'])->first();
                                                if($old_simcard != null)
                                                {
                                                    $old_simcard->status = 'Terminated';
                                                    $old_simcard->mobile_number = "N/A";
                                                    $old_simcard->save();
                                                }

                                                tenancy()->end();



                                            tenancy()->initialize("admin2");

                                            $admin_mobile_service->sim_card_code = $resourceValue;
                                            $admin_mobile_service->save();

                                            if($admin_buroflow_order != null)
                                            {
                                                $admin_buroflow_order->sim_type = $data['sim_type'];
                                                $admin_buroflow_order->save();
                                            }

                                            $qrCodeData = "LPA:".$activationCode;

                                            $qrCode = QrCode::create($qrCodeData);
                                            $writer = new PngWriter();
                                            $result = $writer->write($qrCode);

                                            $qrPng = $result->getString();
                                            $image = Image::make($qrPng);

                                            $mailData = [
                                                "email" => $data['email'],
                                                "title" => 'QR Code',
                                                "mobileNumber" => $data['mobile_number'],
                                                "qrCode" => (string) $image->encode('png'),
                                            ];

                                            Mail::send('esim.qr_code', $mailData, function ($message) use ($mailData) {
                                                $message->to($mailData["email"])
                                                    ->subject($mailData["title"]);
                                                $message->embedData($mailData["qrCode"], 'QrCode.png', 'image/png');
                                            });

                                            $order->status = "completed";
                                            $order->save();
                                        }

                                    }
                                }
                                catch(\Exception $e)
                                {
                                    $this->info($e->getMessage()."    on line".$e->getLine());
                                }

                            }
                            elseif($order->action_type == "service-termination"){
                                tenancy()->initialize("admin2");
                                $admin_mobile_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                //get tenant from reseller table agains service reseller_id

                                $reseller = Reseller::where('id',$admin_mobile_service->reseller_id)->first();
                                $admin_buroflow_order = Order::where('order_id',$admin_mobile_service->mobile_service_id)->first();

                                $completed_bu_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$admin_mobile_service->mobile_service_id)
                                        ->where('is_bu',true)
                                        ->orderBy('id', 'asc')->first();

                                    $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$admin_mobile_service->mobile_service_id)
                                        ->where('is_bu',false)
                                        ->orderBy('id', 'asc')->first();



                                    if(isset($completed_bu_selcomm_service_order) && $completed_bu_selcomm_service_order  != null){
                                        $bu_metadata = [
                                            "service_reference" => $completed_bu_selcomm_service_order->service_reference,

                                        ];
                                        $bu_json = json_encode($bu_metadata);
                                        $bu_base64MetaData = base64_encode($bu_json);

                                    $bu_selcom_service_order = new SelcommServiceOrder();
                                    $bu_selcom_service_order->service_id = $admin_buroflow_order->order_id;
                                    $bu_selcom_service_order->order_id = $admin_buroflow_order->order_id;
                                    $bu_selcom_service_order->action_type = 'terminate-service-bu-user';
                                    $bu_selcom_service_order->status = 'pending';
                                    $bu_selcom_service_order->attempt = 0;
                                    $bu_selcom_service_order->response = "";
                                    $bu_selcom_service_order->metadata = $bu_base64MetaData;
                                    $bu_selcom_service_order->contact_code = $admin_buroflow_order->customer_id;
                                    $bu_selcom_service_order->is_bu = true;
                                    $bu_selcom_service_order->save();
                                    }

                                    if(isset($completed_bw_selcomm_service_order) && $completed_bw_selcomm_service_order  != null){
                                        $bw_metadata = [
                                            "service_reference" => $completed_bw_selcomm_service_order->service_reference,

                                        ];
                                        $bw_json = json_encode($bw_metadata);
                                        $bw_base64MetaData = base64_encode($bw_json);
                                        $bw_selcom_service_order = new SelcommServiceOrder();
                                        $bw_selcom_service_order->service_id = $admin_buroflow_order->order_id;
                                        $bw_selcom_service_order->order_id = $admin_buroflow_order->order_id;
                                        $bw_selcom_service_order->action_type = 'terminate-service-bw-user';
                                        $bw_selcom_service_order->status = 'pending';
                                        $bw_selcom_service_order->attempt = 0;
                                        $bw_selcom_service_order->response = "";
                                        $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                        $bw_selcom_service_order->contact_code = $admin_buroflow_order->reseller_id;
                                        $bw_selcom_service_order->is_bu = false;
                                        $bw_selcom_service_order->save();

                                    }
                                    else{
                                        if($reseller->retail_billing == "true"){
                                            $refresh_token_response = $this->selcommBURefreshToken();
                                            if($refresh_token_response['success'] == 1)
                                            {
                                                $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
                                                if($access_token_response['success'] == 1){
                                                $bu_metadata = $this->SelcommServiceDetails($admin_mobile_service->retail_account_id,$admin_mobile_service->mobile_number);
                                                
                                                $bu_json = json_encode($bu_metadata);
                                                $bu_base64MetaData = base64_encode($bu_json);
                                                
                                                //bu service termination record
                                                $bu_selcom_service_order = new SelcommServiceOrder();
                                                $bu_selcom_service_order->service_id = $admin_buroflow_order->order_id;
                                                $bu_selcom_service_order->order_id = $admin_buroflow_order->order_id;
                                                $bu_selcom_service_order->action_type = 'terminate-service-bu-user';
                                                $bu_selcom_service_order->status = 'pending';
                                                $bu_selcom_service_order->attempt = 0;
                                                $bu_selcom_service_order->response = "";
                                                $bu_selcom_service_order->metadata = $bu_base64MetaData;
                                                $bu_selcom_service_order->contact_code = $admin_buroflow_order->customer_id;
                                                $bu_selcom_service_order->is_bu = true;
                                                $bu_selcom_service_order->save();
                                                }
                                            }
                                            $refresh_token_response = $this->selcommBWRefreshToken();
                                            if($refresh_token_response['success'] == 1)
                                            {
                                                $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                                                if($access_token_response['success'] == 1){
                                                    $bw_metadata = $this->SelcommServiceDetails($reseller->reseller_billing_account_no,$admin_mobile_service->mobile_number,$access_token_response);
                                                    
                                                    $bw_json = json_encode($bw_metadata);
                                                    $bw_base64MetaData = base64_encode($bw_json);
                                                    
                                                    //bu service termination record
                                                    $bw_selcom_service_order = new SelcommServiceOrder();
                                                    $bw_selcom_service_order->service_id = $admin_buroflow_order->order_id;
                                                    $bw_selcom_service_order->order_id = $admin_buroflow_order->order_id;
                                                    $bw_selcom_service_order->action_type = 'terminate-service-bw-user';
                                                    $bw_selcom_service_order->status = 'pending';
                                                    $bw_selcom_service_order->attempt = 0;
                                                    $bw_selcom_service_order->response = "";
                                                    $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                                    $bw_selcom_service_order->contact_code = $admin_buroflow_order->reseller_id;
                                                    $bw_selcom_service_order->is_bu = false;
                                                    $bw_selcom_service_order->save();
                                                }
                                            }
                                        }
                                        else{
                                            $refresh_token_response = $this->selcommBWRefreshToken();
                                            if($refresh_token_response['success'] == 1)
                                            {
                                                $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                                                if($access_token_response['success'] == 1){
                                                    $bw_metadata = $this->SelcommServiceDetails($reseller->reseller_billing_account_no,$admin_mobile_service->mobile_number,$access_token_response);
                                                    
                                                    $bw_json = json_encode($bw_metadata);
                                                    $bw_base64MetaData = base64_encode($bw_json);
                    
                                                    $bw_selcom_service_order = new SelcommServiceOrder();
                                                    $bw_selcom_service_order->service_id = $admin_buroflow_order->order_id;
                                                    $bw_selcom_service_order->order_id = $admin_buroflow_order->order_id;
                                                    $bw_selcom_service_order->action_type = 'terminate-service-bw-user';
                                                    $bw_selcom_service_order->status = 'pending';
                                                    $bw_selcom_service_order->attempt = 0;
                                                    $bw_selcom_service_order->response = "";
                                                    $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                                    $bw_selcom_service_order->contact_code = $admin_buroflow_order->reseller_id;
                                                    $bw_selcom_service_order->is_bu = false;
                                                    $bw_selcom_service_order->save();
                                                }
                                            }
                                        }
                                    }
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);

                                    $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                    $simcard = SimCard::where('sim_card_code',$tenant_service->sim_card_code)->first();
									$admin_simcard =  SimCard::where('sim_card_code',$admin_mobile_service->sim_card_code)->first();		
                                    if($simcard != null ){
                                        $simcard->status = 'Terminated';
                                        $simcard->mobile_number = 'N/A';
                                        $simcard->save();
                                    }

                                    $tenant_service->service_status =  'Terminated';
                                    $tenant_service->save();

                                    tenancy()->end();
		
                                	tenancy()->initialize("admin2");
                                    $simcard = SimCard::where('sim_card_code',$admin_mobile_service->sim_card_code)->first();
                                    if($simcard != null ){
                                        $simcard->status = 'Terminated';
                                        $simcard->mobile_number = 'N/A';
                                        $simcard->save();
                                    }
                                    tenancy()->end();

                                }else{
                                    tenancy()->initialize("admin2");
                                    $simcard = SimCard::where('sim_card_code',$admin_mobile_service->sim_card_code)->first();
                                    if($simcard != null ){
                                        $simcard->status = 'Terminated';
                                        $simcard->mobile_number = 'N/A';
                                        $simcard->save();
                                    }
                                    tenancy()->end();
                                }
                                tenancy()->initialize("admin2");
                                $admin_mobile_service->service_status =  'Terminated';
                                $admin_mobile_service->save();

                                $order->status = "completed";
                                $order->save();
                                tenancy()->end();

                            }

                        	elseif($order->action_type == "dp-service-termination"){
                                tenancy()->initialize("admin2");
                                $admin_datapool = DataPool::where('service_no',$order->service_id)->first();
                                //get tenant from reseller table against service reseller_id
                                $reseller = Reseller::where('id',$admin_datapool->reseller_id)->first();
                                //$admin_buroflow_order = Order::where('order_id',$admin_datapool->order_id)->first();

                                // $completed_bu_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                //         ->where('order_id',$admin_datapool->order_id)
                                //         ->where('is_bu',true)
                                //         ->orderBy('id', 'asc')->first();

                                    $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$admin_datapool->order_id)
                                        ->where('is_bu',false)
                                        ->orderBy('id', 'asc')->first();



                                    if(isset($completed_bu_selcomm_service_order) && $completed_bu_selcomm_service_order  != null){
                                        $bu_metadata = [
                                            "service_reference" => $completed_bu_selcomm_service_order->service_reference,

                                        ];
                                        $bu_json = json_encode($bu_metadata);
                                        $bu_base64MetaData = base64_encode($bu_json);

                                    // $bu_selcom_service_order = new SelcommServiceOrder();
                                    // $bu_selcom_service_order->service_id = $admin_datapool->order_id;
                                    // $bu_selcom_service_order->order_id = $admin_datapool->order_id;
                                    // $bu_selcom_service_order->action_type = 'terminate-service-bu-user';
                                    // $bu_selcom_service_order->status = 'pending';
                                    // $bu_selcom_service_order->attempt = 0;
                                    // $bu_selcom_service_order->response = "";
                                    // $bu_selcom_service_order->metadata = $bu_base64MetaData;
                                    // $bu_selcom_service_order->contact_code = $admin_buroflow_order->customer_id;
                                    // $bu_selcom_service_order->is_bu = true;
                                    // $bu_selcom_service_order->save();
                                    }

                                    if(isset($completed_bw_selcomm_service_order) && $completed_bw_selcomm_service_order  != null){
                                        $bw_metadata = [
                                            "service_reference" => $completed_bw_selcomm_service_order->service_reference,

                                        ];
                                        $bw_json = json_encode($bw_metadata);
                                        $bw_base64MetaData = base64_encode($bw_json);
                                        $bw_selcom_service_order = new SelcommServiceOrder();
                                        $bw_selcom_service_order->service_id = $admin_datapool->order_id;
                                        $bw_selcom_service_order->order_id = $admin_datapool->order_id;
                                        $bw_selcom_service_order->action_type = 'terminate-dp-service-bw';
                                        $bw_selcom_service_order->status = 'pending';
                                        $bw_selcom_service_order->attempt = 0;
                                        $bw_selcom_service_order->response = "";
                                        $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                        $bw_selcom_service_order->contact_code = $admin_datapool->reseller_id;
                                        $bw_selcom_service_order->is_bu = false;
                                        $bw_selcom_service_order->save();

                                    }
                                /*
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();

                                    $simcard = SimCard::where('sim_card_code',$tenant_service->sim_card_code)->first();
                                    if($simcard != null ){
                                        $simcard->status = 'Terminated';
                                        $simcard->mobile_number = 'N/A';
                                        $simcard->save();
                                    }

                                    $tenant_service->service_status =  'Terminated';
                                    $tenant_service->save();

                                    tenancy()->end();


                                }else{
                                    tenancy()->initialize("admin2");
                                    $simcard = SimCard::where('sim_card_code',$admin_mobile_service->sim_card_code)->first();
                                    if($simcard != null ){
                                        $simcard->status = 'Terminated';
                                        $simcard->mobile_number = 'N/A';
                                        $simcard->save();
                                    }
                                    tenancy()->end();
                                }*/

                                tenancy()->initialize("admin2");
                                // $admin_datapool->service_status =  'Terminated';
                                // $admin_datapool->save();
                                $order->status = "completed";
                                $order->save();
                                tenancy()->end();

                            }

                        	elseif($order->action_type == "service-roaming-change"){
                                if(isset($order->metadata)){
                                tenancy()->initialize("admin2");
                                $admin_mobile_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                $admin_buroflow_order = Order::where('order_id',$admin_mobile_service->mobile_service_id)->first();
                                $reseller = Reseller::where('id',$admin_mobile_service->reseller_id)->first();


                                $jsonString =  base64_decode($order->metadata);
                                $data = json_decode($jsonString, true);
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();

                                    $tenant_service->roaming = $data['roaming'];
                                	$tenant_service->update_access_sent = 0;
                                    $tenant_service->save();
                                    tenancy()->end();
                                }

                                tenancy()->initialize("admin2");
                                $admin_mobile_service->roaming = $data['roaming'];
                                $admin_mobile_service->save();
                                
                                $admin_mobile_service->update_access_sent = 0;
                                $admin_mobile_service->save();
                                tenancy()->end();

                                tenancy()->initialize($tenant);
                                $order->status = "completed";
                                $order->save();

                                tenancy()->end();
                            }

                            }elseif($order->action_type == "service-voice-mail-change"){
                                if(isset($order->metadata)){
                                tenancy()->initialize("admin2");
                                $admin_mobile_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                $admin_buroflow_order = Order::where('order_id',$admin_mobile_service->mobile_service_id)->first();
                                $reseller = Reseller::where('id',$admin_mobile_service->reseller_id)->first();


                                $jsonString =  base64_decode($order->metadata);
                                $data = json_decode($jsonString, true);
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();

                                    $tenant_service->voice_mail = $data['voice_mail'];
                                	$tenant_service->update_access_sent = 0;
                                    $tenant_service->save();
                                    tenancy()->end();
                                }

                              	tenancy()->initialize("admin2");
                               	$admin_mobile_service->voice_mail = $data['voice_mail'];
                              	$admin_mobile_service->save();
                                
                                $admin_mobile_service->update_access_sent = 0;
                                $admin_mobile_service->save();
                              	tenancy()->end();

                                tenancy()->initialize($tenant);
                                $order->status = "completed";
                                $order->save();

                                tenancy()->end();
                            }
                            }elseif($order->action_type == "service-outgoing-call-change"){
                                if(isset($order->metadata)){
                                tenancy()->initialize("admin2");
                                $admin_mobile_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                $admin_buroflow_order = Order::where('order_id',$admin_mobile_service->mobile_service_id)->first();
                                $reseller = Reseller::where('id',$admin_mobile_service->reseller_id)->first();

                                $jsonString =  base64_decode($order->metadata);
                                $data = json_decode($jsonString, true);
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();

                                    $tenant_service->outgoing_call = $data['outgoing_call'];
                                	$tenant_service->update_access_sent = 0;
                                    $tenant_service->save();
                                    tenancy()->end();
                                }

                               	tenancy()->initialize("admin2");
                                $admin_mobile_service->outgoing_call = $data['outgoing_call'];
                                $admin_mobile_service->save();
                                
                                $admin_mobile_service->update_access_sent = 0;
                                $admin_mobile_service->save();
                                tenancy()->end();

                                tenancy()->initialize($tenant);
                                $order->status = "completed";
                                $order->save();
                                tenancy()->end();
                            }

                            }elseif($order->action_type == "service-international-call-change"){
                                if(isset($order->metadata)){
                                tenancy()->initialize("admin2");
                                $admin_mobile_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                $admin_buroflow_order = Order::where('order_id',$admin_mobile_service->mobile_service_id)->first();
                                $reseller = Reseller::where('id',$admin_mobile_service->reseller_id)->first();


                                $jsonString =  base64_decode($order->metadata);
                                $data = json_decode($jsonString, true);
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();

                                    $tenant_service->international_call = $data['international_call'];
                                	$tenant_service->update_access_sent = 0;
                                    $tenant_service->save();
                                    tenancy()->end();
                                }

                                tenancy()->initialize("admin2");
                                $admin_mobile_service->international_call = $data['international_call'];
                                $admin_mobile_service->save();
                                
                                $admin_mobile_service->update_access_sent = 0;
                                $admin_mobile_service->save();
                                tenancy()->end();

                                tenancy()->initialize($tenant);
                                
                                $order->status = "completed";
                                $order->save();

                                tenancy()->end();
                            }

                            }
                            elseif($order->action_type == "service-call-forwarding-change"){
                            if(isset($order->metadata)){
                                tenancy()->initialize("admin2");
                                $admin_mobile_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                $admin_buroflow_order = Order::where('order_id',$admin_mobile_service->mobile_service_id)->first();
                                $reseller = Reseller::where('id',$admin_mobile_service->reseller_id)->first();


                                $jsonString =  base64_decode($order->metadata);
                                $data = json_decode($jsonString, true);
                                if($data['call_forwarding'] == true){
                                    if($reseller != null && $reseller->tenant_id != "admin2"){
                                        tenancy()->initialize($reseller->tenant_id);
                                        $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                        
                                        $tenant_service->call_forwarding = $data['call_forwarding'];
                                        // $tenant_service->call_forward_number = $data['call_forwarding_number'];
                                        // $tenant_service->update_access_sent = 0;
                                        $tenant_service->save();
                                        
                                        tenancy()->initialize($reseller->tenant_id);
                                        $service_log = ServicesLog::where('order_id',$order->service_id)->first();
                                        $service_log->status = 'Completed';
                                        tenancy()->end();
                                    }
        
                                    tenancy()->initialize("admin2");
                                    $admin_mobile_service->call_forwarding = $data['call_forwarding'];
                                    // $admin_mobile_service->call_forward_number = $data['call_forwarding_number'];
                                    // $admin_mobile_service->update_access_sent = 0;
                                    $admin_mobile_service->save();
                                    
                                    tenancy()->initialize("admin2");
                                    $service_log = ServicesLog::where('order_id',$order->service_id)->first();
                                    $service_log->status = 'Completed';
                                    tenancy()->end();
        
                                    tenancy()->initialize($tenant);
                                    
                                    $order->status = "completed";
                                    $order->save();
        
                                    tenancy()->end();
                                    
                                    $msdn_res = $this->callforwarding_msdn($data['line_seq_no'],$data['call_forwarding_number'],$data['call_forwarding']);
                                        if($msdn_res !== null){
                                            $xml = new SimpleXMLElement($msdn_res);
                                            $xpath = $xml->xpath('//return');
                                            foreach ($xpath as $element) {
                                                if((string) $element->errorCode === "0"){
                        
                                                    $metadata = [
                                                        "call_forwarding" => $data['call_forwarding'],
                                                        "call_forwarding_number" => $data['call_forwarding_number'],
                                                        "line_seq_no" => $data['line_seq_no'],
                                                    ];
        
                                                    $json = json_encode($metadata);
                                                    tenancy()->initialize($tenant);
                                                    $base64MetaData = base64_encode($json);
                                                    $octane_order = new OctaneOrders();
                                                    $octane_order->service_id = $order->service_id;
                                                    $octane_order->octane_order_id = $element->orderId;
                                                    $octane_order->action_type = 'service-call-forwarding-change-msdn';
                                                    $octane_order->status = 'pending';
                                                    $octane_order->attempt = 0;
                                                    $octane_order->metadata = $base64MetaData;
                                                    $octane_order->save();
                                                }
                                            }
                                        }
                                }
                                else{
                                    if($reseller != null && $reseller->tenant_id != "admin2"){
                                        tenancy()->initialize($reseller->tenant_id);
                                        $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                        
                                        $tenant_service->call_forwarding = $data['call_forwarding'];
                                        $tenant_service->call_forward_number = $data['call_forwarding_number'];
                                        $tenant_service->update_access_sent = 0;
                                        $tenant_service->save();
                                        
                                        tenancy()->initialize($reseller->tenant_id);
                                        $service_log = ServicesLog::where('order_id',$order->service_id)->first();
                                        $service_log->status = 'Completed';
                                        tenancy()->end();
                                    }
        
                                    tenancy()->initialize("admin2");
                                    $admin_mobile_service->call_forwarding = $data['call_forwarding'];
                                    $admin_mobile_service->call_forward_number = $data['call_forwarding_number'];
                                    $admin_mobile_service->update_access_sent = 0;
                                    $admin_mobile_service->save();
                                    
                                    tenancy()->initialize("admin2");
                                    $service_log = ServicesLog::where('order_id',$order->service_id)->first();
                                    $service_log->status = 'Completed';
                                    tenancy()->end();
        
                                    tenancy()->initialize($tenant);
                                    
                                    $order->status = "completed";
                                    $order->save();
        
                                    tenancy()->end();
                                }
                                
                            }
                            }elseif($order->action_type == "service-call-forwarding-change-msdn"){
                                if(isset($order->metadata)){
                                tenancy()->initialize("admin2");
                                $admin_mobile_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                $admin_buroflow_order = Order::where('order_id',$admin_mobile_service->mobile_service_id)->first();
                                $reseller = Reseller::where('id',$admin_mobile_service->reseller_id)->first();


                                $jsonString =  base64_decode($order->metadata);
                                $data = json_decode($jsonString, true);
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $tenant_service = MobileService::where('mobile_service_id',$order->service_id)->first();
                                    
                                    // $tenant_service->call_forwarding = $data['call_forwarding'];
                                    $tenant_service->call_forward_number = $data['call_forwarding_number'];
                                    $tenant_service->update_access_sent = 0;
                                    $tenant_service->save();
                                    
                                    tenancy()->initialize($reseller->tenant_id);
                                    $service_log = ServicesLog::where('order_id',$order->service_id)->first();
                                    $service_log->status = 'Completed';
                                    tenancy()->end();
                                }

                                tenancy()->initialize("admin2");
                                // $admin_mobile_service->call_forwarding = $data['call_forwarding'];
                                $admin_mobile_service->call_forward_number = $data['call_forwarding_number'];
                                $admin_mobile_service->update_access_sent = 0;
                                $admin_mobile_service->save();
                                
                                tenancy()->initialize("admin2");
                                $service_log = ServicesLog::where('order_id',$order->service_id)->first();
                                $service_log->status = 'Completed';
                                tenancy()->end();

                                tenancy()->initialize($tenant);
                                
                                $order->status = "completed";
                                $order->save();

                                tenancy()->end();
                            }
                            }

                        }elseif($value === "FAIL" || $value === "REJECTED"){
                            $trace_log = new OctaneTraceLog();
                            $trace_log->order_id = $service->order_id;
                            $trace_log->octane_order_id = $order->octane_order_id;
                            $trace_log->sim_card_code = "";
                            $trace_log->action_type = "SERVICE ACTION : ".$action;
                            // $trace_log->response = $response_return->orderQueryResponse->orderHistory->orderHistoryItem[sizeof($response_return->orderQueryResponse->orderHistory->orderHistoryItem) - 1]->errorDesc;
                            $trace_log->response = "Order rejected";
                            $trace_log->save();

                            $service->update_access_sent = 0;
                            $service->save();
							
                        	//Update order attempt
                            $order->attempt = $order->attempt+1;
                            $order->status = $value;
                            $order->save();
                        }elseif($value === "IN_PROG" || $value === "COMMITTED"){
                            //Do nothing, just wait
                        	$order->attempt = $order->attempt+1;
                            $order->save();
                        }else{
                        	//Update order attempt
                            $order->attempt = $order->attempt+1;
                        	$order->status = $value;
                            $order->save();
                        }
                    }
                }
                catch(\Exception $e)
                {
                    $this->info($e->getMessage()."    on line".$e->getLine());
                }
            }
        } catch (\Exception $th) {
             $this->error($th->getMessage(). ' in ' . $th->getFile() . ' on line ' . $th->getLine());
            //return $th;
        }
    }

    public function orderQuery($octane_order_id){
        try {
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
                    <orderId>'.$octane_order_id.'</orderId>
                </request>
            </ord:orderQuery>
            </soapenv:Body>
        </soapenv:Envelope>';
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
                    'value' => $element
                ];
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>"order get failed ",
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


    public function assignServiceBuSelcomm($order,$res_mobile_no,$access_token){
        $now = Carbon::now();


        // if($order->retail_package_id != 0 && $order->retail_package_option_id != 0) {
        //     $wholesale_package = WholesalePackage::find($order->wholesale_package_id);
        //     $wholesale_package_option = WholesalePackageOption::find($order->wholesale_package_option_id);

        //     $retail_package = RetailPackage::find($order->retail_package_id);
        //     $retail_package_option = RetailPackageOption::find($order->retail_package_option_id);
        //     // $plans = [
        //     //     '{
        //     //         "Id": '.$wholesale_package->wholesale_package_code.',
        //     //         "OptionId": '.$wholesale_package_option->wholesale_package_option_code.'
        //     //     },
        //     //     {
        //     //         "Id": '.$retail_package->retail_package_code.',
        //     //         "OptionId": '.$retail_package_option->retail_package_option_code.'
        //     //     }'
        //     // ];
        // }else{
        //     $wholesale_package = WholesalePackage::find($order->wholesale_package_id);
        //     $wholesale_package_option = WholesalePackageOption::find($order->wholesale_package_option_id);
        //     $plans = [
        //         '{
        //           "Id": '.$wholesale_package->wholesale_package_code.',
        //           "OptionId": '.$wholesale_package_option->wholesale_package_option_code.'
        //         }'
        //     ];
        // }


        $wholesale_package = WholesalePackage::find($order->wholesale_package_id);
        $wholesale_package_option = WholesalePackageOption::find($order->wholesale_package_option_id);

        $retail_package = RetailPackage::find($order->retail_package_id);
        $retail_package_option = RetailPackageOption::find($order->retail_package_option_id);

        //Choose ServiceTypeId for pool compatible/non-pool compatible packages
        $vendorProduct = $wholesale_package_option->getVendor($wholesale_package_option->vendor_inventory_id);

        if($vendorProduct !== null)
        {
            if ($vendorProduct->datapool === 1)
            {
                $service_type_id = 'TMDS';
            }
            else
            {
                $service_type_id = 'TMOB';
            }
        }
        else
        {
            $service_type_id = 'TMOB';
        }

        if($order->retail_package_id != 0 && $order->retail_package_option_id != 0){
            if($wholesale_package != null && $wholesale_package_option != null && $retail_package != null && $retail_package_option != null){
                $body = '{
                    "Activate": "CreateAsActivated",

                    "Addresses": [
                      {
                        "TypeId": "BA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      },
                      {
                        "TypeId": "CA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      },{
                        "TypeId": "DA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      }
                    ],
                    "Plans": [
                        {
                          "Id": '.$wholesale_package->wholesale_package_code.',
                          "OptionId": '.$wholesale_package_option->wholesale_package_option_code.'
                        },
                        {
                            "Id": '.$retail_package->retail_package_code.',
                            "OptionId": '.$retail_package_option->retail_package_option_code.'
                          }
                      ],
                    "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
                    "ContactCode": "'.$order->customer_id.'",
                    "ServiceTypeId":"'.$service_type_id.'",
                    "ServiceId": "'.$res_mobile_no.'"
                  }';
            }
        }else{
            if($wholesale_package != null && $wholesale_package_option != null){
                $body = '{
                    "Activate": "CreateAsActivated",

                    "Addresses": [
                      {
                        "TypeId": "BA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      },
                      {
                        "TypeId": "CA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      },{
                        "TypeId": "DA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      }
                    ],
                    "Plans": [
                        {
                          "Id": '.$wholesale_package->wholesale_package_code.',
                          "OptionId": '.$wholesale_package_option->wholesale_package_option_code.'
                        }
                      ],
                    "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
                    "ContactCode": "'.$order->customer_id.'",
                    "ServiceTypeId":"'.$service_type_id.'",
                    "ServiceId": "'.$res_mobile_no.'"
                  }';
            }
        }

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {



            $r = $client->request('POST', 'https://api.selcomm.com/Services/?api-version=1.2', [
                'body' => $body
            ]);
            $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }
    }

    public function assignServiceBWSelcomm($order,$res_mobile_no,$access_token){
        $now = Carbon::now();


        $wholesale_package = WholesalePackage::find($order->wholesale_package_id);
        $wholesale_package_option = WholesalePackageOption::find($order->wholesale_package_option_id);

        $retail_package = RetailPackage::find($order->retail_package_id);
        $retail_package_option = RetailPackageOption::find($order->retail_package_option_id);

        //Choose ServiceTypeId for pool compatible/non-pool compatible packages
        $vendorProduct = $wholesale_package_option->getVendor($wholesale_package_option->vendor_inventory_id);

        if($vendorProduct !== null)
        {
            if ($vendorProduct->datapool === 1)
            {
                $service_type_id = 'TMDS';
            }
            else
            {
                $service_type_id = 'TMOB';
            }
        }
        else
        {
            $service_type_id = 'TMOB';
        }

        if($order->retail_package_id != 0 && $order->retail_package_option_id != 0){
            if($wholesale_package != null && $wholesale_package_option != null && $retail_package != null && $retail_package_option != null){
                $body = '{
                    "Activate": "CreateAsActivated",

                    "Addresses": [
                      {
                        "TypeId": "BA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      },
                      {
                        "TypeId": "CA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      },{
                        "TypeId": "DA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      }
                    ],
                    "Plans": [
                        {
                          "Id": '.$wholesale_package->wholesale_package_code.',
                          "OptionId": '.$wholesale_package_option->wholesale_package_option_code.'
                        },
                        {
                            "Id": '.$retail_package->retail_package_code.',
                            "OptionId": '.$retail_package_option->retail_package_option_code.'
                          }
                      ],
                    "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
                    "ContactCode": "'.$order->reseller_id.'",
                    "ServiceTypeId":"'.$service_type_id.'",
                    "ServiceId": "'.$res_mobile_no.'"
                  }';
            }
        }else{
            if($wholesale_package != null && $wholesale_package_option != null){
                $body = '{
                    "Activate": "CreateAsActivated",

                    "Addresses": [
                      {
                        "TypeId": "BA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      },
                      {
                        "TypeId": "CA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      },{
                        "TypeId": "DA",
                          "Address1": "'.$order->end_user_address_line_one.'",
                          "Address2": "'.$order->end_user_address_line_two.'",
                          "Suburb": "'.$order->city.'",
                          "City": "'.$order->city.'",
                          "State": "'.$order->state.'",
                          "Postcode": "'.$order->postal_code.'",
                          "CountryCode": "AU",
                        "Validate": true
                      }
                    ],
                    "Plans": [
                        {
                          "Id": '.$wholesale_package->wholesale_package_code.',
                          "OptionId": '.$wholesale_package_option->wholesale_package_option_code.'
                        }
                      ],
                    "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
                    "ContactCode": "'.$order->reseller_id.'",
                    "ServiceTypeId":"'.$service_type_id.'",
                    "ServiceId": "'.$res_mobile_no.'"
                  }';
            }
        }

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            // $body = '{
            //     "Activate": "CreateAsActivated",

            //     "Addresses": [
            //       {
            //         "TypeId": "BA",
            //           "Address1": "'.$order->end_user_address_line_one.'",
            //           "Address2": "'.$order->end_user_address_line_two.'",
            //           "Suburb": "'.$order->city.'",
            //           "City": "'.$order->city.'",
            //           "State": "'.$order->state.'",
            //           "Postcode": "'.$order->postal_code.'",
            //           "CountryCode": "AU",
            //         "Validate": true
            //       }
            //     ],
            //     "Plans": '.$plans.',
            //     "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
            //     "ContactCode": "'.$order->reseller_id.'",
            //     "ServiceTypeId": "TMOB",
            //     "ServiceId": "'.$res_mobile_no.'"
            //   }';

            $r = $client->request('POST', 'https://api.selcomm.com/Services/?api-version=1.2', [
                'body' => $body
            ]);
            $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }
    }


    public function selcommBURefreshToken(){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Basic '.env('BU_BASIC_AUTH')
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $body = '"'.env('BU_ACCOUNT_PASSWORD').'"';


            $r = $client->request('POST', 'https://api.selcomm.com/authentication/Buroserv/SelcommUser/'.env('BU_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
            return $res;
        }

    }

    public function selcommBUAccessToken($refresh_token){
        // dd($refresh_token);
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$refresh_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {


            $r = $client->request('POST', 'https://api.selcomm.com/authentication/SelcommUser/Token/Access?api-version=3.1');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'access token error'
            ];
            return $res;
        }
    }

    public function getEsimDetails($line_seq_number)
    {
        try
        {
            $username = env('OCTANE_USERNAME');
            $password = env('OCTANE_PASSWORD');
            $cust_no = env('OCTANE_DEFAULT_CUSTNO');

            $response = Http::withBasicAuth($username, $password)
                            ->post(env('OCTANE_BASE_URL', 'https://benzine.telcoinabox.com:443/tiab').'/api/v1/mobile/resource/getEsimDetails', [
                                'requestType' => "SIM Details",
                                'custno' => $cust_no ,
                                'lineseqno'=> $line_seq_number
                            ]);

            if ($response->ok()) {
                $responseData = $response->json();

                if ($responseData['success'] == "true") {

                    return [
                        'resourceValue' => $responseData['simDetails']['resourceValue'],
                        'activationCode' => $responseData['simDetails']['activationCode']
                    ];
                } else {

                    return null;

                }
            } else {
                // Handle the case where the HTTP request was not successful
                return null;
            }

        }
        catch (\Exception $e)
        {
            return null;
        }


    }

    public function SelcommServiceDetails($account_number,$service_number,$access_token)
    {
        // dd($access_token.$account_number.$service_number);
        $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$access_token
             ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
                $r = $client->request('GET', 'https://api.selcomm.com/Services/Accounts/'.$account_number.'/Search?SearchString='.$service_number.'&SkipRecords=0&TakeRecords=20&api-version=1.2');
                $response = $r->getBody()->getContents();
        // dd($response);
                $array = json_decode($response, true);
                
                    // $serviceReference = isset($array[1]['ServiceReference']) ? $array[1]['ServiceReference'] : null;

                $res= [
                    'success'=>1,
                    'body'=>$array[0]
                ];
        // dd($res);
                return $res;
        } catch (\Exception $e) {
        
            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
        
            return $res;
        }
    }

    public function selcommBWRefreshToken(){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Basic '.env('BW_BASIC_AUTH')
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $body = '"'.env('BW_ACCOUNT_PASSWORD').'"';

                $r = $client->request('POST', 'https://api.selcomm.com/authentication/BuroservWH/SelcommUser/'.env('BW_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
            return $res;
        }

    }

    public function selcommBWAccessToken($refresh_token){
        // dd($refresh_token);
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$refresh_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
                $r = $client->request('POST', 'https://api.selcomm.com/authentication/SelcommUser/Token/Access?api-version=3.1');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'access token error'
            ];
            return $res;
        }
    }
    
    public function callforwarding_msdn($lineSeqNo,$call_forward_number,$callforward){
        try {
                if (substr($call_forward_number, 0, 1) === '0') {
                    $number =substr($call_forward_number, 1);
                } else {
                    $number = $call_forward_number;
                }
                if($callforward == false){
                    $number = '101';
                }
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
                            <orderAction>CHANGE_WME_PROD_SETTING</orderAction>
                            <orderItems>
                            <wmeChangeProductSettingReqItem>
                                <lineSeqNo>'.$lineSeqNo.'</lineSeqNo>
                                <classCode>E0011</classCode>
                                <productCode>GCFU</productCode>
                                <settingCode>MSDN</settingCode>
                                <settingValue>61'.$number.'</settingValue>
                                <settings>MSDN=61'.$number.'</settings>
                            </wmeChangeProductSettingReqItem>
                            </orderItems>
                        </createRequest>
                    </ord:orderCreate>
                </soapenv:Body>
                </soapenv:Envelope>';
            curl_setopt_array($curl, array(
                CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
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

            return $response;
            } catch (\Throwable $th) {
                return $th;
            }
    }

}

