<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Http\Requests\OrderQueryRequest;
use App\Http\Requests\GetServiceDetailRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Models\Tenant;
use App\Models\OctaneTraceLog;
use App\Models\MobileService;
use App\Models\SelcommServiceOrder;
use App\Models\ResellerWholesalePackage;
use App\Models\RetailPackage;
use App\Models\WholesalePackage;
use App\Models\RetailPackageOption;
use App\Models\WholesalePackageOption;
use App\Models\SelcommTraceLog;
use App\Models\DataPool;
use App\Models\SimCard;
use App\Models\Reseller;
use SimpleXMLElement;
use Carbon\Carbon;
use App\Http\Requests\OctaneServiceDetailsRequest;
use GuzzleHttp\Client;
use App\Models\VendorProduct;
class AssignServiceToSelcommUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assign:selcommservices {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign Selcomm Services';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tenant = $this->argument('tenant');
        tenancy()->initialize($tenant);
        $selcomm_orders = SelcommServiceOrder::where('status', 'pending')
			    ->whereNull('service_reference')
        		->where('attempt', '<', 2)
			    ->orderBy('id', 'desc')
			    ->get();

        foreach ($selcomm_orders as $selcomm_order)
        {
            $order = Order::where('order_id',$selcomm_order->order_id)->first();

            if($order !== null)
            {
                $reseller = Reseller::where('id',$order->reseller_id)->first();
                $service = MobileService::where('mobile_service_id',$order->order_id )->first();
            }

            if($selcomm_order->is_bu  && $selcomm_order->action_type == "assign-service-bu-user" && $selcomm_order->attempt < 5)
            {
                //send BU request
                $refresh_token_response = $this->selcommBURefreshToken();
                if($refresh_token_response['success'] == 1)
                {
                    $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);

                    if($access_token_response['success'] == 1)
                    {
                     	$selcomm_order->attempt = $selcomm_order->attempt+1;
                        $selcomm_order->save();

                        $res = $this->assignServiceBuSelcomm($access_token_response['body'],$order,$service->mobile_number,$reseller);

                        if($res['success'] != 1){
                            if($selcomm_order->attempt < 5){
                                $selcomm_trace_log = new SelcommTraceLog();
                                $selcomm_trace_log->is_bu = true;
                                $selcomm_trace_log->contact_code = $order->customer_id;
                                $selcomm_trace_log->order_id = $order->order_id;
                                $selcomm_trace_log->action_type = 'assign-service-bu-user';
                                $selcomm_trace_log->response = $res['body'];
                                $selcomm_trace_log->save();

                                // $selcomm_order->attempt = $selcomm_order->attempt+1;
                                // $selcomm_order->save();
                            }

                        }else{

                            // SET Overrride Charge
                            $refresh_token_response = $this->selcommBURefreshToken();
                            if($refresh_token_response['success'] == 1)
                            {
                                $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
                                if($access_token_response['success'] == 1)
                                {
                                    if($order->retails_discount_mrc_dollar != 0 && $order->retails_discount_mrc_dollar != null){
                                         $this->info('Override dollar started');
                                        $override_res = $this->setChangeOverrideBuSelcomm($access_token_response['body'],$order,$res['body']['ServiceReference'],"dollar");
                                        if($override_res['success'] != 1){
                                            $selcomm_trace_log = new SelcommTraceLog();
                                            $selcomm_trace_log->is_bu = true;
                                            $selcomm_trace_log->contact_code = $order->customer_id;
                                            $selcomm_trace_log->order_id = $order->order_id;
                                            $selcomm_trace_log->action_type = 'set-override-charges';
                                            $selcomm_trace_log->response = $override_res['body'];
                                            $selcomm_trace_log->metadata = $override_res['req_body'];

                                            $selcomm_trace_log->save();

                                        }
                                    }

                                    if($order->retails_discount_mrc_precentage != 0 && $order->retails_discount_mrc_precentage != null){

                                        $override_res = $this->setChangeOverrideBuSelcomm($access_token_response['body'],$order,$res['body']['ServiceReference'],"precentage");
                                        if($override_res['success'] != 1){
                                            $selcomm_trace_log = new SelcommTraceLog();
                                            $selcomm_trace_log->is_bu = true;
                                            $selcomm_trace_log->contact_code = $order->customer_id;
                                            $selcomm_trace_log->order_id = $order->order_id;
                                            $selcomm_trace_log->action_type = 'set-override-charges';
                                            $selcomm_trace_log->response = $override_res['body'];
                                            $selcomm_trace_log->metadata = $override_res['req_body'];

                                            $selcomm_trace_log->save();

                                        }
                                    }

                                }
                            }

                            $selcomm_order->status = "completed";
                            $selcomm_order->service_reference = $res['body']['ServiceReference'];
                            $selcomm_order->save();
                        }
                    }
                }

            }elseif($selcomm_order->is_bu  && $selcomm_order->action_type == "update-service-bu-user" && $selcomm_order->attempt < 2)
            {
                if(isset($selcomm_order->metadata)){
                    $jsonString =  base64_decode($selcomm_order->metadata);
                    $data = json_decode($jsonString, true);

                    $refresh_token_response = $this->selcommBURefreshToken();
                    if($refresh_token_response['success'] == 1)
                    {
                        $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
                        if($access_token_response['success'] == 1)
                        {
                            $selcomm_order->attempt = $selcomm_order->attempt+1;
                            $selcomm_order->save();

                            $res = $this->updateServiceBuSelcomm($access_token_response['body'],$service,$service->mobile_number,$reseller,$data['service_reference']);
                            if($res['success'] != 1){
                                if($selcomm_order->attempt < 5){
                                    $selcomm_trace_log = new SelcommTraceLog();
                                    $selcomm_trace_log->is_bu = true;
                                    $selcomm_trace_log->contact_code = $order->customer_id;
                                    $selcomm_trace_log->order_id = $order->order_id;
                                    $selcomm_trace_log->action_type = 'update-service-bu-user';
                                    $selcomm_trace_log->response = $res['body'];
                                    $selcomm_trace_log->save();

                                    // $selcomm_order->attempt = $selcomm_order->attempt+1;
                                    // $selcomm_order->save();
                                }



                            }else{
                                try
                                {
                                    $currentDate = Carbon::now();
                                    $currentDayOfMonth = $currentDate->day;
                                    //IF CHANGE EFFECTIVE DATE IS NOT ANIVERSSARY DATE ADD ONE OFF CHARGE WITH Retail PRICE
                                    if($data['effective_date'] != 'anniversary_date' && $currentDayOfMonth > 27)
                                    {
                                        $refresh_token_response = $this->selcommBURefreshToken();
                                        if($refresh_token_response['success'] == 1)
                                        {
                                            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
                                            if($access_token_response['success'] == 1)
                                            {

                                                $one_off_charge = $this->addOneOffChargeBuSelcomm($access_token_response['body'],$service,$service->mobile_number,$reseller,$data['service_reference']);
                                                if($one_off_charge['success'] != 1){
                                                    $selcomm_trace_log = new SelcommTraceLog();
                                                    $selcomm_trace_log->is_bu = true;
                                                    $selcomm_trace_log->contact_code = $order->customer_id;
                                                    $selcomm_trace_log->order_id = $order->order_id;
                                                    $selcomm_trace_log->action_type = 'add-one-off-charge-bu';
                                                    $selcomm_trace_log->response = $one_off_charge['body'];
                                                    $selcomm_trace_log->metadata = $one_off_charge['req_body'];

                                                    $selcomm_trace_log->save();

                                                }
                                            }
                                        }

                                    }
                                    $selcomm_order->status = "completed";
                                    $selcomm_order->service_reference = $res['body']['Id'];
                                    $selcomm_order->save();
                                }
                                catch (\Exception $e)
                                {
                                    $selcomm_order->status = "completed";
                                    //$selcomm_order->service_reference = $res['body']['Id'];
                                    $selcomm_order->save();
                                }
                            }
                        }
                    }
                }
            }

			if(!$selcomm_order->is_bu && $selcomm_order->action_type == "assign-service-bw-user" && $selcomm_order->attempt < 5)
            {
                //send BW Request
                if($order->wholesale_package_id != 0 && $order->wholesale_package_option_id != 0){
                    $refresh_token_response = $this->selcommBWRefreshToken();
                    if($refresh_token_response['success'] == 1){
                        $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                        if($access_token_response['success'] == 1){

                         	$selcomm_order->attempt = $selcomm_order->attempt+1;
                        	$selcomm_order->save();

                            $bw_res = $this->assignServiceBWSelcomm($order,$service->mobile_number,$access_token_response['body']);

                            if($bw_res['success'] != 1){
                                if($selcomm_order->attempt < 5){
                                    $selcomm_trace_log = new SelcommTraceLog();
                                    $selcomm_trace_log->is_bu = false;
                                    $selcomm_trace_log->contact_code = $order->reseller_id;
                                    $selcomm_trace_log->order_id = $order->order_id;
                                    $selcomm_trace_log->action_type = 'assign-service-bw-reseller';
                                    $selcomm_trace_log->response = $bw_res['body'];
                                    $selcomm_trace_log->save();


                                    // $selcomm_order->attempt = $selcomm_order->attempt+1;
                                    // $selcomm_order->save();
                                }

                            }else{
                                try
                                {
                                    //Assign Cost centre to the service if there any cost center in order
                                    if($order->cost_centre != null)
                                    {
                                        $assign_cost_res = $this->assignCostCentreBWSelcomm($order->cost_centre,$bw_res['body']['ServiceReference'],$access_token_response['body']);

                                        if($assign_cost_res['success'] != 1)
                                        {
                                            $selcomm_trace_log = new SelcommTraceLog();
                                            $selcomm_trace_log->is_bu = false;
                                            $selcomm_trace_log->contact_code = $order->reseller_id;
                                            $selcomm_trace_log->order_id = $order->order_id;
                                            $selcomm_trace_log->action_type = 'assign-cost-centre-bw';
                                            $selcomm_trace_log->response = $assign_cost_res['body'];
                                            $selcomm_trace_log->save();

                                        }

                                    }

                                    $selcomm_order->status = "completed";
                                    $selcomm_order->service_reference = $bw_res['body']['ServiceReference'];
                                    $selcomm_order->save();
                                }
                                catch (\Exception $e)
                                {
                                    $selcomm_order->status = "completed";
                                    $selcomm_order->service_reference = $bw_res['body']['ServiceReference'];
                                    $selcomm_order->save();

                                    $this->error("BW Cost Center Assign Exception:      ".$e->getMessage());
                                }

                            }
                        }
                    }
                }

            }
        	elseif(!$selcomm_order->is_bu && $selcomm_order->action_type == "update-service-bw-user" && $selcomm_order->attempt < 2)
            {
                if(isset($selcomm_order->metadata)){
                    //send BW Request
                    $jsonString =  base64_decode($selcomm_order->metadata);
                    $data = json_decode($jsonString, true);
                if($order->wholesale_package_id != 0 && $order->wholesale_package_option_id != 0){
                    $refresh_token_response = $this->selcommBWRefreshToken();
                    if($refresh_token_response['success'] == 1){
                        $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                        if($access_token_response['success'] == 1){

                         	$selcomm_order->attempt = $selcomm_order->attempt+1;
                        	$selcomm_order->save();

                            $bw_res = $this->updateServiceBWSelcomm($service,$service->mobile_number,$access_token_response['body'],$data['service_reference']);

                            if($bw_res['success'] != 1){
                                if($selcomm_order->attempt < 5){
                                    $selcomm_trace_log = new SelcommTraceLog();
                                    $selcomm_trace_log->is_bu = false;
                                    $selcomm_trace_log->contact_code = $order->reseller_id;
                                    $selcomm_trace_log->order_id = $order->order_id;
                                    $selcomm_trace_log->action_type = 'update-service-bw-reseller';
                                    $selcomm_trace_log->response = $bw_res['body'];
                                    $selcomm_trace_log->save();


                                    // $selcomm_order->attempt = $selcomm_order->attempt+1;
                                    // $selcomm_order->save();
                                }

                            }else{
                                try
                                {
                                	$currentDate = Carbon::now();
                                    $currentDayOfMonth = $currentDate->day;
                                    //IF CHANGE EFFECTIVE DATE IS NOT ANIVERSSARY DATE ADD ONE OFF CHARGE WITH WHOLESALE PRICE
                                    if($data['effective_date'] != 'anniversary_date' && $currentDayOfMonth != 27)
                                    {
                                        $refresh_token_response = $this->selcommBWRefreshToken();
                                        if($refresh_token_response['success'] == 1)
                                        {
                                            $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                                            if($access_token_response['success'] == 1)
                                            {
                                                $one_off_charge = $this->addOneOffChargeBwSelcomm($service,$service->mobile_number,$reseller,$data['service_reference'],$access_token_response['body']);
                                                if($one_off_charge['success'] != 1){
                                                    $selcomm_trace_log = new SelcommTraceLog();
                                                    $selcomm_trace_log->is_bu = false;
                                                    $selcomm_trace_log->contact_code = $order->customer_id;
                                                    $selcomm_trace_log->order_id = $order->order_id;
                                                    $selcomm_trace_log->action_type = 'add-one-off-charge-bw';
                                                    $selcomm_trace_log->response = $one_off_charge['body'];
                                                    $selcomm_trace_log->metadata = $one_off_charge['req_body'];

                                                    $selcomm_trace_log->save();

                                                }
                                            }
                                        }

                                    }

                                    $selcomm_order->status = "completed";
                                    $selcomm_order->service_reference = $bw_res['body']['Id'];
                                    $selcomm_order->save();
                                }
                                catch (\Exception $e)
                                {
                                    $selcomm_order->status = "completed";
                                    //$selcomm_order->service_reference = $bw_res['body']['Id'];
                                    $selcomm_order->save();
                                }
                            }
                        }
                    }
                }
                }
            }
            //terminate BU service
            if($selcomm_order->is_bu  && $selcomm_order->action_type == "terminate-service-bu-user" && $selcomm_order->attempt < 5)
            {
                if(isset($selcomm_order->metadata))
                {
                    $refresh_token_response = $this->selcommBURefreshToken();
                    if($refresh_token_response['success'] == 1)
                    {
                        $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
                        if($access_token_response['success'] == 1)
                        {
                            $jsonString =  base64_decode($selcomm_order->metadata);
                            $data = json_decode($jsonString, true);

                        	$selcomm_order->attempt = $selcomm_order->attempt+1;
                        	$selcomm_order->save();

                         $service_reference = $data['service_reference'] ?? $data['ServiceReference'] ?? null;

						if ($service_reference !== null) {

                            $res = $this->terminateServiceBuSelcomm($access_token_response['body'],$service,$service->mobile_number,$reseller,$service_reference,$selcomm_order->disconnected_date);

                        	if($res['success'] != 1){
                                if($selcomm_order->attempt < 5){
                                    $selcomm_trace_log = new SelcommTraceLog();
                                    $selcomm_trace_log->is_bu = true;
                                    $selcomm_trace_log->contact_code = $order->customer_id;
                                    $selcomm_trace_log->order_id = $order->order_id;
                                    $selcomm_trace_log->action_type = 'terminate-service-bu-user';
                                    $selcomm_trace_log->response = $res['body'];
                                    $selcomm_trace_log->save();

                                    // $selcomm_order->attempt = $selcomm_order->attempt+1;
                                    // $selcomm_order->save();
                                }

                            }else{

                                $selcomm_order->status = "completed";
                                $selcomm_order->service_reference = $res['body']['Id'];
                                $selcomm_order->save();
                            }
                        }
                        }
                    }

                }
            }

            //terminate BW service

            if(!$selcomm_order->is_bu && $selcomm_order->action_type == "terminate-service-bw-user" && $selcomm_order->attempt < 5)
            {
                if(isset($selcomm_order->metadata)){
                    //send BW Request
                    $jsonString =  base64_decode($selcomm_order->metadata);
                    $data = json_decode($jsonString, true);

                if($order->wholesale_package_id != 0 && $order->wholesale_package_option_id != 0){
                    $refresh_token_response = $this->selcommBWRefreshToken();
                    if($refresh_token_response['success'] == 1){
                        $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                        if($access_token_response['success'] == 1){

                         	$selcomm_order->attempt = $selcomm_order->attempt+1;
                        	$selcomm_order->save();

                        $service_reference = $data['service_reference'] ?? $data['ServiceReference'] ?? null;

						if ($service_reference !== null) {
    							$bw_res = $this->terminateServiceBWSelcomm($service, $service->mobile_number, $access_token_response['body'], $service_reference,$selcomm_order->disconnected_date,$reseller);
                            if($bw_res['success'] != 1){
                                if($selcomm_order->attempt < 5){
                                    $selcomm_trace_log = new SelcommTraceLog();
                                    $selcomm_trace_log->is_bu = false;
                                    $selcomm_trace_log->contact_code = $order->reseller_id;
                                    $selcomm_trace_log->order_id = $order->order_id;
                                    $selcomm_trace_log->action_type = 'terminate-service-bw-reseller';
                                    $selcomm_trace_log->response = $bw_res['body'];
                                    $selcomm_trace_log->save();
                                }

                            }else{
                                $selcomm_order->status = "completed";
                                $selcomm_order->service_reference = $bw_res['body']['Id'];
                                $selcomm_order->save();
                            }
                        }
                        }
                    }
                }
                }
            }

            //terminate BW Datapool service

            if(!$selcomm_order->is_bu && $selcomm_order->action_type == "terminate-dp-service-bw" && $selcomm_order->attempt < 5)
            {
                if(isset($selcomm_order->metadata))
                {
                    //send BW Request
                    $jsonString =  base64_decode($selcomm_order->metadata);
                    $data = json_decode($jsonString, true);

                    $refresh_token_response = $this->selcommBWRefreshToken();
                    if($refresh_token_response['success'] == 1){
                        $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                        if($access_token_response['success'] == 1){

                            $selcomm_order->attempt = $selcomm_order->attempt+1;
                            $selcomm_order->save();

                            $bw_res = $this->terminateDatapoolServiceBWSelcomm($access_token_response['body'],$data['service_reference']);

                            if($bw_res['success'] != 1){
                                if($selcomm_order->attempt < 5){
                                    $selcomm_trace_log = new SelcommTraceLog();
                                    $selcomm_trace_log->is_bu = false;
                                    $selcomm_trace_log->contact_code = $order->reseller_id;
                                    $selcomm_trace_log->order_id = $order->order_id;
                                    $selcomm_trace_log->action_type = 'terminate-dp-service-bw';
                                    $selcomm_trace_log->response = $bw_res['body'];
                                    $selcomm_trace_log->save();


                                    // $selcomm_order->attempt = $selcomm_order->attempt+1;
                                    // $selcomm_order->save();
                                }

                            }else{
                                $selcomm_order->status = "completed";
                                $selcomm_order->service_reference = $bw_res['body']['Id'];
                                $selcomm_order->save();
                            }
                        }
                    }

                }
            }

         	//Add service to Pool in Selcomm BW
            if(!$selcomm_order->is_bu && $selcomm_order->action_type == "add-parent-datapool" && $selcomm_order->attempt < 5)
            {
                if(isset($selcomm_order->metadata))
                {
                    //send BW Request
                    $jsonString =  base64_decode($selcomm_order->metadata);
                    $data = json_decode($jsonString, true);

                    $refresh_token_response = $this->selcommBWRefreshToken();
                    if($refresh_token_response['success'] == 1){
                        $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                        if($access_token_response['success'] == 1){

                            $selcomm_order->attempt = $selcomm_order->attempt+1;
                            $selcomm_order->save();

                            $bw_res = $this->addToPoolSelcommBW($access_token_response['body'],$data['service_reference'],$data['parent_datapool_reference']);

                            if($bw_res['success'] != 1){
                                if($selcomm_order->attempt < 5){
                                    $selcomm_trace_log = new SelcommTraceLog();
                                    $selcomm_trace_log->is_bu = false;
                                    $selcomm_trace_log->contact_code = $order->reseller_id;
                                    $selcomm_trace_log->order_id = $order->order_id;
                                    $selcomm_trace_log->action_type = 'add-parent-datapool';
                                    $selcomm_trace_log->response = $bw_res['body'];
                                    $selcomm_trace_log->save();


                                    // $selcomm_order->attempt = $selcomm_order->attempt+1;
                                    // $selcomm_order->save();
                                }

                            }else{
                                $selcomm_order->status = "completed";
                                //$selcomm_order->service_reference = $bw_res['body']['Id'];
                                $selcomm_order->save();
                            }
                        }
                    }

                }
            }

            //Change service parent Pool in Selcomm BW
            if(!$selcomm_order->is_bu && $selcomm_order->action_type == "change-parent-datapool" && $selcomm_order->attempt < 5)
            {
                if(isset($selcomm_order->metadata))
                {
                    //send BW Request
                    $jsonString =  base64_decode($selcomm_order->metadata);
                    $data = json_decode($jsonString, true);

                    $refresh_token_response = $this->selcommBWRefreshToken();
                    if($refresh_token_response['success'] == 1){
                        $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                        if($access_token_response['success'] == 1){

                            $selcomm_order->attempt = $selcomm_order->attempt+1;
                            $selcomm_order->save();

                            $bw_res = $this->addToPoolSelcommBW($access_token_response['body'],$data['service_reference'],$data['parent_datapool_reference']);

                            if($bw_res['success'] != 1){
                                if($selcomm_order->attempt < 5){
                                    $selcomm_trace_log = new SelcommTraceLog();
                                    $selcomm_trace_log->is_bu = false;
                                    $selcomm_trace_log->contact_code = $order->reseller_id;
                                    $selcomm_trace_log->order_id = $order->order_id;
                                    $selcomm_trace_log->action_type = 'change-parent-datapool';
                                    $selcomm_trace_log->response = $bw_res['body'];
                                    $selcomm_trace_log->save();


                                    // $selcomm_order->attempt = $selcomm_order->attempt+1;
                                    // $selcomm_order->save();
                                }

                            }else{
                                $selcomm_order->status = "completed";
                                //$selcomm_order->service_reference = $bw_res['body']['Id'];
                                $selcomm_order->save();
                            }
                        }
                    }

                }
            }

            //Remove service from Pool in Selcomm BW
            if(!$selcomm_order->is_bu && $selcomm_order->action_type == "remove-parent-datapool" && $selcomm_order->attempt < 5)
            {
                if(isset($selcomm_order->metadata))
                {
                    //send BW Request
                    $jsonString =  base64_decode($selcomm_order->metadata);
                    $data = json_decode($jsonString, true);

                    $refresh_token_response = $this->selcommBWRefreshToken();
                    if($refresh_token_response['success'] == 1){
                        $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                        if($access_token_response['success'] == 1){

                            $selcomm_order->attempt = $selcomm_order->attempt+1;
                            $selcomm_order->save();

                            $bw_res = $this->removeFromPoolSelcommBW($access_token_response['body'],$data['service_reference']);

                            if($bw_res['success'] != 1){
                                if($selcomm_order->attempt < 5){
                                    $selcomm_trace_log = new SelcommTraceLog();
                                    $selcomm_trace_log->is_bu = false;
                                    $selcomm_trace_log->contact_code = $order->reseller_id;
                                    $selcomm_trace_log->order_id = $order->order_id;
                                    $selcomm_trace_log->action_type = 'remove-parent-datapool';
                                    $selcomm_trace_log->response = $bw_res['body'];
                                    $selcomm_trace_log->save();


                                    // $selcomm_order->attempt = $selcomm_order->attempt+1;
                                    // $selcomm_order->save();
                                }

                            }else{
                                $selcomm_order->status = "completed";
                               //$selcomm_order->service_reference = $bw_res['body']['Id'];
                                $selcomm_order->save();
                            }
                        }
                    }

                }
            }

            if($selcomm_order->action_type == "assign-datapool-service-bw-user" && $selcomm_order->attempt <5)
            {
                //Send BW Request to Create a Datapool Service
                $refresh_token_response = $this->selcommBWRefreshToken();
                if($refresh_token_response['success'] == 1){
                    $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                    if($access_token_response['success'] == 1){
                        $datapool = DataPool::where('order_id',$selcomm_order->order_id)->first();

                        if($datapool !== null)
                        {
                         	$selcomm_order->attempt = $selcomm_order->attempt+1;
                        	$selcomm_order->save();

                            $bw_res = $this->assignDatapoolServiceBWSelcomm($selcomm_order,$access_token_response['body'],$datapool);

                            if($bw_res['success'] != 1){
                                if($selcomm_order->attempt < 5){
                                    $selcomm_trace_log = new SelcommTraceLog();
                                    $selcomm_trace_log->is_bu = false;
                                    $selcomm_trace_log->contact_code = $datapool->reseller_id;
                                    $selcomm_trace_log->order_id = $datapool->order_id;
                                    $selcomm_trace_log->action_type = 'assign-datapool-service-bw-user';
                                    $selcomm_trace_log->response = $bw_res['body'];
                                    $selcomm_trace_log->save();


                                    // $selcomm_order->attempt = $selcomm_order->attempt+1;
                                    // $selcomm_order->save();
                                }

                            }else{
                                $selcomm_order->status = "completed";
                                $selcomm_order->service_reference = $bw_res['body']['ServiceReference'];
                                $selcomm_order->save();
                            }
                        }

                    }
                }
            }
        }
    }

    public function addOneOffChargeBuSelcomm($access_token,$service,$res_mobile_no,$reseller,$service_reference){

        try
        {
            $now = Carbon::now();

            //$wholesale_package = WholesalePackage::find($service->wholesale_package_id);
            //$wholesale_package_option = WholesalePackageOption::find($service->wholesale_package_option_id);
            $retail_package = RetailPackage::find($service->retail_package_id);
            $retail_package_option = RetailPackageOption::find($service->retail_package_option_id);

            if($retail_package != null && $retail_package_option != null){
            // $vendor_product = VendorProduct::find($wholesale_package_option->vendor_inventory_id);

                //     $body = '{
                //        "DefinitionId": "MISC",
                //        "To": "'.Carbon::now()->addMonthNoOverflow()->startOfMonth()->format('Y-m-d\TH:i:s.v\Z').'",
                //        "From": "'.Carbon::now()->format('Y-m-d\TH:i:s.v\Z').'",
                //        "Amount": '.$retail_package_option->price.',
                //        "UnitPrice": '.$retail_package_option->price.',
                //        "InvoiceDescription": "Mobile Plan Change"
                //    }';
                $endOfMonth = Carbon::now()->endOfMonth()->setHour(23)->setMinute(59)->setSecond(59);
                $body = '{
                    "DefinitionId": "MISC",
                    "To": "'.$endOfMonth->format('Y-m-d\TH:i:s.v\Z').'",
                    "From": "'.Carbon::now()->format('Y-m-d\TH:i:s.v\Z').'",
                    "Amount": '.$retail_package_option->price.',
                    "UnitPrice": '.$retail_package_option->price.',
                    "InvoiceDescription": "Mobile Plan Change"
                }';

            $this->info("BU :      ".$body);
            }else{
                $body = '{}';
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

                $r = $client->request('POST', 'https://api.selcomm.com/Charges/Profiles/Services/'.$service_reference.'?api-version=1.3', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                  $this->info("BU res :      ".$response);
                    $array = json_decode($response, true);
                    // dd($array);
                    $res= [
                        'success'=>1,
                        'body'=>$array,
                        'req_body'=>$body,
                    ];
                    return $res;
        } catch (\Exception $e) {
                     $this->info("BU err :      ".$e->getMessage());
            $res =[
                'success'=>0,
                'body'=>$e,
                'req_body'=>$body,
            ];
            return $res;
        }
    }

    public function addOneOffChargeBwSelcomm($service,$res_mobile_no,$reseller,$service_reference,$access_token){

        try
        {
            $now = Carbon::now();

            $wholesale_package = WholesalePackage::find($service->wholesale_package_id);
            $wholesale_package_option = WholesalePackageOption::find($service->wholesale_package_option_id);
            //$retail_package = RetailPackage::find($service->retail_package_id);
            //$retail_package_option = RetailPackageOption::find($service->retail_package_option_id);

            if($wholesale_package != null && $wholesale_package_option != null){
            // $vendor_product = VendorProduct::find($wholesale_package_option->vendor_inventory_id);

                    // $body = '{
                    //    "DefinitionId": "A002",
                    //    "To": "'.Carbon::now()->addMonthNoOverflow()->startOfMonth()->format('Y-m-d\TH:i:s.v\Z').'",
                    //    "From": "'.Carbon::now()->format('Y-m-d\TH:i:s.v\Z').'",
                    //    "Amount": '.$wholesale_package_option->price.',
                    //    "UnitPrice": '.$wholesale_package_option->price.',
                    //    "InvoiceDescription": "Mobile Plan Change"
                    // }';
                    $endOfMonth = Carbon::now()->endOfMonth()->setHour(23)->setMinute(59)->setSecond(59);

                    $body = '{
                    "DefinitionId": "A002",
                    "To": "'.$endOfMonth->format('Y-m-d\TH:i:s.v\Z').'",
                    "From": "'.Carbon::now()->format('Y-m-d\TH:i:s.v\Z').'",
                    "Amount": '.$wholesale_package_option->price.',
                    "UnitPrice": '.$wholesale_package_option->price.',
                    "InvoiceDescription": "Mobile Plan Change"
                    }';

            $this->error("BW Add :      ".$body);
            }else{
                $body = '{}';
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

                $r = $client->request('POST', 'https://api.selcomm.com/Charges/Profiles/Services/'.$service_reference.'?api-version=1.3', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                    $this->error("BW res :      ".$response);
                    $array = json_decode($response, true);
                    // dd($array);
                    $res= [
                        'success'=>1,
                        'body'=>$array,
                        'req_body'=>$body,
                    ];
                    return $res;
        } catch (\Exception $e) {
                  $this->error("BW err :      ".$e->getMessage());
            $res =[
                'success'=>0,
                'body'=>$e,
                'req_body'=>$body,
            ];
            return $res;
        }
    }

    public function setChangeOverrideBuSelcomm($access_token,$order,$service_reference,$type){
        try
        {
            $now = Carbon::now();

            $wholesale_package_option = WholesalePackageOption::find($order->wholesale_package_option_id);

            $retail_package = RetailPackage::find($order->retail_package_id);
            $retail_package_option = RetailPackageOption::find($order->retail_package_option_id);

            //Choose ServiceTypeId for pool compatible/non-pool compatible packages
            $vendorProduct = $wholesale_package_option->getVendor($wholesale_package_option->vendor_inventory_id);
            if($retail_package != null && $retail_package_option != null){
                // $vendor_product = VendorProduct::find($wholesale_package_option->vendor_inventory_id);

                $last_price = number_format($order->retails_discount_mrc_dollar, 2);
                if($type  == "dollar"){
                    $body = '{
                        "ChargeDefinitionId": "TMOB",
                        "Price": '.$last_price.',
                        "MarkUp": 0,
                        "ChargeOverrideDescription": "Special price for User",
                        "From": "'.Carbon::now()->format('Y-m-d').'",
                        "PlanId": '.$retail_package->retail_package_code.',
                        "PlanOptionId": '.$retail_package_option->retail_package_option_code.',
                        "TerminateOnPlanChange": false
                    }';
                }

                if($type  == "precentage"){
                    //$discount_amount = ($retail_package_option->price * $order->retails_discount_mrc_precentage) / 100;
                    //$after_discount_price = $retail_package_option->price - $discount_amount;
                    $markup = round((float) $order->retails_discount_mrc_precentage);
                    $price = number_format($retail_package_option->price, 2);
                    $body = '{
                        "ChargeDefinitionId": "TMOB",
                        "Price": '.$price.',
                        "MarkUp": '.$markup.',
                        "ChargeOverrideDescription": "Special price for User",
                        "From": "'.Carbon::now()->format('Y-m-d').'",
                        "PlanId": '.$retail_package->retail_package_code.',
                        "PlanOptionId": '.$retail_package_option->retail_package_option_code.',
                        "TerminateOnPlanChange": false
                    }';

                }

            }else{
                $body = '{}';
            }
$this->info('BU Override Body: '.$body);
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$access_token
            ];
            $client = new Client(
                [
                    'headers' => $headers
                ]
            );

                $r = $client->request('POST', 'https://api.selcomm.com/Charges/PriceOverrides/Services/'.$service_reference.'?api-version=1.3', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
             $this->info('BU Override response: '.$response);
                    $array = json_decode($response, true);
                    // dd($array);
                    $res= [
                        'success'=>1,
                        'body'=>$array,
                        'req_body'=>$body,
                    ];
                    return $res;
        } catch (\Exception $e) {
       $this->info('BU Override Error: '.$e->getMessage());
            $res =[
                'success'=>0,
                'body'=>$e,
                'req_body'=>$body,
            ];
            return $res;
        }
    }


    public function assignServiceBuSelcomm($access_token,$order,$res_mobile_no,$reseller){

        try
        {
            $now = Carbon::now()->subMinutes(60);

            $wholesale_package_option = WholesalePackageOption::find($order->wholesale_package_option_id);

            $retail_package = RetailPackage::find($order->retail_package_id);
            $retail_package_option = RetailPackageOption::find($order->retail_package_option_id);

            //Choose ServiceTypeId for pool compatible/non-pool compatible packages
            $vendorProduct = $wholesale_package_option->getVendor($wholesale_package_option->vendor_inventory_id);

            $label = $order->end_user_name ?? $order->city ?? '';
        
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
                if($retail_package != null && $retail_package_option != null){

                                                // $body = '{
                        //     "Activate": "CreateAsActivated",

                        //     "Addresses": [
                        //     {
                        //         "TypeId": "IP",
                        //         "Address1": "'.$order->end_user_address_line_one.'",
                        //         "Address2": "'.$order->end_user_address_line_two.'",
                        //         "Suburb": "'.$order->city.'",
                        //         "City": "'.$order->city.'",
                        //         "State": "'.$order->state.'",
                        //         "Postcode": "'.$order->postal_code.'",
                        //         "CountryCode": "AU",
                        //         "Validate": true
                        //     }

                        //     ],
                        //     "Plans": [
                        //         {
                        //             "Id": '.$retail_package->retail_package_code.',
                        //             "OptionId": '.$retail_package_option->retail_package_option_code.'
                        //         }
                        //     ],
                        //     "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
                        //     "ContactCode": "'.$order->customer_id.'",
                        //     "ServiceTypeId":"'.$service_type_id.'",
                        //     "ServiceId": "'.$res_mobile_no.'",
                        //     "BusinessUnitCode": "'.$reseller->business_unit_code.'"
                        // }';

                        $body = '{
                            "Activate": "CreateAsActivated",

                            "Addresses": [
                            {
                                "TypeId": "IP",
                                "Address1": "'.$order->end_user_address_line_one.'",
                                "Address2": "'.$order->end_user_address_line_two.'",
                                "Suburb": "'.$order->city.'",
                                "State": "'.$order->state.'",
                                "Postcode": "'.$order->postal_code.'",
                                "CountryCode": "AU",
                                "Validate": true
                            }

                            ],
                            "Plans": [
                                {
                                    "Id": '.$retail_package->retail_package_code.',
                                    "OptionId": '.$retail_package_option->retail_package_option_code.'
                                }
                            ],
                			"UserLabel": "' . $res_mobile_no . ' - ' . $label . '",
                            "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
                            "ContactCode": "'.$order->customer_id.'",
                            "ServiceTypeId":"'.$service_type_id.'",
                            "ServiceId": "'.$res_mobile_no.'",
                            "BusinessUnitCode": "'.$reseller->business_unit_code.'"
                        }';

               $this->error('BU Assign: '.$res_mobile_no.'  -  '.$body);                }
            }else{
                $body = '{}';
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

                $r = $client->request('POST', 'https://api.selcomm.com/Services/?api-version=1.2', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                        $this->error('BU  Res: '.$response);
                    $array = json_decode($response, true);
                    // dd($array);
                    $res= [
                        'success'=>1,
                        'body'=>$array
                    ];
                    return $res;
        } catch (\Exception $e) {
             $this->error('BU Error: '.$e->getMessage());
            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }
    }

    public function updateServiceBuSelcomm($access_token,$service,$res_mobile_no,$reseller,$service_reference){

        try
        {
            $dueDate = Carbon::now()->addMonthNoOverflow()->startOfMonth()->setHour(00)->setMinute(00)->setSecond(00);

            $retail_package = RetailPackage::find($service->retail_package_id);
            $retail_package_option = RetailPackageOption::find($service->retail_package_option_id);


            if($service->retail_package_id != 0 && $service->retail_package_option_id != 0){
                if($retail_package != null && $retail_package_option != null){
                    $body = '{
                        "BulkApply": "no",
                        "CancelFuturePlanChanges": "no",
                        "PlanId": '.$retail_package->retail_package_code.',
                        "PlanOptionId": '.$retail_package_option->retail_package_option_code.',
                        "Due": "'.$dueDate->format('Y-m-d\TH:i:s.v\Z').'",
                        "Note": "Service plan Change",
                        "OverridePlanChangeFee": 0,
                        "SetPlanChange": true,
                        "ReprocessUsage": true,
                        "ProcessSAE": true,
                        "ApplyOneOffCharges": true,
                        "ForceChange": true
                    }';

                }
            }else{
                $body = '{}';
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


                $r = $client->request('POST', 'https://api.selcomm.com/Services/'.$service_reference.'/PlanChanges?api-version=1.2', [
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
$this->error($e);
            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }
    }

    public function updateServiceBWSelcomm($service,$res_mobile_no,$access_token,$service_reference){

        try
        {
            $dueDate = Carbon::now()->addMonthNoOverflow()->startOfMonth()->setHour(00)->setMinute(00)->setSecond(00);


            $wholesale_package = WholesalePackage::find($service->wholesale_package_id);
            $wholesale_package_option = WholesalePackageOption::find($service->wholesale_package_option_id);

                if($wholesale_package != null && $wholesale_package_option != null){
                    $body = '{
                        "BulkApply": "no",
                        "CancelFuturePlanChanges": "no",
                        "PlanId": '.$wholesale_package->wholesale_package_code.',
                        "PlanOptionId": '.$wholesale_package_option->wholesale_package_option_code.',
                        "Due": "'.$dueDate->format('Y-m-d\TH:i:s.v\Z').'",
                        "Note": "Service plan Change",
                        "OverridePlanChangeFee": 0,
                        "SetPlanChange": true,
                        "ReprocessUsage": true,
                        "ProcessSAE": true,
                        "ApplyOneOffCharges": true,
                        "ForceChange": true
                    }';
                }else{
                    $body = '{}';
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

                $r = $client->request('POST', 'https://api.selcomm.com/Services/'.$service_reference.'/PlanChanges?api-version=1.2', [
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


    public function terminateServiceBuSelcomm($access_token,$service,$res_mobile_no,$reseller,$service_reference,$date){

        try
        {

          	$currentDate = Carbon::now();

            if($date!=null){
                $effectiveDate=Carbon::parse($date);
            }
            else{
                $currentDate = Carbon::now();
                $currentDayOfMonth = $currentDate->day;
                if($reseller->retail_billing == "no"){
                    if ($currentDayOfMonth > 27)
                    {
                        $effectiveDate = $currentDate->addMonthNoOverflow()->startOfMonth()->addDays(26);
                    }
                    else
                    {
                        $effectiveDate = $currentDate->startOfMonth()->addDays(26);
                    }

                    $disconnect_date=$effectiveDate->format('Y-m-d\TH:i:s.v\Z');
                }
                elseif($reseller->retail_billing == "yes"){
                   	$lastDayOfMonth = $currentDate->copy()->endOfMonth()->day;
                    if ($currentDayOfMonth >27)
                    {
                        $effectiveDate = $currentDate->addMonthNoOverflow()->startOfMonth()->endOfMonth();
                    }
                    else
                    {
                        $effectiveDate = $currentDate->endOfMonth();
                    }

                	$effectiveDate->setTime(23, 59, 00);
                    $disconnect_date=$effectiveDate->format('Y-m-d\TH:i:s.v\Z');
                }
            }

            $retail_package = RetailPackage::find($service->retail_package_id);
            $retail_package_option = RetailPackageOption::find($service->retail_package_option_id);


            if($service->retail_package_id != 0 && $service->retail_package_option_id != 0){
                if($retail_package != null && $retail_package_option != null){
                    $body = '{
                        "BulkApply": "no",
                        "PlanId": '.$retail_package->retail_package_code.',
                        "OptionId": '.$retail_package_option->retail_package_option_code.',
                        "TerminationDateTime": "'.$effectiveDate->format('Y-m-d\TH:i:s.v\Z').'",
                        "SetTermination": true,
                        "CreditFutureCharges": true,
                        "InvoiceFutureChargesNow": true,
                        "UnloadFutureUsage": true,
                        "EventTriggers": true,
                        "CancelEvents": true,
                        "IgnoreErrors": true,
                        "Reschedule": false
                    }';
                }
            }else{
                $body = '{}';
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


                $r = $client->request('POST', 'https://api.selcomm.com/Services/'.$service_reference.'/Terminations?api-version=1.2', [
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

    public function terminateServiceBWSelcomm($service,$res_mobile_no,$access_token,$service_reference,$date,$reseller){
        try
        {
            $currentDate = Carbon::now();
            if($date!=null){
                $effectiveDate=Carbon::parse($date);
            }
            else{
                $currentDate = Carbon::now();
                $currentDayOfMonth = $currentDate->day;

                if ($currentDayOfMonth > 27)
                {
                    $effectiveDate = $currentDate->addMonthNoOverflow()->startOfMonth()->addDays(26);
                }
                else
                {
                    $effectiveDate = $currentDate->startOfMonth()->addDays(26);
                }
                    $disconnect_date=$effectiveDate->format('Y-m-d\TH:i:s.v\Z');

            }



            $wholesale_package = WholesalePackage::find($service->wholesale_package_id);
            $wholesale_package_option = WholesalePackageOption::find($service->wholesale_package_option_id);

                if($wholesale_package != null && $wholesale_package_option != null){
                    $body = '{
                        "BulkApply": "no",
                        "PlanId": '.$wholesale_package->wholesale_package_code.',
                        "OptionId": '.$wholesale_package_option->wholesale_package_option_code.',
                        "TerminationDateTime": "'.$effectiveDate->format('Y-m-d\TH:i:s.v\Z').'",
                        "SetTermination": true,
                        "CreditFutureCharges": true,
                        "InvoiceFutureChargesNow": true,
                        "UnloadFutureUsage": true,
                        "EventTriggers": true,
                        "CancelEvents": true,
                        "IgnoreErrors": true,
                        "Reschedule": false
                    }';
                }else{
                    $body = '{}';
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

            $r = $client->request('POST', 'https://api.selcomm.com/Services/'.$service_reference.'/Terminations?api-version=1.2', [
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

 	public function terminateDatapoolServiceBWSelcomm($access_token,$service_reference){
        try
        {
            $currentDate = Carbon::now();

            $currentDayOfMonth = $currentDate->day;

            if ($currentDayOfMonth >= 27)
            {
                $effectiveDate = $currentDate->addMonthNoOverflow()->startOfMonth()->addDays(26);
            }
            else
            {
                $effectiveDate = $currentDate->startOfMonth()->addDays(26);
            }

            $plan_id = 4286;
            $option_id = 1;

            $body = '{
                "BulkApply": "no",
                "PlanId": '.$plan_id.',
                "OptionId": '.$option_id.',
                "TerminationDateTime": "'.$effectiveDate->format('Y-m-d\TH:i:s.v\Z').'",
                "SetTermination": true,
                "CreditFutureCharges": true,
                "InvoiceFutureChargesNow": true,
                "UnloadFutureUsage": true,
                "EventTriggers": true,
                "CancelEvents": true,
                "IgnoreErrors": true,
                "Reschedule": false
            }';


            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$access_token
            ];
            $client = new Client(
                [
                    'headers' => $headers
                ]
            );

            $r = $client->request('POST', 'https://api.selcomm.com/Services/'.$service_reference.'/Terminations?api-version=1.2', [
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
        try
        {
            $now = Carbon::now()->subMinutes(60);

        $reseller = Reseller::find($order->reseller_id);

        $wholesale_package = WholesalePackage::find($order->wholesale_package_id);
        $wholesale_package_option = WholesalePackageOption::find($order->wholesale_package_option_id);

        //Choose ServiceTypeId for pool compatible/non-pool compatible packages
        $vendorProduct = $wholesale_package_option->getVendor($wholesale_package_option->vendor_inventory_id);
        
		$label = $order->end_user_name ?? $order->city ?? '';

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

            if($wholesale_package != null && $wholesale_package_option != null){


//    $body = '{
            //         "Activate": "CreateAsActivated",

            //         "Addresses": [
            //           {
            //             "TypeId": "CA",
            //               "Address1": "'.$order->end_user_address_line_one.'",
            //               "Address2": "'.$order->end_user_address_line_two.'",
            //               "Suburb": "'.$order->city.'",
            //               "City": "'.$order->city.'",
            //               "State": "'.$order->state.'",
            //               "Postcode": "'.$order->postal_code.'",
            //               "CountryCode": "AU",
            //             "Validate": true
            //           },{
            //             "TypeId": "DA",
            //               "Address1": "'.$order->end_user_address_line_one.'",
            //               "Address2": "'.$order->end_user_address_line_two.'",
            //               "Suburb": "'.$order->city.'",
            //               "City": "'.$order->city.'",
            //               "State": "'.$order->state.'",
            //               "Postcode": "'.$order->postal_code.'",
            //               "CountryCode": "AU",
            //             "Validate": true
            //           }
            //         ],
            //         "Plans": [
            //             {
            //               "Id": '.$wholesale_package->wholesale_package_code.',
            //               "OptionId": '.$wholesale_package_option->wholesale_package_option_code.'
            //             }
            //           ],
            //         "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
            //         "ContactCode": "'.$reseller->reseller_billing_account_no.'",
            //         "ServiceTypeId":"'.$service_type_id.'",
            //         "ServiceId": "'.$res_mobile_no.'",
            //         "BusinessUnitCode": "BU"
            //       }';

            $body = '{
                "Activate": "CreateAsActivated",

                "Addresses": [
                  {
                    "TypeId": "CA",
                      "Address1": "'.$order->end_user_address_line_one.'",
                      "Address2": "'.$order->end_user_address_line_two.'",
                      "Suburb": "'.$order->city.'",
                      "State": "'.$order->state.'",
                      "Postcode": "'.$order->postal_code.'",
                      "CountryCode": "AU",
                    "Validate": true
                  },{
                    "TypeId": "DA",
                      "Address1": "'.$order->end_user_address_line_one.'",
                      "Address2": "'.$order->end_user_address_line_two.'",
                      "Suburb": "'.$order->city.'",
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
                "UserLabel": "' . $res_mobile_no . ' - ' . $label . '",
                "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
                "ContactCode": "'.$reseller->reseller_billing_account_no.'",
                "ServiceTypeId":"'.$service_type_id.'",
                "ServiceId": "'.$res_mobile_no.'",
                "BusinessUnitCode": "BU"
              }';

            }else{
                $body = '{}';
            }

        $this->error('BW : '.$res_mobile_no.'  -  '.$body);

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );

        $r = $client->request('POST', 'https://api.selcomm.com/Services/?api-version=1.2', [
            'body' => $body
        ]);
        $response = $r->getBody()->getContents();
                $this->error('BW  Res: '.$response);

            $array = json_decode($response, true);
            // dd($array);
            $res= [
                'success'=>1,
                'body'=>$array,
                'req_body'=>$body
            ];
            return $res;


        } catch (\Exception $e) {
                    $this->error('BW Error: '.$e->getMessage());
            $res =[
                'success'=>0,
                'body'=>$e,
                'req_body'=>$body,
            ];
            return $res;
        }

    }

	public function assignCostCentreBWSelcomm($cost_centre_ref,$service_ref,$access_token){
        try
        {
            $now = Carbon::now();

            $body = '{
                        "Note": "new service cost centre assignment"
                    } ';


            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$access_token
            ];

            $client = new Client(
                [
                    'headers' => $headers
                ]
            );

            $r = $client->request('POST', 'https://api.selcomm.com/CostCenters/'.$cost_centre_ref.'/Services/'.$service_ref.'/Assignments?api-version=1.2', [
                'body' => $body
            ]);

            $response = $r->getBody()->getContents();

                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array,
                    'req_body'=>$body
                ];
                return $res;


        } catch (\Exception $e) {
                    $this->error('BW cost centre api exception: '.$e->getMessage());
            $res =[
                'success'=>0,
                'body'=>$e,
                'req_body'=>$body,
            ];
            return $res;
        }

    }

     public function assignDatapoolServiceBWSelcomm($selcomm_order,$access_token,$datapool)
     {
        try
        {

            $now = Carbon::now();

            $reseller = Reseller::find($datapool->reseller_id);

            if(isset($selcomm_order) && $selcomm_order !== null && $datapool !== null)
            {
                $plan_id = 4286;

                $body = '{
                    "Activate": "CreateAsActivated",
                    "Plans": [
                        {
                            "Id": '.$plan_id.',
                            "OptionId": 1
                        }
                        ],
                    "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
                    "ContactCode": "'.$reseller->reseller_billing_account_no.'",
                    "ServiceTypeId": "TMDP",
                    "ServiceId": "0'.$datapool->service_no.'",
                    "UserLabel": "'.$datapool->datapool_id.'-'.$datapool->description.'",
                    "BusinessUnitCode": "BU"
                    }';

                $headers = [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer '.$access_token
                ];
                $client = new Client(
                    [
                        'headers' => $headers
                    ]
                );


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
            }
        }
        catch (\Exception $e)
        {

            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }

    }

 	//Add or Change to Pool in Selcomm BW
    public function addToPoolSelcommBW($access_token,$child_service_ref,$parent_service_ref)
    {
        try
        {

            // $body = '{
            //             "ParentServiceId":"'.$parent_service_ref.'"
            //         }';

        $body = '{ "ParentServiceId":' . $parent_service_ref . ' }';

        //$this->error($body.'       '.$child_service_ref);

            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$access_token
            ];
            $client = new Client(
                [
                    'headers' => $headers
                ]
            );


            $r = $client->request('POST', 'https://api.selcomm.com/Services/'.$child_service_ref.'/ParentService?api-version=1.2', [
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
        }
        catch (\Exception $e)
        {
$this->error('add service to pool error:  '. $e->getmessage());
            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }
    }

    //Remove Service from Pool BW
    public function removeFromPoolSelcommBW($access_token,$child_service_ref)
    {
        try
        {

            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$access_token
            ];
            $client = new Client(
                [
                    'headers' => $headers
                ]
            );


            $r = $client->request('DELETE', 'https://api.selcomm.com/Services/'.$child_service_ref.'/ParentService?api-version=1.2');
            $response = $r->getBody()->getContents();

                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        }
        catch (\Exception $e)
        {
$this->error('remove service from pool error:  '. $e->getmessage());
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

}
