<?php

namespace App\Console\Commands;

use SoapClient;
use SoapVar;
use Exception;
use SoapFault;

class AaptCancel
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
            "exception" => true,             // Enable exceptions for better error handling
            "trace" => true,                 // Enable trace to get last request/response
            "use" => SOAP_LITERAL,
            "cache_wsdl" => WSDL_CACHE_NONE,
            "passphrase" => "asdadasd",      // Replace with your actual cert passphrase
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

    /**
     * Call CancelService SOAP method with provided data
     *
     * @param array $data
     * @return mixed
     * @throws SoapFault|Exception
     */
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
        throw $fault;
    } catch (Exception $e) {
        throw $e;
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

        // Defensive check if serviceOrderDetails exists and is iterable
        if (!isset($response->serviceOrderDetails)) {
            \Log::warning("No serviceOrderDetails found in response");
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
        \Log::warning("Service order ID {$serviceOrderID} not found in response");
        return null;

    } catch (SoapFault $fault) {
        \Log::error("SOAP Fault in getServiceStatus: " . $fault->getMessage());
        return null;
    } catch (Exception $e) {
        \Log::error("Exception in getServiceStatus: " . $e->getMessage());
        return null;
    }
}




}
