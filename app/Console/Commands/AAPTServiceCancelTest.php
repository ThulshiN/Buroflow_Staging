<?php

class aapt
{   
    private $header = array();
    private $xmlns = "http://www.aapt.com.au/FrontierLink/xsd";
    private $certPath;
    private $wsdlPath;

    public function __construct($certPath = null, $wsdlPath = null)
    {
        // Set default paths or use provided ones - use relative path like the working version
        $this->certPath = $certPath ?: "/home/buroflow/public_html/public/frontierlink.viaip.com.pem";
        $this->wsdlPath = $wsdlPath ?: "FrontierLink.wsdl";
        
        // Set environment variable to bypass OpenSSL security restrictions
        putenv('OPENSSL_CONF=');
        
        // Use SECLEVEL=0 which worked with curl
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
                'user_agent' => 'PHP SOAP Client'
            ]
        ]);

        $this->header = array(
            "local_cert" => $this->certPath,
            "keep_alive" => true,
            "soap_version" => SOAP_1_1,
            "exception" => false,
            'trace' => true,
            "use" => SOAP_LITERAL,
            "cache_wsdl" => "WSDL_CACHE_NONE",
            "passphrase" => "asdadasd",
            "connection_timeout" => 60,
            "stream_context" => $context
        );
    }

    public function getClient($username = null, $password = null)
    {
        if (!file_exists($this->wsdlPath)) {
            throw new Exception("WSDL file not found: " . $this->wsdlPath);
        }
        if (!file_exists($this->certPath)) {
            throw new Exception("Certificate file not found: " . $this->certPath);
        }
        
        // Don't add HTTP auth - the working version doesn't use it
        $client = new SoapClient($this->wsdlPath, $this->header);
        
        // Don't add SOAP headers - the working version doesn't use them
        
        return $client;
    }

    public function debugConnection()
    {
        // Get the endpoint URL from WSDL
        try {
            $client = new SoapClient($this->wsdlPath, array_merge($this->header, ['exceptions' => true]));
            $location = $client->__getLocation();
            echo "SOAP Endpoint: " . $location . "\n";
            
            // Parse URL to get host and port
            $urlParts = parse_url($location);
            $host = $urlParts['host'];
            $port = isset($urlParts['port']) ? $urlParts['port'] : (($urlParts['scheme'] == 'https') ? 443 : 80);
            $scheme = $urlParts['scheme'];
            
            echo "Host: $host\n";
            echo "Port: $port\n";
            echo "Scheme: $scheme\n\n";
            
            // Test basic connectivity
            echo "Testing basic connectivity...\n";
            $connection = @fsockopen($host, $port, $errno, $errstr, 10);
            if ($connection) {
                echo "✓ Basic TCP connection successful\n";
                fclose($connection);
            } else {
                echo "✗ TCP connection failed: $errstr ($errno)\n";
            }
            
            // Test HTTP/HTTPS connectivity
            echo "\nTesting HTTP/HTTPS connectivity...\n";
            $context = stream_context_create([
                'http' => [
                    'timeout' => 10,
                    'method' => 'GET'
                ],
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ]);
            
            $result = @file_get_contents($location, false, $context);
            if ($result !== false) {
                echo "✓ HTTP/HTTPS connection successful\n";
            } else {
                echo "✗ HTTP/HTTPS connection failed\n";
                $error = error_get_last();
                if ($error) {
                    echo "Error: " . $error['message'] . "\n";
                }
            }
            
        } catch (Exception $e) {
            echo "Error getting endpoint: " . $e->getMessage() . "\n";
        }
    }

    public function getHeader()
    {
        return $this->header;
    }
    public function cancelServiceRequest(string $firstName, string $phone, string $email, string $accountNumber, string $serviceOrderId)
    {
        // Fixed: removed underscore from $this->_xmlns
        $xml = "<CancelServiceRequest xmlns='{$this->xmlns}'>
                    <orderContact>
                        <individual>
                            <firstName>{$firstName}</firstName>
                        </individual>
                        <phone>{$phone}</phone>
                        <email>{$email}</email>
                    </orderContact>
                    <cancelServiceDetails>
                        <accountNumber>{$accountNumber}</accountNumber>
                        <serviceOrders>{$serviceOrderId}</serviceOrders>
                    </cancelServiceDetails>
                </CancelServiceRequest>";

       return $xml;
    }

    public function findServiceProviderLocationId($unitNumber, $unitType, $lotNumber, $streetNumber, $streetName, $streetType, $suburb, $state, $postcode) 
    {
        $var = "<FindServiceProviderLocationIdRequest xmlns='$this->xmlns'><address>";
        if ($unitNumber) $var .= "<unitNumber>" . htmlspecialchars($unitNumber) . "</unitNumber>";
        if ($unitType) $var .= "<unitType>" . htmlspecialchars($unitType) . "</unitType>";
        if ($lotNumber) $var .= "<lotNumber>" . htmlspecialchars($lotNumber) . "</lotNumber>";
        if ($streetNumber) $var .= "<streetNumber>" . htmlspecialchars($streetNumber) . "</streetNumber>";
        if ($streetName) $var .= "<streetName>" . htmlspecialchars($streetName) . "</streetName>";
        if ($streetType) $var .= "<streetType>" . htmlspecialchars($streetType) . "</streetType>";
        if ($suburb) $var .= "<suburb>" . htmlspecialchars($suburb) . "</suburb>";
        if ($state) $var .= "<state>" . htmlspecialchars($state) . "</state>";
        if ($postcode) $var .= "<postcode>" . htmlspecialchars($postcode) . "</postcode>";
        $var .= "</address><serviceProvider>NBN</serviceProvider></FindServiceProviderLocationIdRequest>";
        
        return $var;
    }
}

// Debug connectivity first
echo "=== DEBUGGING CONNECTIVITY ===\n";
$test = new aapt();
#$test->debugConnection();

echo "\n=== TESTING SOAP CALL ===\n";
// Usage example - simplified like the working version
try {
    $client = $test->getClient();  // No authentication parameters

    $xml = $test->findServiceProviderLocationId("", "", "", "12", "greenhouse", "street", "austral", "nsw", "2179");
    $soapVar = new SoapVar($xml, XSD_ANYXML);

    $response = $client->findServiceProviderLocationId($soapVar);
    print_r($response);
    
} catch (SoapFault $e) {
    echo "SOAP Error: " . $e->getMessage() . "\n";
    echo "SOAP Fault Code: " . (isset($e->faultcode) ? $e->faultcode : 'N/A') . "\n";
    if (isset($client)) {
        echo "Request: " . $client->__getLastRequest() . "\n";
        echo "Response: " . $client->__getLastResponse() . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}