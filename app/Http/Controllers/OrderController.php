<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\MobileService;
use App\Models\SimCard;
use Illuminate\Support\Str;
use Auth;
use Carbon\Carbon;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerContactInfo;
use App\Models\PortingDetails;
use CodeDredd\Soap\Facades\Soap;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Http\Requests\PortBindingServiceRequest;
use App\Jobs\OrderProcessInBackground;
use App\Http\Controllers\Api\Auth\SimcardQntrlController;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\OrderCreateRequest;
use App\Http\Requests\OctaneReserveMobileNumberRequest;
use App\Http\Requests\OctaneSelectReserveNumberRequest;
use App\Http\Requests\OctaneSimCardStatusRequest;
use GuzzleHttp\Client;
use SimpleXMLElement;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Http\Requests\OrderQueryRequest;
use App\Http\Requests\GetServiceDataConsumptionDetailsRequest;
use App\Http\Requests\OctaneServiceDetailsRequest;
use App\Http\Requests\OctaneAvailableMobileNumbers;

class OrderController extends Controller
{

    /**
     * @var SoapWrapper
    */
    protected $soapWrapper;

    /**
     * SoapController constructor.
     *
     * @param SoapWrapper $soapWrapper
     */
    // public function __construct(SoapWrapper $soapWrapper)
    // {
    //     $this->soapWrapper = $soapWrapper;
    // }

    public function redirectToZoho()
    {
        $clientId = env('ZOHO_CLIENT_ID');
        // dd($clientId);
        // $redirectUri = 'https://admin.buroserv.bitzify.com/simcard-qntrl/handleCallback';
        $redirectUri = 'https://admin.buroserv.bitzify.com/simcard-qntrl/handleCallback';
        $scope =  env('ZOHO_SCOPE');
        $authUrl = "https://accounts.zoho.com.au/oauth/v2/auth?scope=Qntrl.job.READ,Qntrl.job.CREATE,Qntrl.job.UPDATE,Qntrl.job.DELETE,Qntrl.layout.READ,Qntrl.customfield.READ,Qntrl.customfield.CREATE,Qntrl.customfield.UPDATE,Qntrl.customfield.DELETE,Qntrl.blueprint.READ,Qntrl.stage.READ,Qntrl.stage.CREATE,Qntrl.stage.UPDATE,Qntrl.customview.READ,Qntrl.customfield.READ,Qntrl.customfunction.READ,Qntrl.customfunction.CREATE,Qntrl.customfunction.UPDATE,Qntrl.customfunction.DELETE,Qntrl.reports.READ,Qntrl.attachment.READ,Qntrl.attachment.CREATE,Orchestly.job.ALL,Orchestly.org.ALL,Orchestly.transition.ALL,Orchestly.jobcomment.ALL,Orchestly.customfield.ALL,Orchestly.layout.ALL,Orchestly.stage.ALL,Orchestly.attachment.ALL,Orchestly.blueprint.ALL,Orchestly.customview.ALL,Orchestly.customfunction.ALL,Orchestly.reports.ALL,Orchestly.table.ALL,Orchestly.connector.ALL,Qntrl.Card.Update,Qntrl.Card.All&client_id=$clientId&response_type=code&access_type=offline&redirect_uri=$redirectUri";
      //https://accounts.zoho.com.au/oauth/v2/auth?scope=ZOHOPEOPLE.forms.ALL&client_id=1000.8HB0QWYIYFACT1285JO54XRXK97HIS&response_type=code&access_type=offline&redirect_uri=http://admin.localhost:8000/simcard-qntrl/handleCallback
        // dd($authUrl);
        $this->emit('redirectToZohoAuth', $authUrl);
        // return redirect()->away($authUrl);
    }

    function buildCurlArray($endPoint, $postdata)
    {
       $curlArray = array(
          CURLOPT_URL => "https://benzine.telcoinabox.com/tiab/" . $endPoint,
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_POSTFIELDS => $postdata,
          CURLOPT_HTTPHEADER => array(
             'Content-Type: text/xml;charset=utf-8',
             'Accept: application/xml'
          )
       );
       return $curlArray;
    }

    function cleanXMLSIM($xml)
    {

       $response1 = str_replace('<S:Envelope xmlns:S="http://schemas.xmlsoap.org/soap/envelope/" xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Header/>', "", $xml);
       $response2 = str_replace("</S:Body>", "", $response1);
       $response3 = str_replace("<S:Body>", "", $response2);
       $response4 = str_replace("</S:Envelope>", "", $response3);
       //return $response4;
       $cleanXml = simplexml_load_string($response4);
       $json = json_encode($cleanXml);
       $array = json_decode($json, TRUE);
       return $array;
    }


    public function getServiceDetails($service_number){
        $soapWrapper = app(SoapWrapper::class);
        $data = [
            'username' => env('OCTANE_USERNAME'),
            'password' => env('OCTANE_PASSWORD'),
            'custNo' => env('OCTANE_DEFAULT_CUSTNO'),
            'serviceNo' => $service_number,
            // 'order_id' => "155316"
        ];


        $serviceDetailsRequest = new OctaneServiceDetailsRequest($data);


        $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbServiceV3?wsdl";

        // dd($soapWrapper);
        if(!$soapWrapper->has('UtbServiceV3')){
            $soapWrapper->add('UtbServiceV3', function ($utbservice) use ($endpoint){
                $utbservice
                    ->wsdl($endpoint) // The WSDL endpoint
                    ->trace(true);  // Optional: (parameter: true/false)
            });
        }


        $response = $soapWrapper->call('UtbServiceV3.getServiceDetail', [
            new \SoapVar($serviceDetailsRequest->getXmlBody(), XSD_ANYXML)
        ]);

        $response_return = $response->return;
        // dd($response_return);

        if($response_return->success && $response_return->errorCode === 0 ){
            $res = [
                "error_code" => 0,
                "data" =>$response_return->Instances->Instance->serviceNumberDetail->lineSeqno
            ];
            return $res;
        }else{
            $res = [
                "error_code" => $response_return->errorCode,
                "data" => $response_return->errorMessage
            ];
            return $res;
        }


    }

    public function traceLogs(){
        return view('orders.tracelogs');
    }

    public function selcommTraceLogs(){
        return view('orders.selcommTracelogs');
    }

    public function orderServiceDetails(){
        try {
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
                        <serviceNumber>0493893908</serviceNumber>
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
        foreach ($xpath as $element) {
            // dd($element->orderQueryResponse->orderItems->wmeNewReqItem->msn);
            // dd($element->errorCode);
            if($element->errorCode == 0 ){
                $res = [
                    "error_code" => 0,
                    "data" =>$element
                ];
                return $res;
            }else{
                $res = [
                    "error_code" =>1,
                    "data" => $element->errorMessage
                ];
                return $res;
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }
    }


    public function orderQuery(){
        try {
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
                    <orderId>3173091</orderId>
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
        // dd($response);
        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            if($element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'order create success',
                    'value' => $element
                ];
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>"order get failed ",
                    'value' => '0'
                ];
                return $res;
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }
    }


    public function index(Request $request)
    {
// dd(Carbon::now()->addMonthNoOverflow()->startOfMonth()->format('Y-m-d\TH:i:s.v\Z'));
        $order_status = $request->order_status;
        return view('orders.index')
        ->with('order_status', $order_status);
    }



    public function handleCallback(Request $request){

        $grantToken = $request->query('code');
        $tokenUrl = env('BASE_OAUTH_URL', 'https://accounts.zoho.com') . '/oauth/v2/token';
        $params = [
            'grant_type' => 'authorization_code',
            'client_id' => env('ZOHO_CLIENT_ID'),
            'client_secret' => env('ZOHO_CLIENT_SECRET'),
            'redirect_uri' => env('ZOHO_REDIRECT_ORDER_URL'),
            'code' =>  $grantToken
        ];

        $response = Http::asForm()->post($tokenUrl, $params);
        // dd( $response->json());
        if ($response->successful()) {
            $tokens = $response->json();
            $accessToken = $tokens['access_token'];
            // dd($tokens);
            // $refresh_token = $tokens['refresh_token'];

            $token = ZohoOauth::on('mysql')->create([
                'access_token' => $accessToken,
                'refresh_token' => "testme",
                'expires_at' => now()->addHour(), // Example for expiration time, adjust as needed
                'token_type' => 'Bearer',
                'api_domain' => 'https://www.modified-domain.com',
                // Add more columns and values as needed
            ]);
            // return  to_route('mobileplans.assign');// Return tokens as JSON response
            return  to_route('mobileplans.assign',['return_from' => 'zoho']);// Return tokens as JSON response
        } else {
            // return  to_route('mobileplans.assign');
            return  to_route('mobileplans.assign',['return_from' => 'zoho']);
            // return response()->json(['error' => 'Failed to generate tokens'], $response->status());
        }
    }


    public function handleCallbackTwo(){


        $token = ZohoOauth::on('mysql')->latest()->first();
        $refresh_token = $token->refresh_token;
        $tokenUrl = env('BASE_OAUTH_URL', 'https://accounts.zoho.com') . '/oauth/v2/token';
        $params = [
            'grant_type' => 'refresh_token',
            'refresh_token' => $token->refresh_token,
            'client_id' => env('ZOHO_CLIENT_ID'),
            'client_secret' => env('ZOHO_CLIENT_SECRET'),
        ];

        $response = Http::asForm()->post($tokenUrl, $params);
        if ($response->successful()) {
            $tokens = $response->json();
            $accessToken = $tokens['access_token'];

            $token = ZohoOauth::on('mysql')->create([
                'access_token' => $accessToken,
                'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
                'expires_at' => now()->addHour(),
                'token_type' => 'Bearer',
                'api_domain' => 'https://www.modified-domain.com',
            ]);

            return response()->json(['message' => 'Access token saved successfully']);


            return response()->json($tokens); // Return tokens as JSON response
        } else {

            return response()->json(['error' => 'Failed to generate tokens'], $response->status());
        }
    }



    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }





    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(array $data)
    {

        /*
        //
        //  QTRL REQUEST
        //
        */
        if($data['existing_or_new_customer'] === "new"){
            $cardData = [
                'title' => 'New Mobile Order - '.$data['first_name']." ".$data['mid_name'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone_number' => $data['current_phone_number'],
                'job_title' => $data['job_title'],
                'website' => $data['website'],
                'email' => $data['email'],
                'date_of_birth' => $data['date_of_birth'],
                'line_one' => $data['line_one'],
                'line_two' => $data['line_two'],
                'line_three' => $data['line_three'],
                'city' => $data['city'],
                'gender' => $data['gender'],
                'state' => $data['state'],
                'postal_code' => $data['postal_code'],
                'port_or_new' => $data['port_or_new_number'],
                // 'new_mobile_number' => $data['current_phone_number'],
                // 'mobile_number_to_port' => $data['current_phone_number'],
                // 'simcard_number' => $data['current_phone_number'],
                // 'loosing_carrier' => $data['current_phone_number'],
                // 'loosing_carrier_account' => $data['current_phone_number'],
                'site' => $data['cost_centre'],
            ];
        }else{
            $customer = Customer::find($data['customer_id']);
            $customer_address = CustomerAddress::where('customer_id',$customer->id)->first();
            $customer_contact_info = CustomerContactInfo::where('customer_id',$customer->id)->first();
            $cardData = [
                'title' => 'Customer Mobile Order - '.$customer->first_name." ".$customer->last_name,
                'first_name' => $customer->first_name,
                'last_name' => $customer->last_name,
                'phone_number' => $customer->current_phone_number,
                'job_title' => $customer->job_title,
                'email' =>  $customer->email,
                'date_of_birth' => $customer_contact_info->date_of_birth,
                'line_one' => $customer_address->line_one,
                'line_two' => $customer_address->line_two,
                'line_three' => $$customer_address->line_three,
                'city' => $customer_address->city ,
                'state' => $customer_address->state ,
                'gender' => $customer_contact_info->gender ,
                'website' => $customer_contact_info->website ,
                'postal_code' => $customer_address->postal_code,
                // 'port_or_new' => $data['port_or_new_number'],
                // 'new_mobile_number' => $data['current_phone_number'],
                // 'mobile_number_to_port' => $data['current_phone_number'],
                // 'simcard_number' => $data['current_phone_number'],
                // 'loosing_carrier' => $data['current_phone_number'],
                // 'loosing_carrier_account' => $data['current_phone_number'],
                'site' => $data['cost_centre'],
            ];
        }
        //create qntrl card
        $card = new SimcardQntrlController();

        //create card
        // $cardResponse = $card->orderCreateCard($cardData);


        /*
        //
        //  OCTANE REQUEST
        //
        */

        $soapWrapper = app(SoapWrapper::class);

        //Ocatane check simcard stats
        $latest_simcard = SimCard::with('reseller')->latest()->first();
        $data = [
            'username' => env('OCTANE_USERNAME'),
            'password' => env('OCTANE_PASSWORD'),
            'simNo' => $latest_simcard->sim_card_code,
            // 'simNo' => '491703421',
        ];
        $serviceRequest = new OctaneSimCardStatusRequest($data);

        $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbPooledResource?wsdl";

        $soapWrapper->add('UtbPooledResources', function ($service) use ($endpoint){
            $service
                ->wsdl($endpoint) // The WSDL endpoint
                ->trace(true);  // Optional: (parameter: true/false)
        });

        $simcard_status_response = $soapWrapper->call('UtbPooledResources.queryResources', [
            new \SoapVar($serviceRequest->getXmlBody(), XSD_ANYXML)
        ]);
        $simcard_status_return = $simcard_status_response->return;

        //reserve mobible number when simcard status success
        if($simcard_status_return->success && $simcard_status_return->errorCode==0){
            $data = [
                'username' => env('OCTANE_USERNAME'),
                'password' => env('OCTANE_PASSWORD'),
                // 'simNo' => $latest_simcard->sim_card_code,
                // 'simNo' => '491703421',
            ];
            $serviceRequest = new OctaneReserveMobileNumberRequest($data);

            $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbPooledResource?wsdl";

            // $this->soapWrapper->add('UtbPooledResources', function ($service) use ($endpoint){
            //     $service
            //         ->wsdl($endpoint) // The WSDL endpoint
            //         ->trace(true);  // Optional: (parameter: true/false)
            // });

            $reserve_mobile_response = $soapWrapper->call('UtbPooledResources.reserveResources', [
                new \SoapVar($serviceRequest->getXmlBody(), XSD_ANYXML)
            ]);
            $reserve_mobile_return = $reserve_mobile_response->return;
            //select resource request when reserve resource success
            if($reserve_mobile_return->success && $reserve_mobile_return->errorCode==0){
                $data = [
                    'username' => env('OCTANE_USERNAME'),
                    'password' => env('OCTANE_PASSWORD'),
                    'mobileNo' => $reserve_mobile_return->reservedPooledResources->resourceValue,
                    // 'mobileNo' => '491703421',
                ];
                $serviceRequest = new OctaneSelectReserveNumberRequest($data);

                $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbPooledResource?wsdl";

                $select_mobile_response = $soapWrapper->call('UtbPooledResources.selectResource', [
                    new \SoapVar($serviceRequest->getXmlBody(), XSD_ANYXML)
                ]);
                $select_mobile_return = $select_mobile_response->return;


                //order create request when success select mobile request
                if($select_mobile_return->success && $select_mobile_return->errorCode==0){
                    //octane request
                    $latest_simcard = SimCard::with('reseller')->latest()->first();
                    $data = [
                        'username' => env('OCTANE_USERNAME'),
                        'password' => env('OCTANE_PASSWORD'),
                        'custNo' => env('OCTANE_DEFAULT_CUSTNO'),
                        'simNo' => $latest_simcard->sim_card_code,
                        // 'simNo' => '491703421',
                        'msn'=>$reserve_mobile_return->reservedPooledResources->resourceValue,
                    ];
                    $serviceRequest = new OrderCreateRequest($data);

                    $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbOrder?wsdl";

                    $soapWrapper->add('UtbOrder', function ($service) use ($endpoint){
                        $service
                            ->wsdl($endpoint) // The WSDL endpoint
                            ->trace(true);  // Optional: (parameter: true/false)
                    });

                    $order_create_response = $soapWrapper->call('UtbOrder.orderCreate', [
                        new \SoapVar($serviceRequest->getXmlBody(), XSD_ANYXML)
                    ]);

                    $order_create_response_return = $order_create_response->return;
                    // dd($order_create_response_return);

                    //Send selcomm request and save customer data in DB
                    if($order_create_response_return->errorCode==0){
                        /*
                        //
                        //  SELCOMM REQUEST
                        //
                        */

                        if(isset($data['existing_or_new_customer'])){
                            //need to add enums to types
                            if($data['existing_or_new_customer'] === "new"){

                                $headers = [
                                    'Content-Type' => 'application/json',
                                    'Authorization' => 'Bearer '.env('SELCOMM_BU_TOKEN')
                                ];
                                $client = new Client(
                                    [
                                        'headers' => $headers
                                    ]
                                );


                                try {
                                    $body = '{
                                        "BusinessUnitCode": "DE",
                                        "Type": "corporation",
                                        "SubTypeId": "",
                                        "StatusId": "I",
                                        "Name": "'.$data['first_name'].'",
                                        "FirstName": "'.$data['first_name'].'",
                                        "Title": "'.$data["job_title"].'",
                                        "DateOfBirth": "'.$data["date_of_birth"].'",
                                        "Gender": "'.$data["gender"].'",
                                        "TradingName": "'.$data["first_name"].'",
                                        "BusinessNumber": "69131636836",
                                        "Email": "tnnmuhandiram@gmail.com",
                                        "HomePhone": "'.$data["current_phone_number"].'",
                                        "WorkPhone": "'.$data["current_phone_number"].'",
                                        "MobilePhone": "'.$data["current_phone_number"].'",
                                        "BillingAddress": {
                                            "Address1": "'.$data["line_one"].'",
                                            "Address2": "'.$data["line_two"].'",
                                            "Suburb": "'.$data["line_three"].'",
                                            "City": "'.$data["city"].'",
                                            "State": "'.$data["state"].'",
                                            "Postcode": "'.$data["postal_code"].'",
                                            "CountryCode": "AU"
                                        },
                                        "StreetAddress": {
                                            "Address1": "'.$data["line_one"].'",
                                            "Address2": "'.$data["line_two"].'",
                                            "Suburb": "'.$data["line_three"].'",
                                            "City": "'.$data["city"].'",
                                            "State": "'.$data["state"].'",
                                            "Postcode": "'.$data["postal_code"].'",
                                            "CountryCode": "AU"
                                        },
                                        "PaperBill": true,
                                        "EmailBill": true,
                                        "BillingCycleCode": "TE",
                                        "DealerId": null,
                                        "TaxId": 1,
                                        "TimeZoneId": null,
                                        "CreditLimit": 0,
                                        "ParentId": "",
                                        "ExternalPayId": "600000999999"
                                        }';


                                        $r = $client->request('POST', 'https://api.selcomm.com/Accounts/Basic/Person?api-version=1.0', [
                                            'body' => $body
                                        ]);
                                        $response = $r->getBody()->getContents();
                                        $array = json_decode($response, true); // The second parameter 'true' converts the JSON object to an associative array

                                            $customer = new Customer();
                                            $customer->company_id = 1;
                                            $customer->customer_code = $array['Id'];
                                            $customer->primary_contact_name = $data["primary_contact_name"];
                                            $customer->job_title = $data["job_title"];
                                            $customer->email = $data["email"];
                                            $customer->current_phone_number = $data["current_phone_number"];
                                            $customer->allow_override_rate = $data["allow_override_rate"];
                                            $customer->payments_allowed = $data["payments_allowed"];
                                            $customer->auto_apply_payments = $data["auto_apply_payments"];
                                            $customer->print_statements = $data["print_statements"];
                                            $customer->send_statement_by_email = $data["send_statement_by_email"];
                                            $customer->shared_credit_policy = $data["shared_credit_policy"];
                                            $customer->consolidate_statements = $data["consolidate_statements"];
                                            $customer->fin_change_apply = $data["fin_change_apply"];
                                            $customer->small_balance_allow = $data["small_balance_allow"];
                                            $customer->reseller_id = Auth::user()->id;
                                            $customer->save();



                                            //get last customer address id
                                            $customer_id = Customer::latest()->first()->id;


                                            //create customer address record
                                            $customer_address = new CustomerAddress();
                                            $customer_address->customer_id = $customer_id;
                                            $customer_address->company_id = 1;
                                            $customer_address->line_one = $data["line_one"];
                                            $customer_address->line_two = $data["line_two"];
                                            $customer_address->line_three = $data["line_three"];
                                            $customer_address->city = $data["city"];
                                            $customer_address->state = $data["state"];
                                            $customer_address->country = $data["country"];
                                            $customer_address->postal_code = $data["postal_code"];
                                            $customer_address->is_billing  = $data["is_billing"];
                                            $customer_address->save();

                                            $customer_contact_info = new CustomerContactInfo();
                                            $customer_contact_info->customer_id = $customer_id;
                                            $customer_contact_info->display_name = $data["first_name"]." ".$data['last_name'];
                                            $customer_contact_info->first_name = $data["first_name"];
                                            $customer_contact_info->last_name = $data["last_name"];
                                            $customer_contact_info->mid_name = $data["mid_name"];
                                            $customer_contact_info->website = $data["website"];
                                            $customer_contact_info->phone_one = $data["current_phone_number"];
                                            $customer_contact_info->gender = $data["gender"];
                                            $customer_contact_info->save();




                                            return to_route('customers.index');

                                }catch (\Exception $e) {

                                    $error_message = 'API call failed';
                                    if ($e->hasResponse()) {
                                        $response = json_decode($e->getResponse()->getBody()->getContents(), true);
                                        $error_message = $response['message'] ?? $error_message;

                                    }

                                    return view('customers.create')->with('error', $error_message);

                                }



                            }else{
                                $customer_id = $data["customer_id"];

                            }
                        }

                        /*
                        //
                        //  SAVE ORDER IN DB
                        //
                        */

                        if(isset($data['port_or_new_number'])){
                            //need to implement enums
                            if($data['port_or_new_number'] === "new"){
                                $mobile_number = 'N/A';
                            }else{
                                $mobile_number = $data['mobile_number'];
                            }
                        }

                        $order = new Order();
                        $order->company_id = 1; //set correct company ID
                        $order->order_id = rand(10000, 99999);
                        $order->octane_order_id = $order_create_response_return->orderId;
                        $order->order_status = "new-order";
                        $order->mobile_number = $mobile_number;
                        $order->vendor_id = $data["vendor_id"];
                        $order->site = $data["cost_centre"];
                        $order->customer_id = $customer_id;
                        $order->retail_package_id = $data["retail_package_id"];
                        $order->reseller_id = $data["reseller_id"];
                        $order->save();




                        // if(isset($data['port_or_new_number'])){
                        //     //need to implement enums
                        //     if($data['port_or_new_number'] === "port"){
                        //         // $order_id = Order::latest()->first()->id;
                        //         // $porting_details = new PortingDetails();
                        //         // $porting_details->
                        //         // $
                        //     }else{
                        //         // $simcard = SimCard::find($data['mobile_number']);
                        //         // $simcard->status = "Allocated";
                        //         // $simcard->save();
                        //     }
                        // }




                        return to_route('orders.index');


                    } // octane order create request success end
                    session()->flash('error', 'Your custom error message.');
                    return to_route('mobileplans.assign');
                }

            }
        }




    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $order = Order::find($id);
        return view('orders.show')->with('order',$order);
    }

    public function viewCompleteOrder($id){
        $order = Order::find($id);
        return view('orders.complete.view-complete-order')->with('order',$order);
    }

    public function viewNewOrder($id){
        $order = Order::find($id);
        return view('orders.new.view-new-order')->with('order',$order);
    }

    public function viewDataChart($id){
        $order = Order::find($id);
        return view('orders.complete.order-data-chart')->with('order',$order);
    }

    public function updateProductAccess($id){
        $order = Order::find($id);
        return view('orders.complete.update-product-access')->with('order',$order);
    }

    public function viewOrderDetails($id){
        $order = Order::find($id);

        return view('orders.complete.view-order-details')->with('order',$order);
    }

    public function viewAddressDetails($id){
        $order = Order::find($id);
        return view('orders.complete.view-address-details')->with('order',$order);
    }
    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $order = Order::find($id);
        if($order->portingdetails !== null){
            $porting_tab_header = "Porting Details";
            // $this->form->fill([
            //     'mobile_number_to_port'=>$porting_details->mobile_number_to_port
            // ]);
        }else{
            $porting_tab_header = "Port or New Number";
        }
        return view('orders.edit')
            ->with('porting_tab_header',$porting_tab_header)
            ->with('order',$order);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(array $data,$id)
    {
        $order = Order::find($id);
        $order->update($data);
        return to_route('orders.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
