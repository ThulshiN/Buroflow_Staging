<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use throwable;
use App\Models\DataPool;
use App\Models\Reseller;
use App\Models\Tenant;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Http\Requests\OrderQueryRequest;
use App\Http\Requests\AddOnceOffBoltOnRequest;
use SimpleXMLElement;
use App\Models\SelcommServiceOrder;
use Illuminate\Support\Facades\Http;

class CompletePendingDatapoolJobs extends Command
{
    protected $soapWrapper;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'datapool:completePendingDatapoolJobs {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Artisan Command to complete pending datapools related api jobs';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
         //Initialize tenant by argument
         $tenant = $this->argument('tenant');
         tenancy()->initialize($tenant);

        //{{--Get DataAddon-Pending-AutoOptout-Pending Datapools & Change Their Status To DataAddon-Added-AutoOptout-Pending Status --}}//
    echo "Execute inside datapool job";
        try
        {
            $records = DataPool::where('background_job_status', 'DataAddon-Pending-AutoOptout-Pending');

            $records->each(function ($record) {

                $curl = curl_init();
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                <soapenv:Header/>
                                <soapenv:Body>
                                <ord:orderQuery>
                                <login>
                                    <password>'.env('OCTANE_PASSWORD').'</password>
                                    <userName>'.env('OCTANE_USERNAME').'</userName>
                                </login>
                                <request>
                                    <orderId>'.$record->background_job_order_id.'</orderId>
                                </request>
                                </ord:orderQuery>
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
                        $internalStatus = (string) $element->orderQueryResponse->internalStatus;

                        if($internalStatus == "COMPLETE")
                        {
                            //Do db operations on admin tenant
                            $record->update([
                                'background_job_status' => 'DataAddon-Added-AutoOptout-Pending'
                                ]);

                            // $reseller_id = $record->reseller_id;
                            // $reseller = Reseller::where('id', $reseller_id)->first();

                            // //Initialize the non admin tenant if applicable and do db operations
                            // // if($reseller->reseller_name != 'admin')
                            // // {
                            // //     $tenant = Tenant::find($reseller->reseller_name);

                            // //     $tenant->run(function () use ($record)
                            // //     {
                            // //         $record = DataPool::find($record->id);

                            // //         $record->update([
                            // //                         'background_job_status' => 'DataAddon-Added-AutoOptout-Pending'
                            // //                         ]);
                            // //     });

                            // // }
                        }
                    }
                }

                /*
                //Get Order Details
                $data = [
                    'username' => env('OCTANE_USERNAME'),
                    'password' => env('OCTANE_PASSWORD'),
                    'order_id' => $record->background_job_order_id
                ];

                $request = new OrderQueryRequest($data);

                $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbOrder?wsdl";

                $this->soapWrapper = new SoapWrapper();

                $this->soapWrapper->add('UtbOrderPortBinding', function ($order) use ($endpoint){
                    $order
                        ->wsdl($endpoint) // The WSDL endpoint
                        ->trace(true);  // Optional: (parameter: true/false)
                });

                $response = $this->soapWrapper->call('UtbOrderPortBinding.orderQuery', [
                    new \SoapVar($request->getXmlBody(), XSD_ANYXML)
                ]);

                if($response != null)
                {
                    $errorCode = $response->return->errorCode;

                    if($errorCode == 0)
                    {
                        $internalStatus = $response->return->orderQueryResponse->internalStatus;

                        if($internalStatus == "COMPLETE")
                        {
                            //Do db operations on admin tenant
                            $record->update([
                                            'background_job_status' => 'DataAddon-Added-AutoOptout-Pending'
                                            ]);

                            $reseller_id = $record->reseller_id;
                            $reseller = Reseller::where('id', $reseller_id)->first();

                            //Initialize the non admin tenant if applicable and do db operations
                            if($reseller->reseller_name != 'admin')
                            {
                                $tenant = Tenant::find($reseller->reseller_name);

                                $tenant->run(function () use ($record)
                                {
                                    $record = DataPool::find($record->id);

                                    $record->update([
                                                    'background_job_status' => 'DataAddon-Added-AutoOptout-Pending'
                                                    ]);
                                });

                            }
                        }
                    }
                }
                */
            });
        }
        catch(Throwable $e)
        {
            //("Error in scheduling: " . $e->getMessage());
        }


        //{{--Get DataAddon-Added-AutoOptout-Pending Datapools & Add Auto-Optout --}}//
        try
        {
            $records = DataPool::where('background_job_status', 'DataAddon-Added-AutoOptout-Pending');

            $records->each(function ($record) {

                //Map Bolton Code
                if($record->background_job_bolt_on_code == 1)
                {
                    $bolt_on_code = 'CF01';
                }
                else if($record->background_job_bolt_on_code == 2)
                {
                    $bolt_on_code = 'CF02';
                }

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
                                    <orderAction>ADD_ONCEOFF</orderAction>
                                    <orderItems>
                                        <wmeOnceOffBoltonReqItem>
                                        <lineSeqNo>'.$record->lineseq_no.'</lineSeqNo>
                                        <onceOffBoltonCode>'.$bolt_on_code.'</onceOffBoltonCode>
                                        </wmeOnceOffBoltonReqItem>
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

                        //Do db operations on admin tenant
                        $record->update([
                            'background_job_status' => 'AutoOptout-Pending',
                            'background_job_order_id' => $order_id,
                            'notes' => $order_id
                            ]);

                        // $reseller_id = $record->reseller_id;
                        // $reseller = Reseller::where('id', $reseller_id)->first();

                        // //Initialize the non admin tenant if applicable and do db operations
                        // if($reseller->reseller_name != 'admin')
                        // {
                        //     $tenant = Tenant::find($reseller->reseller_name);

                        //     $tenant->run(function () use ($record,$order_id)
                        //     {
                        //         $record = DataPool::find($record->id);

                        //         $record->update([
                        //                     'background_job_status' => 'AutoOptout-Pending',
                        //                     'background_job_order_id' => $order_id,
                        //                     'notes' => $order_id
                        //                     ]);
                        //     });

                        // }
                    }
                }

                /*
                // SOAP API Request
                $data = [
                    'username' => env('OCTANE_USERNAME'),
                    'password' => env('OCTANE_PASSWORD'),
                    'cust_no' => env('OCTANE_DEFAULT_CUSTNO','382422'),
                    'lineSeq_no' => $record->lineseq_no,
                    'bolt_on_code' => $record->background_job_bolt_on_code
                ];

                $request = new AddOnceOffBoltOnRequest($data);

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
                        $order_id   = $response->return->orderId;

                        //Do db operations on admin tenant
                        $record->update([
                                    'background_job_status' => 'AutoOptout-Pending',
                                    'background_job_order_id' => $order_id,
                                    'notes' => $order_id
                                    ]);

                        $reseller_id = $record->reseller_id;
                        $reseller = Reseller::where('id', $reseller_id)->first();

                        //Initialize the non admin tenant if applicable and do db operations
                        if($reseller->reseller_name != 'admin')
                        {
                            $tenant = Tenant::find($reseller->reseller_name);

                            $tenant->run(function () use ($record,$order_id)
                            {
                                $record = DataPool::find($record->id);

                                $record->update([
                                            'background_job_status' => 'AutoOptout-Pending',
                                            'background_job_order_id' => $order_id,
                                            'notes' => $order_id
                                            ]);
                            });

                        }

                    }
                }
                */
            });
        }
        catch(Throwable $e)
        {
            // error_log("Error in scheduling: " . $e->getMessage());
        }


        //{{--Get AutoOptout-Pending Datapools Clear Their Background Job Status --}}//
        try
        {
            $records = DataPool::where('background_job_status', 'AutoOptout-Pending');

            $records->each(function ($record) {

                $curl = curl_init();
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                <soapenv:Header/>
                                <soapenv:Body>
                                <ord:orderQuery>
                                <login>
                                    <password>'.env('OCTANE_PASSWORD').'</password>
                                    <userName>'.env('OCTANE_USERNAME').'</userName>
                                </login>
                                <request>
                                    <orderId>'.$record->background_job_order_id.'</orderId>
                                </request>
                                </ord:orderQuery>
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
                        $internalStatus = (string) $element->orderQueryResponse->internalStatus;

                        if($internalStatus == "COMPLETE")
                        {
                            //Do db operations on admin tenant
                            $record->update([
                            'background_job_status' => null,
                            'background_job_order_id' => null,
                            'background_job_bolt_on_code' => null,
                            ]);

                            // $reseller_id = $record->reseller_id;
                            // $reseller = Reseller::where('id', $reseller_id)->first();

                            // //Initialize the non admin tenant if applicable and do db operations
                            // if($reseller->reseller_name != 'admin')
                            // {
                            //     $tenant = Tenant::find($reseller->reseller_name);

                            //     $tenant->run(function () use ($record)
                            //     {
                            //         $record = DataPool::find($record->id);

                            //         $record->update([
                            //                         'background_job_status' => null,
                            //                         'background_job_order_id' => null,
                            //                         'background_job_bolt_on_code' => null,
                            //                         ]);
                            //     });

                            // }
                        }
                    }
                }

                /*
                //Get Order Details
                $data = [
                    'username' => env('OCTANE_USERNAME'),
                    'password' => env('OCTANE_PASSWORD'),
                    'order_id' => $record->background_job_order_id
                ];

                $request = new OrderQueryRequest($data);

                $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbOrder?wsdl";

                $this->soapWrapper = new SoapWrapper();

                $this->soapWrapper->add('UtbOrderPortBinding', function ($order) use ($endpoint){
                    $order
                        ->wsdl($endpoint) // The WSDL endpoint
                        ->trace(true);  // Optional: (parameter: true/false)
                });

                $response = $this->soapWrapper->call('UtbOrderPortBinding.orderQuery', [
                    new \SoapVar($request->getXmlBody(), XSD_ANYXML)
                ]);

                if($response != null)
                {
                    $errorCode = $response->return->errorCode;

                    if($errorCode == 0)
                    {
                        $internalStatus = $response->return->orderQueryResponse->internalStatus;

                        if($internalStatus == "COMPLETE")
                        {
                            //Do db operations on admin tenant
                            $record->update([
                                            'background_job_status' => null,
                                            'background_job_order_id' => null,
                                            'background_job_bolt_on_code' => null,
                                            ]);

                            $reseller_id = $record->reseller_id;
                            $reseller = Reseller::where('id', $reseller_id)->first();

                            //Initialize the non admin tenant if applicable and do db operations
                            if($reseller->reseller_name != 'admin')
                            {
                                $tenant = Tenant::find($reseller->reseller_name);

                                $tenant->run(function () use ($record)
                                {
                                    $record = DataPool::find($record->id);

                                    $record->update([
                                                    'background_job_status' => null,
                                                    'background_job_order_id' => null,
                                                    'background_job_bolt_on_code' => null,
                                                    ]);
                                });

                            }
                        }
                    }
                }
                */
            });
        }
        catch(Throwable $e)
        {
            // error_log("Error in scheduling: " . $e->getMessage());
        }


         //{{--Get Creation Pending Datapools and Fetch Its Datapool ID & Make Selcomm Changes--}}//
         try
         {
             $records = DataPool::where('datapool_id', 0);

             $records->each(function ($record) {

                if ($record->datapool_id == 0)
                {
                    //Fetch MSN
                    $curl = curl_init();
                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header/>
                                    <soapenv:Body>
                                    <ord:orderQuery>
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <request>
                                        <orderId>'.$record->order_id.'</orderId>
                                    </request>
                                    </ord:orderQuery>
                                    </soapenv:Body>
                                </soapenv:Envelope>';

                    curl_setopt_array($curl, array(
                        CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder?wsdl',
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
                        $errorCode_msn = (string) $element->errorCode;
                        if ($errorCode_msn === "0")
                        {
                            $msn = (string) $element->orderQueryResponse->orderItems->wmeNewReqItem->msn;

                            if($msn != null)
                            {
                                //Fetch Datapool_ID
                                $curl = curl_init();
                                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:v3="http://v3.service.frontend.ws.utilibill.com.au/">
                                            <soapenv:Header/>
                                            <soapenv:Body>
                                            <v3:getServiceDetail>
                                                <login>
                                                    <password>'.env('OCTANE_PASSWORD').'</password>
                                                    <userName>'.env('OCTANE_USERNAME').'</userName>
                                                </login>
                                                <serviceDetail>
                                                    <serviceDetails>
                                                        <custno>'.env('OCTANE_DEFAULT_CUSTNO').'</custno>
                                                        <serviceNumber>'.$msn.'</serviceNumber>
                                                    </serviceDetails>
                                                </serviceDetail>
                                            </v3:getServiceDetail>
                                            </soapenv:Body>
                                        </soapenv:Envelope>';

                                curl_setopt_array($curl, array(
                                    CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbServiceV3?wsdl',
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
                                    $errorCode_lineseq = (string) $element->errorCode;
                                    if ($errorCode_lineseq === "0")
                                    {
                                        $lineSeqno = isset($element->Instances->Instance->serviceNumberDetail->lineSeqno) ? (string) $element->Instances->Instance->serviceNumberDetail->lineSeqno : null;

                                        if($lineSeqno != null)
                                        {
                                            //Do db operations on admin tenant
                                            $record->update([
                                                "lineseq_no" => $lineSeqno
                                            ]);

                                            // $reseller_id = $record->reseller_id;
                                            // $reseller = Reseller::where('id', $reseller_id)->first();

                                            // //Initialize the non admin tenant if applicable and do db operations
                                            // if($reseller->reseller_name != 'admin')
                                            // {
                                            //     $tenant = Tenant::find($reseller->reseller_name);

                                            //     $tenant->run(function () use ($record,$lineSeqno)
                                            //     {
                                            //         $record = DataPool::find($record->id);

                                            //         $record->update([
                                            //             "lineseq_no" => $lineSeqno
                                            //         ]);
                                            //     });

                                            // }

                                        }
                                    }
                                }
                            }
                        }

                    }

                    if($record->lineseq_no != null)
                    {
                        //Fetch Datapool ID
                        $username = env('OCTANE_USERNAME');
                        $password = env('OCTANE_PASSWORD');

                        $response = Http::withBasicAuth($username, $password)
                                    ->get(env('OCTANE_BASE_URL').'/api/v1/datapool', [
                                        'custno'    => env('OCTANE_DEFAULT_CUSTNO','445151'),
                                        'lineseqno' => $record->lineseq_no
                                    ]);

                        if ($response->OK())
                        {
                            $responseData = $response->json();

                            if($responseData['success'] == "true")
                            {
                                $datapool_id     = $responseData['provider']['memberId'];
                                $datapool_status = $responseData['provider']['dataPoolStatus'];

                                $service_no = $responseData['provider']['serviceNumber'];

                                switch ($datapool_status) {
                                    case 'OPTED-IN PENDING':
                                        $datapool_status = 0;
                                        break;
                                    case 'OPTED-IN':
                                        $datapool_status = 1;
                                        break;
                                    case 'OPTED-OUT PENDING':
                                        $datapool_status = 2;
                                        break;
                                    case 'OPTED-OUT':
                                        $datapool_status = 3;
                                        break;
                                    default:
                                        $datapool_status = 0;
                                }

                                if($datapool_id != null && $datapool_status != null)
                                {
                                    $record->update([
                                        "datapool_id"   => $datapool_id,
                                        "status"        => $datapool_status,
                                        "service_no"    => $service_no
                                    ]);

                                    // $reseller_id = $record->reseller_id;
                                    // $reseller = Reseller::where('id', $reseller_id)->first();

                                    // //Initialize the non admin tenant if applicable and do db operations
                                    // if($reseller->reseller_name != 'admin')
                                    // {
                                    //     $tenant = Tenant::find($reseller->reseller_name);

                                    //     $tenant->run(function () use ($record,$datapool_id,$datapool_status,$service_no)
                                    //     {
                                    //         $record = DataPool::find($record->id);

                                    //         $record->update([
                                    //             "datapool_id" => $datapool_id,
                                    //             "status"        => $datapool_status,
                                    //             "service_no"    => $service_no
                                    //         ]);
                                    //     });

                                    // }

                                    if($this->argument('tenant') == "admin2")
                                    {
                                        //Write Selcomm Code
                                        $selcom_service_order = new SelcommServiceOrder();
                                        $selcom_service_order->service_id = $record->order_id;
                                        $selcom_service_order->order_id = $record->order_id;
                                        $selcom_service_order->action_type = 'assign-datapool-service-bw-user';
                                        $selcom_service_order->status = 'pending';
                                        $selcom_service_order->attempt = 0;
                                        $selcom_service_order->response = "";
                                        $selcom_service_order->metadata = "";
                                        $selcom_service_order->contact_code = $record->reseller_id;
                                        $selcom_service_order->is_bu = false;
                                        $selcom_service_order->save();
                                    }

                                }

                            }

                        }

                    }

                }

             });
         }
         catch(Throwable $e)
         {
             // error_log("Error in scheduling: " . $e->getMessage());
         }
    }




}
