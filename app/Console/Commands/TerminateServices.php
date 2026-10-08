<?php

namespace App\Console\Commands;

use App\Models\MobileService;
use App\Models\PortOut;
use App\Models\SelcommServiceOrder;
use App\Models\Reseller;
use App\Models\SimCard;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;
use SimpleXMLElement;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;
use App\Models\ServicesLog;

class TerminateServices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'service:terminate {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Service termination';

    /**
     * Execute the console command.
     *
     * @return int
     */
   public function handle()
	{
    $tenant = $this->argument('tenant');
    tenancy()->initialize("admin2");

    $services = PortOut::select('service_number', 'lineSeqNo','status','disconnected_date')
        ->where('status', 'pending')
        ->get();

    foreach ($services as $service) {
        try {
            $serviceNumber = (string) $service->service_number;
            if ($serviceNumber[0] !== '0') {
                $serviceNumber = '0' . $serviceNumber;
            }
            tenancy()->initialize("admin2");
    // dd($serviceNumber);

            $admin_mobile_service = MobileService::where('mobile_number', $serviceNumber)->whereIn('service_status', ['Active', 'Suspended'])->first();
            if($admin_mobile_service){
                $reseller = Reseller::where('id', $admin_mobile_service->reseller_id)->first();
                $admin_buroflow_order = MobileService::select('order_id')->where('mobile_number', $serviceNumber)->whereIn('service_status', ['Active', 'Suspended'])->first();
    // dd($serviceNumber);
                if ($admin_mobile_service->service_status != 'Terminated') {
                    // Service terminate
                       // dd($admin_mobile_service);
                tenancy()->initialize("admin2");
                
                    $completed_bu_selcomm_service_order = SelcommServiceOrder::where('status', 'completed')
                        ->where('order_id', $admin_mobile_service->order_id)
                        ->where('is_bu', true)
                        ->orderBy('id', 'asc')->first();
    // DD($completed_bu_selcomm_service_order);
                    $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status', 'completed')
                        ->where('order_id', $admin_mobile_service->order_id)
                        ->where('is_bu', false)
                        ->orderBy('id', 'asc')->first();
    // DD($completed_bw_selcomm_service_order);
    
                    if ($completed_bu_selcomm_service_order) {
                        $bu_metadata = [
                            "service_reference" => $completed_bu_selcomm_service_order->service_reference,
                        ];
                    tenancy()->initialize("admin2");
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
                        $bu_selcom_service_order->disconnected_date = $service->disconnected_date;
                        $bu_selcom_service_order->save();
                    }
    
                    if ($completed_bw_selcomm_service_order) {
                        $bw_metadata = [
                            "service_reference" => $completed_bw_selcomm_service_order->service_reference,
                        ];
                    tenancy()->initialize("admin2");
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
                        $bw_selcom_service_order->disconnected_date = $service->disconnected_date;
                        $bw_selcom_service_order->save();
                    }
                    else{
                        tenancy()->initialize("admin2");
                   // dd( $reseller->retail_billing);
                        if($reseller->retail_billing == "yes"){
                         
                            $refresh_token_response = $this->selcommBURefreshToken();
                            if($refresh_token_response['success'] == 1)
                            {
                                $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
    
                                if($access_token_response['success'] == 1){
                                $bu_metadata = $this->SelcommServiceDetails($admin_mobile_service->retail_account_id,$admin_mobile_service->mobile_number,$access_token_response['body']);
                                
                                tenancy()->initialize("admin2");
                                
                                $bu_json = json_encode($bu_metadata['body']);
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
                                $bu_selcom_service_order->disconnected_date = $service->disconnected_date;
                                $bu_selcom_service_order->save();
                                }
                            }
                            $refresh_token_response = $this->selcommBWRefreshToken();
                            if($refresh_token_response['success'] == 1)
                            {
                                $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
                                if($access_token_response['success'] == 1){
                                    $bw_metadata = $this->SelcommServiceDetails($reseller->reseller_billing_account_no,$admin_mobile_service->mobile_number,$access_token_response['body']);
                                    
                                tenancy()->initialize("admin2");
                                
                                    $bw_json = json_encode($bw_metadata['body']);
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
                                    $bw_selcom_service_order->disconnected_date = $service->disconnected_date;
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
                                    $bw_metadata = $this->SelcommServiceDetails($reseller->reseller_billing_account_no,$admin_mobile_service->mobile_number,$access_token_response['body']);
                                
                                    tenancy()->initialize("admin2");
                                
                                    $bw_json = json_encode($bw_metadata['body']);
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
                                    $bw_selcom_service_order->disconnected_date = $service->disconnected_date;
                                    $bw_selcom_service_order->save();
                                }
                            }
                        }
                    }
                    tenancy()->initialize("admin2");
                    $admin_mobile_service->service_status = 'Terminated';
                    $admin_mobile_service->save();
    
                    // SIM card terminate
                    $simCard = SimCard::where('sim_card_code', $admin_mobile_service->sim_card_code)->first();
                    if ($simCard) {
                        $simCard->status = 'Terminated';
                        $simCard->save();
                    }
                    
                    if ($reseller->tenant_id != 'admin2') {
                        tenancy()->initialize($reseller->tenant_id);
                        $tenant_mobile_service = MobileService::where('mobile_number', $serviceNumber)->whereIn('service_status', ['Active', 'Suspended'])->first();
                        if ($tenant_mobile_service) {
                            $tenant_mobile_service->service_status = 'Terminated';
                            $tenant_mobile_service->save();
    
                            // SIM card terminate
                            $simCard = SimCard::where('sim_card_code', $tenant_mobile_service->sim_card_code)->first();
                            if ($simCard) {
                                $simCard->status = 'Terminated';
                                $simCard->save();
                            }
                        }
                        tenancy()->end();
                    }
                }
            	
            	if($reseller->tenant_id != 'admin2'){
            	 	tenancy()->initialize($reseller->tenant_id);
                 	$service_log = new ServicesLog();
                 	$service_log->mobile_number = $service->service_number;
                 	$service_log->order_id =$admin_mobile_service->order_id;
                 	$service_log->action = 'terminated-by-port-out';
                 	$service_log->notes = 'Service Terminated by Port Out Report';
                 	$service_log->performed_by = $service->user;
                 	$service_log->performed_by_tenant = 'admin2';
                 	$service_log->save();

                 	tenancy()->initialize('admin2');
                 	$service_log = new ServicesLog();
                 	$service_log->mobile_number = $service->service_number;
                 	$service_log->order_id =$admin_mobile_service->order_id;
                 	$service_log->action = 'terminated-by-port-out';
                 	$service_log->notes = 'Service Terminated by Port Out Report';
                 	$service_log->performed_by = $service->user;
                 	$service_log->performed_by_tenant = 'admin2';
                 	$service_log->save();
            	}elseif($reseller->tenant_id == 'admin2'){
            	 	tenancy()->initialize('admin2');
                 	$service_log = new ServicesLog();
                 	$service_log->mobile_number = $service->service_number;
                 	$service_log->order_id =$admin_mobile_service->order_id;
                 	$service_log->action = 'terminated-by-port-out';
                 	$service_log->notes = 'Service Terminated by Port Out Report';
                 	$service_log->performed_by = $service->user;
                 	$service_log->performed_by_tenant = 'admin2';
                 	$service_log->save();
            	}
                 
                tenancy()->initialize("admin2");
                if($service->service_number){    	
                    $port_out = PortOut::where('service_number',$service->service_number)
                    ->where('status', 'pending')
                    ->first();
                    $port_out->status = 'Terminated';
                    $port_out->save();  
                    }
            	
             	tenancy()->end();

            
            }
            else{
                tenancy()->initialize("admin2");
                if($service->service_number){    	
                    $port_out = PortOut::where('service_number',$service->service_number)
                    ->where('status', 'pending')
                    ->first();
                    $port_out->status = 'NON-Exist';
                    $port_out->save();      
                    }
                tenancy()->end();
            }

        } catch (Exception $e) {
            // Log the exception or handle it as needed
            Log::error('Error processing service number ' . $service->service_number . ': ' . $e->getMessage());
        }finally {
                // Ensure tenancy context is always ended
                tenancy()->end();
            }
        }

        return Command::SUCCESS;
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

	public function SelcommServiceDetails($account_number,$service_number,$access_token){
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
               
                $array = json_decode($response, true);
        		$res= [
                    'success'=>1,
                    'body'=>$array[count($array) - 1]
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

}
