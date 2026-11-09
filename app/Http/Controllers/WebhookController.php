<?php

namespace App\Http\Controllers;

use App\Models\ServiceDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Models\NBNServiceActionLog;
use App\Models\IPOERadcheck;
use App\Models\IPOERadreply;
use App\Models\IPOERadusergroup;
use App\Models\Appointment;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use App\Models\RadiusIP;
use App\Models\SuperloopWebhook;
use App\Models\NbnOrder;
use App\Models\OrderDetails;
use Carbon\Carbon;
use App\Models\EmailDetail;
use Illuminate\Support\Facades\Mail;
use App\Models\NBNTraceLog;
use App\Services\CreateRadiusService;
use App\Models\Reseller;
use App\Models\NbnSelcommServiceOrder;

class WebhookController extends Controller
{
    public function handle(Request $request, CreateRadiusService $radiusService)
    {
        $eventType = $request->header('z-event-type') ?? 'unknown';
        $notificationModel = $request->header('z-notification-model') ?? 'unknown';
    	$notificationId = $request->header('z-notification-id') ?? 'unknown';
        $notificationType = $request->header('z-notification-type') ?? 'unknown';
        $payload = $request->all();

        Log::info('Superloop Webhook Received', [
            'event_type' => $eventType,
            'notification_model' => $notificationModel,
        	'notification_id' => $notificationId,
            'notification_type' => $notificationType,
            'payload' => $payload
        ]);
    	
    	if (!empty($notificationId)) {
            $record = SuperloopWebhook::where('notification_id', $notificationId)->first();
            if (!empty($record)) {
                Log::warning('Duplicate Superloop Webhook detected. Skipping processing.', [
                    'notification_id' => $notificationId,
                    'payload' => $payload
                ]);
                return response()->json(['message' => 'Duplicate notification. Skipped.'], 200);
            }
        }
    
    	try {
            SuperloopWebhook::on('mysql')->create([
                'service_id'          => $payload['serviceId'] ?? $payload['id'],
                'order_id'            => $payload['orderId'] ?? $payload['id'],
                'event_type'          => $eventType,
                'notification_model'  => $notificationModel,
                'notification_id'     => $notificationId,
                'notification_type'   => $notificationType,
                'payload'             => $payload,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to save Superloop Webhook', [
                'error' => $e->getMessage(),
                'payload' => $payload
            ]);
        }

        switch ($eventType) {
            case 'order.accepted.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }

                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'Accepted';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }

                break;
            case 'order.acknowledged.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }

                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'Acknowledged';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }

                break;
            //Order Related Events
            case 'order.aggregation-completed.event':
                $orderId = $payload['id'] ?? null;
                $serviceId = $payload['serviceId'] ?? null;

                if (!$orderId || !$serviceId) {
                    Log::warning("Missing orderId or serviceId in payload");
                    break;
                }

                $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                if(empty($order)){
                    Log::info("Order not exists for orderId: $orderId. Skipping creation.");
                    break;
                }
                $existService = ServiceDetail::on('mysql')->where('order_id', $orderId)->first();
                if(!empty($existService)) {
                    Log::info("ServiceDetail already exists for orderId: $orderId. Skipping creation.");
                    break;
                }
                $newService = new ServiceDetail();
                $newService->order_id = $orderId;
                $newService->service_id = $serviceId;
                $newService->installation_type = $payload['installationType'] ?? null;
                $newService->technology_type = $payload['technologyType'] ?? null;
                $newService->service_class = $payload['serviceClass'] ?? null;
                $newService->nbn_poi = $payload['poi'] ?? null;
                $newService->avc_id = $payload['avcId'] ?? null;
                $newService->vlan_id = $payload['vlanId'] ?? null;
                $newService->cvlan = $payload['subscriberCTag'] ?? null;
                $newService->svlan = $payload['subscriberSTag'] ?? null;
                $newService->cvc_inclusion = $payload['bandwidthProfile']['cvcInclusion'] ?? null;
                $newService->plan_speed = $order->service_speed ?? null;
                $newService->reference = $order->reference ?? null;
                $newService->service_status = 'Pending';
                $newService->loc_id = $payload['locId'] ?? null;
                $newService->username = $order->username ?? null;
                $newService->ip_address = $order->ip_address ?? null;
                $newService->order_type = $order->order_type ?? null;
                $newService->address = $order->address ?? null;
                $newService->service_type = $order->service_type ?? null;
                $newService->carrier = $order->carrier ?? null;
                $newService->reseller =  $order->reseller ?? null;
                $newService->reseller_id = $order->reseller_id ?? null;
                $newService->end_user = $order->end_user ?? null;
                $newService->region = $payload['region'] ?? null;
                $newService->service_restoration_sla = $payload['eSla'] ?? null;
                $newService->password = $order->password ?? null;
                $newService->save();

                $order->superloop_status = 'Completed';
                $order->region = $payload['region'] ?? null;
                $order->service_id = $serviceId;
                $order->order_stage = 'Order Accepted';
                $order->avc_id = $payload['avcId'] ?? null;
                $order->cvc_inclusion = $payload['bandwidthProfile']['cvcInclusion'] ?? null;
                $order->save();

                if ($order->radius_update_required && $order->service_type === 'IPOE') {
                    $radiusService->create($order);
                }
                
                if($order->service_type === 'IPOE' ) {                    
                    $dhcpResults = $this->createDHCP( $payload['subscriberSTag'],$payload['subscriberCTag'], $order->ip_address,$order);

                    // Check if any errors exist
                    $hasErrors = collect($dhcpResults)->contains(function($serverResult) {
                        return !empty($serverResult['errors']);
                    });

                    if ($hasErrors) {

                        $maildata = [
                            "email" => ['thulshibitzify@gmail.com','devendran.pineni@buroserv.com.au','ritu.agarwal@buroserv.com.au'],
                            "title" => 'DHCP Creation Failed '.$order->reference.' - '. $order->end_user
                        ];

                        $body = "
                            DHCP Creation Failed<br><br>

                            Dear Customer,<br><br>

                            DHCP creation has failed due to an API error.<br><br>

                            <strong>Service Details:</strong><br>
                            SLAN: {$payload['subscriberSTag']}<br>
                            CLAN: {$payload['subscriberCTag']}<br>
                            IP Address: {$order->ip_address}<br>
                            AVC ID: {$payload['avcId']}<br><br>

                            Best Regards,<br>
                            Buroserv Provisioning Team
                        ";

						Mail::send([], [], function ($message) use ($maildata, $body) {
						    $message->to($maildata["email"])
        						->subject($maildata["title"])
        						->html($body);
						});

                        EmailDetail::on('mysql')->create([
                            'reference' => $order->reference,
                            'email_sub' => 'DHCP Creation Failed '.$order->reference.' - '. $order->end_user,
                            'email_address' => implode(',', $maildata["email"])
                        ]);
                    }
                }  

                break;
            case 'order.failed-nbn-validation.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }

                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'NBN Validation Failed';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }

                break;
            case 'order.nbn-action-required.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }

                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'NBN Action Required';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }
            
                    break;
			case 'order.nbn-action-completed.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }
                
                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'NBN Action Completed';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }
            
                    break; 
			case 'order.appointment-required.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }
                
                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'Appointment Required';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }
            
                    break; 
            case 'order.shipment-in-transit.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }
                
                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'Shipment In Transit';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }
            
                    break;
            case 'order.shipment-delivered.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }
                
                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'Shipment Delivered';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }
            
                    break;
            case 'order.hfc-ntd-not-online.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }
                
                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'NTD Not Online';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }
            
                    break;
            case 'order.fttc-activate.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }
                
                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'Awaiting Device installation';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }
            
                    break;
            case 'order.rejected.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }

                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_status = 'Rejected';
                        $order->order_stage = 'Rejected';
                        $order->reject_reason = $payload['rejectedReason'] ?? null;
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }

                break;
            case 'order.cancelled.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }
                
                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        // if($order->dhcp1_created || $order->dhcp2_created) {
                        //     $service = ServiceDetail::on('mysql')->where('service_id', $order->service_id)->first();
                        //     $this->terminateDhcpAndInterfaces($service->ipAddress, $service->cvlan, $service->svlan);
                        // }
                        // if($order->radius1_created || $order->radius2_created) {
                        //     $username = $order->service_type === 'PPPOE' ? $order->username : $order->avc_id;
                        //     $this->terminateRadiusEntries($username, $order->service_type);
                        // }
                        $order->order_status = 'Cancelled';
                        $order->order_stage = 'Cancelled';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }            
                    break;
            case 'order.cancellation-error.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }
                
                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();
                    if ($order) {
                        $order->order_stage = 'Cancellation Error';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }
            
                    break; 

            //Service Related Events
            case 'service.activated.event':
                    $serviceId = $payload['id'] ?? null;
                    $aggregationMethod = $payload['aggregationMethod'] ?? null;
                    Log::info($serviceId);

                    if (!$serviceId) {
                        Log::warning("Missing serviceId in service.activated.event payload");
                        break;
                    }

                    $service = ServiceDetail::on('mysql')->where('service_id', $serviceId)->first();
                    $order = OrderDetails::on('mysql')->where('service_id', $serviceId)->first();
                    if ($service) {
                        $service->service_status = 'Activated';
                        $service->service_activation_date = isset($payload['nbnServiceActivatedOn'])
                            ? Carbon::parse($payload['nbnServiceActivatedOn'], 'UTC')
                                ->setTimezone('Australia/Sydney')
                                ->format('Y-m-d H:i:s')
                            : null;
                        $service->product_id = $payload['infrastructure']['productId'] ?? null;
                        $service->save();                    
                    } else {
                        Log::warning("No matching service found for service ID: $serviceId");
                    }

                    if($order) {
                        $order->infrastructure_id = $payload['infrastructure']['id'] ?? null;
                        $order->port_id = $payload['infrastructure']['portId'] ?? null;
                        $order->order_stage = 'Completed';
                        $order->order_status = 'Completed';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for service ID: $serviceId");
                    }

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
                                    ->where('service_id', $service->service_id)
                                    ->where('action_type', 'nbn_assign-service-bu-user')
                                    ->first();

                                if (!$existingBURecord) {
                                    $buServiceOrder = new NbnSelcommServiceOrder();
                                    $buServiceOrder->service_id = $service->service_id;
                                    $buServiceOrder->order_id = $service->order_id;
                                    $buServiceOrder->action_type = 'nbn_assign-service-bu-user';
                                    $buServiceOrder->status = 'pending';
                                    $buServiceOrder->attempt = 0;
                                    $buServiceOrder->response = '';
                                    $buServiceOrder->metadata = '';
                                    $buServiceOrder->contact_code = $order->retail_account;
                                    $buServiceOrder->is_bu = true;
                                    $buServiceOrder->save();

                                    Log::info(
                                        "BU Selcomm billing record created for service {$service->service_id}."
                                    );
                                }
                            }

                            // Create BW billing record only if a wholesale package is selected.
                            if (!empty($order->wholesale_package_id) && !empty($order->wholesale_package_option_id)) {
                                $existingBWRecord = NbnSelcommServiceOrder::on('mysql')
                                    ->where('service_id', $service->service_id)
                                    ->where('action_type', 'nbn_assign-service-bw-user')
                                    ->first();

                                if (!$existingBWRecord) {
                                    $bwServiceOrder = new NbnSelcommServiceOrder();
                                    $bwServiceOrder->service_id = $service->service_id;
                                    $bwServiceOrder->order_id = $service->order_id;
                                    $bwServiceOrder->action_type = 'nbn_assign-service-bw-user';
                                    $bwServiceOrder->status = 'pending';
                                    $bwServiceOrder->attempt = 0;
                                    $bwServiceOrder->response = '';
                                    $bwServiceOrder->metadata = '';
                                    $bwServiceOrder->contact_code = $reseller->reseller_billing_account_no;
                                    $bwServiceOrder->is_bu = false;
                                    $bwServiceOrder->save();

                                    Log::info(
                                        "BW Selcomm billing record created for service {$service->service_id}."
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
            
                    //Send Email to customer about service activation - to be implemented
                    break;

            case 'service.cancelled.event':
                $serviceId = $payload['id'] ?? null;
                $aggregationMethod = $payload['aggregationMethod'] ?? null;

                if (!$serviceId) {
                    Log::warning("Missing serviceId in payload");
                    break;
                }
        
//                $existLogs = NBNServiceActionLog::on('mysql')->where('service_id', $serviceId)
//                     ->where('action', 'Termination')
//                     ->orderByDesc('created_at')
//                     ->first();

//                 if(empty($existLogs)) {
//                     $service = ServiceDetail::on('mysql')
//                         ->join('order_details', 'order_details.order_id', '=', 'service_details.order_id')
//                         ->where('service_details.service_id', $serviceId)
//                         ->select('service_details.*', 'order_details.*')
//                         ->first();  

//                         if(!empty($service)) {
//                         $metadata = [
//                                 'service_id'   => $service->service_id,
//                                 'username'     => $service->username,
//                                 'password'     => $service->password,
//                                 'ipAddress'    => $service->ip_address,
//                                 'service_type' => $service->service_type,
//                                 'carrier'      => $service->carrier,
//                                 'cvlan'        => $service->cvlan,
//                                 'svlan'        => $service->svlan,
//                             ];

//                         NBNServiceActionLog::on('mysql')->create([                        
//                             'action'         => 'Termination',
//                             'service_id'     => $service->service_id,
//                             'username'       => $service->username,
//                             'password'       => $service->password,
//                             'ipAddress'      => $service->ip_address,
//                             'service_type'   => $service->service_type,                        
//                             'status'         => 'In Progress',
//                             'triggered_user' => 'system',
//                             'metadata'       => json_encode($metadata),
//                             'tenant'         => 'system',
//                         ]);
//                     }
//                 }

                $record = NBNServiceActionLog::on('mysql')->where('service_id', $serviceId)
                    ->where('action', 'Termination')
                    ->orderByDesc('created_at')
                    ->first();
		
				$radiusDeleted = false;
                $dhcpDeleted = false;

                if ($record) {
                    $metadata = json_decode($record->metadata, true);
                    $username    = $metadata['username'] ?? null;
                    $ipAddress   = $metadata['ipAddress'] ?? null;
                    $cvlan       = $metadata['cvlan'] ?? null;
                    $svlan       = $metadata['svlan'] ?? null;
                    $serviceType  = $metadata['service_type'] ?? null;
                    $buroflowReference = OrderDetails::on('mysql')->where('service_id', $serviceId)->value('reference');

                    if ($username) {
                        $radiusResult = $this->terminateRadiusEntries($username, $serviceType);

                        if ($radiusResult['deleted']) {
                            $record->delete_radius = 1;
                            $radiusDeleted = true;
                        }
                    }

                    if ($ipAddress && $cvlan && $svlan && $serviceType === 'IPOE') {
                        $dhcpDeleted = $this->terminateDhcpAndInterfaces($ipAddress, $cvlan, $svlan);
                        if ($dhcpDeleted) {
                            $record->delete_dhcp = 1;
                        }
                    }
                    $record->status = 'Terminated';
                    $record->save();

                    if($record->action == 'Termination'){
                        // Determine flags based on serviceType
                        $ipoe = 0;
                        $pppoe = 0;

                        if ($serviceType === 'IPOE') {
                            $ipoe = 1;
                        } elseif ($serviceType === 'PPPOE') {
                            $pppoe = 1;
                        }

                        if($ipAddress !== null && $ipAddress !== '' && $ipAddress !== 0 ){
//                             RadiusIP::on('mysql')->where('ip_address', $ipAddress)->delete();		

//                             RadiusIP::on('mysql')->create([
//                                 'ip_address'         => $ipAddress,
//                                 'buroflow_reference' => '',
//                                 'user_id'            => null,
//                                 'pppoe'              => $pppoe,
//                                 'ipoe'               => $ipoe,
//                                 'created_at'         => now(),
//                                 'updated_at'         => now(),
//                                 'status'             => null,
//                             ]);
                                                // Update existing IP record
                        	RadiusIP::on('mysql')
                            	->where('ip_address', $ipAddress)
                            	->where('buroflow_reference', $buroflowReference)
                            	->update([
                                	'buroflow_reference' => '',
                                	'status'             => null,
                                	'updated_at'         => now(),
                            	]);
                        }
                    }
                    $service = ServiceDetail::on('mysql')->where('service_id', $serviceId)->first();
                    $service->service_status = 'Terminated';
                    $service->save();
                }
            
                // $service = ServiceDetail::on('mysql')->where('service_id', $serviceId)->first();
                // $service->service_status = 'Terminated';
                // $service->save();

                 if ($record) {
                    Log::info('Service termination processed successfully', [
                        'service_id' => $serviceId,
                        'radius_deleted' => $radiusDeleted,
                        'dhcp_deleted' => $dhcpDeleted,
                    ]);

                } else {
                    Log::warning('No matching record found for service ID', [
                        'service_id' => $serviceId,
                    ]);
                }

                break;
            case 'service.cancellation-rejected.event':
                    $serviceId = $payload['id'] ?? null;
                    $rejectedReason = $payload['rejectedReason'] ?? null;

                    if (!$serviceId) {
                        Log::warning("Missing serviceId in payload");
                        break;
                    }

                    $record = NBNServiceActionLog::on('mysql')->where('service_id', $serviceId)
                        ->where('action', 'Pending Termination')
                        ->orderByDesc('created_at')
                        ->first();
                    $record->status = $rejectedReason;
                    $record->save();

                break; 

            //Appointment Related Events
            case 'appointment.booked.event':
                $orderId = $payload['orderId'] ?? null;
                $serviceId = $payload['serviceId'] ?? null;

                if (!$orderId || !$serviceId) {
                    Log::warning("Missing orderId or serviceId in payload");
                    break;
                }
                $timezoneOffset = $payload['timezoneOffset'] ?? '+00:00';

                $startTime = !empty($payload['startTime']) ? new \DateTime($payload['startTime']) : null;
                $endTime   = !empty($payload['endTime']) ? new \DateTime($payload['endTime']) : null;

                $tz = new \DateTimeZone($timezoneOffset);
                if ($startTime) $startTime->setTimezone($tz);
                if ($endTime) $endTime->setTimezone($tz);

                $newAppointment = new Appointment();
                $newAppointment->order_id = $orderId;
                $newAppointment->appointment_slot = $payload['slotType'] ?? null;
                $newAppointment->date_appointment_booked = $payload['bookedOn'] ?? null;
                $newAppointment->start_time = $startTime ? $startTime->format('Y-m-d\TH:i:s') : null;
                $newAppointment->end_time = $endTime ? $endTime->format('Y-m-d\TH:i:s') : null;
                $newAppointment->superloop_appointment_status = $payload['status'] ?? null;
                $newAppointment->nbn_appointment_id = $payload['nbnAppointmentId'] ?? null;
                $newAppointment->appointment_id = $payload['id'] ?? null;
                $newAppointment->priority_assist = $payload['priorityAssist'] ?? null;
                $newAppointment->appointment_type = $payload['demandType'] ?? null;
                $newAppointment->save();

                $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();

                if ($order) {
                    $order->order_stage = 'Appointment Booked';
                    $order->save();
                } else {
                    Log::warning("No matching order found for order ID: $orderId");
                }

                $appointment = Appointment::on('mysql')->where('nbn_appointment_id', $payload['nbnAppointmentId'])->latest()->first();
                $maildata = [
                    "email" => $order->reseller_email,
                    "title" => 'Appointment Booked '. $order->reference.' - '. $order->end_user
                ];

                Mail::send('nbn_email.superloop-appointment-booked', ['appointment' => $appointment, 'order' => $order], function ($message) use ($maildata) {
                    $message->to($maildata["email"])
                        ->subject($maildata["title"]);
                });
                
                EmailDetail::on('mysql')->create([
                    'reference' => $order->reference,
                    'email_sub' => 'Appointment Booked '. $order->reference.' - '. $order->end_user,
                    'email_address' => $order->reseller_email
                ]);
                break;

            case 'appointment.reschedule-required.event':
                    $orderId = $payload['orderId'] ?? null;
                    $serviceId = $payload['serviceId'] ?? null;

                    if (!$orderId || !$serviceId) {
                        Log::warning("Missing orderId or serviceId in payload");
                        break;
                    }                    

                    $appointment = Appointment::on('mysql')->where('order_id', $orderId)->first();
                    $appointment->superloop_appointment_status = 'Reschedule Required';
                    $appointment->appointment_reschedule_reason = $payload['reason'] ?? null;
                    $appointment->save();

                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();

                    if ($order) {
                        $order->order_stage = 'Appointment Reschedule Required';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }

                    break;
            case 'appointment.rescheduled.event':
                    $orderId = $payload['orderId'] ?? null;
                    $serviceId = $payload['serviceId'] ?? null;

                    if (!$orderId || !$serviceId) {
                        Log::warning("Missing orderId or serviceId in payload");
                        break;
                    }
                    // Parse timezone offset
                    $timezoneOffset = $payload['timezoneOffset'] ?? '+00:00';

                    // Convert startTime and endTime to DateTime objects with correct offset
                    $startTime = !empty($payload['startTime']) ? new \DateTime($payload['startTime']) : null;
                    $endTime   = !empty($payload['endTime']) ? new \DateTime($payload['endTime']) : null;

                    // Apply timezone offset
                    $tz = new \DateTimeZone($timezoneOffset);
                    if ($startTime) $startTime->setTimezone($tz);
                    if ($endTime) $endTime->setTimezone($tz);

                    $appointment = Appointment::on('mysql')->where('order_id', $orderId)->first();
                    $appointment->superloop_appointment_status = 'Rescheduled';
                    $appointment->start_time = $startTime ? $startTime->format('Y-m-d\TH:i:s') : null;
                    $appointment->end_time = $endTime ? $endTime->format('Y-m-d\TH:i:s') : null;
                    $appointment->appointment_changed_date_time = !empty($payload['rescheduledOn']) && strtotime($payload['rescheduledOn']) !== false ? date('Y-m-d\TH:i:sO', strtotime($payload['rescheduledOn'])) : null;
                    $appointment->save();

                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();

                    if ($order) {
                        $order->order_stage = 'Appointment Rescheduled';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }

                    $appointment = Appointment::on('mysql')->where('order_id', $orderId)->latest()->first();
                    $maildata = [
                        "email" => $order->reseller_email,
                        "title" => 'Appointment Rescheduled '. $order->reference.' - '. $order->end_user
                    ];

                    Mail::send('nbn_email.nbn-appointment-rescheduled', ['appointment' => $appointment, 'order' => $order], function ($message) use ($maildata) {
                        $message->to($maildata["email"])
                            ->subject($maildata["title"]);
                    });
                    
                    EmailDetail::on('mysql')->create([
                        'reference' => $order->reference,
                        'email_sub' => 'Appointment Rescheduled '. $order->reference.' - '. $order->end_user,
                        'email_address' => $order->reseller_email
                    ]);
                    break;
            case 'appointment.completed.event':
                    $orderId = $payload['orderId'] ?? null;
                    $serviceId = $payload['serviceId'] ?? null;

                    if (!$orderId || !$serviceId) {
                        Log::warning("Missing orderId or serviceId in payload");
                        break;
                    }
                    
                    $appointment = Appointment::on('mysql')->where('order_id', $orderId)->first();
                    $appointment->superloop_appointment_status = 'Completed';
                    $appointment->appointment_changed_date_time = !empty($payload['completedOn']) && strtotime($payload['completedOn']) !== false ? date('Y-m-d\TH:i:sO', strtotime($payload['completedOn'])) : null;
                    $appointment->save();

                    $order = OrderDetails::on('mysql')->where('order_id', $orderId)->first();

                    if ($order) {
                        $order->order_stage = 'Appointment Completed';
                        $order->save();
                    } else {
                        Log::warning("No matching order found for order ID: $orderId");
                    }
                    

                    break;
            case 'appointment.cancelled.event':
                    $orderId = $payload['orderId'] ?? null;
                    $serviceId = $payload['serviceId'] ?? null;
                
                    if (!$orderId || !$serviceId) {
                        Log::warning("Missing orderId or serviceId in payload");
                        break;
                    }
                
                    $appointment = Appointment::on('mysql')->where('order_id', $orderId)->first();
                    if ($appointment) {
                        $appointment->superloop_appointment_status = 'Cancelled';
                        $appointment->appointment_changed_date_time = !empty($payload['cancelledOn']) && strtotime($payload['cancelledOn']) !== false ? date('Y-m-d\TH:i:sO', strtotime($payload['cancelledOn'])) : null;
                        $appointment->save();
                    } else {
                        Log::warning("No matching appointment found for order ID: $orderId");
                    }
            
                    break;          
            default:
            Log::warning("Unhandled event type: $eventType");

        	
        }

        return response()->json(['status' => 'ok']);
    }

    public function createDHCP(string $slan, string $clan, string $ipAddress, OrderDetails $order): array
    {
        $result = [];

        if ($slan === '0' || $clan === '0') {
            return ['errors' => ['SLAN or CLAN cannot be 0']];
        }

        $servers = [
            'eqxmktipoe.buroserv.com.au',
            'gsmktipoe.buroserv.com.au'
        ];

        foreach ($servers as $server) {
            $radiusIP = RadiusIP::on('mysql')->where('ip_address', $ipAddress)->first();

            $gatewayIp = null;

            if ($radiusIP) {
                $gatewayIp = $server === 'eqxmktipoe.buroserv.com.au'
                    ? ($radiusIP->gateway_ip2 ?? null)
                    : ($radiusIP->gateway_ip1 ?? null);
            }

            $gatewayIp = $gatewayIp ?: (
                $server === 'eqxmktipoe.buroserv.com.au'
                    ? '103.232.196.2'
                    : '103.232.196.1'
            );

            $serverResult = [
                'server' => $server,
                'vlan' => null,
                'ip' => null,
                'dhcp' => null,
                'filter' => null,
                'errors' => []
            ];

            $baseUrl = "https://$server/rest/";
            $headers = ['Content-Type' => 'application/json'];

            // Create VLAN
            $vlanData = [
                "arp" => "proxy-arp",
                "disabled" => "false",
                "interface" => "Vlan$slan",
                "mtu" => "1500",
                "name" => "Vlan$slan.$clan",
                "use-service-tag" => "false",
                "vlan-id" => $clan
            ];

            $vlanResp = $this->sendRequest($baseUrl . "interface/vlan", $vlanData, $headers, $server);

            NBNTraceLog::create([
                'buroflow_reference' => $order->reference,
                'action' => 'VLAN Creation',
                'response' => json_encode($vlanResp)
            ]);

            if ($vlanResp['error']) {
                $serverResult['vlan'] = 'No';
                $serverResult['errors'][] = "VLAN creation failed: " . $vlanResp['message'];
                $result[] = $serverResult;
                continue;
            }
            $serverResult['vlan'] = 'Yes';

            // Create IP 
            $ipData = [
                "address" => "$gatewayIp/32",
                "disabled" => "false",
                "interface" => "Vlan$slan.$clan",
                "network" => $ipAddress
            ];

            $ipResp = $this->sendRequest($baseUrl . "ip/address", $ipData, $headers, $server);

            NBNTraceLog::create([
                'buroflow_reference' => $order->reference,
                'action' => 'IP Creation',
                'response' => json_encode($ipResp)
            ]);

            if ($ipResp['error']) {
                $serverResult['ip'] = 'No';
                $serverResult['errors'][] = "IP creation failed: " . $ipResp['message'];
                $result[] = $serverResult;
                continue;
            }
            $serverResult['ip'] = 'Yes';

            // Create DHCP
            $dhcpData = [
                "interface" => "Vlan$slan.$clan",
                "disabled" => "false",
                "name" => "Vlan$slan.$clan",
                "use-radius" => "yes",
                "add-arp" => "yes",
                "lease-script" => "IPOERoute"
            ];

            $dhcpResp = $this->sendRequest($baseUrl . "ip/dhcp-server", $dhcpData, $headers, $server);

            NBNTraceLog::create([
                'buroflow_reference' => $order->reference,
                'action' => 'DHCP Creation',
                'response' => json_encode($dhcpResp)
            ]);

            if ($dhcpResp['error']) {
                $serverResult['dhcp'] = 'No';
                $serverResult['errors'][] = "DHCP server creation failed: " . $dhcpResp['message'];
                $result[] = $serverResult;
                continue;
            }
            $serverResult['dhcp'] = 'Yes';

            //Update Order
            if ($server === 'gsmktipoe.buroserv.com.au') {
                $order->dhcp1_created = true;
            } else {
                $order->dhcp2_created = true;
            }
            $order->save();

            // Filter 
            $filterData = [
                "chain" => "BURONET-IPV4-IBGP-STATICS",
                "disabled" => "false",
                "rule" => "if (dst in $ipAddress/32 && dst-len==32) {reject}",
                "comment" => $ipAddress,
                "place-before" => "0"
            ];

            $filterResp = $this->sendRequest($baseUrl . "routing/filter/rule", $filterData, $headers, $server);

            NBNTraceLog::create([
                'buroflow_reference' => $order->reference,
                'action' => 'Filter Creation',
                'response' => json_encode($filterResp)
            ]);

            if ($filterResp['error']) {
                $serverResult['filter'] = 'No';
                $serverResult['errors'][] = "Filter creation failed: " . $filterResp['message'];
                $result[] = $serverResult;
                continue;
            }
            $serverResult['filter'] = 'Yes';

            $result[] = $serverResult;
        }

        return $result;
    }

    protected function sendRequest(string $url, array $data, array $headers, string $router): array
    {
        try {

        $username = 'buroflow';
        $password = $router === 'gsmktipoe.buroserv.com.au'
            ? 'fhu37hfjyu7erh*tU'
            : 'qehf73j2*fdsh712jhkasdu7GHyt62jH';

            $response = Http::withBasicAuth($username, $password)
                ->withHeaders($headers)
                ->timeout(30)
                ->put($url, $data);
            if ($response->successful()) {
                return [
                    'error' => false,
                    'data'  => $response->json()
                ];
            }

            return [
                'error' => true,
                'message' => $response->body(),
                'status' => $response->status()
            ];

        } catch (\Exception $e) {

            return [
                'error' => true,
                'message' => $e->getMessage()
            ];
        }
    }


    private function terminateRadiusEntries(string $username, $serviceType): array
    {
        $trimmedUsername = trim($username);
        $formData = [];

        $radcheckDeleted = 0;
        $radreplyDeleted = 0;
        $radusergroupDeleted = 0;
        $ipoeRadcheckDeleted = 0;
        $ipoeRadreplyDeleted = 0;
        $ipoeRadusergroupDeleted = 0;

        if ($serviceType === 'PPPOE' || $serviceType === 'IPOE') {
            $radcheckDeleted = Radcheck::where('username', $trimmedUsername)->delete();
            $radreplyDeleted = Radreply::where('username', $trimmedUsername)->delete();
            $radusergroupDeleted = Radusergroup::where('username', $trimmedUsername)->delete();

            if ($serviceType === 'IPOE') {
                $ipoeRadcheckDeleted = IPOERadcheck::where('username', $trimmedUsername)->delete();
                $ipoeRadreplyDeleted = IPOERadreply::where('username', $trimmedUsername)->delete();
                $ipoeRadusergroupDeleted = IPOERadusergroup::where('username', $trimmedUsername)->delete();
            }
        }

        $classicRadiusDeleted = ($radcheckDeleted + $radreplyDeleted + $radusergroupDeleted) > 0;
        $ipoeRadiusDeleted = ($ipoeRadcheckDeleted + $ipoeRadreplyDeleted + $ipoeRadusergroupDeleted) > 0;

        $deleted = false;
	    
    	if ($serviceType === 'PPPOE') {
    	    $deleted = $classicRadiusDeleted;
    	} elseif ($serviceType === 'IPOE') {
        	$deleted = $classicRadiusDeleted && $ipoeRadiusDeleted;
    	}

        return [
            'deleted' => $deleted,
        ];
    }

    public function terminateDhcpAndInterfaces(string $ipAddress, string $cvlan, string $svlan): bool
    {
        $routers = [
            'eqxmktipoe.buroserv.com.au',
            'gsmktipoe.buroserv.com.au',
        ];

        $filterComment = $ipAddress;
        $dhcpName = "Vlan{$svlan}.{$cvlan}";
        $vlanName = "Vlan{$svlan}.{$cvlan}";

        $overallSuccess = true;

        foreach ($routers as $router) {
            try {
                $allDeleted = true;

                $filterId = $this->getMikrotikResourceId($router, 'routing/filter/rule', ['comment' => $filterComment]);
                if ($filterId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'routing/filter/rule', $filterId)->successful();
                }

                $dhcpId = $this->getMikrotikResourceId($router, 'ip/dhcp-server', ['name' => $dhcpName]);
                if ($dhcpId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'ip/dhcp-server', $dhcpId)->successful();
                }

                $ipAddrId = $this->getMikrotikResourceId($router, 'ip/address', ['interface' => $vlanName]);
                if ($ipAddrId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'ip/address', $ipAddrId)->successful();
                }

                $vlanId = $this->getMikrotikResourceId($router, 'interface/vlan', ['name' => $vlanName]);
                if ($vlanId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'interface/vlan', $vlanId)->successful();
                }

                $overallSuccess &= $allDeleted;

            } catch (\Exception $e) {
                Log::error("Router cleanup failed for {$router}", ['error' => $e->getMessage()]);
                $overallSuccess = false;
            }
        }

        return $overallSuccess;
    }

    protected function getMikrotikResourceId($router, $endpoint, array $queryParams)
    {
        $username = '';
        $password = '';

        if ($router === 'gsmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'fhu37hfjyu7erh*tU';
        } elseif ($router === 'eqxmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'qehf73j2*fdsh712jhkasdu7GHyt62jH';
        }

        $response = Http::withBasicAuth($username, $password)
            ->get("https://{$router}/rest/{$endpoint}", $queryParams);

        if ($response->successful() && !empty($response->json())) {
            $data = $response->json();
            return $data[0]['.id'] ?? null;
        }

        return null;
    }

    protected function deleteMikrotikResource($router, $endpoint, $id)
    {
        $username = '';
        $password = '';

        if ($router === 'gsmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'fhu37hfjyu7erh*tU';
        } elseif ($router === 'eqxmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'qehf73j2*fdsh712jhkasdu7GHyt62jH';
        }

        return Http::withBasicAuth($username, $password)
            ->delete("https://{$router}/rest/{$endpoint}/{$id}");
    }

}
