<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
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
use App\Models\SimCard;
use SimpleXMLElement;
use Carbon\Carbon;
use App\Http\Requests\OctaneServiceDetailsRequest;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Models\SimBatchOrder;
use Illuminate\Support\Facades\Mail;
use App\Models\Reseller;


class CompleteOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:complete {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically set Complete orders';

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

            $orders = Order::where('order_status','order-lodged')
                ->with('customer')
                ->with('reseller')
                ->with('wholesalepackage')
                ->with('wholesalepackageoption')
                ->with('portingdetails')
                ->orderBy('id', 'desc')->get();
                // $orders = Order::where('id','48')
                // ->with('customer')
                // ->with('reseller')
                // ->with('wholesalepackage')
                // ->with('wholesalepackageoption')
                // ->with('portingdetails')
                // ->orderBy('id', 'desc')->get();
                // dd($orders);
            foreach ($orders as $order)
            {
                try
                {
                    // dd($order->octane_order_id);
                    if($order->portingdetails != null){
                        $element = $this->orderQuery($order->octane_order_id);

                        if($element['errorCode']==0)
                        {
  
                            foreach ($element['value']->orderQueryResponse->internalStatus as $e2) {
                                $value = (string) $e2;
                                break;
                            }
                            if($value === "COMPLETE" || $value === "Completed" )
                            {
                                foreach ($element['value']->orderQueryResponse->orderItems->wmePortInReqItem->msn as $e3)
                                {
                                    $res_mobile_no = (string) $e3;
                                    break;
                                }
                                // $is_exists_mobile_service= MobileService::where('mobile_number',$res_mobile_no)->first();
                            	$is_exists_mobile_service = MobileService::where('mobile_number', $res_mobile_no)
                                         ->where('status', 'active')
                                         ->first();
                                if($is_exists_mobile_service == null)
                                {
                                    $serviceDetailResponse = $this->getServiceDetails($res_mobile_no);

                                    if($serviceDetailResponse['error_code'] === 0)
                                    {
                                        foreach ($serviceDetailResponse['data']->Instances->Instance->serviceNumberDetail->lineSeqno as $e4)
                                        {
                                            $res_line_seq_number = (string) $e4;
                                            // break; 2026-07-17 Removed the break line becouse the api sequence has been updated. Need to get the last instance line SQ.
                                        }

                                        if($order->sim_type == "eSIM"){
                                            $element = $this->esimResources($res_line_seq_number);

                                            if($element != null){

                                                $sim_nbr = $element;
                                            }else{

                                                $sim_nbr = null;
                                            }


                                        }
                                        else{

                                            $sim_nbr = $order->sim_card_code;
                                        }


                                        $mobileService = new MobileService();
                                        $mobileService->mobile_service_id = $order->order_id;
                                        $mobileService->company_id = $order->company_id;
                                        $mobileService->vendor_id = $order->vendor_id;
                                        $mobileService->vendor_account_id = $order->vendor_account_id;
                                        $mobileService->vendor_product_id = $order->vendor_product_id;
                                        $mobileService->reseller_id = $order->reseller_id;
                                        $mobileService->wholesale_package_id = $order->wholesale_package_id;
                                        $mobileService->wholesale_package_option_id = $order->wholesale_package_option_id;
                                        $mobileService->retail_account_id = $order->customer_id;
                                        $mobileService->retail_package_id = $order->retail_package_id;
                                        $mobileService->retail_package_option_id = $order->retail_package_option_id;
                                        //$mobileService->datapool_id = $order->data_pool_id;
                                        $mobileService->retail_discount_MRC_dollar = $order->retails_discount_mrc_dollar;
                                        $mobileService->retail_discount_MRC_percentage = $order->retails_discount_mrc_precentage;
                                        $mobileService->order_id = $order->order_id;
                                        $mobileService->simcard_id = $order->simcard_id;
                                        $mobileService->cost_centre = $order->cost_centre;
                                        $mobileService->end_user_name = $order->end_user_name;
                                        $mobileService->mobile_number = $res_mobile_no;
                                        $mobileService->lineSeqNo = $res_line_seq_number;
                                        $mobileService->service_address_line_1 = $order->end_user_address_line_one;
                                        $mobileService->service_address_line_2 = $order->end_user_address_line_two;
                                        $mobileService->city = $order->city;
                                        $mobileService->country = $order->country;
                                        $mobileService->state = $order->state;
                                        $mobileService->cost_centre_name = $order->cost_centre_name;
                                        $mobileService->postal_code = $order->postal_code;
                                        $mobileService->unit_type = $order->unit_type;
                                        $mobileService->unit_no = $order->unit_no;
                                        $mobileService->street_no = $order->street_no;
                                        $mobileService->street_name = $order->street_name;
                                        $mobileService->street_type = $order->street_type;
                                        $mobileService->end_user_email = $order->end_user_email;
                                        $mobileService->sim_card_code = $sim_nbr;
                                        $mobileService->outgoing_call = 1;
                                        $mobileService->voice_mail = 1;
                                        $mobileService->international_call = 1;
                                        $mobileService->user_date_of_birth = $order->end_user_date_of_birth;

                                        $mobileService->service_status='Active';
                                        $mobileService->wholesale_package_option_id = $order->wholesale_package_option_id;

                                        //Update mobile service for pool compatible packages(datapool add pending)
                                        if($order->data_pool_id !== null)
                                        {
                                            $mobileService->background_job_status = 'Plan-Changed-Add-Pending';
                                            $mobileService->background_job_datapool_id  = $order->data_pool_id;
                                        }
                                        $mobileService->datapool_id = null;
                                        $mobileService->save();

                                        //Update the simcard table with allocated it
                                        // $simcard = SimCard::find($order->simcard_id);
                                        $simcard = SimCard::where('sim_card_code',$sim_nbr)->first();
                                        if($simcard !== null)
                                        {
                                            $simcard->mobile_number = $res_mobile_no;
                                        	$simcard->status = 'Allocated';
                                            $simcard->save();
                                        }
                                        else{
                                            //$last_batch_order_id = SimBatchOrder::latest()->first()->id;
                                            $lastBatchOrder = SimBatchOrder::latest()->first();
                                            $last_batch_order_id = $lastBatchOrder ? $lastBatchOrder->id : 0;
                                            $simcard_new = new SimCard();
                                            $simcard_new->puk_code = rand(100000, 999999);
                                            $simcard_new->sim_card_code = $sim_nbr;
                                            $simcard_new->batch_number = $last_batch_order_id+1;
                                            $simcard_new->mobile_number = $res_mobile_no;
                                            $simcard_new->status = 'Allocated';
                                            $simcard_new->shipvia_id = 1;
                                            $simcard_new->reseller_id = $order->reseller_id;;
                                            $simcard_new->company_id = 1;
                                            $simcard_new->save();
                                        }


                                        // Update order_status column
                                        $order->order_status = "completed";
                                        $order->mobile_number= $res_mobile_no;


                                        //update order sim card code
                                        $order->sim_card_code = $sim_nbr;

                                        //Update order rejection reason to null
                                        $order->rejection_reason = null;
                                        $order->save();

                                        if($tenant == "admin2"){
                                            $reseller = Reseller::where('id', $order->reseller_id)->first();
                                            $tenantId = $reseller->tenant_id;
                                            if($tenantId == 'nbnservices'){
                                                return;
                                            }else{
                                                //CREATE A SELCOMM SERVICE ORDERs RECORD BOTH RESELLER AND USER
                                                if($order->customer_id != null && $order->customer_id != 0)
                                                {
                                                    $selcom_service_order = new SelcommServiceOrder();
                                                    $selcom_service_order->service_id = $order->order_id;
                                                    $selcom_service_order->order_id = $order->order_id;
                                                    $selcom_service_order->action_type = 'assign-service-bu-user';
                                                    $selcom_service_order->status = 'pending';
                                                    $selcom_service_order->attempt = 0;
                                                    $selcom_service_order->response = "";
                                                    $selcom_service_order->metadata = "";
                                                    $selcom_service_order->contact_code = $order->customer_id;
                                                    $selcom_service_order->is_bu = true;
                                                    $selcom_service_order->save();
                                                }

                                                $selcom_service_order = new SelcommServiceOrder();
                                                $selcom_service_order->service_id = $order->order_id;
                                                $selcom_service_order->order_id = $order->order_id;
                                                $selcom_service_order->action_type = 'assign-service-bw-user';
                                                $selcom_service_order->status = 'pending';
                                                $selcom_service_order->attempt = 0;
                                                $selcom_service_order->response = "";
                                                $selcom_service_order->metadata = "";
                                                $selcom_service_order->contact_code = $order->reseller_id;
                                                $selcom_service_order->is_bu = false;
                                                $selcom_service_order->save();
                                            }
                                        }


                                    }
                                }


                            }
                            elseif($value === "FAIL" || $value === "REJECTED")
                            {
                                // $simcard = SimCard::find($order->simcard_id);
                                $trace_log = new OctaneTraceLog();
                                $trace_log->order_id = $order->order_id;
                                $trace_log->octane_order_id = $order->octane_order_id;
                                $trace_log->sim_card_code = $order->sim_card_code;
                                $trace_log->action_type = "MOBILE SERVICE ORDER COMPLETE";
                                // $trace_log->response = $response_return->orderQueryResponse->orderHistory->orderHistoryItem[sizeof($response_return->orderQueryResponse->orderHistory->orderHistoryItem) - 1]->errorDesc;
                                $trace_log->response = "order rejected";
                                $trace_log->save();

                                // $order->order_status = "rejected";
                                // $order->mobile_number= "N/A";
                                // $order->save();

                    			//set status to pending and free up sim and update rejected reason
                                //get error description
                                $errorDesc = $this->getErrorDescription($element);
								if($errorDesc){
                            	$reject_order = Order::select('orders.order_id', 'users.name', 'users.email', 'resellers.reseller_name', 'resellers.reseller_tel_no')
                                    ->join('users', 'orders.created_by_id', '=', 'users.id')
                                    ->join('resellers', 'orders.reseller_id', '=', 'resellers.id')
                                    ->where('orders.order_id', $order->order_id)
                                    ->first();
                                
								if($reject_order != null){
                                 $maildata = [
                                    "email" => $reject_order->email,
                                    "title" => 'Order Rejected',
                                ];

                                Mail::send('orders.reject_email', [
                                    'reject_order' => $reject_order,
                                    'reject_reason' => $errorDesc // Make sure $errorDesc is defined
                                ], function ($message) use ($maildata) {
                                    $message->to($maildata["email"])
                                        ->subject($maildata["title"]);
                                });
                                }
                               
                                }
                                $order->order_status = "pending";
                                $order->rejection_reason = $errorDesc;
                            	$order->simcard_id = 0;
                                $order->mobile_number= "N/A";
                                $order->save();
								
                            	$simcard = SimCard::where('sim_card_code', $order->sim_card_code)->first();

                                if ($simcard) {
                                    $simcard->status = 'Available';
                                    $simcard->mobile_number = 'N/A';
                                    $simcard->save();
                                }
                            
                            	// Update Qntrl card custom field
                            	//$this->updateQntrlCard($order->octane_order_id);
                            	$this->updateQntrlCard2($order);
                            }
                        }
                    }
                    else
                    {
                        $element = $this->orderQuery($order->octane_order_id);
       
                        foreach ($element['value']->orderQueryResponse->internalStatus as $e2)
                        {
                            $value = (string) $e2;
                            break;
                        }


                        if($element['errorCode']==0)
                        {
                            if($value === "COMPLETE" || $value === "Completed" )
                            {
                                foreach ($element['value']->orderQueryResponse->orderItems->wmeNewReqItem->msn as $e3)
                                {
                                    $res_mobile_no = (string) $e3;
                                    break;
                                }
     
                                $is_exists_mobile_service= MobileService::where('mobile_number',$res_mobile_no)->first();
                      
                                if($is_exists_mobile_service == null)
                                {

                                    $serviceDetailResponse = $this->getServiceDetails($res_mobile_no);


                                    if($serviceDetailResponse['error_code'] === 0)
                                    {
                                        foreach ($serviceDetailResponse['data']->Instances->Instance->serviceNumberDetail->lineSeqno as $e4)
                                        {
                                            $res_line_seq_number = (string) $e4;
                                            // break; 2026-07-17 Removed the break line becouse the api sequence has been updated. Need to get the last instance line SQ.
                                        }

                                        if($order->sim_type == "eSIM"){
                                            $element = $this->esimResources($res_line_seq_number);

                                            if($element != null){

                                                $sim_nbr = $element;
                                            }else{

                                                $sim_nbr = null;
                                            }


                                        }
                                        else{

                                            $sim_nbr = $order->sim_card_code;
                                        }

                                        $mobileService = new MobileService();
                                        $mobileService->mobile_service_id = $order->order_id;
                                        $mobileService->company_id = $order->company_id;
                                        $mobileService->vendor_id = $order->vendor_id;
                                        $mobileService->vendor_account_id = $order->vendor_account_id;
                                        $mobileService->vendor_product_id = $order->vendor_product_id;
                                        $mobileService->reseller_id = $order->reseller_id;
                                        $mobileService->wholesale_package_id = $order->wholesale_package_id;
                                        $mobileService->wholesale_package_option_id = $order->wholesale_package_option_id;
                                        $mobileService->retail_account_id = $order->customer_id;
                                        $mobileService->retail_package_id = $order->retail_package_id;
                                        $mobileService->retail_package_option_id = $order->retail_package_option_id;
                                        //$mobileService->datapool_id = $order->data_pool_id;
                                        $mobileService->retail_discount_MRC_dollar = $order->retails_discount_mrc_dollar;
                                        $mobileService->retail_discount_MRC_percentage = $order->retails_discount_mrc_precentage;
                                        $mobileService->order_id = $order->order_id;
                                        $mobileService->simcard_id = $order->simcard_id;
                                        $mobileService->sim_card_code = $sim_nbr;
                                        $mobileService->cost_centre = $order->cost_centre;
                                        $mobileService->end_user_name = $order->end_user_name;
                                        $mobileService->mobile_number = $res_mobile_no;
                                        $mobileService->lineSeqNo = $res_line_seq_number;
                                        $mobileService->service_address_line_1 = $order->end_user_address_line_one;
                                        $mobileService->service_address_line_2 = $order->end_user_address_line_two;
                                        $mobileService->city = $order->city;
                                        $mobileService->country = $order->country;
                                        $mobileService->state = $order->state;
                                        $mobileService->cost_centre_name = $order->cost_centre_name;
                                        $mobileService->postal_code = $order->postal_code;
                                        $mobileService->end_user_email = $order->end_user_email;
                                        $mobileService->outgoing_call = 1;
                                        $mobileService->voice_mail = 1;
                                        $mobileService->international_call = 1;
                                        $mobileService->user_date_of_birth = $order->end_user_date_of_birth;

                                        $mobileService->service_status='Active';
                                        $mobileService->wholesale_package_option_id = $order->wholesale_package_option_id;

                                        //Update mobile service for pool compatible packages(datapool add pending)
                                        if($order->data_pool_id !== null)
                                        {
                                            $mobileService->background_job_status = 'Plan-Changed-Add-Pending';
                                            $mobileService->background_job_datapool_id  = $order->data_pool_id;
                                        }
                                        $mobileService->datapool_id = null;
                                        $mobileService->save();

                                        //Update the simcard table with allocated it
                                        // $simcard = SimCard::find($order->simcard_id);
                                        $simcard = SimCard::where('sim_card_code',$sim_nbr)->first();
                                        if($simcard !== null){
                                            $simcard->mobile_number = $res_mobile_no;
                                        	$simcard->status = 'Allocated';
                                            $simcard->save();
                                        }
                                        else{
                                            //$last_batch_order_id = SimBatchOrder::latest()->first()->id;
                                            $lastBatchOrder = SimBatchOrder::latest()->first();
                                            $last_batch_order_id = $lastBatchOrder ? $lastBatchOrder->id : 0;
                                            $simcard_new = new SimCard();
                                            $simcard_new->puk_code = rand(100000, 999999);
                                            $simcard_new->sim_card_code = $sim_nbr;
                                            $simcard_new->batch_number = $last_batch_order_id+1;
                                            $simcard_new->mobile_number = $res_mobile_no;
                                            $simcard_new->status = 'Allocated';
                                            $simcard_new->shipvia_id = 1;
                                            $simcard_new->reseller_id = $order->reseller_id;;
                                            $simcard_new->company_id = 1;
                                            $simcard_new->save();
                                        }


                                        // Update order_status column
                                        $order->order_status = "completed";
                                        $order->mobile_number= $res_mobile_no;

                                        //update order sim card code
                                        $order->sim_card_code = $sim_nbr;

                                        //Update order rejection reason to null
                                        $order->rejection_reason = null;
                                        $order->save();


                                        if($tenant == "admin2"){
                                            $reseller = Reseller::where('id', $order->reseller_id)->first();
                                            $tenantId = $reseller->tenant_id;
                                            if($tenantId == 'nbnservices'){
                                                return;
                                            }else{

                                               //CREATE A SELCOMM SERVICE ORDERs RECORD BOTH RESELLER AND USER
                                            	if($order->customer_id != null && $order->customer_id != 0)
                                            	{
                                                	$selcom_service_order = new SelcommServiceOrder();
                                                	$selcom_service_order->service_id = $order->order_id;
                                                	$selcom_service_order->order_id = $order->order_id;
                                                	$selcom_service_order->action_type = 'assign-service-bu-user';
                                                	$selcom_service_order->status = 'pending';
                                                	$selcom_service_order->attempt = 0;
                                                	$selcom_service_order->response = "";
                                                	$selcom_service_order->metadata = "";
                                                	$selcom_service_order->contact_code = $order->customer_id;
                                                	$selcom_service_order->is_bu = true;
                                                	$selcom_service_order->save();
                                            	}

                                            	$selcom_service_order = new SelcommServiceOrder();
                                            	$selcom_service_order->service_id = $order->order_id;
                                            	$selcom_service_order->order_id = $order->order_id;
                                            	$selcom_service_order->action_type = 'assign-service-bw-user';
                                            	$selcom_service_order->status = 'pending';
                                            	$selcom_service_order->attempt = 0;
                                            	$selcom_service_order->response = "";
                                            	$selcom_service_order->metadata = "";
                                            	$selcom_service_order->contact_code = $order->reseller_id;
                                            	$selcom_service_order->is_bu = false;
                                            	$selcom_service_order->save();
                                            }

                                        }
                                    }

                                    // return response()->json(['success' => true, 'id' => 'Successfull']);
                                }

                            }elseif($value === "FAIL" || $value === "REJECTED" || $value === "Fail" || $value === "Rejected"){
                                // $simcard = SimCard::where('sim_card_code',$order->sim_card_code);
                                $trace_log = new OctaneTraceLog();
                                $trace_log->order_id = $order->order_id;
                                $trace_log->octane_order_id = $order->octane_order_id;
                                $trace_log->sim_card_code = $order->sim_card_code;
                                $trace_log->action_type = "MOBILE SERVICE ORDER COMPLETE";
                                // $trace_log->response = $response_return->orderQueryResponse->orderHistory->orderHistoryItem[sizeof($response_return->orderQueryResponse->orderHistory->orderHistoryItem) - 1]->errorDesc;
                                $trace_log->response = "order rejected";
                                $trace_log->save();


                                // $order->order_status = "rejected";
                                // $order->mobile_number= "N/A";
                                // $order->save();

                                //set status to pending and free up sim and update rejected reason
                                //get error description
                                $errorDesc = $this->getErrorDescription($element);
								
                            	if($errorDesc){
                            	$reject_order = Order::select('orders.order_id', 'users.name', 'users.email', 'resellers.reseller_name', 'resellers.reseller_tel_no')
                                    ->join('users', 'orders.created_by_id', '=', 'users.id')
                                    ->join('resellers', 'orders.reseller_id', '=', 'resellers.id')
                                    ->where('orders.order_id', $order->order_id)
                                    ->first();
                                
								if($reject_order != null){
                                 $maildata = [
                                    "email" => $reject_order->email,
                                    "title" => 'Order Rejected',
                                ];

                                Mail::send('orders.reject_email', [
                                    'reject_order' => $reject_order,
                                    'reject_reason' => $errorDesc // Make sure $errorDesc is defined
                                ], function ($message) use ($maildata) {
                                    $message->to($maildata["email"])
                                        ->subject($maildata["title"]);
                                });
                                }
                               
                                }
                                $order->mobile_number= "N/A";
                                $order->order_status = "pending";
                                $order->simcard_id = 0;
                                $order->rejection_reason = $errorDesc;
                                $order->save();

                                $simcard = SimCard::where('sim_card_code', $order->sim_card_code)->first();

                                if ($simcard) {
                                    $simcard->status = 'Available';
                                    $simcard->mobile_number = 'N/A';
                                    $simcard->save();
                                }
                            }
                        }
                    }
                }
                catch(\Exception $th)
                {
                    $this->error($th->getMessage(). ' in ' . $th->getFile() . ' on line ' . $th->getLine());
                }

            }

        } catch (\Throwable $th) {
            // dd($th);
            return $th;
        }
    }

 public function updateQntrlCard2($order)
        {
            $token = ZohoOauth::on('mysql')->orderBy('id', 'desc')->first();

            $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

            $cards = [];

            $response = Http::withHeaders([
                'Authorization' => $accessToken
            ])
            ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index=0&range=100&layout_id=31914000003282799');

            if ($response->successful()) {
                $return_cards = json_decode($response, true);

                foreach ($return_cards['job_list'] as $card) {
                    $cards[] = $card;
                }

            }

            $order_id = $order->order_id;

            //$order_id = 24861692;
            $number = substr($order_id, 0, -1);
            //$sim_number = $request->query('sim_number');
            $matching_card = null;

            foreach ($cards as $card) {
                if (isset($card['id']) && substr($card['id'], -7) === $number) {
                    $matching_card = $card;
                    break;
                }
            }

            if ($matching_card) {
                // Matching card found
                $jobID = $matching_card['id'];

            } else {
                // No matching card found
                $jobID = "123456789178974";
            }

            $data = [];
            $headers = [
                'Authorization' => $accessToken,
            ];


            $data = [
                'customfield_shorttext82' => 'yes'
            ];
            $queryString = http_build_query($data);

            $url = "https://orchestly.zoho.com/blueprint/api/buroserv/job/{$jobID}?{$queryString}";
            $response = Http::withHeaders($headers)->post($url, $data);
            $responseBody = $response->body();

            if ($response->successful()) {
                return response()->json(['message' => 'API call successful', 'card' => $card]);
            } else {

                return $this->handleCallbackTwo();
            }

            return response()->json(['error' => 'API call failed', 'message' => $response->body()], $response->status());
        }

	private function updateQntrlCard($jobID)
{
    // Fetch the latest token
    $token = ZohoOauth::on('mysql')->orderBy('id', 'desc')->first();
    if (!$token) {
        Log::error('Token not found');
        return response()->json(['error' => 'Token not found'], 404);
    }

    $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

    // Fetch job cards
    $cards = [];
    $response = Http::withHeaders([
        'Authorization' => $accessToken
    ])
    ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index=0&range=100&layout_id=31914000003282799');

    if ($response->successful()) {
        $return_cards = json_decode($response, true);

        foreach ($return_cards['job_list'] as $card) {
            $cards[] = $card;
        }
    } else {
        Log::error('Failed to fetch job cards, response: ' . $response->body());
        return response()->json(['error' => 'Failed to fetch job cards', 'message' => $response->body()], $response->status());
    }

    // Data to be updated
    $data = [
        'customfield_shorttext82' => 'yes'
    ];

    $headers = [
        'Authorization' => $accessToken,
    ];

    $queryString = http_build_query($data);
    $url = "https://orchestly.zoho.com/blueprint/api/buroserv/job/{$jobID}?{$queryString}";

    try {
        $response = Http::withHeaders($headers)->post($url, $data);
        if ($response->successful()) {
            Log::info("Qntrl card updated successfully for job ID {$jobID}");
            return response()->json(['message' => 'Qntrl card updated successfully']);
        } else {
            Log::error("Failed to update Qntrl card for job ID {$jobID}, response: " . $response->body());
            return response()->json(['error' => 'Failed to update Qntrl card', 'response' => $response->body()], $response->status());
        }
    } catch (\Exception $e) {
        Log::error('Error updating Qntrl card: ' . $e->getMessage());
        return response()->json(['error' => 'Exception occurred while updating Qntrl card', 'message' => $e->getMessage()], 500);
    }
}



    public function assignServiceBuSelcomm($order,$res_mobile_no){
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


        // $wholesale_package = WholesalePackage::find($order->wholesale_package_id);
        // $wholesale_package_option = WholesalePackageOption::find($order->wholesale_package_option_id);

        $retail_package = RetailPackage::find($order->retail_package_id);
        $retail_package_option = RetailPackageOption::find($order->retail_package_option_id);



        if($order->retail_package_id != 0 && $order->retail_package_option_id != 0){
            if($retail_package != null && $retail_package_option != null){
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
                            "Id": '.$retail_package->retail_package_code.',
                            "OptionId": '.$retail_package_option->retail_package_option_code.'
                          }
                      ],
                    "ConnectDatetime": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
                    "ContactCode": "'.$order->customer_id.'",
                    "ServiceTypeId": "TMOB",
                    "ServiceId": "'.$res_mobile_no.'"
                  }';
            }
        }

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.env('SELCOMM_BU_TOKEN')
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {



            $r = $client->request('POST', 'https://ua-api.selcomm.com/Services/?api-version=1.2', [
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
                    "ServiceTypeId": "TMOB",
                    "ServiceId": "'.$res_mobile_no.'"
                  }';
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

            $r = $client->request('POST', 'https://ua-api.selcomm.com/Services/?api-version=1.2', [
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


                $r = $client->request('POST', 'https://ua-api.selcomm.com/authentication/buroserv/SelcommUser/'.env('BU_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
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


                $r = $client->request('POST', 'https://ua-api.selcomm.com/authentication/SelcommUser/Token/Access?api-version=3.1');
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

    public function getServiceDetails($service_number){


        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:v3="http://v3.service.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <v3:getServiceDetail>
                  <login>
                  <password>'.env('OCTANE_PASSWORD').'</password>
                  <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <serviceDetail>
                     <serviceDetails>
                        <custno>'.env('OCTANE_DEFAULT_CUSTNO').'</custno>
                        <serviceNumber>'.$service_number.'</serviceNumber>
                     </serviceDetails>
                  </serviceDetail>
               </v3:getServiceDetail>
            </soapenv:Body>
            </soapenv:Envelope>';
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbServiceV3?wsdl',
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
            // dd($element->orderQueryResponse->orderItems->wmeNewReqItem->msn);
            // dd($element->errorCode);
            if($element->errorCode == 0 ){
                $res = [
                    "error_code" => 0,
                    "data" =>$element
                ];
                return $res;
            }else{
                $res = [
                    "error_code" =>1,
                    "data" => $element->errorMessage
                ];
                return $res;
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }



        // $soapWrapper = app(SoapWrapper::class);
        // $data = [
        //     'username' => env('OCTANE_USERNAME'),
        //     'password' => env('OCTANE_PASSWORD'),
        //     'custNo' => env('OCTANE_DEFAULT_CUSTNO'),
        //     'serviceNo' => $service_number,
        //     // 'order_id' => "155316"
        // ];


        // $serviceDetailsRequest = new OctaneServiceDetailsRequest($data);


        // $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbServiceV3?wsdl";


        // if(!$soapWrapper->has('UtbServiceV3')){
        //     $soapWrapper->add('UtbServiceV3', function ($utbservice) use ($endpoint){
        //         $utbservice
        //             ->wsdl($endpoint) // The WSDL endpoint
        //             ->trace(true);  // Optional: (parameter: true/false)
        //     });
        // }


        // $response = $soapWrapper->call('UtbServiceV3.getServiceDetail', [
        //     new \SoapVar($serviceDetailsRequest->getXmlBody(), XSD_ANYXML)
        // ]);

        // $response_return = $response->return;
        // // dd($response_return);

        // if($response_return->success && $response_return->errorCode === 0 ){
        //     $res = [
        //         "error_code" => 0,
        //         "data" =>$response_return->Instances->Instance->serviceNumberDetail->lineSeqno
        //     ];
        //     return $res;
        // }else{
        //     $res = [
        //         "error_code" => $response_return->errorCode,
        //         "data" => $response_return->errorMessage
        //     ];
        //     return $res;
        // }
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


                $r = $client->request('POST', 'https://ua-api.selcomm.com/authentication/buroservwh/SelcommUser/'.env('BW_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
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


                $r = $client->request('POST', 'https://ua-api.selcomm.com/authentication/SelcommUser/Token/Access?api-version=3.1');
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

    public function getErrorDescription($element)
    {
        try {
            $errorDesc = null;
            foreach ($element['value']->orderQueryResponse->orderHistory as $historyItem)
            {

                foreach ($historyItem as $item)
                {
                    if ((string)$item->action == 'STATUS_CHANGE' && (string)$item->internalStatus == 'REJECTED') {
                        $errorDesc = (string)$item->errorDesc;
                        break;
                    }
                }
            }

            if ($errorDesc)
            {
                return $errorDesc;
            }
            else
            {
                return 'Unknown reason';
            }
        }
        catch (\Exception $e)
        {
            return 'Unknown reason';
        }

    }

    public function esimResources($line_seq_number)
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

                    return $responseData['simDetails']['resourceValue'];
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

}
