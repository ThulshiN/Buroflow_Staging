<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\NBNSpeeds;
use App\Models\Reseller;
use App\Models\RadiusIP;
use Illuminate\Support\Facades\Auth;
use App\Models\SuperloopOrder;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use DateTime;
use Carbon\Carbon;
use App\Models\Radacct;
use App\Models\NbnOrder;



class SuperloopQntrlController extends Controller
{
    private const API_URL = 'https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token';
    private const CLIENT_ID = 'sl-360-buroserv';
    private const PASSPHRASE = 'Bm@8T4mo';
    
    private const ZOHO_BASE_URL = 'https://orchestly.zoho.com/blueprint/api/buroserv/job';
    private const SUPERLOOP_API_BASE = 'https://360-api.superloop.com/api/connect';

    // Order Status Constants
    private const ORDER_STATUS_MAPPING = [
        '31914000000046147' => 'Submitted',
        '31914000000046148' => 'Awaiting Transfer',
    	'31914000010021065' => 'Order Submitted',
    	'31914000010021054' => 'Awaiting Order Submission',
        '31914000000046150' => 'Cancelled',
        '31914000000046151' => 'Error',
        '31914000000046152' => 'Closed',
        '31914000001903501' => 'Service Delivered',
        '31914000008967953' => 'Appointment Booked',
        '31914000008967954' => 'Awaiting Appointment',
    	'31914000009803403' => 'Terminated',
    ];
    
    // Installation Options
    private const NTD_INSTALLATION_MAPPING = [
        'nbn-dispatch' => '31914000008967977',
        'nbn-no-action' => '31914000008967976',
        'nbn-tech' => '31914000008967975',
    ];
    
    // Service Types
    private const SERVICE_TYPE_MAPPING = [
        'IPOE' => '31914000009002008',
        'PPPOE' => '31914000009002007',
    ];

    private string $privateKeyFile;

    public function __construct()
    {
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function index()
    {
        $reseller = Reseller::find(1);
        $tenant = tenant();
        $accessToken = $this->getZohoAccessToken();
        
        $cards = $this->fetchCardsFromZoho($accessToken, $reseller, $tenant);
        
        return view('api.auth.qntrlsuperloop.index', compact('cards'));
    }

    public function store(array $data, $sq)
    {
        $superloopToken = $this->getSuperloopToken();
        $availableProducts = $sq->raw['availableProducts']['tc4']['options'] ?? null;
        $plan = $this->resolvePlan($data['customfield_dropdown6'],$availableProducts);
        $cardData = $this->buildCardData($data, $sq, $superloopToken, $plan);

        $response = $this->createZohoCard($cardData);
        $statusMap = [
                '31914000000046147' => 'Submitted',
                '31914000000046148' => 'Awaiting Transfer',
                '31914000000046149' => 'Transfer Completed',
                '31914000001903501' => 'Service Delivered',
                '31914000000046150' => 'Cancelled',
                '31914000000046151' => 'Error',
                '31914000000046152' => 'Closed',
                '31914000008967953' => 'Appointment Booked',
                '31914000008967954' => 'Awaiting Appointment',
                '31914000010021065' => 'Order Submitted',
                '31914000010021054' => 'Awaiting Order Submission',
                '31914000009803403' => 'Terminated',
            ];            
    	
    		$layout = $cardData['layout_id'];
    		if (in_array($layout, [
                '31914000008967923', 
                '31914000009020091', 
            ])) {
                $orderType = 'new';
            } elseif (in_array($layout, [
                '31914000009019507', 
                '31914000009009787', 
            ])) {
                $orderType = 'transfer';
            } else {
                $orderType = 'unknown';
            }     	
    
        if ($response->successful()) {
            $responseBody = $response->json();
        	$rawScheduledTime = $responseBody['fields']['customfield_date25_utc'] ?? null;
			$scheduled_time = null;
			$orderStatus = $statusMap[$responseBody['fields']['customfield_dropdown4']] ?? '';
        	$createdDate = isset($responseBody['fields']['customfield_date3'])
                ? Carbon::createFromTimestampMs((int) $responseBody['fields']['customfield_date3'])->format('Y-m-d H:i:s')
                : null;

            if ($rawScheduledTime) {
                try {
                    $scheduled_time = Carbon::parse($rawScheduledTime)->toDateTimeString();
                } catch (\Exception $e) {
                    try {
                        $scheduled_time = Carbon::createFromFormat('d/m/Y H:i', $rawScheduledTime)->toDateTimeString();
                    } catch (\Exception $ex) {
                        $scheduled_time = null;
                    }
                }
            }
	    		SuperloopOrder::on('mysql')->create([
                'card_no'            => isset($responseBody['no']) ? $responseBody['no'] : null,
                'card_id'            => isset($responseBody['id']) ? $responseBody['id'] : null,
                'creation_date'      => now(),
                'scheduled_time'     => $scheduled_time,
                'buroflow_reference' => isset($responseBody['fields']['customfield_shorttext22']) ? $responseBody['fields']['customfield_shorttext22'] : null,
                'reseller_id'        => isset($responseBody['fields']['customfield_shorttext46']) ? $responseBody['fields']['customfield_shorttext46'] : null,
                'reseller'           => isset($responseBody['fields']['customfield_shorttext24']) ? $responseBody['fields']['customfield_shorttext24'] : null,
                'stage'              => isset($responseBody['stage_name']) ? $responseBody['stage_name'] : null,
                'location_id'        => isset($responseBody['fields']['customfield_shorttext14']) ? $responseBody['fields']['customfield_shorttext14'] : null,
                'installation_id'    => isset($responseBody['fields']['customfield_shorttext113']) ? $responseBody['fields']['customfield_shorttext113'] : null,
                'technologyType'     => isset($responseBody['fields']['customfield_shorttext117']) ? $responseBody['fields']['customfield_shorttext117'] : null,
                'customer_name'      => isset($responseBody['fields']['customfield_shorttext21']) ? $responseBody['fields']['customfield_shorttext21'] : null,
                'customer_reference' => isset($responseBody['fields']['customfield_shorttext22']) ? $responseBody['fields']['customfield_shorttext22'] : null,
                'site_name'          => isset($responseBody['fields']['customfield_shorttext34']) ? $responseBody['fields']['customfield_shorttext34'] : null,
                'address' => 
                    (isset($responseBody['fields']['customfield_shorttext23']) ? $responseBody['fields']['customfield_shorttext23'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext9']) ? $responseBody['fields']['customfield_shorttext9'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext8']) ? $responseBody['fields']['customfield_shorttext8'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext13']) ? $responseBody['fields']['customfield_shorttext13'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext11']) ? $responseBody['fields']['customfield_shorttext11'] : ''),

                'street_number'     => isset($responseBody['fields']['customfield_shorttext23']) ? $responseBody['fields']['customfield_shorttext23'] : null,
                'street_name'       => isset($responseBody['fields']['customfield_shorttext9']) ? $responseBody['fields']['customfield_shorttext9'] : null,
                'suburb'            => isset($responseBody['fields']['customfield_shorttext8']) ? $responseBody['fields']['customfield_shorttext8'] : null,
                'state'             => isset($responseBody['fields']['customfield_shorttext13']) ? $responseBody['fields']['customfield_shorttext13'] : null,
                'post_code'         => isset($responseBody['fields']['customfield_shorttext11']) ? $responseBody['fields']['customfield_shorttext11'] : null,
                'radius_user'       => isset($responseBody['fields']['customfield_shorttext47']) ? $responseBody['fields']['customfield_shorttext47'] : null,
                'radius_password'   => isset($responseBody['fields']['customfield_shorttext49']) ? $responseBody['fields']['customfield_shorttext49'] : null,
                'ip_address'        => isset($responseBody['fields']['customfield_shorttext28']) ? $responseBody['fields']['customfield_shorttext28'] : null,
                'service_type'      => isset($responseBody['fields']['customfield_shorttext158']) ? $responseBody['fields']['customfield_shorttext158'] : null,
                'service_provider'  => isset($data['service_provider']) ? $data['service_provider'] : null,
                'notes'             => isset($responseBody['layout_name']) ? $responseBody['layout_name'] : null,
            ]);
        	
        	NbnOrder::on('mysql')->create([
            	'reference' 		=> isset($responseBody['fields']['customfield_shorttext22']) ? $responseBody['fields']['customfield_shorttext22'] : null,
                'card_id'           => isset($responseBody['id']) ? $responseBody['id'] : null,
				'order_type'		=> $orderType,
                'reseller_id'       => isset($responseBody['fields']['customfield_shorttext46']) ? $responseBody['fields']['customfield_shorttext46'] : null,
                'reseller'          => isset($responseBody['fields']['customfield_shorttext24']) ? $responseBody['fields']['customfield_shorttext24'] : null,
				'card_stage'		=> isset($responseBody['stage_name']) ? $responseBody['stage_name'] : null,
            	'order_status'      => $orderStatus,
                'loc_id'        	=> isset($responseBody['fields']['customfield_shorttext14']) ? $responseBody['fields']['customfield_shorttext14'] : null,
                'address' 			=> 
            		(isset($responseBody['fields']['customfield_shorttext20']) ? $responseBody['fields']['customfield_shorttext20'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext23']) ? $responseBody['fields']['customfield_shorttext23'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext9']) ? $responseBody['fields']['customfield_shorttext9'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext8']) ? $responseBody['fields']['customfield_shorttext8'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext13']) ? $responseBody['fields']['customfield_shorttext13'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext11']) ? $responseBody['fields']['customfield_shorttext11'] : ''),
            	'created_date'		=> $createdDate,
                'schedule_date'    => $scheduled_time,
                'service_type'      => isset($responseBody['fields']['customfield_shorttext101']) ? $responseBody['fields']['customfield_shorttext101'] : 'PPPOE',
                'end_user'          => isset($responseBody['fields']['customfield_shorttext21']) ? $responseBody['fields']['customfield_shorttext21'] : null,
            	'carrier'			=> 'Superloop',
                'radius_user'       => isset($responseBody['fields']['customfield_shorttext47']) ? $responseBody['fields']['customfield_shorttext47'] : null,
                'radius_password'   => isset($responseBody['fields']['customfield_shorttext49']) ? $responseBody['fields']['customfield_shorttext49'] : null,
            	'contact_name'		=> isset($responseBody['fields']['customfield_shorttext52']) ? $responseBody['fields']['customfield_shorttext52'] : null,
            	'contact_email'     => isset($responseBody['fields']['customfield_shorttext10']) ? $responseBody['fields']['customfield_shorttext10'] : null,
                'contact_phone'     => isset($responseBody['fields']['customfield_shorttext15']) ? $responseBody['fields']['customfield_shorttext15'] : null,
                'ipAddress'         => isset($responseBody['fields']['customfield_shorttext28']) ? $responseBody['fields']['customfield_shorttext28'] : null,            	
            ]);
        	// Update RadiusIP database table.
            if ($data['show_radius'] != false) {
                $radiusIP = RadiusIP::on('mysql')->where('ip_address',$data['rad_ip'])->first();
                $user_id  = Auth::id();
                
                $radiusIP->buroflow_reference = $data['customfield_shorttext22'];
                $radiusIP->user_id = $user_id;
                // Save to the database table.
                $radiusIP->save();
            }
            $this->showSuccessNotification();
         
        } else {
        	$errorMessage = $response->json('message') ?? $response->body(); 
            $this->showErrorNotification($errorMessage);
            Log::error('Qntrl Card Creation Failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
        }
        
		if ($data['ordersType'] === true) {
            return to_route('orders.nbn', ['type' => 'new']);
        } elseif ($data['ordersType'] === false) {
            return to_route('orders.nbn', ['type' => 'transfer']);
        }        
    }

    public function show($cardId)
    {
        $accessToken = $this->getZohoAccessToken();
        $card = $this->fetchCardDetails($cardId, $accessToken);

        if (!$card) {
            return view('api.auth.qntrlsuperloop.show', ['card' => null]);
        }

        $card = $this->mapOrderStatus($card);

        $orderId = $card['customfield_shorttext35'] ?? null;
        $reschedulePending = false;

        if ($orderId) {
            $reschedulePending = \App\Models\AppointmentDetail::on('mysql')
                ->where('order_id', $orderId)
                ->where('activity', 'Rescheduled')
                ->where('status', 'pending')
                ->exists();
        }

        // Superloop-specific helpers
        $appointmentData = $this->fetchAppointmentData($card);
        [$stag, $ctag, $serviceId] = $this->fetchServiceData($card);
        
        $layout = $card['layout_id'];

        if ($card['customfield_shorttext101'] === 'IPOE') {
            $liveStatus = $this->checkStatus($card['customfield_shorttext100']);
        } elseif ($card['customfield_shorttext101'] === 'PPPOE') {
            $liveStatus = $this->checkStatusPPPOE($card['customfield_shorttext47']);
        }
        return view('api.auth.qntrlsuperloop.show', [
            'card' => $card,
            'liveStatus' => $liveStatus ?? null,
            'appointmentData' => $appointmentData,
            'stag' => $stag,
            'ctag' => $ctag,
            'serviceId' => $serviceId,
            'reschedulePending' => $reschedulePending,
        ]);
    }



    public function update(Request $request)   
    {
        $accessToken = $this->getZohoAccessToken();
        $superloopToken = $this->getSuperloopToken();
        $cardId = $request['cardId'];

        $formData = [];
        if ($request['customfield_dropdown4'] != null) {
            $formData['customfield_dropdown4'] = $request['customfield_dropdown4'];
            $formData['customfield_longtext9'] = $superloopToken['access_token'];

            $response = Http::asForm()->withHeaders([
            'Authorization' => $accessToken
            ])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$cardId, $formData);
            if ($response->successful()) {
                $updateStatus = json_decode($response, true);
                Notification::make()
                    ->title('Order Cancelled Successfully.')
                    ->success()
                    ->persistent()
                    ->send();
            }

        }


        if ($request['due_date'] != null) {
            $show_date = new DateTime($request['due_date']);
            $formData['customfield_date25'] = $show_date->format('Y-m-d\TH:i:sO');
            $newDate = $request['due_date'];

            $response = Http::asForm()->withHeaders([
            'Authorization' => $accessToken
            ])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$cardId, $formData);

            if ($response->successful()) {
	            $updateStatus = json_decode($response, true);
        	    $scheduled_task = SuperloopOrder::on('mysql')->where('card_id', $cardId)->first();
                $NbnOrder = NbnOrder::on('mysql')->where('card_id', $cardId)->first();
                if ($scheduled_task) {
                    $scheduled_task->scheduled_time = Carbon::parse($newDate); // ensures proper datetime format
                    $scheduled_task->save();

                    Log::info("Scheduled time updated for card ID {$cardId} to {$scheduled_task->scheduled_time}");
                } else {
                    Log::warning("SuperloopOrder not found for card ID: {$cardId}");
                }

                if ($NbnOrder) {
                    $NbnOrder->schedule_date = Carbon::parse($newDate); // ensures proper datetime format
                    $NbnOrder->save();

                    Log::info("Scheduled time updated for card ID {$cardId} to {$NbnOrder->schedule_date}");
                } else {
                    Log::warning("SuperloopOrder not found for card ID: {$cardId}");
                }
    		}else {
            Log::error("API request failed while updating due_date. Card ID: {$cardId}. Response: " . $response->body());
            }
        }
        return to_route('superloop.show-nbn-order', $cardId);
    }

    // private function fetchCardsFromZoho(string $accessToken, Reseller $reseller, $tenant): array
    // {
    //     $cards = [];
        
    //     foreach (self::LAYOUT_IDS as $layoutId) {
    //         $response = Http::withHeaders(['Authorization' => $accessToken])
    //             ->get(self::ZOHO_BASE_URL, [
    //                 'layout_id' => $layoutId,
    //                 'sort_by' => 'modified_date',
    //                 'sort_order' => 'descending'
    //             ]);

    //         if ($response->successful()) {
    //             $returnCards = $response->json();
    //             $cards = array_merge($cards, $this->filterCardsByTenant($returnCards['job_list'], $tenant, $reseller));
    //         } else {
    //             Log::error("Zoho API request failed for layout_id {$layoutId}", [
    //                 'status' => $response->status(),
    //                 'body' => $response->body()
    //             ]);
    //         }
    //     }
        
    //     return $cards;
    // }

    // private function filterCardsByTenant(array $cards, $tenant, Reseller $reseller): array
    // {
    //     if ($tenant->id === 'admin') {
    //         return $cards;
    //     }
        
    //     return array_filter($cards, function ($card) use ($reseller) {
    //         return isset($card['fields']['customfield_shorttext46']) &&
    //                $card['fields']['customfield_shorttext46'] === $reseller->reseller_id;
    //     });
    // }

    private function resolvePlan(string $nbnSpeedId, array $availableProducts): ?array
    {
        $speed = NBNSpeeds::on('mysql')->find($nbnSpeedId);
    
        if (!$speed || !$speed->speed) {
            return null;
        }
    
        $planName = $speed->speed;
        $formattedSpeed = null;
    
        // Extract speeds like "25/10"
        if (preg_match('/(\d+)\s*Mbps\s*\/\s*(\d+)\s*Mbps/i', $planName, $matches)) {
            $formattedSpeed = "{$matches[1]}mbps/{$matches[2]}mbps";
    
            // Optional: match the plan name from available products
            if (!empty($availableProducts)) {
                foreach ($availableProducts as $option) {
                    if (strpos($option, "{$matches[1]}/{$matches[2]}") !== false) {
                        $planName = $option; // use matched product name
                        break;
                    }
                }
            }
        }
    
        return [
            'plan_name' => $planName,
            'speed_mbps' => $formattedSpeed,
        ];
    } 
    private function buildCardData(array $data, $sq, array $superloopToken, ?array $plan): array
    {
        if($data['service_type'] === 'IPOE'){
            $GatewayIP1 = '103.232.196.1';
        	$GatewayIP2 = '103.232.196.2';
        }else{
            $GatewayIP1 = null;
        	$GatewayIP2 = null;
        }
        $serviceClass = $sq->raw['serviceClass'] ?? null;
        $qualificationSearchId = $sq->raw['qualificationSearchId'] ?? null;
        $remoteQualificationSearchId = $sq->raw['remoteQualificationSearchId'] ?? null;
    	if (isset($data['ordersType'], $data['infrastructureId']) && $data['ordersType'] === true && !empty($data['infrastructureId'])) {
    		$ntdInstallation = $data['installationType'] ?? null;
		} elseif (empty($data['infrastructureId'])) {
    		$ntdInstallation = 'nbn-tech';
		} elseif($data['ordersType'] === false) {
		    $ntdInstallation =	'nbn-no-action';
    	}

    	$fee = 0;

		// Check if infrastructures exist and have subsequent installation charge add this charge
		if (!empty($sq->raw['infrastructures'])) {
		    // Find the selected infrastructure
		    $selectedInfra = null;
		    foreach ($sq->raw['infrastructures'] as $infra) {
		        if (($data['infrastructureId'] ?? '') === ($infra['infrastructureId'] ?? '')) {
		            $selectedInfra = $infra;
		            break;
		        }
		    }

		    if ($selectedInfra) {
		        // Get subsequent installation charge
		        $subsequentCharge = $selectedInfra['subsequentInstallationCharge'] ?? null;

        		if ($subsequentCharge && !empty($subsequentCharge['applies']) && $subsequentCharge['applies'] === true) {
            		$fee = floatval($subsequentCharge['fees']['tc4'][0]['oneTimeCharge']['amount'] ?? 0);
        		} else {
            		$fee = 0;
        		}
    		}
		}
    	//Get Additional CPI/NTD add this charge
        if($data['infrastructureId'] == null && $data['additionalCpiFee'] != null){
            $fee = $data['additionalCpiFee'];
        }
    	$ndc = $sq->raw['newDevelopmentsCharge'] ?? null;

		$NDFfee = 0.0;

		if (
		    $ndc &&
		    !empty($ndc['applies']) &&
    		$ndc['applies'] === true &&
    		!empty($ndc['fees']) &&
    		!empty($ndc['fees']['tc4'])
		) {
    		foreach ($ndc['fees']['tc4'] as $feeItem) {
        		if (!empty($feeItem['name']) && $feeItem['name'] === 'NDF') {
            		$NDFfee = floatval($feeItem['oneTimeCharge']['amount'] ?? 0);
            		break; 
        		}
    		}
		}

        $orderId = $sq->raw['orderId'] ?? null;
        $technologyType = $sq->raw['technologyType'] ?? null;
        $ntdInstallationId = self::NTD_INSTALLATION_MAPPING[$ntdInstallation] ?? '';
        $aggregationMethodId = self::SERVICE_TYPE_MAPPING[$data['service_type']] ?? '';
        $planSpeed = $plan['speed_mbps'];
        $planName = $plan['plan_name'];
    	$portId = $data['portId'] ?? '';
    	$ntdType = $data['ntdType'] ?? null;
    	$ntd_installation_fee = null;
    
		if($ntdType != null){
        	$generationTwoNtds = $sq->raw['generationTwoNtds'] ?? [];
    		foreach ($generationTwoNtds as $ntd) {
        		if (isset($ntd['name']) && $ntd['name'] === $ntdType) {
            		// Get the NTD name
            		$ntdName = $ntd['name'] ?? null;
				
            		// Get one-time charge if available
            		if (!empty($ntd['fees']['tc4'][0]['oneTimeCharge']['amount'])) {
                		$ntd_installation_fee = $ntd['fees']['tc4'][0]['oneTimeCharge']['amount'];
            		}
            		break;
        		}
    		}
        }
        return [
            'title' => ($data['customfield_shorttext22'] ?? '') . ' - ' . ($data['customfield_shorttext14'] ?? ''),
            'creation_date' => $data['creation_date'] ?? Carbon::now(),
            'preferred_order_submission_date' => $data['duedate'] ?? '',
            'reseller' => $data['reseller'] ?? '',
            'service_type' => $data['service_type'] ?? '',
            'reseller_id' => $data['resellerId'] ?? '',
            'order_status' => '31914000000046147',
            'reseller_mobile_contact' => $data['customfield_shorttext7'] ?? '',
            'buroflow_reference' => $data['customfield_shorttext22'] ?? '',
            'reseller_email' => $data['customfield_shorttext25'] ?? '',
            'customer_name' => $data['customer_name'] ?? '',
            'site_name' => $data['site_name'] ?? '',
        	'unit_number' => $data['customfield_shorttext20'] ?? '',
            'street_number' => $data['customfield_shorttext23'] ?? '',
            'street_name' => $data['customfield_shorttext9'] ?? '',
            'suburb' => $data['customfield_shorttext8'] ?? '',
            'state' => $data['customfield_shorttext13'] ?? '',
            'post_code' => $data['customfield_shorttext11'] ?? '',
            'customer_reference' => $data['customer_reference'] ?? '',
            'superloop_plan_name' => $planName,
	        'superloop_plan_speed' => $planSpeed,
        	'retail_account' => $data['retail_account'], 
        	'mrc' => $data['mrc'],
        	'install_fee' => $data['install_fee'], 
            'loc_id' => $data['customfield_shorttext14'] ?? '',
            'requre_vlan' => 'false',
            'service_class' => $serviceClass,
            'superloop_term' => 1,
            'nbn_qualification_id' => $remoteQualificationSearchId,
            'ntd_installation' => $ntdInstallationId,
            'traffic_class' => 'tc4',
            '360_qualification_id' => $qualificationSearchId,
            'service_restoration_sla' => '31914000001903310',
            'nbn_order_id' => $orderId,
            'infrastructure_id' => $data['infrastructureId'] ?? '',
            'port_id' => ($portId === 0 || $portId === '000') ? '' : $portId,
            'aggregation_method' => $aggregationMethodId,
            'username' => ($data['service_type'] === 'PPPOE' && ($data['show_radius'] ?? true) === false)
			    ? ($data['ims_user'] ?? '')
			    : (!empty($data['rad_user']) || !empty($data['realm'])
		        ? ($data['rad_user'] ?? '') . ($data['realm'] ?? '')
		        : ($data['ims_user'] ?? '')
		    ),
            'password' => $data['rad_pass'] ?? '',
            'ip_address' => $data['rad_ip'] ?? '',
            'realm_id' => $data['realmId'] ?? '',
        	'contract_term'  => $data['customfield_dropdown14'],
            // 'slp_access_token' => 'access_token',
            // 'slp_access_token' => $superloopToken['access_token'],
            'technicianFee' => $data['technicianFee'] ?? '',
        	'contact_name' => $data['contact_name'] ?? '',
            'contact_email' => $data['contact_email'] ?? '',
            'contact_phone' => $data['contact_phone'] ?? '',
            'appointment_required' => ($ntdInstallation === 'nbn-tech') ? '31914000009002103' : '31914000009002104',
            'avc_id' => $data['avc_id'] ?? '',
            'layout_id' => $data['layout_id'] ?? '',
            'gateway_ip1' => $GatewayIP1,
        	'gateway_ip2' => $GatewayIP2,
        	'new_installation_fee' => $fee,
        	'new_developments_charge' => $NDFfee,
        	'ntd_installation_fee' => $ntd_installation_fee ?? '',
        	'radius1' => ($data['service_type'] === 'PPPOE' && ($data['show_radius'] ?? true) === false) ? 'Yes' : '',
			// 'radius2' => ($data['service_type'] === 'IPOE' && ($data['show_radius'] ?? true) === false) ? 'YES' : '',
            'technology_type' => $technologyType,
        	'ntdName' => $data['ntdName'] ?? '',
            'ntdPhoneNumber' => $data['ntdPhoneNumber'] ?? '',
            'ntdBusinessName' => $data['ntdBusinessName'] ?? '',
            'ntdAddressLine1' => $data['ntdAddressLine1'] ?? '',
            'ntdAddressLine2' => $data['ntdAddressLine2'] ?? '',
            'ntdSuburb' => $data['ntdSuburb'] ?? '',
            'ntdPostcode' => $data['ntdPostcode'] ?? '',
        	'ntdState' => $data['ntdState'] ?? '',
        	'ntdAuthorityToLeave' => $data['ntdAuthorityToLeave'] ?? '',
            'ntdDeliveryInstructions' => $data['ntdDeliveryInstructions'] ?? '',
        	'ntdSameAddressDelivery' => $data['ntdSameAddressDelivery'] ?? '',
        	
        ];
    }

    private function createZohoCard(array $cardData)
    {
        //dd($cardData);
        $accessToken = $this->getZohoAccessToken();
        $postData = $this->mapCardDataForZoho($cardData);
        // dd($postData);
        return Http::asForm()
            ->withHeaders(['Authorization' => $accessToken])
            ->post(self::ZOHO_BASE_URL, $postData);
    }

    private function fetchCardDetails(string $cardId, string $accessToken): ?array
    {
        $response = Http::withHeaders(['Authorization' => $accessToken])
            ->get(self::ZOHO_BASE_URL . '/' . $cardId);
        
        if ($response->successful()) {
            $data = $response->json();
            return $data['job_details'] ?? null;
        }
        
        Log::error("Failed to fetch card details for ID: {$cardId}");
        return null;
    }

    private function mapOrderStatus(array $card): array
    {
        $orderStatus = $card['customfield_dropdown4'] ?? '';
        $card['customfield_dropdown4'] = self::ORDER_STATUS_MAPPING[$orderStatus] ?? '';
        return $card;
    }

    private function fetchAppointmentData(array $card): ?array
    {
        $appointmentId = $card['customfield_shorttext60'] ?? null;
        $orderId = $card['customfield_shorttext122'] ?? null;
        $ntdInstallation = $card['customfield_dropdown30'] ?? null;
        
        if ($ntdInstallation !== '31914000008967975' || $appointmentId !== '0' || !$orderId) {
            return null;
        }
        
        $token = $this->getSuperloopToken();
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'x-api-version' => '6',
            'Authorization' => 'Bearer ' . $token['access_token']
        ])->get(self::SUPERLOOP_API_BASE . "/orders/{$orderId}");
        
        if ($response->successful()) {
            $data = $response->json();
            return $data['appointments'][0] ?? null;
        }
        
        Log::warning("Failed to fetch Superloop order for ID: {$orderId}");
        return null;
    }

    private function fetchServiceData(array $card): array
    {
        $cardServiceId = $card['customfield_shorttext10'] ?? null;
        $orderId = $card['customfield_shorttext110'] ?? null;
        
        if ((!empty($cardServiceId) && $cardServiceId !== '0') || empty($orderId)) {
            return [null, null, null];
        }
        
        $token = $this->getSuperloopToken();
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'x-api-version' => '6',
            'Authorization' => 'Bearer ' . $token['access_token']
        ])->get(self::SUPERLOOP_API_BASE . "/orders/{$orderId}");
        
        if (!$response->successful()) {
            return [null, null, null];
        }
        
        $data = $response->json();
        $serviceId = $data['360ServiceId'] ?? null;
        
        if (!$serviceId) {
            return [null, null, null];
        }
        
        $serviceResponse = Http::withHeaders([
            'Content-Type' => 'application/json',
            'x-api-version' => '5',
            'Authorization' => 'Bearer ' . $token['access_token']
        ])->get(self::SUPERLOOP_API_BASE . "/services/{$serviceId}");
        
        if ($serviceResponse->successful()) {
            $serviceData = $serviceResponse->json();
            return [
                $serviceData['subscriberSTag'] ?? null,
                $serviceData['subscriberCTag'] ?? null,
                $serviceId
            ];
        }
        
        Log::warning("Failed to fetch service info for ID: {$serviceId}");
        return [null, null, $serviceId];
    }

    private function mapCardDataForZoho(array $data): array
    {
        // dd($data);
        $return = [
            'title' => $data['title'],
            'customfield_date3' => $data['creation_date'],
        	'customfield_date25' => Carbon::parse($data['preferred_order_submission_date'])->format('Y-m-d\TH:i:sO'),
            'customfield_shorttext24' => $data['reseller'],
            'customfield_shorttext101' => $data['service_type'],
            'customfield_shorttext102' => 'Yes',
            'customfield_shorttext46' => $data['reseller_id'],
            'customfield_dropdown4' => $data['order_status'],
            'customfield_shorttext7' => $data['reseller_mobile_contact'],
            'customfield_shorttext22' => $data['buroflow_reference'],
            'customfield_shorttext25' => $data['reseller_email'],
            'customfield_shorttext21' => $data['customer_name'],
            'customfield_shorttext34' => isset($data['site_name']) ? $data['site_name'] : " ", // Site Name,
        	'customfield_shorttext20' => $data['unit_number'],
            'customfield_shorttext23' => $data['street_number'],
            'customfield_shorttext9' => $data['street_name'],
            'customfield_shorttext8' => $data['suburb'],
            'customfield_shorttext13' => $data['state'],
            'customfield_shorttext11' => $data['post_code'],
            'customfield_shorttext18' => $data['buroflow_reference'],
            'customfield_shorttext103' => $data['superloop_plan_name'],
            'customfield_shorttext104' => $data['superloop_plan_speed'],
	        'customfield_shorttext14' => $data['loc_id'],
            'customfield_shorttext105' => $data['requre_vlan'],
            'customfield_shorttext59' => $data['service_class'],
            'customfield_integer3' => $data['superloop_term'],
            'customfield_shorttext151' => $data['nbn_qualification_id'],
            'customfield_dropdown30' => $data['ntd_installation'],
            'customfield_shorttext107' => $data['traffic_class'],
            'customfield_shorttext111' => $data['360_qualification_id'],
            'customfield_dropdown21' => $data['service_restoration_sla'],
            'customfield_shorttext112' => $data['nbn_order_id'],
            'customfield_shorttext113' => $data['infrastructure_id'],
            'customfield_shorttext115' => $data['port_id'],
            'customfield_dropdown31' => $data['aggregation_method'],
            'customfield_shorttext47' => $data['username'],
            'customfield_shorttext49' => $data['password'],
            'customfield_shorttext28' => $data['ip_address'],
            'customfield_shorttext27' => $data['realm_id'],
        	'customfield_decimal1' => $data['new_installation_fee'],
        	'customfield_decimal2' => $data['new_developments_charge'],
        	'customfield_shorttext16' => $data['retail_account'],
            'customfield_shorttext55' => $data['mrc'], 
            'customfield_shorttext56' => $data['install_fee'], 
            // 'customfield_longtext9' => $data['slp_access_token'],
            'customfield_dropdown32' => $data['appointment_required'],
            'customfield_shorttext52' => $data['contact_name'],
            'customfield_shorttext10' => $data['contact_email'],
            'customfield_shorttext15' => $data['contact_phone'],
        	'customfield_dropdown14'  => $data['contract_term'], 
            'customfield_shorttext99' => $data['avc_id'],
            'customfield_shorttext116' => 'Access Only',
            'layout_id' => $data['layout_id'],
            'customfield_shorttext139' => $data['gateway_ip1'],
        	'customfield_shorttext153' => $data['gateway_ip2'],
            'customfield_shorttext117' => $data['technology_type'],
        	'customfield_shorttext173' => $data['ntd_installation_fee'],
        ];
        
        // Conditionally add radius fields
		if ($data['service_type'] === 'PPPOE') {
		    $return['customfield_shorttext30'] = $data['radius1'];
		} 
		if($data['ntd_installation'] === '31914000008967977'){
        	$return['customfield_shorttext163'] = $data['ntdName'];
        	$return['customfield_shorttext164'] = $data['ntdPhoneNumber'];
        	$return['customfield_shorttext169'] = $data['ntdBusinessName'];
        	$return['customfield_shorttext165'] = $data['ntdAddressLine1'];
        	$return['customfield_shorttext168'] = $data['ntdAddressLine2'];
        	$return['customfield_shorttext166'] = $data['ntdSuburb'];
        	$return['customfield_shorttext161'] = $data['ntdPostcode'];
        	$return['customfield_shorttext167'] = $data['ntdState'];
        	$return['customfield_shorttext162'] = ($data['ntdAuthorityToLeave'] == 1) ? 'true' : 'false';
			$return['customfield_shorttext171'] = ($data['ntdSameAddressDelivery'] == 1) ? 'true' : 'false';
        	$return['customfield_shorttext170'] = $data['ntdDeliveryInstructions'];
        }
    	if($data['ntd_installation'] === '31914000008967975'){
        	$return['customfield_shorttext172'] = $data['technicianFee'];
        }
        // dd($return);
		return $return;
    }

    private function getZohoAccessToken(): string
    {
        $token = ZohoOauth::on('mysql')->latest()->first();
        return 'Zoho-oauthtoken ' . $token->access_token;
    }

    private function getSuperloopToken(): ?array
    {
        try {
            $jwt = $this->generateJWT();

            $postData = [
                'grant_type' => 'client_credentials',
                'client_id' => self::CLIENT_ID,
                'client_assertion_type' => 'urn:ietf:params:oauth:client-assertion-type:jwt-bearer',
                'client_assertion' => $jwt
            ];

            $response = Http::asForm()->post(self::API_URL, $postData);
            $token = $response->json();

            if (isset($token['access_token']) && !empty($token['access_token'])) {
                return $token;
            }

            Notification::make()
                ->title('Access token is missing from the response.')
                ->danger()
                ->persistent()
                ->send();

        } catch (\Throwable $e) {
            Notification::make()
                ->title('Exception occurred: ' . $e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }

        return null;
    }

    private function generateJWT(): string
    {
        $now = CarbonImmutable::now()->timezone('Australia/Brisbane');
        $expiry = $now->addHour();
        
        $payload = [
            'jti' => $this->generateJTI(),
            'iss' => self::CLIENT_ID,
            'sub' => self::CLIENT_ID,
            'aud' => self::API_URL,
            'exp' => $expiry->timestamp,
            'iat' => $now->timestamp,
            'nbf' => $now->timestamp
        ];

        return JWT::encode($payload, $this->getPrivateKey(), 'RS256');
    }

    private function generateJTI(): string
    {
        return strtoupper(bin2hex(openssl_random_pseudo_bytes(16)));
    }

    private function getPrivateKey()
    {
        return openssl_pkey_get_private(
            file_get_contents($this->privateKeyFile), 
            self::PASSPHRASE
        );
    }

    private function showSuccessNotification(): void
    {
        Notification::make()
            ->title('Qntrl Card Created.')
            ->success()
            ->persistent()
            ->send();
    }

    private function showErrorNotification($message): void
    {
        Notification::make()
            ->title('Qntrl Card Creation Failed.')
        	->body($message)
            ->danger()
            ->persistent()
            ->send();
    }

    public function QntrlScheduler($QntrlcardId)
    {
        $token = ZohoOauth::on('mysql')->latest()->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $scheduled_task = SuperloopOrder::on('mysql')->where('card_id', $QntrlcardId)->first();

        if (!$scheduled_task) {
            Log::warning("No SuperloopOrder found with card_id: {$QntrlcardId}");
            return;
        }

        try {
            Log::info("Processing Qntrl card ID: {$QntrlcardId}");

            $notes = strtolower(trim($scheduled_task->notes));
            Log::info("Notes content: {$notes}");

            if (str_contains($notes, 'transfer order')) {
                $dropdownValue = '31914000000046148';
            } elseif (str_contains($notes, 'new order')) {
                $dropdownValue = '31914000010021054';
            } else {
                Log::warning("Notes did not match expected values: {$notes}");
                $scheduled_task->status_updated = 'error';
                $scheduled_task->save();
                return;
            }

            Log::info("Dropdown value selected: {$dropdownValue}");

            $response = Http::asForm()->withHeaders([
                'Authorization' => $accessToken
            ])->post(
                'https://orchestly.zoho.com/blueprint/api/buroserv/job/' . $QntrlcardId,
                [
                    'customfield_dropdown4' => $dropdownValue,
                ]
            );

            if ($response->successful()) {
                $orderStatus = $response->json();
                $orderUpdate = $orderStatus['id'] ?? null;

                $scheduled_task->status_updated = 'updated';
                $scheduled_task->save();

                Log::info("Order {$orderUpdate} updated successfully with dropdown: {$dropdownValue}");
            } else {
                $scheduled_task->status_updated = 'error';
                $scheduled_task->save();

                Log::error("API request failed for card ID {$QntrlcardId}. Response: " . $response->body());
            }

        } catch (\Exception $e) {
            $scheduled_task->status_updated = 'error';
            $scheduled_task->save();

            Log::error("Exception occurred for card ID {$QntrlcardId}: " . $e->getMessage());
        }
    }

	public function runScheduledOrders()
	{
    	$scheduled_tasks = SuperloopOrder::on('mysql')
        	->where('scheduled_time', '<=', now())
        	->whereNotIn('status_updated', ['updated'])
        	->get();

    	foreach ($scheduled_tasks as $task) {
                $qntrlId = $task->card_id;
                $this->QntrlScheduler($qntrlId);
        }

    }   

    public function checkStatus(string $avc)
    {
        $requestUrl = "https://gsmktipoe.buroserv.com.au/rest/ip/dhcp-server/lease?agent-circuit-id=";
        $fullUrl = $requestUrl . urlencode($avc);

        try {
            $username = env('DHCP_API_USERNAME');
            $password = env('DHCP_API_PASSWORD');

            $response = Http::withBasicAuth($username, $password)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->withOptions(['connect_timeout' => 10, 'timeout' => 30])
                ->get($fullUrl);

            if ($response->successful()) {
                $data = $response->json();

                if (!empty($data)) {
                    return 'ONLINE';
                } else {
                    return 'OFFLINE';
                }
            }
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

	function checkStatusPPPOE($username){
    // Filter rows where Username matches $username
		$online = Radacct::where('username', $username)
                     ->whereNull('acctstoptime')
                     ->exists();

    	return $online ? 'ONLINE' : 'OFFLINE';
	}	

}
