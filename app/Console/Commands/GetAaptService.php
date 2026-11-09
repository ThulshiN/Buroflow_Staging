<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SoapClients\AAPTService;
use App\Models\OrderDetails;
use App\Models\ServiceDetail;
use App\Models\EmailDetail;
use Log;
use Illuminate\Support\Facades\Mail;
use App\Models\Reseller;
use App\Models\NbnSelcommServiceOrder;

class GetAaptService extends Command
{
    protected $signature = 'aapt:get-service';
    protected $description = 'Get a service from AAPT SOAP API';

    public function handle()
    {
        $orders = OrderDetails::on('mysql')->where('carrier', 'aapt')->where('order_status', 'Order Submitted')->get();

        $soap = new AAPTService();

        foreach ($orders as $order) {

            $access_id = $order->access_id;

            $response = $soap->getServiceStatus($access_id);

            if (!$response) {
                $this->error("Failed to fetch service with ID {$access_id}");
                continue; // Skip this order and continue
            }

            $existService = ServiceDetail::on('mysql')->where('order_id', $order->order_id)->first();
            if ($existService) {
                Log::info("ServiceDetail already exists for orderId: {$order->order_id}. Skipping creation.");
                continue;
            }

            if (($response['latestActivity'] ?? null) === "Access Service Delivery") {

                $newService = new ServiceDetail();
                $newService->order_id = $order->order_id;
                $newService->service_id = $order->service_id;
                $newService->installation_type = $order->installation_type ?? null;
                $newService->technology_type = $order->technology_type ?? null;
                $newService->service_class = $order->service_class ?? null;
                $newService->nbn_poi = $order->poi ?? null;
                $newService->avc_id = $response['avc_id'] ?? null;
                $newService->plan_speed = $order->service_speed ?? null;
                $newService->reference = $order->reference ?? null;
                $newService->service_status = 'Activated';
                $newService->loc_id = $order->loc_id ?? null;
                $newService->username = $order->username ?? null;
                $newService->ip_address = $order->ip_address ?? null;
                $newService->order_type = $order->order_type ?? null;
                $newService->address = $order->address ?? null;
                $newService->service_type = $order->service_type ?? null;
                $newService->carrier = $order->carrier ?? null;
                $newService->reseller = $order->reseller ?? null;
                $newService->reseller_id = $order->reseller_id ?? null;
                $newService->end_user = $order->end_user ?? null;
                $newService->service_restoration_sla = $order->service_restoration_sla ?? null;
                $newService->password = $order->password ?? null;
                $newService->product_id = $response['product_id'] ?? null;
                $newService->service_activation_date = now();
                $newService->save();
            
                $order->order_status = 'Completed';
                $order->order_stage = 'Completed';
                $order->avc_id = $response['avc_id'] ?? null;
                $order->save();
            
            	Log::warning("Skip Billing Status: $order->skip_billing");

            	if($order->skip_billing === 0){
                    // NBN Billing Record Start
                    tenancy()->initialize('admin2');

                    $reseller = Reseller::where('reseller_id', $order->reseller_id)->first();

                    if ($reseller) {
                        $isResellerBU = $reseller->retail_billing ?? 'no';

                        tenancy()->end();

                        // Create BU billing record only if retail billing is enabled
                        if ( $isResellerBU === 'yes' && !empty($order->retail_package_id) && !empty($order->retail_package_option_id) && !empty($order->retail_account)) {
                            $existingBURecord = NbnSelcommServiceOrder::on('mysql')
                                ->where('service_id', $newService->service_id)
                                ->where('action_type', 'nbn_assign-service-bu-user')
                                ->first();

                            if (!$existingBURecord) {
                                $buServiceOrder = new NbnSelcommServiceOrder();
                                $buServiceOrder->service_id = $newService->service_id;
                                $buServiceOrder->order_id = $newService->order_id;
                                $buServiceOrder->action_type = 'nbn_assign-service-bu-user';
                                $buServiceOrder->status = 'pending';
                                $buServiceOrder->attempt = 0;
                                $buServiceOrder->response = '';
                                $buServiceOrder->metadata = '';
                                $buServiceOrder->contact_code = $order->retail_account;
                                $buServiceOrder->is_bu = true;
                                $buServiceOrder->save();

                                Log::info(
                                    "BU Selcomm billing record created for service {$newService->service_id}."
                                );
                            }
                        }

                        // Create BW billing record only if a wholesale package is selected.
                        if (!empty($order->wholesale_package_id) && !empty($order->wholesale_package_option_id)) {
                            $existingBWRecord = NbnSelcommServiceOrder::on('mysql')
                                ->where('service_id', $newService->service_id)
                                ->where('action_type', 'nbn_assign-service-bw-user')
                                ->first();

                            if (!$existingBWRecord) {
                                $bwServiceOrder = new NbnSelcommServiceOrder();
                                $bwServiceOrder->service_id = $newService->service_id;
                                $bwServiceOrder->order_id = $newService->order_id;
                                $bwServiceOrder->action_type = 'nbn_assign-service-bw-user';
                                $bwServiceOrder->status = 'pending';
                                $bwServiceOrder->attempt = 0;
                                $bwServiceOrder->response = '';
                                $bwServiceOrder->metadata = '';
                                $bwServiceOrder->contact_code = $reseller->reseller_billing_account_no;
                                $bwServiceOrder->is_bu = false;
                                $bwServiceOrder->save();

                                Log::info(
                                    "BW Selcomm billing record created for service {$newService->service_id}."
                                );
                            }
                        }
                    }
                    // NBN Billing Record End            	
                }
                
                $maildata = [
                        "email" => $order->reseller_email,
                        "title" => 'NBN '. $order->order_type. ' Activated '. $order->reference.' - '. $order->end_user
                    ];

                Mail::send('nbn_email.nbn-service-activated', ['order' => $order], function ($message) use ($maildata) {
                    $message->to($maildata["email"])
                        ->subject($maildata["title"]);
                });
                
                EmailDetail::on('mysql')->create([
                    'reference' => $order->reference,
                    'email_sub' => 'NBN '. $order->order_type. ' Activated '. $order->reference.' - '. $order->end_user,
                    'email_address' => $order->reseller_email
                ]);
                $this->info("ServiceDetail created for orderId: {$order->order_id}");
            }

            $this->info("Service Data for access ID {$access_id}:");
            $this->line(print_r($response, true));
        }
    }
}
