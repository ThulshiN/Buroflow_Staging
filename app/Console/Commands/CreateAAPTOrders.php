<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OrderDetails;
use App\Models\NBNTraceLog;
use App\Services\SoapClients\AAPTService;
use App\Models\EmailDetail;
use Illuminate\Support\Facades\Mail;

class CreateAAPTOrders extends Command
{
    protected $signature = 'aapt:create-orders';
    protected $description = 'Create AAPT Orders for carrier aapt';

    public function handle()
    {
        $this->info("Starting AAPT Order Processing...");

        $orders = OrderDetails::where('carrier', 'aapt')->whereIn('order_status', ['New', 'Qualified'])->where('schedule_date', '<=', now())->get();

        if ($orders->isEmpty()) {
            $this->info("No AAPT orders found.");
            return Command::SUCCESS;
        }

        foreach ($orders as $order) {
           if ($order->order_type == 'New Order') {
                $this->handleNewOrder($order);
            }

            if ($order->order_type == 'Transfer Order') {
                $this->handleTransferOrder($order);
            }
        }

        $this->info("AAPT Order Processing Completed.");
        return Command::SUCCESS;
    }

    // NEW ORDER
    private function handleNewOrder($order)
    {
        try {

                $orderContactName               = "Buroserv Provisioning Team"; //  field - Order Contact Name
                $orderContactPhone              = "1300726210";                 //  field - Order Contact Phone
                $orderContactEmail              = "provisioning@buroserv.com.au";            //  field - Order Contact Email
                $installationContactName        = "Buroserv Provisioning";      //  field - Installation Contact Name
                $installationContactPhone       = "0290000000";     //  field - Installation Contact Phone
                $installationContactEmail       = "provisioning@buroserv.com.au";     //  field - Installation Contact Email
                $installationContactMobile      = "0400000000";    //  field - Installation Contact Mobile
                $customerReference              = $order->reference;            //  field - Buroflow Reference
                $aaptAccountNumber              = "2000007021";            //  field - AAPT Account Number
                $accessMethod                   = "NBN";                 //  field - Access Method
				$serviceSpeed 					= str_ireplace('mbps','Mbps',$this->speedMapping($order->service_speed, $order->technology_type));//  field - Service Speed
                $networkConnectionServiceId     = "8104329";   //  field - AAPT Network Connection
                $term                           = "0";                         //  field - Term
                $batteryBackup                  = "0";                //  field - Battery Backup
                $existingService                = "0";              //  field - Existing Service
                $authorityToLeave               = "1";             //  field - Authority to Leave
                $deliveryInstructions           = "";         //  field - Delivery Instructions
                $professionalInstallation       = "No";     //  field - professionalInstallation
                $copperPairId = str_starts_with((string) $order->infrastructure_id, 'CPI') ? $order->infrastructure_id : '';
                $voiceBandContinuity            = "No";          //  field - Voice Band Continuity
                $splitterInstallation           = "No";         //  field - Splitter Installation
                $networkConnectionDeviceMissing = "No";//  field - NCD Missing
                $allocateNewLine                = "No";              //  field - Allocate New Line
                $nbnDeliveryEmail               = "provisioning@buroserv.com.au";     //  field - Installation Contact Email
                $nbnDeliveryMobile              = "No";    //  field - Installation Contact Mobile
                $nbnDeliveryAttention           = "Buroserv Provisioning";      //  field - Installation Contact Name
                $nbnDeliverySuburb              = $order->suburb;            //  field - Suburb
                $nbnDeliveryStateAU             = $order->state;           //  field - State AU
                $nbnDeliveryPostCode            = $order->post_code;          //  field - Post Code
                //Installation Date
                $installationDate1               = $order->schedule_date;
                $installationDate2               = str_replace ( "/", "-",$installationDate1); 
                $installationDate                = date("Y-m-d", strtotime($installationDate2));
                $orderType            	         = "Existing Copper Pair";


            $aapt = new AAPTService();

            $qualificationID = $order->qualification_id;
            $nbnLocationID   = $order->loc_id;
            $accessType      = $order->access_type;
            $orgDate 	     = $order->shedule_date;
            $authDateTime  	 = str_replace ( "/", "-",$orgDate);
            $customerAuthorityDateTime	     = date('Y-m-d', strtotime($authDateTime));
            if($customerAuthorityDateTime== '1970-01-01'){ $customerAuthorityDateTime= date("Y-m-d");}

            //Qualify LOC
            if (empty($qualificationID) || $qualificationID == 0) {

                if (!str_starts_with($nbnLocationID, 'LOC')) {
                    $this->logError($order, "Location ID must start with LOC");
                    return; 
                }
                $response = $aapt->qualifyNBN($nbnLocationID, $customerAuthorityDateTime);
                $responseArray = $this->normalizeResponse($response);

                if (isset($responseArray['qualificationID'])) {

                    $qualificationID = $responseArray['qualificationID'];
                    $order->qualification_id = $qualificationID;
                    $order->order_status = "Qualified";
                    $order->save();

                    $this->logSuccess($order, "Service Qualification Success");

                } else {
                    $this->logError($order, $this->extractError($responseArray));
                    return;
                }
            }

            switch ($accessType) {

                case "NCAS":

                    if ($orderType == "Existing Copper Pair") {

                        $response = $aapt->newNCASservice_existingCopperPair(
                            $orderContactName,
                            $orderContactPhone,
                            $orderContactEmail,
                            $installationContactName,
                            $installationContactPhone,
                            $installationContactEmail,
                            $installationContactMobile,
                            $customerReference,
                            $aaptAccountNumber,
                            $qualificationID,
                            $nbnLocationID,
                            $accessMethod,
                            $accessType,
                            $serviceSpeed,
                            $networkConnectionServiceId,
                            $term,
                            $installationDate,
                            $batteryBackup,
                            $existingService,
                            $copperPairId,
                            $voiceBandContinuity,
                            $splitterInstallation,
                            $networkConnectionDeviceMissing,
                            $nbnDeliveryAttention,
                            $nbnDeliveryMobile,
                            $nbnDeliveryEmail,
                            $nbnDeliverySuburb,
                            $nbnDeliveryStateAU,
                            $nbnDeliveryPostCode,
                            $authorityToLeave,
                            $deliveryInstructions
                        );

                    } 
                    // else {

                    //     $response = $aapt->newNCASservice_newLine(	
                    //         $orderContactName,
                    //         $orderContactPhone,
                    //         $orderContactEmail,
                    //         $installationContactName,
                    //         $installationContactPhone,
                    //         $installationContactEmail,
                    //         $installationContactMobile,
                    //         $customerReference,
                    //         $aaptAccountNumber,
                    //         $qualificationID,
                    //         $nbnLocationID,
                    //         $accessMethod,
                    //         $accessType,
                    //         $serviceSpeed,
                    //         $networkConnectionServiceId,
                    //         $term,
                    //         $installationDate,
                    //         $batteryBackup,
                    //         $existingService,
                    //         $allocateNewLine
                    //         );
                    // }

                    break;

                case "NHAS":

                    if($professionalInstallation =="Yes")
                    {
                        $professionalInstallation=1;
                    }
                    else
                    {
                        $professionalInstallation=0;
                    }

                    $response = $aapt->newNHASservice(
                        $orderContactName,
                        $orderContactPhone,
                        $orderContactEmail,
                        $installationContactName,
                        $installationContactPhone,
                        $installationContactEmail,
                        $installationContactMobile,
                        $customerReference,
                        $aaptAccountNumber,
                        $qualificationID,
                        $nbnLocationID,
                        $accessMethod,
                        $accessType,
                        $serviceSpeed,
                        $networkConnectionServiceId,
                        $term,
                        $installationDate,
                        $batteryBackup,
                        $existingService,
                        $professionalInstallation,
                        $nbnDeliveryAttention,
                        $nbnDeliveryMobile,
                        $nbnDeliveryEmail,
                        $nbnDeliverySuburb,
                        $nbnDeliveryStateAU,
                        $nbnDeliveryPostCode,
                        $authorityToLeave,
                        $deliveryInstructions);

                    break;

                case "NFAS":

                    $response = $aapt->newNFASservice(
                        $orderContactName,
                        $orderContactPhone,
                        $orderContactEmail,
                        $customerReference,
                        $aaptAccountNumber,
                        $qualificationID,
                        $nbnLocationID,
                        $accessMethod,
                        $accessType,
                        $serviceSpeed,
                        $networkConnectionServiceId,
                        $term, 
                        $batteryBackup
                        );
                    break;

                case "NWAS":

                    $response = $aapt->newNWASservice(
                        $orderContactName,
                        $orderContactPhone,
                        $orderContactEmail,
                        $customerReference,
                        $aaptAccountNumber,
                        $qualificationID,
                        $nbnLocationID,
                        $accessMethod,
                        $accessType,
                        $serviceSpeed,
                        $networkConnectionServiceId,
                        $term, 
                        $batteryBackup
                        );
                    break;

                default:
                    $this->logError($order, "Invalid access type");
                    return;
            }

            $this->finalizeResponse($order, $response, "Service Created Successfully");

        } catch (\Throwable $e) {
            $this->logError($order, $e->getMessage());
        }
    }

    //TRANSFER ORDER

    private function handleTransferOrder($order)
    {
        try {

                $orderContactName               = "Buroserv Provisioning Team";             //  field - Order Contact Name
                $orderContactPhone              = "1300726210";            //  field - Order Contact Phone
                $orderContactEmail              = "provisioning@buroserv.com.au";            //  field - Order Contact Email
                $customerReference              = $order->reference;            //  field - Buroflow Reference
                $aaptAccountNumber              = "2000007021";            //  field - AAPT Account Number
                $accessMethod                   = "NBN";                 //  field - Access Method
				$serviceSpeed                   = str_ireplace('mbps','Mbps',$this->speedMapping($order->service_speed, $order->technology_type));//  field - Service Speed
                $networkConnectionServiceId     = "8104329";   //  field - AAPT Network Connection
                $term                           = "0";                         //  field - Term
                $batteryBackup                  = "0";                //  field - Battery Backup
                $professionalInstallation       = "No";     //  field - professionalInstallation
                // $copperPairId                   = $order->infrastructure_id value start with CPI then that value add here else "";                 //  field - CPI
                $voiceBandContinuity            = "No";          //  field - Voice Band Continuity
                $splitterInstallation           = "No";         //  field - Splitter Installation

            $aapt = new AAPTService();
            $qualificationID = $order->qualification_id;
            $locid = $order->loc_id;

            $orgDate = $order->schedule_date;
	        $authDateTime  	 = str_replace ( "/", "-",$orgDate);
            $customerAuthorityDateTime	     = date('Y-m-d', strtotime($authDateTime));
            if($customerAuthorityDateTime== '1970-01-01'){ $customerAuthorityDateTime= date("Y-m-d");}

            if ($authDateTime == '1970-01-01') { $authDateTime = date("Y-m-d"); }
    	    $AuthorityDateTime = date("Y-m-d\TH:i:s\Z", strtotime($authDateTime));

            $accessType = $order->access_type;
            $avcId = $order->old_avc_id ?? 0;
            $copperPairId = str_starts_with((string) $order->infrastructure_id, 'CPI') ? $order->infrastructure_id : '';

            //AVC-based qualification
            if (empty($qualificationID) || $qualificationID == 0 ) {
                if (!str_starts_with($locid, 'LOC')) {
                    $this->logError($order, "Invalid LOCID");
                    return;
                }

                if (!empty($avcId)) {
                    $response = $aapt->qualifyNBNwithAVC($locid, $customerAuthorityDateTime, $avcId);
                } else {
                    $response = $aapt->qualifyNBN($locid, $customerAuthorityDateTime);
                }

                $responseArray = $this->normalizeResponse($response);

                if (!isset($responseArray['qualificationID'])) {
                    $this->logError($order, $this->extractError($responseArray));
                    return;
                }

                $qualificationID = $responseArray['qualificationID'];
                $order->qualification_id = $qualificationID;
                $order->order_status = "Qualified";
                $order->save();
            }else{
                $portId = $order->port_id;
                $porting = ($portId !== null && $portId !== '') ? 1 : 0;

                $ntdId = $order->infrastructure_id ?: 0;

                $parallelCutover = $order->parallelCutover == "Yes" ? 1 : 0;
                $crossPort = $order->crossPort == "Yes" ? 1 : 0;
                $batteryBackup = $order->batteryBackup == "Yes" ? 1 : 0;
                $professionalInstallation == "Yes" ? 1 : 0;

                $term = $this->extractTerm($order->term);
                switch ($accessType) {
                    case "NCAS":
                        $response = $aapt->ncasOrderwithAVC(
                            $orderContactName,
                            $orderContactPhone,
                            $orderContactEmail,
                            $customerReference,
                            $aaptAccountNumber,
                            $qualificationID,
                            $locid,
                            $accessMethod,
                            $accessType,
                            $serviceSpeed,
                            $networkConnectionServiceId,
                            $term,
                            $copperPairId,
                            $voiceBandContinuity,
                            $splitterInstallation,
                            $ntdId,
                            $portId,
                            $porting,
	                    	$AuthorityDateTime,
                            $parallelCutover,
                            $crossPort,
                            $avcId
                        ); 
                        break;

                    case "NWAS":
                        $response = $aapt->serviceTransferwithAVC(
                            $orderContactName,
                            $orderContactPhone,
                            $orderContactEmail,
                            $customerReference,
                            $aaptAccountNumber,
                            $qualificationID,
                            $locid,
                            $accessMethod,
                            $accessType,
                            $serviceSpeed,
                            $networkConnectionServiceId,
                            $term,
                            $ntdId,
                            $portId,
                            $porting,
	                    	$AuthorityDateTime,
                            $parallelCutover,
                            $crossPort,
                            $avcId
                        );
                        break;

                    case "NHAS":
                        $response = $aapt->nhasTransferwithAVC(
                            $orderContactName,
                            $orderContactPhone,
                            $orderContactEmail,
                            $customerReference,
                            $aaptAccountNumber,
                            $qualificationID,
                            $locid,
                            $accessMethod,
                            $accessType,
                            $serviceSpeed,
                            $networkConnectionServiceId,
                            $term,
                            $ntdId,
                            $portId,
                            $porting,
                            $AuthorityDateTime,
	                    	$parallelCutover,
                            $crossPort,
                            $professionalInstallation,
                            $avcId
                        );
                        break;

                    case "NFAS":
                        $response = $aapt->nfasTransferwithAVC(
                            $orderContactName,
                            $orderContactPhone,
                            $orderContactEmail,
                            $customerReference,
                            $aaptAccountNumber,
                            $qualificationID,
                            $locid,
                            $accessMethod,
                            $accessType,
                            $serviceSpeed,
                            $networkConnectionServiceId,
                            $term,
                            $ntdId,
                            $portId,
                            $porting,
                            $AuthorityDateTime,
                            $parallelCutover,
                            $crossPort,
                            $batteryBackup,
                            $avcId
                        );
                        break;

                    default:
                        $this->logError($order, "Invalid access type for Transfer");
                        return;
                }

            
            }

            $this->finalizeResponse($order, $response, "Transfer Order Created Successfully");

        } catch (\Throwable $e) {
       		$this->logError($order, $e->getMessage());
        }
    }

    public function speedMapping($serviceSpeed, $technology_type)
    {
        // Special mappings
        if (in_array($technology_type, ['FTTB', 'FTTN'])) {

            return match ($serviceSpeed) {
                '25Mbps/10Mbps'  => '25Mbps/5-10Mbps',
                '50Mbps/20Mbps'  => '25-50Mbps/5-20Mbps',
                '100Mbps/40Mbps' => '25-100Mbps/5-40Mbps',
                default => $serviceSpeed
            };

        } elseif (in_array($technology_type, ['FTTP', 'HFC'])) {

            return match ($serviceSpeed) {
                '25Mbps/10Mbps'  => '25Mbps/10Mbps',
                '50Mbps/20Mbps'  => '50Mbps/20Mbps',
                '100Mbps/40Mbps' => '100Mbps/40Mbps',
                default => $serviceSpeed
            };

        } elseif ($technology_type == 'FTTC') {

            return match ($serviceSpeed) {
                '25Mbps/10Mbps'  => '25Mbps/10Mbps',
                '50Mbps/20Mbps'  => '50Mbps/20Mbps',
                '100Mbps/40Mbps' => '50-100Mbps/20-40Mbps',
                default => $serviceSpeed
            };
        }

        // Default mappings
        $mapping = [
            '12Mbps/1Mbps'      => '12Mbps/1Mbps',
            '25Mbps/5Mbps'      => '25Mbps/5Mbps',
            '100Mbps/20Mbps'    => '100Mbps/20Mbps',
            '250Mbps/25Mbps'    => '250Mbps/25Mbps',
            '250Mbps/100Mbps'   => '250Mbps/100Mbps',
            '500Mbps/200Mbps'   => '500Mbps/200Mbps',
            '1000Mbps/50Mbps'   => '1000Mbps/50Mbps',
            '1000Mbps/400Mbps'  => '1000Mbps/400Mbps',
            'Fixed Wireless Plus' => 'FWPlus',
            '500Mbps/50Mbps'    => '500Mbps/50Mbps',
            '750Mbps/50Mbps'    => '750Mbps/50Mbps',
            '1000Mbps/100Mbps'  => '1000Mbps/100Mbps',
            '250Mbps/20Mbps'    => '200-250Mbps/8-20Mbps',
            '400Mbps/40Mbps'    => '400Mbps/10-40Mbps',
            '2000Mbps/100Mbps'  => '2000Mbps/100Mbps',
        ];

        return $mapping[$serviceSpeed] ?? $serviceSpeed;
    }

    private function extractTerm($term)
    {
        if (is_numeric($term)) return (int)$term;
        return (int) strtok($term, ' ');
    }

    private function finalizeResponse($order, $response, $message)
    {
    
        $responseArray = $this->normalizeResponse($response);
        // Handle SOAP Fault
        if (isset($responseArray['faultstring'])) {
            $this->logError($order, $this->extractError($responseArray));
            return;
        }

        // Extract Sales Order
        $salesOrder = $responseArray['salesOrder'] ?? null;

        if (!$salesOrder) {
            $this->logError($order, 'Invalid SOAP response structure'.$this->extractError($responseArray));
            return;
        }

        $salesOrderID   = $salesOrder['salesOrderID'] ?? null;
        $productOrder   = $salesOrder['productOrders'] ?? null;
        $productOrderID = $productOrder['productOrderID'] ?? null;

        $serviceID500 = null;
        $serviceID100 = null;
        $accessId     = null;

        $serviceOrders = $productOrder['serviceOrders'] ?? [];

        // Handle single object case
        if (isset($serviceOrders['serviceOrderID'])) {
            $serviceOrders = [$serviceOrders];
        }

        foreach ($serviceOrders as $service) {

            $servID = $service['serviceOrderID'] ?? null;
            if (!$servID) continue;

            if (str_starts_with($servID, '500')) {
                $serviceID500 = $servID;
            }

            if (str_starts_with($servID, '100')) {
                $serviceID100 = $servID;
            }
        }

        $order->order_id       		 = $salesOrderID; // Sales Order ID
        $order->product_order_id     = $productOrderID; // Product Order ID
        $order->service_id     		 = $serviceID500; // Service ID
        $order->access_id            = $serviceID100; // Standard Access ID
        $order->order_status         = "Order Submitted";
        $order->order_stage          = "Order Submitted";
        $order->save();

        $this->logSuccess($order, $message);
    }

    private function normalizeResponse($response)
    {
        if (is_string($response)) {
            return json_decode($response, true) ?? [];
        }
        if (is_object($response)) {
            return json_decode(json_encode($response), true);
        }
        return $response ?? [];
    }

    private function extractError($responseArray)
    {
        return $responseArray['detail']['Error']['message']
            ?? $responseArray['faultstring']
            ?? 'Unknown Error';
    }

    private function logError($order, $errmessage)
    {
    // dd($errmessage);
        $order->order_status = "Failed";
    	$order->order_stage = "Failed";
        $order->save();

        NBNTraceLog::create([
            'buroflow_reference' => $order->reference ?? null,
            'action' => "AAPT Order Error",
            'response' => substr($errmessage, 0, 500)
        ]);

        $error = "API Error";

        // Prepare mail
        $maildata = [
            "email" => ['thulshibitzify@gmail.com','ritu.agarwal@buroserv.com.au','akshar.gajjar@buroserv.com.au','richasharma.datta@buroserv.com.au','provisioning@buroserv.com.au'],
            "title" => 'NBN '. $order->order_type. ' Rejected '. $order->reference.' - '. $order->end_user
        ];

        Mail::send('nbn_email.nbn-order-reject-api-error', ['order' => $order, 'errMsg' => $errmessage , 'err' => $error], function ($message) use ($maildata) {
            $message->to($maildata["email"])
                ->subject($maildata["title"]);
        });

        EmailDetail::on('mysql')->create([
            'reference' => $order->reference,
            'email_sub' => 'NBN '. $order->order_type. ' Rejected '. $order->reference.' - '. $order->end_user,
    		'email_address' => json_encode($maildata['email']),
        ]);
    }

    private function logSuccess($order, $message)
    {
        NBNTraceLog::create([
            'buroflow_reference' => $order->reference ?? null,
            'action' => "AAPT Order Success",
            'response' => $message
        ]);
    }
}
