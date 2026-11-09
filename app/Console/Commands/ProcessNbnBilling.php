<?php

namespace App\Console\Commands;

use App\Models\ServiceDetail;
use Illuminate\Console\Command;
use App\Models\NbnSelcommServiceOrder;
use App\Models\Reseller;
use Carbon\Carbon;
use App\Models\OrderDetails;
use App\Models\NbnRetailPackageOption;
use App\Models\NbnRetailPackage; 
use GuzzleHttp\Client;
use App\Models\NbnWholesalePackageOption;
use App\Models\NbnWholesalePackage;
use App\Models\NbnSelcommTraceLog;

class ProcessNbnBilling extends Command
{
    protected $signature = 'nbn:process-billing';

    protected $description = 'Process NBN billing';

    public function handle()
    {
        // NBN billing process
        $pendingBillingServices = NbnSelcommServiceOrder::where('status', 'pending')->where('attempt', '<', 5)->get();

        foreach ($pendingBillingServices as $billService) {

            if ($billService->action_type === 'nbn_assign-service-bw-user') {
                $result = $this->assignServiceBwSelcomm($billService);
                // If error return when create service in Selcomm BW
                if($result['success'] != 1){
                        $nbn_selcomm_trace_log = new NbnSelcommTraceLog();
                        $nbn_selcomm_trace_log->is_bu = false;
                        $nbn_selcomm_trace_log->contact_code = $billService->contact_code;
                        $nbn_selcomm_trace_log->order_id = $billService->order_id;
                        $nbn_selcomm_trace_log->action_type = 'nbn_assign-service-bw-user';
                        $nbn_selcomm_trace_log->response = $result['body'];
                        $nbn_selcomm_trace_log->save();

                        // Increase attempt count
                        $billService->attempt = $billService->attempt+1;
                        $billService->save();
                } else{
                    $order = OrderDetails::where('service_id', $billService->service_id)->first();
                    if($order){
                        $wholesalePackageOption = NbnWholesalePackageOption::find($order->wholesale_package_option_id);

                        // SET One off Charge for New Development fee
                        if($order->new_development_fee != 0){
                            $new_development_fee = $this->addMiscFeeBW($result['body']['ServiceReference'],$order->new_development_fee, "New Development Fee","NDEV");
                            if($new_development_fee['success'] != 1){
                                $selcomm_trace_log = new NbnSelcommTraceLog();
                                $selcomm_trace_log->is_bu = false;
                                $selcomm_trace_log->contact_code = $billService->contact_code;
                                $selcomm_trace_log->order_id = $billService->order_id;
                                $selcomm_trace_log->action_type = 'set-new-development-charges';
                                $selcomm_trace_log->response = $new_development_fee['body'];
                                $selcomm_trace_log->metadata = $new_development_fee['req_body'];
                                $selcomm_trace_log->save();

                            }
                        }

                        // SET One off Charge for Subsequent Installation Fee
                        if($order->subsequent_installation_fee != 0){
                            $subsequent_installation_fee = $this->addMiscFeeBW($result['body']['ServiceReference'],$order->subsequent_installation_fee, "Subsequent Installation Fee","SUBI");
                            if($subsequent_installation_fee['success'] != 1){
                                $selcomm_trace_log = new NbnSelcommTraceLog();
                                $selcomm_trace_log->is_bu = false;
                                $selcomm_trace_log->contact_code = $billService->contact_code;
                                $selcomm_trace_log->order_id = $billService->order_id;
                                $selcomm_trace_log->action_type = 'set-subsequent-installation-charges';
                                $selcomm_trace_log->response = $subsequent_installation_fee['body'];
                                $selcomm_trace_log->metadata = $subsequent_installation_fee['req_body'];
                                $selcomm_trace_log->save();

                            }
                        }

                        // SET One off Charge for Technician Fee
                        if($order->technician_fee != 0){
                            $technician_fee = $this->addMiscFeeBW($result['body']['ServiceReference'],$order->technician_fee, "Technician Fee","TECH");
                            if($technician_fee['success'] != 1){
                                $selcomm_trace_log = new NbnSelcommTraceLog();
                                $selcomm_trace_log->is_bu = false;
                                $selcomm_trace_log->contact_code = $billService->contact_code;
                                $selcomm_trace_log->order_id = $billService->order_id;
                                $selcomm_trace_log->action_type = 'set-technician-charges';
                                $selcomm_trace_log->response = $technician_fee['body'];
                                $selcomm_trace_log->metadata = $technician_fee['req_body'];
                                $selcomm_trace_log->save();

                            }
                        }

                        // SET One off Charge for NTD Installation Fee
                        if($order->ntd_installation_fee != 0){
                            $ntd_installation_fee = $this->addMiscFeeBW($result['body']['ServiceReference'],$order->ntd_installation_fee, "NTD Installation Fee","NTDI");
                            if($ntd_installation_fee['success'] != 1){
                                $selcomm_trace_log = new NbnSelcommTraceLog();
                                $selcomm_trace_log->is_bu = false;
                                $selcomm_trace_log->contact_code = $billService->contact_code;
                                $selcomm_trace_log->order_id = $billService->order_id;
                                $selcomm_trace_log->action_type = 'set-ntd-installation-charges';
                                $selcomm_trace_log->response = $ntd_installation_fee['body'];
                                $selcomm_trace_log->metadata = $ntd_installation_fee['req_body'];
                                $selcomm_trace_log->save();

                            }
                        }

                        // SET One off Charge for Installation fee
                        //    if($wholesalePackageOption->installation_fee != 0){
                        //        $one_off_charge = $this->addInstallationFeeBW($result['body']['ServiceReference'], $wholesalePackageOption->installation_fee);
                        //        if($one_off_charge['success'] != 1){
                        //            $selcomm_trace_log = new NbnSelcommTraceLog();
                        //            $selcomm_trace_log->is_bu = false;
                        //            $selcomm_trace_log->contact_code = $billService->contact_code;
                        //            $selcomm_trace_log->order_id = $billService->order_id;
                        //            $selcomm_trace_log->action_type = 'add-installation-charge-bw';
                        //            $selcomm_trace_log->response = $one_off_charge['body'];
                        //            $selcomm_trace_log->metadata = $one_off_charge['req_body'];
                        //            $selcomm_trace_log->save();

                        //        }
                        //    }
                    }

                    $billService->status = "completed";
                    $billService->service_reference = $result['body']['ServiceReference'];
                    $billService->response = $result['body'];
                    $billService->save();
                }
            } elseif ($billService->action_type === 'nbn_assign-service-bu-user') {
                $result = $this->assignServiceBuSelcomm($billService);
                if($result['success'] != 1){
                        $nbn_selcomm_trace_log = new NbnSelcommTraceLog();
                        $nbn_selcomm_trace_log->is_bu = true;
                        $nbn_selcomm_trace_log->contact_code = $billService->contact_code;
                        $nbn_selcomm_trace_log->order_id = $billService->order_id;
                        $nbn_selcomm_trace_log->action_type = 'nbn_assign-service-bu-user';
                        $nbn_selcomm_trace_log->response = $result['body'];
                        $nbn_selcomm_trace_log->save();

                        // Increase attempt count
                        $billService->attempt = $billService->attempt+1;
                        $billService->save();
                } else{
                    // SET Charge Override
                    $order = OrderDetails::where('service_id', $billService->service_id)->first();
                    if($order){
                        $retailPackageOption = NbnRetailPackageOption::find($order->retail_package_option_id);
                        // SET Overrride Charge
                        if($order->mrc != 0){
                            $override_res = $this->setChargeOverrideBuSelcomm($order,$result['body']['ServiceReference']);
                            if($override_res['success'] != 1){
                                $selcomm_trace_log = new NbnSelcommTraceLog();
                                $selcomm_trace_log->is_bu = true;
                                $selcomm_trace_log->contact_code = $billService->contact_code;
                                $selcomm_trace_log->order_id = $billService->order_id;
                                $selcomm_trace_log->action_type = 'set-override-charges-bu';
                                $selcomm_trace_log->response = $override_res['body'];
                                $selcomm_trace_log->metadata = $override_res['req_body'];
                                $selcomm_trace_log->save();

                            }
                        }

                        // SET Installation Fee Override Charge
                        if($retailPackageOption->installation_fee != 0){
                            if(isset($order->install_fee) && $order->install_fee !=0){
                            $override_installFee = $this->setInstallFeeOverrideBuSelcomm($order,$result['body']['ServiceReference']);
                                if($override_installFee['success'] != 1){
                                    $selcomm_trace_log = new NbnSelcommTraceLog();
                                    $selcomm_trace_log->is_bu = true;
                                    $selcomm_trace_log->contact_code = $billService->contact_code;
                                    $selcomm_trace_log->order_id = $billService->order_id;
                                    $selcomm_trace_log->action_type = 'set-override-charges-bu';
                                    $selcomm_trace_log->response = $override_installFee['body'];
                                    $selcomm_trace_log->metadata = $override_installFee['req_body'];
                                    $selcomm_trace_log->save();
                                }
                            }
                        }

                        // SET One off Charge for New Development fee
                        if($order->new_development_fee != 0){
                            $new_development_fee = $this->addMiscFeeBU($result['body']['ServiceReference'],$order->new_development_fee, "New Development Fee", "NDEV");
                            if($new_development_fee['success'] != 1){
                                $selcomm_trace_log = new NbnSelcommTraceLog();
                                $selcomm_trace_log->is_bu = true;
                                $selcomm_trace_log->contact_code = $billService->contact_code;
                                $selcomm_trace_log->order_id = $billService->order_id;
                                $selcomm_trace_log->action_type = 'set-new-development-charges';
                                $selcomm_trace_log->response = $new_development_fee['body'];
                                $selcomm_trace_log->metadata = $new_development_fee['req_body'];
                                $selcomm_trace_log->save();

                            }
                        }

                        // SET One off Charge for Subsequent Installation Fee
                        if($order->subsequent_installation_fee != 0){
                            $subsequent_installation_fee = $this->addMiscFeeBU($result['body']['ServiceReference'],$order->subsequent_installation_fee, "Subsequent Installation Fee", "SUBI");
                            if($subsequent_installation_fee['success'] != 1){
                                $selcomm_trace_log = new NbnSelcommTraceLog();
                                $selcomm_trace_log->is_bu = true;
                                $selcomm_trace_log->contact_code = $billService->contact_code;
                                $selcomm_trace_log->order_id = $billService->order_id;
                                $selcomm_trace_log->action_type = 'set-subsequent-installation-charges';
                                $selcomm_trace_log->response = $subsequent_installation_fee['body'];
                                $selcomm_trace_log->metadata = $subsequent_installation_fee['req_body'];
                                $selcomm_trace_log->save();

                            }
                        }

                        // SET One off Charge for Technician Fee
                        if($order->technician_fee != 0){
                            $technician_fee = $this->addMiscFeeBU($result['body']['ServiceReference'],$order->technician_fee, "Technician Fee", "TECH");
                            if($technician_fee['success'] != 1){
                                $selcomm_trace_log = new NbnSelcommTraceLog();
                                $selcomm_trace_log->is_bu = true;
                                $selcomm_trace_log->contact_code = $billService->contact_code;
                                $selcomm_trace_log->order_id = $billService->order_id;
                                $selcomm_trace_log->action_type = 'set-technician-charges';
                                $selcomm_trace_log->response = $technician_fee['body'];
                                $selcomm_trace_log->metadata = $technician_fee['req_body'];
                                $selcomm_trace_log->save();

                            }
                        }

                        // SET One off Charge for NTD Installation Fee
                        if($order->ntd_installation_fee != 0){
                            $ntd_installation_fee = $this->addMiscFeeBU($result['body']['ServiceReference'],$order->ntd_installation_fee, "NTD Installation Fee", "NTDI");
                            if($ntd_installation_fee['success'] != 1){
                                $selcomm_trace_log = new NbnSelcommTraceLog();
                                $selcomm_trace_log->is_bu = true;
                                $selcomm_trace_log->contact_code = $billService->contact_code;
                                $selcomm_trace_log->order_id = $billService->order_id;
                                $selcomm_trace_log->action_type = 'set-ntd-installation-charges';
                                $selcomm_trace_log->response = $ntd_installation_fee['body'];
                                $selcomm_trace_log->metadata = $ntd_installation_fee['req_body'];
                                $selcomm_trace_log->save();

                            }
                        }
                    }

                    $billService->status = "completed";
                    $billService->service_reference = $result['body']['ServiceReference'];
                    $billService->response = $result['body'];
                    $billService->save();
                }
            } else {
                // Skip unsupported action types
                continue;
            }
        }

        return Command::SUCCESS;
    }

    public function setInstallFeeOverrideBuSelcomm($order,$service_reference){
        $now = Carbon::now();
        $bu_access_token = null;
        $refresh_token_response = $this->selcommBURefreshToken();

        if($refresh_token_response['success'] == 1){
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1){
                $bu_access_token = $access_token_response['body'];
            }
        }

        $retailPackage = NbnRetailPackage::find($order->retail_package_id);

        $retailPackageOption = NbnRetailPackageOption::find($order->retail_package_option_id);

        if($retailPackage != null && $retailPackageOption != null){
            $last_price = number_format($order->install_fee, 2);
	        $markUp = number_format(0, 2);

            $body = '{
                "ChargeDefinitionId": "INST",
                "Price": '.$last_price.',
                "MarkUp": '.$markUp.',
                "ChargeOverrideDescription": "Special price for User",
                "From": "'.Carbon::now()->format('Y-m-d').'",
                "PlanId": '.$retailPackage->retail_package_code.',
                "PlanOptionId": '.$retailPackageOption->retail_package_option_code.',
                "TerminateOnPlanChange": false
            }';

        }else{
            $body = '{}';
        }

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$bu_access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );

        try {

            $r = $client->request('POST', 'https://api.selcomm.com/Charges/PriceOverrides/Services/'.$service_reference.'?api-version=1.3', [
                'body' => $body
            ]);

            $response = $r->getBody()->getContents();
                $array = json_decode($response, true);

                $res= [
                    'success'=>1,
                    'body'=>$array,
                    'req_body'=>$body,
                ];
                return $res;
        } catch (\Exception $e) {
            // dd([
            //     'message' => $e->getMessage(),
            //     'code' => $e->getCode(),
            //     'file' => $e->getFile(),
            //     'line' => $e->getLine(),
            //     'trace' => $e->getTraceAsString(),
            // ]);
            $res =[
                'success'=>0,
                'body'=>$e,
                'req_body'=>$body,
            ];
            return $res;
        }
    }

    public function setChargeOverrideBuSelcomm($order,$service_reference){
        $now = Carbon::now();
        $bu_access_token = null;
        $refresh_token_response = $this->selcommBURefreshToken();

        if($refresh_token_response['success'] == 1){
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1){
                $bu_access_token = $access_token_response['body'];
            }
        }

        $retailPackage = NbnRetailPackage::find($order->retail_package_id);

        $retailPackageOption = NbnRetailPackageOption::find($order->retail_package_option_id);

        if($retailPackage != null && $retailPackageOption != null){
            $last_price = number_format($order->mrc, 2);
	        $markUp = number_format(0, 2);

            $body = '{
                "ChargeDefinitionId": "NBUN",
                "Price": '.$last_price.',
                "MarkUp": '.$markUp.',
                "ChargeOverrideDescription": "Special price for User",
                "From": "'.Carbon::now()->format('Y-m-d').'",
                "PlanId": '.$retailPackage->retail_package_code.',
                "PlanOptionId": '.$retailPackageOption->retail_package_option_code.',
                "TerminateOnPlanChange": false
            }';

        }else{
            $body = '{}';
        }

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$bu_access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );

        try {

            $r = $client->request('POST', 'https://api.selcomm.com/Charges/PriceOverrides/Services/'.$service_reference.'?api-version=1.3', [
                'body' => $body
            ]);

            $response = $r->getBody()->getContents();
                $array = json_decode($response, true);

                $res= [
                    'success'=>1,
                    'body'=>$array,
                    'req_body'=>$body,
                ];
                return $res;
        } catch (\Exception $e) {
            // dd([
            //     'message' => $e->getMessage(),
            //     'code' => $e->getCode(),
            //     'file' => $e->getFile(),
            //     'line' => $e->getLine(),
            //     'trace' => $e->getTraceAsString(),
            // ]);
            $res =[
                'success'=>0,
                'body'=>$e,
                'req_body'=>$body,
            ];
            return $res;
        }
    }

    public function assignServiceBuSelcomm($billService)
    {
        $now = Carbon::now();

        $order = OrderDetails::on('mysql')
            ->where('order_id', $billService->order_id)
            ->first();

        tenancy()->initialize('admin2');
        $reseller = Reseller::where('reseller_id',$order->reseller_id)->first();
        tenancy()->end();

        if (!$order) {
            return [
                'success' => 0,
                'body' => 'Order not found.'
            ];
        }

        $retailPackage = NbnRetailPackage::find($order->retail_package_id);

        $retailPackageOption = NbnRetailPackageOption::find($order->retail_package_option_id);

        $bu_access_token = null;
        $refresh_token_response = $this->selcommBURefreshToken();

        if($refresh_token_response['success'] == 1){
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1){
                $bu_access_token = $access_token_response['body'];
            }
        }

        $nbnService = filled($order->end_user)
            ? $order->end_user
            : (filled($order->site_name)
                ? $order->site_name
                : $order->suburb);

        if ($order->carrier === 'superloop') {
            $serviceTypeId = 'SUPN';
        } elseif ($order->carrier === 'aapt') {
            $serviceTypeId = 'NBN';
        } else {
            return [
                'success' => 0,
                'body' => 'Unsupported carrier: ' . $order->carrier
            ];
        }

        if (
            empty($order->retail_package_id) ||
            empty($order->retail_package_option_id)
        ) {
            return [
                'success' => 0,
                'body' => 'Retail package or retail package option is missing.'
            ];
        }

        if (!$retailPackage || !$retailPackageOption) {
            return [
                'success' => 0,
                'body' => 'Retail package or retail package option not found.'
            ];
        }


        $body = '{
            "Activate": "CreateAsActivated",

            "Addresses": [
                {
                    "TypeId": "BA",
                    "Address1": "' . trim($order->unit_number . ' ' . $order->street_number) . '",
                    "Address2": "' . $order->street_name . '",
                    "Suburb": "' . $order->suburb . '",
                    "City": "' . $order->suburb . '",
                    "State": "' . $order->state . '",
                    "Postcode": "' . $order->post_code . '",
                    "CountryCode": "AU",
                    "Validate": true
                }
            ],

            "Plans": [
                {
                    "Id": ' . (int) $retailPackage->retail_package_code . ',
                    "OptionId": ' . (int) $retailPackageOption->retail_package_option_code . '
                }
            ],

            "Attributes": [
                {
                    "Id": 8,
                    "Value": "' . $order->reference . '"
                },
                {
                    "Id": 8102,
                    "Value": "' . $order->service_id . '"
                },
                {
                    "Id": 9846,
                    "Value": "' . $order->technology_type . '"
                },
                {
                    "Id": 32,
                    "Value": "TC4"
                },
                {
                    "Id": 33,
                    "Value": "12 hrs"
                }
            ],

            "EnquiryPassword": "12345",
            "UserLabel": "' . $order->avc_id . ' - ' . $nbnService . '",
            "ConnectDatetime": "' . $now->utc()->format('Y-m-d\TH:i:s.v\Z') . '",
            "ContactCode": "' . $billService->contact_code . '",
            "ServiceTypeId": "' . $serviceTypeId . '",
            "ServiceId": "' . $order->avc_id . '",
            "BusinessUnitCode": "' . $reseller->business_unit_code . '"
        }';

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $bu_access_token,
        ];

        $client = new Client([
            'headers' => $headers,
        ]);

        try {

            $r = $client->request('POST', 'https://api.selcomm.com/Services/?api-version=1.2', [
                'body' => $body
            ]);
            $response = $r->getBody()->getContents();

            $array = json_decode($response, true);

            return [
                'success' => 1,
                'body' => $array
            ];

        } catch (\GuzzleHttp\Exception\RequestException $e) {

            $responseBody = null;

            if ($e->hasResponse()) {
                $responseBody = $e
                    ->getResponse()
                    ->getBody()
                    ->getContents();
            }

            return [
                'success' => 0,
                'body' => $responseBody ?? $e->getMessage()
            ];

        } catch (\Exception $e) {
// dd($e);
            return [
                'success' => 0,
                'body' => $e->getMessage()
            ];
        }
    }

    public function assignServiceBwSelcomm($billService)
    {
        $now = Carbon::now();

        $order = OrderDetails::on('mysql')->where('order_id', $billService->order_id)->first();
        
        tenancy()->initialize('admin2');
        $reseller = Reseller::where('reseller_id',$order->reseller_id)->first();
        tenancy()->end();
        
        if (!$order) {
            return [
                'success' => 0,
                'body' => 'Order not found.'
            ];
        }
        
        $wholesalePackage = NbnWholesalePackage::find($order->wholesale_package_id);
        
        $wholesalePackageOption = NbnWholesalePackageOption::find($order->wholesale_package_option_id);
        $bw_access_token = null;
        $refresh_token_response = $this->selcommBWRefreshToken();
        if($refresh_token_response['success'] == 1){
            $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1){
                $bw_access_token = $access_token_response['body'];
            }
        }
        
        $nbnService = filled($order->end_user)
            ? $order->end_user
            : (filled($order->site_name)
                ? $order->site_name
                : $order->suburb);

        if ($order->carrier === 'superloop') {
            $serviceTypeId = 'SUPN';
        } elseif ($order->carrier === 'aapt') {
            $serviceTypeId = 'NBN';
        } else {        

        return [
            'success' => 0,
            'body' => 'Unsupported carrier: ' . $order->carrier
            ];
        } 

        if (
            empty($order->wholesale_package_id) ||
            empty($order->wholesale_package_option_id)
        ) {
            return [
                'success' => 0,
                'body' => 'Wholesale package or wholesale package option is missing.'
            ];
        }

        if (!$wholesalePackage || !$wholesalePackageOption) {
            return [
                'success' => 0,
                'body' => 'Wholesale package or wholesale package option not found.'
            ];
        }

        $body = '{
            "Activate": "CreateAsActivated",

            "Addresses": [
                {
                    "TypeId": "BA",
                    "Address1": "' . trim($order->unit_number . ' ' . $order->street_number) . '",
                    "Address2": "' . $order->street_name . '",
                    "Suburb": "' . $order->suburb . '",
                    "City": "' . $order->suburb . '",
                    "State": "' . $order->state . '",
                    "Postcode": "' . $order->post_code . '",
                    "CountryCode": "AU",
                    "Validate": true
                }
            ],

            "Plans": [
                {
                    "Id": ' . (int) $wholesalePackage->wholesale_package_code . ',
                    "OptionId": ' . (int) $wholesalePackageOption->wholesale_package_option_code . '
                }
            ],

            "Attributes": [
                {
                    "Id": 8,
                    "Value": "' . $order->reference . '"
                },
                {
                    "Id": 8102,
                    "Value": "' . $order->service_id . '"
                },
                {
                    "Id": 9846,
                    "Value": "' . $order->technology_type . '"
                },
                {
                    "Id": 32,
                    "Value": "TC4"
                },
                {
                    "Id": 33,
                    "Value": "12 hrs"
                }
            ],

            "EnquiryPassword": "12345",
            "UserLabel": "' . $order->avc_id . ' - ' . $nbnService . '",
            "ConnectDatetime": "' . $now->utc()->format('Y-m-d\TH:i:s.v\Z') . '",
            "ContactCode": "' . $billService->contact_code . '",
            "ServiceTypeId": "' . $serviceTypeId . '",
            "ServiceId": "' . $order->avc_id . '",
            "BusinessUnitCode": "' . $reseller->business_unit_code . '"
        }';

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $bw_access_token,
        ];

        $client = new Client([
            'headers' => $headers,
        ]);

        try {
            $r = $client->request(
                'POST',
                'https://api.selcomm.com/Services/?api-version=1.2',
                [
                    'body' => $body
                ]
            );

            $response = $r->getBody()->getContents();

            $array = json_decode($response, true);

            return [
                'success' => 1,
                'body' => $array
            ];

        } catch (\GuzzleHttp\Exception\RequestException $e) {
// dd($e);
            $responseBody = null;

            if ($e->hasResponse()) {
                $responseBody = $e
                    ->getResponse()
                    ->getBody()
                    ->getContents();
            }

            return [
                'success' => 0,
                'body' => $responseBody ?? $e->getMessage()
            ];

        } catch (\Exception $e) {
// dd($e);
            return [
                'success' => 0,
                'body' => $e->getMessage()
            ];
        }
    }

    // public function addInstallationFeeBW($service_reference,$installation_fee){
    //     $now = Carbon::now();

    //     $bw_access_token = null;
    //     $refresh_token_response = $this->selcommBWRefreshToken();

    //     if($refresh_token_response['success'] == 1){
    //         $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
    //         if($access_token_response['success'] == 1){
    //             $bw_access_token = $access_token_response['body'];
    //         }
    //     }

    //     $body = '{
    //         "DefinitionId": "INST",
    //         "To": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
    //         "From": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
    //         "Amount": '.$installation_fee.',
    //         "UnitPrice": '.$installation_fee.',
    //         "InvoiceDescription": "Installation Fee"
    //     }';

    //     $headers = [
    //         'Content-Type' => 'application/json',
    //         'Authorization' => 'Bearer '.$bw_access_token
    //     ];
    //     $client = new Client(
    //         [
    //             'headers' => $headers
    //         ]
    //     );
    //     try {
    //         $r = $client->request('POST', 'https://api.selcomm.com/Charges/Profiles/Services/'.$service_reference.'?api-version=1.3', [
    //             'body' => $body
    //         ]);
    //         $response = $r->getBody()->getContents();
    //             $array = json_decode($response, true);
    //             // dd($array);
    //             $res= [
    //                 'success'=>1,
    //                 'body'=>$array,
    //                 'req_body'=>$body,
    //             ];
    //             return $res;
    //     } catch (\Exception $e) {
    //         $res =[
    //             'success'=>0,
    //             'body'=>$e,
    //             'req_body'=>$body,
    //         ];
    //         return $res;
    //     }
    // }

    // public function addInstallationFeeBU($service_reference,$installation_fee){
    //     $now = Carbon::now();

    //     $bu_access_token = null;
    //     $refresh_token_response = $this->selcommBURefreshToken();

    //     if($refresh_token_response['success'] == 1){
    //         $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
    //         if($access_token_response['success'] == 1){
    //             $bu_access_token = $access_token_response['body'];
    //         }
    //     }

    //     $body = '{
    //         "DefinitionId": "INST",
    //         "To": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
    //         "From": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
    //         "Amount": '.$installation_fee.',
    //         "UnitPrice": '.$installation_fee.',
    //         "InvoiceDescription": "Installation Fee"
    //     }';

    //     $headers = [
    //         'Content-Type' => 'application/json',
    //         'Authorization' => 'Bearer '.$bu_access_token
    //     ];
    //     $client = new Client(
    //         [
    //             'headers' => $headers
    //         ]
    //     );
    //     try {
    //         $r = $client->request('POST', 'https://api.selcomm.com/Charges/Profiles/Services/'.$service_reference.'?api-version=1.3', [
    //             'body' => $body
    //         ]);
    //         $response = $r->getBody()->getContents();
    //             $array = json_decode($response, true);
    //             // dd($array);
    //             $res= [
    //                 'success'=>1,
    //                 'body'=>$array,
    //                 'req_body'=>$body,
    //             ];
    //             return $res;
    //     } catch (\Exception $e) {
    //         $res =[
    //             'success'=>0,
    //             'body'=>$e,
    //             'req_body'=>$body,
    //         ];
    //         return $res;
    //     }
    // }

    public function addMiscFeeBW($service_reference,$development_fee,$charge_description,$code){
        $now = Carbon::now();

        $bw_access_token = null;
        $refresh_token_response = $this->selcommBWRefreshToken();

        if($refresh_token_response['success'] == 1){
            $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1){
                $bw_access_token = $access_token_response['body'];
            }
        }

        $body = '{
            "DefinitionId": "'.$code.'",
            "To": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
            "From": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
            "Amount": '.$development_fee.',
            "UnitPrice": '.$development_fee.',
            "InvoiceDescription": "'.$charge_description.'"
        }';

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$bw_access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $r = $client->request('POST', 'https://api.selcomm.com/Charges/Profiles/Services/'.$service_reference.'?api-version=1.3', [
                'body' => $body
            ]);
            $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array,
                    'req_body'=>$body,
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>$e,
                'req_body'=>$body,
            ];
            return $res;
        }
    }

    public function addMiscFeeBU($service_reference,$development_fee,$charge_description,$code){
        $now = Carbon::now();

        $bu_access_token = null;
        $refresh_token_response = $this->selcommBURefreshToken();

        if($refresh_token_response['success'] == 1){
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1){
                $bu_access_token = $access_token_response['body'];
            }
        }

        $body = '{
            "DefinitionId": "'.$code.'",
            "To": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
            "From": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
            "Amount": '.$development_fee.',
            "UnitPrice": '.$development_fee.',
            "InvoiceDescription": "'.$charge_description.'"
        }';

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$bu_access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $r = $client->request('POST', 'https://api.selcomm.com/Charges/Profiles/Services/'.$service_reference.'?api-version=1.3', [
                'body' => $body
            ]);
            $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array,
                    'req_body'=>$body,
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>$e,
                'req_body'=>$body,
            ];
            return $res;
        }
    }

    public function addDevelopmentFeeBW($service_reference,$development_fee){
        $now = Carbon::now();

        $bw_access_token = null;
        $refresh_token_response = $this->selcommBWRefreshToken();

        if($refresh_token_response['success'] == 1){
            $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1){
                $bw_access_token = $access_token_response['body'];
            }
        }

        $body = '{
            "DefinitionId": "A002",
            "To": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
            "From": "'.$now->format('Y-m-d\TH:i:s.v\Z').'",
            "Amount": '.$development_fee.',
            "UnitPrice": '.$development_fee.',
            "InvoiceDescription": "New Development Fee"
        }';

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$bw_access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $r = $client->request('POST', 'https://api.selcomm.com/Charges/Profiles/Services/'.$service_reference.'?api-version=1.3', [
                'body' => $body
            ]);
            $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array,
                    'req_body'=>$body,
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>$e,
                'req_body'=>$body,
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
