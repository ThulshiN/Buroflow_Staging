<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailDetail;
use App\Models\OrderDetails;
use App\Models\NBNSpeeds;
use Illuminate\Support\Facades\Mail;
use App\Models\RadiusIP;

class QntrlController extends Controller
{
    public function store($data, $sq, $radiusService)
    {
        $availableProducts = $sq->raw['availableProducts']['tc4']['options'] ?? null;
        $plan = $this->resolvePlan($data['nbn_speed'],$availableProducts);
        $order_type = $data['ordersType'] === true ? "New Order":"Transfer Order";
        $ntdType = $data['ntdType'] ?? null;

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

        $orderId = $sq->raw['orderId'] ?? null;

        $username = null;
        $radius1_created = false;
        $radius2_created = false;
        if($data['service_type'] == "PPPOE" && isset($data['show_radius']) && $data['show_radius'] == true){
            $username = $data['rad_user'].$data['realm'] ?? null;            
        }elseif($data['service_type'] == "PPPOE" && isset($data['show_radius']) && $data['show_radius'] == false){
            $username = $data['ims_user']?? null;
            $radius1_created = true;
            $radius2_created = true;
        }

        if (isset($data['ordersType'], $data['infrastructureId']) && $data['ordersType'] === true && !empty($data['infrastructureId'])) {
    		$ntdInstallation = $data['installationType'] ?? null;
		} elseif (empty($data['infrastructureId'])) {
    		$ntdInstallation = 'nbn-tech';
		} elseif($data['ordersType'] === false) {
		    $ntdInstallation =	'nbn-no-action';
    	}

        $order =new OrderDetails();
        $order->plan_name = $plan['plan_name'] ?? null;
        $order->superloop_term = 1;
        $order->traffic_class ="tc4";
        $order->nbn_qualification_id = $sq->raw['remoteQualificationSearchId'] ?? null;
        $order->qualification_id = $data['service_provider'] == 'superloop' ? $sq->raw['qualificationSearchId'] : 0;
        $order->nbn_order_id =  $orderId;
        $order->loc_id = $data['locationId'] ?? null;
        $order->service_restoration_sla = $data['service_restoration_sla'] ?? null;
        $order->contact_name = $data['contact_name'] ?? null;
        $order->contact_phone = $data['contact_phone'] ?? null;
        $order->contact_email = $data['contact_email'] ?? null;
        $order->infrastructure_id = $data['infrastructureId'] ?? null;
        $order->port_id = $data['portId'] ?? null;
        $order->ntd_name = $data['ntdName'] ?? null;
        $order->ntd_phone_number = $data['ntdPhoneNumber'] ?? null;
        $order->ntd_business_name = $data['ntdBusinessName'] ?? null;
        $order->ntd_address_line_1 = $data['ntdAddressLine1'] ?? null;
        $order->ntd_address_line_2 = 	$data['ntdAddressLine2'] ?? null;
        $order->ntd_suburb = $data['ntdSuburb'] ?? null;
        $order->ntd_postcode = $data['ntdPostcode'] ?? null;
        $order->ntd_state = $data['ntdState'] ?? null;        
        $order->ntd_authority_to_leave = $data['ntdAuthorityToLeave'] ?? 0;
        $order->ntd_delivery_instructions = $data['ntdDeliveryInstructions'] ?? null;
        $order->ntd_same_address_delivery = $data['ntdSameAddressDelivery'] ?? 0;
        $order->customer_reference = $data['customer_reference'] ?? null;
        $order->aggregation_method = $data['service_type'] === 'IPOE' ? 'ETHERNET' : ($data['service_type'] === 'PPPOE' ? 'L2TP' : null);
        $order->new_development_fee = $NDFfee ?? null;
        $order->technician_fee = $data['technicianFee'] ?? null;
        $order->ntd_installation_fee = $ntd_installation_fee ?? null;
        $order->username = $username ?? null;
        $order->password = $data['rad_pass'] ?? null;
        $order->ip_address = $data['rad_ip'] ?? null;
        $order->realm_id = $data['realmId'] ?? null;
        $order->user_name = $data['user'] ?? null;
        $order->user_email = $data['user_email'] ?? null;
        $order->old_avc_id = $data['avc_id'] ?? null;
        $order->customer_term = $data['contract_term'] ?? null;
        $order->reseller = $data['reseller'] ?? null;
        $order->reseller_id = $data['resellerId'] ?? null;
        $order->reseller_mobile_contact = $data['reseller_phone'] ?? null;
        $order->reseller_email = $data['reseller_email_address'] ?? null;
        $order->end_user = $data['customer_name'] ?? null;
        $order->site_name = $data['site_name'] ?? null;
        $order->unit_number = $data['unitNumber'] ?? null;
        $order->street_number = $data['streetNumber'] ?? null;
        $order->street_name = $data['street'] ?? null;
        $order->suburb = $data['suburb'] ?? null;
        $order->state = $data['state'] ?? null;
        $order->post_code = $data['postcode'] ?? null;
        $order->installation_type = $ntdInstallation ?? null;
        $order->created_date = now();
        $order->service_type = $data['service_type'] ?? null;
        $order->order_status = "New";
        $order->order_stage = "New";
        $order->product_type = "Access Only";
        $order->address = $data['unitNumber'] . ' ' . $data['streetNumber'] . ' ' . $data['street'] . ', ' . $data['suburb'] . ' ' . $data['state'] . ' ' . $data['postcode'];
        $order->schedule_date = $data['duedate'] ?? null;
        $order->carrier = $data['service_provider'] ?? null;
        $order->reference = $data['buroflow_reference'] ?? null;
        $order->order_type = $order_type ?? null;
        $order->access_type = $data['technologyType'] ?? null;
        $order->service_speed = $plan['speed_mbps'] ?? null;
        $order->radius1_created = $radius1_created;
        $order->radius2_created = $radius2_created;
        $order->retail_account = isset($data['customer_id']) ? $data['customer_id'] : null;    
        $order->retail_account_name = isset($data['retail_account_name']) ? $data['retail_account_name'] : null;
        $order->retail_account_address_details = isset($data['retail_account_address_details']) ? $data['retail_account_address_details'] : null;       
        $order->mrc = isset($data['mrc']) ? $data['mrc'] : null;        
        $order->install_fee = isset($data['install_fee']) ? $data['install_fee'] : null;  
        $order->service_class = $sq->raw['serviceClass'] ?? null;  
        $order->new_installation_fee  = $fee;
        $order->technology_type = $sq->raw['technologyType'] ?? null;
        $order->radius_update_required = $data['show_radius'] ?? null;
        //Billing plan details - Store in Order
        $order->wholesale_package_id = $data['wholesale_package_id'] ?? null;
        $order->wholesale_package_option_id = $data['wholesale_package_option_id'] ?? null;
        $order->retail_package_id = $data['retail_package_id'] ?? null;
        $order->retail_package_option_id = $data['retail_package_option_id'] ?? null;
        $order->skip_billing = $data['skip_billing'] ?? 0;
        $order->save();

    	if(isset($data['rad_ip'])){
        	$radiusRecord = RadiusIP::on('mysql')->where('ip_address', $data['rad_ip'])->first();
        	$radiusRecord->buroflow_reference = $data['buroflow_reference'];
        	$radiusRecord->save();
        }        

        $createdOrder = OrderDetails::where('reference',$data['buroflow_reference'])->first();
        $maildata = [
                "email" => $createdOrder->reseller_email,
                "title" => 'NBN '. $order_type. ' Confirmation '. $createdOrder->reference.' - '. $createdOrder->end_user
            ];

        Mail::send('nbn_email.nbn-new-order-confirmation', ['order' => $createdOrder], function ($message) use ($maildata) {
            $message->to($maildata["email"])
                ->subject($maildata["title"]);
        });

        EmailDetail::on('mysql')->create([
            'reference' => $data['buroflow_reference'],
            'email_sub' => 'NBN '. $order_type. ' Confirmation '. $createdOrder->reference.' - '. $createdOrder->end_user,
            'email_address' => $createdOrder->reseller_email,
        ]);        
        
        if($data['service_type'] == 'PPPOE' && isset($data['show_radius']) && $data['show_radius'] == true){
            $radiusService->create($order);
        }
        if($order_type == "New Order"){
            return to_route('nbn.orders', ['type' => 'new']);
        }elseif($order_type == "Transfer Order"){
            return to_route('nbn.orders', ['type' => 'transfer']);
        }
    }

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

}
