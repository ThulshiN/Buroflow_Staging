<?php

namespace App\Imports;

use App\Models\MobileService;
use App\Models\DataPool;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Throwable;
use Filament\Notifications\Notification;
use GuzzleHttp\Client;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Http\Requests\AddServicesToPoolRequest;
use App\Models\WholesalePackageOption;
use App\Models\WholesalePackage;
use App\Models\RetailPackage;
use App\Models\RetailPackageOption;
use App\Models\Reseller;
use App\Http\Requests\ChangeRatePlanOfServiceRequest;
use SimpleXMLElement;
use Illuminate\Support\Facades\Http;


class AddOrTransferServicesImport implements ToCollection
{
    private $current_datapool_id;
    private $currrent_datapool;
    private $request_type;

    private $destination_datapool;
    private $destination_datapool_id;

    protected $soapWrapper;

    public $current_date_dmy;
    public $current_date_ymd;

    public function __construct($request_type,$current_datapool_id)
    {
        //Set Request Type
        $this->request_type =  $request_type;

        // Find the datapool_id
        $this->current_datapool_id = $current_datapool_id;
        $this->currrent_datapool   = DataPool::find($current_datapool_id);

        $this->current_date_ymd = now()->format('Y-m-d');
        $this->current_date_dmy = now()->format('d-m-Y');
    }

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function collection(Collection $rows)
    {

        //{-------------------------- Process Transfer Services Request ---------------------------}//
        try
        {

            if($this->request_type == "TRANSFER")
            {
                //Array to Collect Service Numbers to be transferred
                $service_numbers = array();

                //To identify header row has been skipped
                $headerSkipped = false;

                foreach ($rows as $row) {
                    if (!$headerSkipped) {
                        // Skip the header row
                        $headerSkipped = true;
                        continue;
                    }

                    $service_number = $row[0]; // First Column (Service_Nbr)

                    //Get Destination Data Pool ID(Only once as it Should be same for all rows)
                    if ($this->destination_datapool_id === null) {
                        $this->destination_datapool_id = $row[1]; // Second Column (Destination Datapool_ID)
                    }

                    // Collect mobile numbers
                    $service_numbers[] = $service_number;
                }

                //Get Destination Data Pool
                $this->destination_datapool = DataPool::where('datapool_id', $this->destination_datapool_id)->first();
                $datapoolAvailability = $this->checkLimit($this->destination_datapool);
                $totalAvailable = 300 - $datapoolAvailability;
                if (count($service_numbers) >= $totalAvailable) {
                    Notification::make()
                        ->title("Error: Data pool limit exceeded after adding this service list. You can add only {$totalAvailable} more to the datapool.")
                        ->danger()
                        ->persistent()
                        ->send();

                    return;
                }
                // Call Transfer Services API CALL Function
                $response = $this->transferApiCall($this->currrent_datapool, $service_numbers, $this->destination_datapool);

                if($response != null)
                {
                    if(isset($response['orderDetails']))
                    {
                        if($response['orderDetails'][0]['success'] == "true")
                        {
                            $order_id = $response['orderDetails'][0]['orderId'];

                            //Array for store success messages
                            $Messages = [];

                            foreach ($service_numbers as $service_number) {

                                $mobileService = MobileService::where('mobile_number', $service_number)->first();

                                if ($mobileService)
                                {
                                    $mobileService->update(['datapool_id' => $this->destination_datapool->id,
                                                    'notes' => $order_id,
                                                    'status_in_datapool' => 0
                                                    ]);

                                    //Collect Success Message
                                    $Messages[] = "Transfer Request Has Been Sent Successfully For Service Number : $service_number";
                                }
                                else {
                                    // Collect error messages
                                    $Messages[] = "Error Occurred While Processing Service Number : $service_number";
                                }

                            }

                            Notification::make()
                            ->title('Processing Completed')
                            ->success()
                            ->body(implode("<br>", $Messages)."<br>"."<br>".'Succeeded services will be transferred to the pool appoximately within 15 minutes')
                            ->actions([
                                \Filament\Notifications\Actions\Action::make('Ok')
                                ->button()
                                ->url(route('datapools.show', $this->currrent_datapool->id), shouldOpenInNewTab: false)
                            ])
                            ->persistent()
                            ->send();

                        }
                        else
                        {
                            Notification::make()
                            ->title('An Error Has Been Occurred While Trying To Transfer Services. Response Was Not succeeded')
                            ->danger()
                            ->actions([
                                \Filament\Notifications\Actions\Action::make('Ok')
                                    ->button()
                                    ->url(route('datapools.manage.transfer.fromFile',$this->current_datapool_id), shouldOpenInNewTab: false)
                                    ])
                            ->persistent()
                            ->send();

                        }

                    }
                    else
                    {
                        Notification::make()
                        ->title('An Error Has Been Occurred While Trying To Transfer Services. Response Does Not Includes Order Details')
                        ->danger()
                        ->actions([
                            \Filament\Notifications\Actions\Action::make('Ok')
                                ->button()
                                ->url(route('datapools.manage.transfer.fromFile',$this->current_datapool_id), shouldOpenInNewTab: false)
                                ])
                        ->persistent()
                        ->send();

                    }
                }
                else
                {
                    Notification::make()
                    ->title('An Error Has Been Occurred While Trying To Transfer Services.API Response Is NUll')
                    ->danger()
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('Ok')
                            ->button()
                            ->url(route('datapools.manage.transfer.fromFile',$this->current_datapool_id), shouldOpenInNewTab: false)
                            ])
                    ->persistent()
                    ->send();

                }
            }
        }
        catch(Throwable $e)
        {
            Notification::make()
            ->title('Error: Exception error transferring service from Data Pool')
            ->danger()
            ->persistent()
            ->send();
        }


        //{-------------------------- Process Add Services Request ---------------------------}//
        try
        {
            if($this->request_type == "ADD")
            {
                $headerSkipped = false;

                //Array for store success messages
                $Messages = [];
				$totalRows = count($rows) - 1;
            	// dd($totalRows);
                foreach ($rows as $row)
                {
                    if (!$headerSkipped) {
                        // Skip the header row
                        $headerSkipped = true;
                        continue;
                    }

                    $service_number = $row[0];

                    //Get Wholsale/Retail Package & Option
                    $wholesale_package_id = isset($row[1]) ? $row[1] : null;
                    $wholesale_package_option_id = isset($row[2]) ? $row[2] : null;
                    // $retail_package_id = isset($row[3]) ? $row[3] : null;
                    // $retail_package_option_id = isset($row[4]) ? $row[4] : null;

                    if ($this->currrent_datapool != null && $service_number != null)
                    {
                    	
                    	$datapoolAvailability = $this->checkLimit($this->currrent_datapool); //Currently how many Services In the pool
                    	$totalAvailable = 300 - $datapoolAvailability; //Available count                	
                        if($totalRows >= $totalAvailable){
                            Notification::make()
                        		->title("Error: Data pool limit exceeded after adding this service list. You can add only {$totalAvailable} service to the datapool.")
                        		->danger()
                        		->persistent()
                        		->send();

                    		return;
                        }
                        if($wholesale_package_option_id != null)
                        {
                            $wholesalePackageOption = WholesalePackageOption::find($wholesale_package_option_id);

                            if($wholesalePackageOption != null)
                            {
                                $vendorProduct = $wholesalePackageOption->getVendor($wholesalePackageOption->vendor_inventory_id);

                                if($vendorProduct != null)
                                {
                                    //Get Vendor Product Code
                                    $vendor_product_code = $vendorProduct->vendor_product_code;

                                    if($vendor_product_code != null)
                                    {
                                        //Get Mobile Service
                                        $mobile_service = MobileService::where('mobile_number',$service_number)->first();

                                        //Change Plan Request
                                        $curl = curl_init();
                                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                                    <soapenv:Header/>
                                                    <soapenv:Body>
                                                    <ord:orderCreate>
                                                        <login>
                                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                                        </login>
                                                        <createRequest>
                                                            <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                                            <orderType>SRVC_ORD</orderType>
                                                            <orderAction>CHANGE_WME_PLAN</orderAction>
                                                            <orderItems>
                                                                <wmeModifyPlanReqItem>
                                                                <lineSeqNo>'.$mobile_service->lineSeqNo.'</lineSeqNo>
                                                                <planno>'.$vendor_product_code.'</planno>
                                                                <custReqDate>'.$this->current_date_dmy.'</custReqDate>
                                                                </wmeModifyPlanReqItem>
                                                            </orderItems>
                                                        </createRequest>
                                                    </ord:orderCreate>
                                                    </soapenv:Body>
                                                </soapenv:Envelope>';

                                        curl_setopt_array($curl, array(
                                                CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
                                                CURLOPT_RETURNTRANSFER => true,
                                                CURLOPT_ENCODING => '',
                                                CURLOPT_MAXREDIRS => 10,
                                                CURLOPT_TIMEOUT => 0,
                                                CURLOPT_FOLLOWLOCATION => true,
                                                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                                                CURLOPT_CUSTOMREQUEST => 'POST',
                                                CURLOPT_POSTFIELDS => $postData,
                                                CURLOPT_HTTPHEADER => array(
                                                    'Content-Type: text/xml;charset=utf-8',
                                                    'Accept: application/xml',
                                                ),
                                            ));

                                        $response = curl_exec($curl);

                                        curl_close($curl);

                                        $xml = new SimpleXMLElement($response);
                                        $xpath = $xml->xpath('//return');

                                        foreach ($xpath as $element)
                                        {
                                            $errorCode = (string) $element->errorCode;
                                            if ($errorCode === "0")
                                            {

                                                $order_id = (string) $element->orderId;

                                                // Find MobileService
                                                $mobileService = MobileService::where('mobile_number', $service_number)->first();

                                                $mobileService->update(['background_job_status' => 'Change-Plan-Pending-Add-Pending',
                                                                'background_job_datapool_id' => $this->current_datapool_id,
                                                                'background_job_order_id' => $order_id,
                                                                'wholesale_package_id' => $wholesale_package_id,
                                                                'wholesale_package_option_id' => $wholesale_package_option_id]);
                                                                // 'retail_package_id' => $retail_package_id,
                                                                // 'retail_package_option_id' => $retail_package_option_id]);

                                                //Collect Success Message
                                                $Messages[] = "Add Request Submitted For Service number : $service_number";
                                            }
                                            else
                                            {
                                                // Collect error messages
                                                $Messages[] = "Error occurred while processing service number : $service_number";
                                            }
                                        }
                                        /*
                                        //SOAP API Request - Change Rate Plan
                                        $request_data = [
                                            'username' => env('BENZINE_USERNAME'),
                                            'password' => env('BENZINE_PASSWORD'),
                                            'cust_no' => env('OCTANE_DEFAULT_CUSTNO','382422'),
                                            'lineSeq_no' => $mobile_service->lineSeqNo,
                                            'plan_no' => $vendor_product_code,
                                        ];

                                        $request = new ChangeRatePlanOfServiceRequest($request_data);

                                        $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbOrder?wsdl";

                                        $this->soapWrapper = new SoapWrapper();

                                        $this->soapWrapper->add('UtbOrderPortBinding', function ($order) use ($endpoint){
                                            $order
                                                ->wsdl($endpoint) // The WSDL endpoint
                                                ->trace(true);  // Optional: (parameter: true/false)
                                        });

                                        $response = $this->soapWrapper->call('UtbOrderPortBinding.orderCreate', [
                                            new \SoapVar($request->getXmlBody(), XSD_ANYXML)
                                        ]);

                                        if ($response != null)
                                        {
                                            //Get OrderID and Error Code
                                            $errorCode = $response->return->errorCode;

                                            if($errorCode == 0)
                                            {
                                                $order_id = $response->return->orderId;

                                                // Find MobileService
                                                $mobileService = MobileService::where('mobile_number', $service_number)->first();

                                                $mobileService->update(['background_job_status' => 'Change-Plan-Pending-Add-Pending',
                                                                'background_job_datapool_id' => $this->current_datapool_id,
                                                                'background_job_order_id' => $order_id,
                                                                'wholesale_package_id' => $wholesale_package_id,
                                                                'wholesale_package_option_id' => $wholesale_package_option_id,
                                                                'retail_package_id' => $retail_package_id,
                                                                'retail_package_option_id' => $retail_package_option_id]);

                                                //Collect Success Message
                                                $Messages[] = "Add Request Submitted For Service number : $service_number";

                                            }
                                            else
                                            {
                                                // Collect error messages
                                                $Messages[] = "Error occurred while processing service number : $service_number";
                                            }
                                        }
                                        else
                                        {
                                            // Collect error messages
                                            $Messages[] = "Error occurred while processing service number : $service_number";
                                        }
                                        */
                                    }
                                    else
                                    {
                                        // Collect error messages
                                        $Messages[] = "Error occurred while processing vendor product code for service number : $service_number";
                                    }
                                }
                                else
                                {
                                    // Collect error messages
                                    $Messages[] = "Error occurred while processing vendor product code for service number : $service_number";
                                }
                            }
                            else
                            {
                                // Collect error messages
                                $Messages[] = "Error occurred while processing service number : $service_number";
                            }
                        }
                        else
                        {
                            //Add Consumers to Pool Directly
                            $curl = curl_init();
                            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                        <soapenv:Header/>
                                        <soapenv:Body>
                                        <ord:orderCreateBulk>
                                            <!--Optional:-->
                                            <login>
                                                <password>'.env('OCTANE_PASSWORD').'</password>
                                                <userName>'.env('OCTANE_USERNAME').'</userName>
                                            </login>
                                            <!--Optional:-->
                                            <orders>
                                                <!--Zero or more repetitions:-->
                                                <orderCreate>
                                                    <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                                    <orderType>SRVC_ORD</orderType>
                                                    <orderAction>WME_OPT_IN_CONSUMER</orderAction>
                                                    <custReqDate>'.$this->current_date_ymd.'</custReqDate>
                                                    <orderItems>
                                                    <WmeOptInConsumerReqItem>
                                                        <providerId>'.$this->currrent_datapool->datapool_id.'</providerId>
                                                        <serviceNumber>'.$service_number.'</serviceNumber>
                                                        </WmeOptInConsumerReqItem>
                                                        </orderItems>
                                                </orderCreate>
                                            </orders>
                                        </ord:orderCreateBulk>
                                        </soapenv:Body>
                                    </soapenv:Envelope>';

                            curl_setopt_array($curl, array(
                                    CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
                                    CURLOPT_RETURNTRANSFER => true,
                                    CURLOPT_ENCODING => '',
                                    CURLOPT_MAXREDIRS => 10,
                                    CURLOPT_TIMEOUT => 0,
                                    CURLOPT_FOLLOWLOCATION => true,
                                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                                    CURLOPT_CUSTOMREQUEST => 'POST',
                                    CURLOPT_POSTFIELDS => $postData,
                                    CURLOPT_HTTPHEADER => array(
                                        'Content-Type: text/xml;charset=utf-8',
                                        'Accept: application/xml',
                                    ),
                                ));

                            $response = curl_exec($curl);

                            curl_close($curl);

                            $xml = new SimpleXMLElement($response);

                            // Register namespaces
                            $xml->registerXPathNamespace('S', 'http://schemas.xmlsoap.org/soap/envelope/');
                            $xml->registerXPathNamespace('ns2', 'http://order.frontend.ws.utilibill.com.au/');

                            // Use XPath to select the relevant node
                            $xpath = $xml->xpath('//ns2:orderCreateBulkResponse');

                            foreach ($xpath as $element)
                            {
                                $errorCode = (string) $element->ordersCreateResponse->orderResponse->errorCode;

                                if ($errorCode === "0")
                                {
                                    $order_id = (string) $element->ordersCreateResponse->orderResponse->orderId;

                                    // Find MobileService
                                    $mobileService = MobileService::where('mobile_number', $service_number)->first();

                                    $mobileService->update(['datapool_id' => $this->currrent_datapool->id,
                                                            'notes' => $order_id,
                                                            'status_in_datapool' => 0,
                                                            ]);

                                    //Collect Success Message
                                    $Messages[] = "Add Request Submitted For Service number : $service_number";
                                }
                                else
                                {
                                    // Collect error messages
                                    $Messages[] = "Error occurred while processing service number : $service_number";
                                }
                            }
                            /*
                            // SOAP API Request - Add Consumers to Pool
                            $data = [
                                'username' => env('BENZINE_USERNAME'),
                                'password' => env('BENZINE_PASSWORD'),
                                'cust_no' => env('OCTANE_DEFAULT_CUSTNO','382422'),
                                'datapool_id' => $this->currrent_datapool->datapool_id,
                                'service_no' => $service_number,
                            ];

                            $request = new AddServicesToPoolRequest($data);

                            $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbOrder?wsdl";

                            $this->soapWrapper = new SoapWrapper();

                            $this->soapWrapper->add('UtbOrderPortBinding', function ($order) use ($endpoint){
                                $order
                                    ->wsdl($endpoint) // The WSDL endpoint
                                    ->trace(true);  // Optional: (parameter: true/false)
                            });

                            $response = $this->soapWrapper->call('UtbOrderPortBinding.orderCreateBulk', [
                                new \SoapVar($request->getXmlBody(), XSD_ANYXML)
                            ]);

                            if ($response != null)
                            {
                                //Get OrderID and Error Code
                                $errorCode = $response->ordersCreateResponse->orderResponse->errorCode;

                                if($errorCode == 0)
                                {
                                    $order_id = $response->ordersCreateResponse->orderResponse->orderId;

                                    // Find MobileService
                                    $mobileService = MobileService::where('mobile_number', $service_number)->first();

                                    $mobileService->update(['datapool_id' => $this->currrent_datapool->id,
                                                            'notes' => $order_id,
                                                            'status_in_datapool' => 0,
                                                            ]);

                                    //Collect Success Message
                                    $Messages[] = "Add Request Submitted For Service number : $service_number";

                                }
                                else
                                {
                                    // Collect error messages
                                    $Messages[] = "Error occurred while processing service number : $service_number";
                                }
                            }
                            else
                            {
                                // Collect error messages
                                $Messages[] = "Error occurred while processing service number : $service_number";
                            }

                            */
                        }

                    }

                }

                Notification::make()
                ->title('Processing Completed')
                ->success()
                ->body(implode("<br>", $Messages)."<br>"."<br>".'succeeded services will be added to the pool appoximately within 30 minutes')
                ->actions([
                    \Filament\Notifications\Actions\Action::make('Ok')
                    ->button()
                    ->url(route('datapools.show', $this->currrent_datapool->id), shouldOpenInNewTab: false)
                ])
                ->persistent()
                ->send();
            }
        }
        catch(Throwable $e)
        {
        dd($e);
            Notification::make()
            ->title('Error: Exception error adding services to Data Pool')
            ->danger()
            ->persistent()
            ->send();
        }

    }

    //Handle Transfer Services API Call
    public function transferApiCall($current_dataPool,$service_numbers,$new_datapool)
    {
        try
        {
            $username                = env('OCTANE_USERNAME');
            $password                = env('OCTANE_PASSWORD');
            $cust_no                 = env('OCTANE_DEFAULT_CUSTNO','445151');
            $current_lineseq_no      = $current_dataPool->lineseq_no;
            $new_datapool_id         = $new_datapool->datapool_id;
            $new_lineseq_no          = $new_datapool->lineseq_no;
            $service_numbers         = $service_numbers;

            $client = new Client();

            $apiUrl = env('OCTANE_BASE_URL')."/api/v1/datapool/transfer";

            $requestData = [
                'custno'               => $cust_no,
                'lineseqno'            => $current_lineseq_no,
                'newProviderId'        => $new_datapool_id,
                'newProviderLineseqno' => $new_lineseq_no,
                'serviceNumbers'       => $service_numbers
            ];

            $response = $client->post($apiUrl, [
                'json' => $requestData,
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'auth' => [$username, $password],
            ]);


            if ($response->getStatusCode() == 200)
            {
                $responseData = $response->getBody()->getContents();
                $data = json_decode($responseData, true);

                if($data != null)
                {
                    return $data;
                }
            }
        }
        catch(Throwable $e)
        {
            $data = null;
        }

        return $data;
    }
    public function checkLimit($new_datapool){
        $new_lineseq_no          = $new_datapool->lineseq_no;
        $username = env('OCTANE_USERNAME');
        $password = env('OCTANE_PASSWORD');

        $response = Http::withBasicAuth($username, $password)
                    ->get(env('OCTANE_BASE_URL').'/api/v1/datapool', [
                        'custno'    => env('OCTANE_DEFAULT_CUSTNO'),
                        'lineseqno' => $new_lineseq_no
                    ]);
        if ($response->OK()) {
            $responseData = $response->json();

            if($responseData['success'] == "true")
            {
                $countConsumers = $responseData['provider']['countConsumers'];
                return $countConsumers;
            }
        }
 
    }
}





