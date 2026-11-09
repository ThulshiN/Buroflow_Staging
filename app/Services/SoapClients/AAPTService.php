<?php

namespace App\Services\SoapClients;

use SoapClient;
use SoapVar;
use Exception;
use SoapFault;
use Illuminate\Support\Facades\Log;

class AAPTService
{
    private $header = [];
    private string $xmlns = "http://www.aapt.com.au/FrontierLink/xsd";
    private string $certPath;
    private string $wsdlPath;

    public function __construct(string $certPath = null, string $wsdlPath = null)
    {
        $this->certPath = "/home/buroflow/public_html/public/frontierlink.viaip.com.pem";
        $this->wsdlPath = "/home/buroflow/public_html/app/Console/Commands/FrontierLink.wsdl";
    
        putenv('OPENSSL_CONF=');

        $context = stream_context_create([
            'ssl' => [
                'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT,
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'ciphers' => 'DEFAULT:@SECLEVEL=0',
                'disable_compression' => true,
            ],
            'http' => [
                'timeout' => 60,
                'user_agent' => 'PHP SOAP Client',
            ]
        ]);

        $this->header = [
            "local_cert" => $this->certPath,
            "keep_alive" => true,
            "soap_version" => SOAP_1_1,
            "exception" => true,             
            "trace" => true,                 
            "use" => SOAP_LITERAL,
            "cache_wsdl" => WSDL_CACHE_NONE,
            "passphrase" => "asdadasd",      
            "connection_timeout" => 60,
            "stream_context" => $context,
        ];
    }

    private function getClient(): SoapClient
    {
        if (!file_exists($this->wsdlPath)) {
            throw new Exception("WSDL file not found: " . $this->wsdlPath);
        }
        if (!file_exists($this->certPath)) {
            throw new Exception("Certificate file not found: " . $this->certPath);
        }

        return new SoapClient($this->wsdlPath, $this->header);
    } 

    public function getService($serviceOrderID)
    {
        $xml = "<EnquireServiceRequest xmlns='{$this->xmlns}'>
                    <productType>National Wholesale Broadband</productType>
                    <serviceOrderID>{$serviceOrderID}</serviceOrderID>
                    <returnFetchTvPurchaseHistory>false</returnFetchTvPurchaseHistory>
                </EnquireServiceRequest>";

        $client = $this->getClient(); 
        $soapVar = new SoapVar($xml, XSD_ANYXML);

        try {
            $response = $client->__soapCall("EnquireService", [$soapVar]);

            // Defensive check if serviceOrderDetails exists and is iterable
            if (!isset($response->serviceOrderDetails)) {
                Log::warning("No serviceOrderDetails found in response");
                return null;
            }

            // serviceOrderDetails may be an array or a single object
            $serviceOrders = is_array($response->serviceOrderDetails) 
                ? $response->serviceOrderDetails 
                : [$response->serviceOrderDetails];

            foreach ($serviceOrders as $order) {
                if (isset($order->serviceOrderID) && $order->serviceOrderID == $serviceOrderID) {
                    return $order->serviceStatus ?? null;
                }
            }

            // If no matching serviceOrderID found
            Log::warning("Service order ID {$serviceOrderID} not found in response");
            return null;

        } catch (SoapFault $fault) {
            Log::error("SOAP Fault in getServiceStatus: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Exception in getServiceStatus: " . $e->getMessage());
            return $e;
        }
    }

    public function cancelService(array $data)
    {
        $name = $data['name'] ?? '';
        $phone = $data['phone'] ?? '';
        $email = $data['email'] ?? '';
        $access_id = $data['access_id'] ?? '';
        $serviceOrders = $data['serviceOrders'] ?? '';
        $customerRequiredDate = $data['customerRequiredDate'] ?? date('Y-m-d');

        $xml = "<CancelServiceRequest xmlns='{$this->xmlns}'>
                    <orderContact>
                        <name>{$name}</name>
                        <phone>{$phone}</phone>
                        <email>{$email}</email>
                    </orderContact>
                    <cancelServiceDetails>
                        <accountNumber>2000007021</accountNumber>
                        <customerRequiredDate>{$customerRequiredDate}</customerRequiredDate>
                        <serviceOrders>{$serviceOrders}</serviceOrders>
                        <serviceOrders>{$access_id}</serviceOrders>
                    </cancelServiceDetails>
                </CancelServiceRequest>";

        $client = $this->getClient();
        $soapVar = new SoapVar($xml, XSD_ANYXML);

        try {
            $response = $client->__soapCall("CancelService", [$soapVar]);

            // Convert the SOAP response (stdClass) to XML string
            $responseXmlString = $client->__getLastResponse();

            // Load XML string into SimpleXML object
            $xmlResponse = simplexml_load_string($responseXmlString);

            // Register the namespaces to access nodes correctly
            $namespaces = $xmlResponse->getNamespaces(true);
            $body = $xmlResponse->children($namespaces['soapenv'])->Body;
            $cancelResponse = $body->children($namespaces[''])->CancelServiceResponse;

            // Extract productOrderID from response
            $productOrderID = (string) $cancelResponse->salesOrder->productOrders->productOrderID;

            // Now you can save $productOrderID to metadata or wherever needed
            // Example: attach it to data or return it with the response
            return [
                'response' => $response,
                'productOrderID' => $productOrderID,
            ];
        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error in getServiceStatus: " . $e->getMessage());
            return $e;
        }
    }

    public function getServiceStatus($serviceOrderID)
    {
        $xml = "<EnquireServiceRequest xmlns='{$this->xmlns}'>
                    <productType>National Wholesale Broadband</productType>
                    <serviceOrderID>{$serviceOrderID}</serviceOrderID>
                    <returnFetchTvPurchaseHistory>false</returnFetchTvPurchaseHistory>
                </EnquireServiceRequest>";

        $client = $this->getClient();
        $soapVar = new SoapVar($xml, XSD_ANYXML);

        try {
            $response = $client->__soapCall("EnquireService", [$soapVar]);

            if (!isset($response->serviceOrderDetails)) {
                return null;
            }
            
            $avc_id = null;
            $product_id = null;

            foreach ($response->serviceOrderDetails as $serviceOrder) {

                if ($serviceOrder->serviceOrderID == $serviceOrderID) {

                    $activities = $serviceOrder->ProductOrderDetails->serviceOrderActivities ?? [];

                    if (!is_array($activities)) {
                        $activities = [$activities];
                    }

                    foreach($activities as $activity){
                        if($activity->activityType == "Access Service Confirmation"){
                            $activityNotes = $activity->activityNoteList->activityNote ?? [];

                            if (!is_array($activityNotes)) {
                                $activityNotes = [$activityNotes];
                            }

                            foreach($activityNotes as $activityNote){
                                if (str_contains($activityNote->notes, "AVC-D ID")) {
                                    $avc_id = str_replace("AVC-D ID:", "", $activityNote->notes);

				}

				if (str_contains($activityNote->notes, "NBN Product Instance ID")) {
                                    $product_id = str_replace("NBN Product Instance ID:", "", $activityNote->notes);
                                }

                            }
                        }
                    }                    

                    if (!empty($activities)) {
                        $latestActivity = end($activities);

                        return['latestActivity' =>$latestActivity->activityType,
                                'avc_id' => $avc_id,
                                'product_id' => $product_id];
                    }
                }
            }

            Log::warning("Service order ID {$serviceOrderID} not found in response");
            return null;

        } catch (SoapFault $fault) {
            Log::error("SOAP Fault in getServiceStatus: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Exception in getServiceStatus: " . $e->getMessage());
            return $e;
        }
    }

    function qualifyNBN($locid, $authdate)
    {
    // dd($locid);
       $xml = "<QualifyProductRequest xmlns='{$this->xmlns}'>
                    <qualifyNationalWholesaleBroadbandProductRequest>
                        <nbnLocationID>$locid</nbnLocationID>
                        <customerAuthorisationDate>$authdate</customerAuthorisationDate>
                    </qualifyNationalWholesaleBroadbandProductRequest>
                </QualifyProductRequest>";
        $client = $this->getClient(); 
        $soapVar = new SoapVar($xml, XSD_ANYXML);
        try {
            $response = $client->__soapCall("qualifyProduct", [$soapVar]);
            return $response;
        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }
    }

    function qualifyNBNwithAVC($locid, $authdate, $avcId)
    {
        $var = "<QualifyProductRequest xmlns='{$this->xmlns}'>
                    <qualifyNationalWholesaleBroadbandProductRequest>
                        <nbnLocationID>$locid</nbnLocationID>
                        <avcID>$avcId</avcID>
                        <customerAuthorisationDate>$authdate</customerAuthorisationDate>
                    </qualifyNationalWholesaleBroadbandProductRequest>
                </QualifyProductRequest>";
        $client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("qualifyProduct", [$soapVar]);
            return $response;
        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }
    }

    function newNCASservice_existingCopperPair(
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
    )
    {

		$var = "<NewServiceRequest xmlns='{$this->xmlns}'>
                    <orderContact>
                    <name>$orderContactName</name>
                    <phone>$orderContactPhone</phone>
                    <email>$orderContactEmail</email>
                    </orderContact>
                    <customerReference>$customerReference</customerReference>
                    <serviceDetailsList>
                    <serviceDetails>
                        <nationalWholesaleBroadbandService>
                            <accountNumber>$aaptAccountNumber</accountNumber>
                            <qualificationID>$qualificationID</qualificationID>
                            <nbnLocationID>$nbnLocationID</nbnLocationID>
                            <accessMethod>$accessMethod</accessMethod>
                            <accessType>$accessType</accessType>
                            <serviceSpeed>$serviceSpeed</serviceSpeed>
                            <networkConnectionServiceId>$networkConnectionServiceId</networkConnectionServiceId>
                            <contractTerm>$term</contractTerm>
                            <nbnConnectionType>2</nbnConnectionType>
                            
                            <batteryBackupService>$batteryBackup</batteryBackupService>
                            <existingServiceAtSite>$existingService</existingServiceAtSite>
                            <ncasDetails>
                                <existingCopperPairDetails>
                                <copperPairId>$copperPairId</copperPairId>
                                <voiceBandContinuity>$voiceBandContinuity</voiceBandContinuity>
                                <splitterInstallation>$splitterInstallation</splitterInstallation>
                                <networkConnectionDeviceMissing>$networkConnectionDeviceMissing</networkConnectionDeviceMissing>
                                <nbnDelivery>
                                    <contact>
                                        <attention>$nbnDeliveryAttention</attention>
                                        <mobile>$nbnDeliveryMobile</mobile>
                                        <email>$nbnDeliveryEmail</email>
                                    </contact>
                                    <location>
                                        <suburb>$nbnDeliverySuburb</suburb>
                                        <state>$nbnDeliveryStateAU</state>
                                        <postcode>$nbnDeliveryPostCode</postcode>
                                    </location>
                                    <authorityToLeave>$authorityToLeave</authorityToLeave>
                                    <deliveryInstructions>$deliveryInstructions</deliveryInstructions>
                                </nbnDelivery>
                                </existingCopperPairDetails>
                            </ncasDetails>
                        </nationalWholesaleBroadbandService>
                    </serviceDetails>
                    </serviceDetailsList>
                </NewServiceRequest>";	
            
        $client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("newService", [$soapVar]);
            Log::info('AAPT SOAP Response', [
                'response' => $response,
            ]);
            return $response;

        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }
    }


    function newNCASservice_newLine(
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
    $allocateNewLine
    )
    {

		$var = "<NewServiceRequest xmlns='{$this->xmlns}'>
                    <orderContact>
                    <name>$orderContactName</name>
                    <phone>$orderContactPhone</phone>
                    <email>$orderContactEmail</email>
                    </orderContact>
                    <installationContact>
                    <name>$installationContactName</name>
                    <phone>$installationContactPhone</phone>
                    <mobile>$installationContactMobile</mobile>
                    <email>$installationContactEmail</email>
                    </installationContact>
                    <customerReference>$customerReference</customerReference>
                    <serviceDetailsList>
                    <serviceDetails>
                        <nationalWholesaleBroadbandService>
                            <accountNumber>$aaptAccountNumber</accountNumber>
                            <qualificationID>$qualificationID</qualificationID>
                            <nbnLocationID>$nbnLocationID</nbnLocationID>
                            <accessMethod>$accessMethod</accessMethod>
                            <accessType>$accessType</accessType>
                            <serviceSpeed>$serviceSpeed</serviceSpeed>
                            <networkConnectionServiceId>$networkConnectionServiceId</networkConnectionServiceId>
                            <contractTerm>$term</contractTerm>
                            <nbnConnectionType>2</nbnConnectionType>
                            <installationDate>$installationDate</installationDate>
                            <batteryBackupService>$batteryBackup</batteryBackupService>
                            <existingServiceAtSite>$existingService</existingServiceAtSite>
                            <ncasDetails>
                                <existingCopperPairDetails>
                                    <allocateNewLine>$allocateNewLine</allocateNewLine>
                                </nbnDelivery>
                                </existingCopperPairDetails>
                            </ncasDetails>
                        </nationalWholesaleBroadbandService>
                    </serviceDetails>
                    </serviceDetailsList>
                </NewServiceRequest>";	  

        $client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("newService", [$soapVar]);
            Log::info('AAPT SOAP Response', [
                'response' => $response,
            ]);
            return $response;

        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }
    }

        function serviceTransferwithAVC(
        $orderName,
        $orderPhone,
        $orderEmail,
        $customerReference,
        $accountNumber,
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
        $customerAuthorityDateTime,
        $parallelCutover,
        $crossPort,
        $avcId
    ) {
        $var = "<NewServiceRequest xmlns='{$this->xmlns}'>
                    <orderContact>
                        <name>$orderName</name>
                        <phone>$orderPhone</phone>
                        <email>$orderEmail</email>
                    </orderContact>
                    <customerReference>$customerReference</customerReference>
                    <serviceDetailsList>
                        <serviceDetails>
                            <nationalWholesaleBroadbandService>
                                <accountNumber>$accountNumber</accountNumber>
                                <qualificationID>$qualificationID</qualificationID>
                                <nbnLocationID>$locid</nbnLocationID>
                                <accessMethod>$accessMethod</accessMethod>
                                <accessType>$accessType</accessType>
                                <serviceSpeed>$serviceSpeed</serviceSpeed>
                                <networkConnectionServiceId>$networkConnectionServiceId</networkConnectionServiceId>
                                <contractTerm>$term</contractTerm> 
                                <serviceTransferDetails>
                                        <serviceTransfer>						
                                        <ntdId>$ntdId</ntdId>
                                        <portId>$portId</portId>
                                        <avcId>$avcId</avcId>
                                        <customerAuthorityDateTime>$customerAuthorityDateTime</customerAuthorityDateTime>								
                                    </serviceTransfer>	
                                </serviceTransferDetails>                            
                            </nationalWholesaleBroadbandService>
                        </serviceDetails>
                    </serviceDetailsList>
                </NewServiceRequest>";
                
        $client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("newService", [$soapVar]);
            Log::info('AAPT SOAP Response', [
                'response' => $response,
            ]);
            return $response;

        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }
    }

    public function ncasOrderwithAVC(
        $orderName,
        $orderPhone,
        $orderEmail,
        $customerReference,
        $accountNumber,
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
        $customerAuthorityDateTime,
        $parallelCutover,
        $crossPort,
        $avcId
    ) {
        $var = "<NewServiceRequest xmlns='{$this->xmlns}'>
                        <orderContact>
                        <name>$orderName</name>
                        <phone>$orderPhone</phone>
                        <email>$orderEmail</email>
                        </orderContact>
                        <customerReference>$customerReference</customerReference>
                        <serviceDetailsList>
                        <serviceDetails>
                            <nationalWholesaleBroadbandService>
                                <accountNumber>$accountNumber</accountNumber>
                                <qualificationID>$qualificationID</qualificationID>
                                <nbnLocationID>$locid</nbnLocationID>
                                <accessMethod>$accessMethod</accessMethod>
                                <accessType>$accessType</accessType>
                                <serviceSpeed>$serviceSpeed</serviceSpeed>
                                <networkConnectionServiceId>$networkConnectionServiceId</networkConnectionServiceId>
                                <contractTerm>$term</contractTerm>
                                <ncasDetails>
                                    <existingCopperPairDetails>
                                        <copperPairId>$copperPairId</copperPairId>
                                        <voiceBandContinuity>$voiceBandContinuity</voiceBandContinuity>
                                        <splitterInstallation>$splitterInstallation</splitterInstallation>
                                    </existingCopperPairDetails>
                                </ncasDetails>
                                <serviceTransferDetails>
                                    <serviceTransfer>
                                        <avcId>$avcId</avcId>
                                        <customerAuthorityDateTime>$customerAuthorityDateTime</customerAuthorityDateTime>
                                        <porting>$porting</porting>
                                        <parallelCutover>$parallelCutover</parallelCutover>
                                        <crossPort>$crossPort</crossPort>
                                    </serviceTransfer>
                                </serviceTransferDetails>
                        </nationalWholesaleBroadbandService>
                    </serviceDetails>
                    </serviceDetailsList>
                </NewServiceRequest>";
        $client = $this->getClient();
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("newService", [$soapVar]);
            Log::info('AAPT SOAP Response', [
                'response' => $response,
            ]);
            return $response;

        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }
    }


    //create new service NHAS type
    function newNHASservice(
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
    $deliveryInstructions
    )
    {

		$var = "<NewServiceRequest xmlns='{$this->xmlns}'>
                    <orderContact>
                        <name>$orderContactName</name>
                        <phone>$orderContactPhone</phone>
                        <email>$orderContactEmail</email>
                    </orderContact>
                    <installationContact>
                        <name>$installationContactName</name>
                        <phone>$installationContactPhone</phone>
                        <mobile>$installationContactMobile</mobile>
                        <email>$installationContactEmail</email>
                    </installationContact>
                    <customerReference>$customerReference</customerReference>
                    <serviceDetailsList>
                    <serviceDetails>
                        <nationalWholesaleBroadbandService>
                            <accountNumber>$aaptAccountNumber</accountNumber>
                            <qualificationID>$qualificationID</qualificationID>
                            <nbnLocationID>$nbnLocationID</nbnLocationID>
                            <accessMethod>$accessMethod</accessMethod>
                            <accessType>$accessType</accessType>
                            <serviceSpeed>$serviceSpeed</serviceSpeed>
                            <networkConnectionServiceId>$networkConnectionServiceId</networkConnectionServiceId>
                            <contractTerm>$term</contractTerm>
                            <nbnConnectionType>2</nbnConnectionType>
                            <installationDate>$installationDate</installationDate>
                            <batteryBackupService>$batteryBackup</batteryBackupService>
                            <existingServiceAtSite>$existingService</existingServiceAtSite>
                            <nhasDetails>
                                <professionalInstallation>$professionalInstallation</professionalInstallation>
                                    <nbnDelivery>
                                        <contact>
                                            <attention>$nbnDeliveryAttention</attention>
                                            <mobile>$nbnDeliveryMobile</mobile>
                                            <email>$nbnDeliveryEmail</email>
                                        </contact>
                                        <location>
                                            <suburb>$nbnDeliverySuburb</suburb>
                                            <state>$nbnDeliveryStateAU</state>
                                            <postcode>$nbnDeliveryPostCode</postcode>
                                        </location>
                                        <authorityToLeave>$authorityToLeave</authorityToLeave>
                                        <deliveryInstructions>$deliveryInstructions</deliveryInstructions>
                                    </nbnDelivery>
                            </nhasDetails>
                        </nationalWholesaleBroadbandService>
                    </serviceDetails>
                    </serviceDetailsList>
                </NewServiceRequest>";	     
// dd($var);
        $client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("newService", [$soapVar]);
            Log::info('AAPT SOAP Response', [
                'response' => $response,
            ]);
            return $response;

        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }
    }


    function nhasTransferwithAVC(
        $orderName,
        $orderPhone,
        $orderEmail,
        $customerReference,
        $accountNumber,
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
        $customerAuthorityDateTime,
        $parallelCutover,
        $crossPort,
        $professionalInstallation,
        $avcId
    ) {
        $var = "<NewServiceRequest xmlns='{$this->xmlns}'>
                    <orderContact>
                    <name>$orderName</name>
                    <phone>$orderPhone</phone>
                    <email>$orderEmail</email>
                    </orderContact>
                    <customerReference>$customerReference</customerReference>
                    <serviceDetailsList>
                    <serviceDetails>
                        <nationalWholesaleBroadbandService>
                            <accountNumber>$accountNumber</accountNumber>
                            <qualificationID>$qualificationID</qualificationID>
                            <nbnLocationID>$locid</nbnLocationID>
                            <accessMethod>$accessMethod</accessMethod>
                            <accessType>$accessType</accessType>
                            <serviceSpeed>$serviceSpeed</serviceSpeed>
                            <networkConnectionServiceId>$networkConnectionServiceId</networkConnectionServiceId>
                            <contractTerm>$term</contractTerm>
                            <serviceTransferDetails>
                                    <serviceTransfer>						
                                        <ntdId>$ntdId</ntdId>
                                        <portId>$portId</portId>
                                        <avcId>$avcId</avcId>
                                        <customerAuthorityDateTime>$customerAuthorityDateTime</customerAuthorityDateTime>								                                       
                                    </serviceTransfer>	
                            </serviceTransferDetails>  
                        </nationalWholesaleBroadbandService>
                    </serviceDetails>
                    </serviceDetailsList>
                </NewServiceRequest>";
// dd($var);
        $client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("newService", [$soapVar]);
            Log::info('AAPT SOAP Response', [
                'response' => $response,
            ]);
            return $response;

        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }

    }


    function nfasTransferwithAVC(
        $orderName,
        $orderPhone,
        $orderEmail,
        $customerReference,
        $accountNumber,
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
        $customerAuthorityDateTime,
        $parallelCutover,
        $crossPort,
        $batteryBackup,
        $avcId
    ) {

        $var = "<NewServiceRequest xmlns='{$this->xmlns}'>
                    <orderContact>
                        <name>$orderName</name>
                        <phone>$orderPhone</phone>
                        <email>$orderEmail</email>
                    </orderContact>
                    <customerReference>$customerReference</customerReference>
                    <serviceDetailsList>
                        <serviceDetails>
                            <nationalWholesaleBroadbandService>
                                <accountNumber>$accountNumber</accountNumber>
                                <qualificationID>$qualificationID</qualificationID>
                                <nbnLocationID>$locid</nbnLocationID>
                                <accessMethod>$accessMethod</accessMethod>
                                <accessType>$accessType</accessType>
                                <serviceSpeed>$serviceSpeed</serviceSpeed>
                                <networkConnectionServiceId>$networkConnectionServiceId</networkConnectionServiceId>
                                <contractTerm>$term</contractTerm>
                                <batteryBackupService>$batteryBackup</batteryBackupService>
                                <serviceTransferDetails>
                                    <serviceTransfer>
                                        <ntdId>$ntdId</ntdId>
                                        <portId>$portId</portId>
                                        <avcId>$avcId</avcId>
                                        <customerAuthorityDateTime>$customerAuthorityDateTime</customerAuthorityDateTime>
                                    </serviceTransfer>
                                </serviceTransferDetails>
                            </nationalWholesaleBroadbandService>
                        </serviceDetails>
                    </serviceDetailsList>
                </NewServiceRequest>";
        $client = $this->getClient();
        $soapVar = new SoapVar($var, XSD_ANYXML);
        try {
            $response = $client->__soapCall("newService", [$soapVar]);
            Log::info('AAPT SOAP Response', [
                'response' => $response,
            ]);
// dd($response);
            return $response;

        }catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }
    }

    public function newNFASservice(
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
    $term,$batteryBackup
    )
    {
        $var = "<NewServiceRequest xmlns='{$this->xmlns}'>
                <orderContact>
                    <name>$orderContactName</name>
                    <phone>$orderContactPhone</phone>
                    <email>$orderContactEmail</email>
                </orderContact>
                <customerReference>$customerReference</customerReference>
                <serviceDetailsList>
                    <serviceDetails>
                        <nationalWholesaleBroadbandService>
                            <accountNumber>$aaptAccountNumber</accountNumber>
                            <qualificationID>$qualificationID</qualificationID>
                            <nbnLocationID>$nbnLocationID</nbnLocationID>
                            <accessMethod>$accessMethod</accessMethod>
                            <accessType>$accessType</accessType>
                            <serviceSpeed>$serviceSpeed</serviceSpeed>
                            <networkConnectionServiceId>$networkConnectionServiceId</networkConnectionServiceId>
                            <contractTerm>$term</contractTerm>
			   				<batteryBackupService>$batteryBackup</batteryBackupService>
                        </nationalWholesaleBroadbandService>
                    </serviceDetails>
                </serviceDetailsList>
            </NewServiceRequest>
                ";	     

        $client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("newService", [$soapVar]);
            Log::info('AAPT SOAP Response', [
                'response' => $response,
            ]);
            return $response;

        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }
    }

    public function newNWASservice(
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
    $term,$batteryBackup
    )
    {
        $var = "<NewServiceRequest xmlns='{$this->xmlns}'>
                <orderContact>
                    <name>$orderContactName</name>
                    <phone>$orderContactPhone</phone>
                    <email>$orderContactEmail</email>
                </orderContact>
                <customerReference>$customerReference</customerReference>
                <serviceDetailsList>
                    <serviceDetails>
                        <nationalWholesaleBroadbandService>
                            <accountNumber>$aaptAccountNumber</accountNumber>
                            <qualificationID>$qualificationID</qualificationID>
                            <nbnLocationID>$nbnLocationID</nbnLocationID>
                            <accessMethod>$accessMethod</accessMethod>
                            <accessType>$accessType</accessType>
                            <serviceSpeed>$serviceSpeed</serviceSpeed>
                            <networkConnectionServiceId>$networkConnectionServiceId</networkConnectionServiceId>
                            <contractTerm>$term</contractTerm>
			   				<batteryBackupService>$batteryBackup</batteryBackupService>
                        </nationalWholesaleBroadbandService>
                    </serviceDetails>
                </serviceDetailsList>
            </NewServiceRequest>
                ";	     

        $client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("newService", [$soapVar]);
            Log::info('AAPT SOAP Response', [
                'response' => $response,
            ]);
            return $response;

        } catch (SoapFault $fault) {
            Log::error("SOAP Fault: " . $fault->getMessage());
            return $fault;
        } catch (Exception $e) {
            Log::error("Unexpected error: " . $e->getMessage());
            return $e;
        }
    }

    public function EnquireService($serviceID)
	{
		$var = "<EnquireServiceRequest xmlns='$this->xmlns'>
					<productType>National Wholesale Broadband</productType>
					<serviceOrderID>$serviceID</serviceOrderID>
					<returnAVC>false</returnAVC>
				</EnquireServiceRequest>";

        $client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("EnquireService", [$soapVar]);
            return $response;

        } catch (Exception $e) {
            return $e;
        }
	}

    public function submitDiagnosticTests($accessServiceID, $action)
    {

        $var = "
            <PerformNBNServiceAssuranceRequest xmlns='$this->xmlns'>
                <action>$action</action>
                <accessServiceID>$accessServiceID</accessServiceID>
                <forceMeasurement>true</forceMeasurement>
            </PerformNBNServiceAssuranceRequest>";


        $client = $this->getClient();
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("PerformNBNServiceAssurance", [$soapVar]);
            return $response;
        } catch (Exception $e) {
            Log::error('AAPT PerformNBNServiceAssurance Error: '.$e->getMessage());
            return null;
        }
    }

    // AAPT Reset
	function aaptReset($accessServiceID, $action)
	{
		$var = "<PerformNBNServiceAssuranceRequest xmlns='$this->xmlns'>
					<action>$action</action>
					<accessServiceID>$accessServiceID</accessServiceID>

					<!--Optional:-->
					<forceMeasurement>true</forceMeasurement>
			    </PerformNBNServiceAssuranceRequest>";

		$client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("PerformNBNServiceAssurance", [$soapVar]);
            return $response;

        }catch (Exception $e) {
			return $e;
		}
	}

    // Retrieve Response from NBN and AAPT with $conversationID.
	function retrieveResponse($conversationID)
	{
		$var = "<PerformNBNServiceAssuranceRequest xmlns='$this->xmlns'>
					<action>retrieveResponse</action>
					<conversationID>$conversationID</conversationID>
			    </PerformNBNServiceAssuranceRequest>";

		$client = $this->getClient(); 
        $soapVar = new SoapVar($var, XSD_ANYXML);

        try {
            $response = $client->__soapCall("PerformNBNServiceAssurance", [$soapVar]);
            return $response;

        }catch (Exception $e) {
			return $e;
		}
	}

	
}
