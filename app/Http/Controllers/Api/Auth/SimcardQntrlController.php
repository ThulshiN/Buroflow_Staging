<?php

namespace App\Http\Controllers\Api\Auth;



use Sammyjo20\Saloon\Http\Auth\AccessTokenAuthenticator;
use Sammyjo20\Saloon\Traits\Sendsdata;
use App\Models\Qntrl;
use App\Models\Order;
use App\Models\VendorProduct;
use App\Models\SimCard;
use App\Models\MobileService;
use App\Models\radCheck;
use App\Models\radUserGroup;
use App\Models\radReply;
use App\Models\RadiusIP;
use App\Models\Reseller;
use App\Models\TenantConfiguration;
use App\Http\Controllers\Controller;
use App\Models\QntrlCard;
use App\Models\OctaneTraceLog;
use DateTime;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Artisaninweb\SoapWrapper\SoapWrapper;
use Filament\Forms\Contracts\HasForms;
use Illuminate\Http\data;
use App\Models\QntrlOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Http\Requests\OctaneSimCardStatusRequest;
use DB;
//use App\Http\Controllers\Api\Auth\SimcardQntrlController;
use App\Http\Requests\PortBindingServiceRequest;
use App\Http\Requests\OrderCreateRequest;
use App\Http\Requests\OctaneReserveMobileNumberRequest;
use App\Http\Requests\OctaneSelectReserveNumberRequest;
use Illuminate\Support\Str;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerContactInfo;
use App\Models\WholesalePackageOption;
use App\Models\PortingDetails;
use CodeDredd\Soap\Facades\Soap;

use App\Jobs\OrderProcessInBackground;

use App\Http\Requests\StoreCustomerRequest;

use GuzzleHttp\Client;
use SimpleXMLElement;


class SimcardQntrlController extends Controller
{
    public function index()
    {
        $cards = [];
        return view('api.auth.Simcard_qntrl.index',['cards' => $cards]);
    }

    public function redirectToZoho()
    {

        $clientId = env('ZOHO_CLIENT_ID');

        $redirectUri = 'http://admin.localhost:8000/simcard-qntrl/handleCallback';
        $scope =  env('ZOHO_SCOPE');
        $authUrl = "https://accounts.zoho.com.au/oauth/v2/auth?scope=Qntrl.job.READ,Qntrl.job.CREATE,Qntrl.job.UPDATE,Qntrl.job.DELETE,Qntrl.layout.READ,Qntrl.customfield.READ,Qntrl.customfield.CREATE,Qntrl.customfield.UPDATE,Qntrl.customfield.DELETE,Qntrl.blueprint.READ,Qntrl.stage.READ,Qntrl.stage.CREATE,Qntrl.stage.UPDATE,Qntrl.customview.READ,Qntrl.customfield.READ,Qntrl.customfunction.READ,Qntrl.customfunction.CREATE,Qntrl.customfunction.UPDATE,Qntrl.customfunction.DELETE,Qntrl.reports.READ,Qntrl.attachment.READ,Qntrl.attachment.CREATE,Orchestly.job.ALL,Orchestly.org.ALL,Orchestly.transition.ALL,Orchestly.jobcomment.ALL,Orchestly.customfield.ALL,Orchestly.layout.ALL,Orchestly.stage.ALL,Orchestly.attachment.ALL,Orchestly.blueprint.ALL,Orchestly.customview.ALL,Orchestly.customfunction.ALL,Orchestly.reports.ALL,Orchestly.table.ALL,Orchestly.connector.ALL,Qntrl.Card.Update,Qntrl.Card.All&client_id=$clientId&response_type=code&access_type=offline&redirect_uri=$redirectUri";
      //https://accounts.zoho.com.au/oauth/v2/auth?scope=ZOHOPEOPLE.forms.ALL&client_id=1000.8HB0QWYIYFACT1285JO54XRXK97HIS&response_type=code&access_type=offline&redirect_uri=http://admin.localhost:8000/simcard-qntrl/handleCallback
        // dd($authUrl);
       header("Location: $authUrl");
       exit();
    }

    public function handleCallbackTwo(){


          $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        $refresh_token = $token->refresh_token;
        $tokenUrl = env('BASE_OAUTH_URL', 'https://accounts.zoho.com') . '/oauth/v2/token';
        $params = [
            'grant_type' => 'refresh_token',
            'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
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



    public function handleCallback(Request $request){
        $grantToken = $request->query('code');
        // dd(env('ZOHO_CLIENT_SECRET'));
        $tokenUrl = env('BASE_OAUTH_URL', 'https://accounts.zoho.com') . '/oauth/v2/token';
        $params = [
            'grant_type' => 'authorization_code',
            'client_id' => env('ZOHO_CLIENT_ID'),
            'client_secret' => env('ZOHO_CLIENT_SECRET'),
            'redirect_uri' => 'http://admin.localhost:8000/simcard-qntrl/handleCallback',
            'code' =>  $grantToken
        ];

        $response = Http::asForm()->post($tokenUrl, $params);
        // dd($response);
        if ($response->successful()) {
            $tokens = $response->json();
            if(isset($tokens['error'])){
                return view('mobileplans.assign')->with('return_from', 'menu')->with('reidrect_to_zoho', true);
            }
            $accessToken = $tokens['access_token'];

            // $refresh_token = $tokens['refresh_token'];

            $token = ZohoOauth::on('mysql')->create([
                'access_token' => $accessToken,
                // 'refresh_token' => $refresh_token,
                'expires_at' => now()->addHour(), // Example for expiration time, adjust as needed
                'token_type' => 'Bearer',
                'api_domain' => 'https://www.modified-domain.com',
                // Add more columns and values as needed
            ]);
            // return redirect()->route('mobileplans.assign');
            // return redirect()->back();
            return view('mobileplans.assign')->with('return_from', 'menu')->with('reidrect_to_zoho', false);
        } else {

            return response()->json(['error' => 'Failed to generate tokens'], $response->status());
        }
    }



    public function create(array $data = null)
    {
        return view('api.auth.Simcard_qntrl.create');

    }

    public function store()
    {
        $data = request()->all();
          $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        if($token === null){
            return $this->redirectToZoho();
        }
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
        $postData = [
            'title'=>$data['title'],
            'customfield_shorttext84' =>$data['first_name'],
            'customfield_shorttext85' =>$data['last_name'],
            'customfield_shorttext73' =>$data['first_name'],
            'customfield_longtext6' => $data['job_title'],
            'customfield_longtext7' =>$data['email'],
            'customfield_shorttext75'=> $data['date_of_birth'],
            'customfield_shorttext79'=> $data['line_one'],
            'customfield_shorttext78'=> $data['line_two'],
            'customfield_shorttext62'=> $data['line_three'],
            'customfield_shorttext61'=> $data['city'],
            'customfield_shorttext66'=> $data['state'],
            'customfield_shorttext65'=> 'AUS',
            'customfield_shorttext67'=> $data['postal_code'],
            'customfield_shorttext76'=> $data['phone_number'],
            'customfield_shorttext69'=> $data['port_or_new'],
            // 'customfield_shorttext68'=> $data['new_mobile_number'],
            // 'customfield_shorttext71'=> $data['mobile_number_to_port'],
            // 'customfield_shorttext87'=> $data['simcard_number'],
            // 'customfield_shorttext70'=> $data['loosing_carrier'],
            // 'customfield_shorttext72'=> $data['loosing_carrier_account'],
            'customfield_shorttext80'=> $data['site'],
            'layout_id' => '31914000003282799',
        ];

        $response = Http::asForm()->withHeaders([
            'Authorization' => $accessToken
            ])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job', $postData);

            if ($response->successful()) {
                $this->handleSuccessfulResponse($response->body());
            } else {
                return $this->redirectToZoho();
            }

    }


    public function orderCreateCard(array $data)
    {
        // $authres =
        // $authres = $this->handleCallbackTwo();
        // dd($data);
          $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        if($token === null){
            return $this->redirectToZoho();
        }
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        // $postData = [
        //     'title'=>'ddd',
        //     'customfield_shorttext84' =>$data['first_name'],
        //     'customfield_shorttext85' =>$data['last_name'],
        //     'customfield_shorttext73' =>$data['first_name'],
        //     'customfield_longtext6' => $data['website'],
        //     'customfield_shorttext74'=> $data['job_title'],
        //     'customfield_longtext7' =>$data['email'],
        //     'customfield_shorttext75'=> $data['date_of_birth'],
        //     'customfield_shorttext79'=> $data['line_one'],
        //     'customfield_shorttext78'=> $data['line_two'],
        //     'customfield_shorttext62'=> $data['line_three'],
        //     'customfield_shorttext61'=> $data['city'],
        //     'customfield_shorttext66'=> $data['state'],
        //     'customfield_shorttext65'=> 'AUS',
        //     'customfield_shorttext86' => $data['gender'],
        //     'customfield_shorttext67'=> $data['postal_code'],
        //     'customfield_shorttext76'=> $data['phone_number'],
        //     'customfield_shorttext69'=> $data['port_or_new'],
        //     'customfield_shorttext68'=> $data['new_mobile_number'],
        //     'customfield_shorttext71'=> $data['mobile_number_to_port'],
        //     'customfield_shorttext87'=> $data['simcard_number'],
        //     'customfield_shorttext70'=> $data['loosing_carrier'],
        //     'customfield_shorttext72'=> $data['loosing_carrier_account'],
        //     'customfield_shorttext80'=> $data['site'],
        //     'layout_id' => '31914000003282799',
        // ];

        $postData = [
            'title'=>'ddd',
            'customfield_shorttext84' =>'ddd',
            'customfield_shorttext85' =>'ddd',
            'customfield_shorttext73' =>'ddd',
            'layout_id' => '31914000003282799',
        ];

        $response = Http::asForm()->withHeaders([
            'Authorization' => $accessToken
            ])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job', $postData);

            if ($response->successful()) {

                $return_cards = json_decode($response, true);

                foreach($return_cards['job_list'] as $card){
                    $cards[] = $card;
                }
                foreach ($cards as $card) {
                    $order_id = substr($card['id'], 0, -7);
                }

                return $this->handleSuccessfulResponse($order_id);
            } else {
                // return to_route('simcard-qntrl.redirectToZoho');

                return  $this->redirectToZoho();
                // dd($a);
                // return $response->body();
            }

    }

    public function show($cardId)
    {

          $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $cards = [];
        $response = Http::withHeaders([
            'Authorization' => $accessToken
            ])
            ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$cardId);


        if ($response->successful()) {
            $card = json_decode($response, true);
            $card = $card['job_details'];
        }

        return view('api.auth.Simcard_qntrl.show', ['card' => $card]);
    }

    public function edit($cardId)
    {
          $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $cards = [];
        $response = Http::withHeaders([
            'Authorization' => $accessToken
            ])
            ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$cardId);


        if ($response->successful()) {
            $card = json_decode($response, true);
            $card = $card['job_details'];
        }
        return view('api.auth.Simcard_qntrl.edit', ['card' => $card]);
    }

    public function update(Request $request)
    {
          $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
        $jobID = $request->input('id');

        $data=[];
        $headers = [
            'Authorization' => $accessToken,
        ];

        $data['customfield_shorttext84'] = $request->input('customfield_shorttext84');
        $data['customfield_shorttext85'] = $request->input('customfield_shorttext85');
        $data['customfield_shorttext74'] = $request->input('customfield_shorttext74');
        $data['customfield_shorttext79'] = $request->input('customfield_shorttext79');
        $data['customfield_shorttext73'] = $request->input('customfield_shorttext73');

        $queryString = http_build_query($data);

        $url = "https://orchestly.zoho.com/blueprint/api/buroserv/job/{$jobID}?{$queryString}";

        $response = Http::withHeaders($headers)->post($url, $data);
        $responseBody = $response->body();

        if($response->successful()){
           dd("ok");   //todo add quntrl card table create part
        }

        return to_route('qntrl.show', $cardId);
    }


    public function activation(Request $request)
    {
    
    	$tenant_id = $request->query('tenant_id');
        $order_id = $request->query('order_id');

        //find reseller
        tenancy()->initialize($tenant_id);

        $order = Order::where('order_id', $order_id)
                        ->select('reseller_id')
                        ->first();

        $reseller = Reseller::where('id', $order->reseller_id)
                            ->select('tenant_id')
                            ->first();

        if($reseller->tenant_id != $tenant_id)
        {
            return response()->json(['error' => 'Not allowed via this portal', 'message' =>'other reseller order activations are not allowed via this portal'], 500);
        }

    
        $token = ZohoOauth::on('mysql')->orderBy('id', 'desc')->first();

        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $cards = [];
        $index = 0;
        $found_matching_card = false;

        do {
            $response = Http::withHeaders([
                'Authorization' => $accessToken
            ])
            ->get("https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index={$index}&range=100&layout_id=31914000003282799");

            if ($response->successful()) {
                $return_cards = json_decode($response, true);

                if (empty($return_cards['job_list'])) {
                    // No more cards fetching
                    break;
                }

                foreach ($return_cards['job_list'] as $card) {
                    $cards[] = $card;
                }

                $order_id = $request->query('order_id');
                $number = substr($order_id, 0, -1);
                $sim_number = $request->query('sim_number');
                $matching_card = null;

                foreach ($cards as $card) {
                    if (isset($card['id']) && substr($card['id'], -7) === $number) {
                        $matching_card = $card;
                        $found_matching_card = true;
                        break 2; // Break both foreach and do-while
                    }
                }

                // Increment index
                $index += 100;
            } else {
                break;
            }
        } while (!$found_matching_card);

        if ($found_matching_card == true) {
            // Matching card found
            $jobID = $matching_card['id'];
        }
        else{
            // No matching card found
            $jobID = "123456789178974";
        }


        /*
        $cards = [];

        $response = Http::withHeaders([
            'Authorization' => $accessToken
        ])
        ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index=0&range=100&layout_id=31914000003282799');

        if ($response->successful()) {
            $return_cards = json_decode($response, true);

            foreach ($return_cards['job_list'] as $card) {
                $cards[] = $card;
            }

        }

        $order_id = $request->query('order_id');

        //$order_id = 24861692;
        $number = substr($order_id, 0, -1);
        $sim_number = $request->query('sim_number');
        $matching_card = null;

        foreach ($cards as $card) {
            if (isset($card['id']) && substr($card['id'], -7) === $number) {
                $matching_card = $card;
                break;
            }
        }

        if ($matching_card) {
            // Matching card found
            $jobID = $matching_card['id'];

        } else {
            // No matching card found
            $jobID = "123456789178974";
        }
        */

        $data = [];
        $headers = [
            'Authorization' => $accessToken,
        ];


        $data = [
            'customfield_shorttext104' => $order_id,
        ];
        $queryString = http_build_query($data);

        $url = "https://orchestly.zoho.com/blueprint/api/buroserv/job/{$jobID}?{$queryString}";
        $response = Http::withHeaders($headers)->post($url, $data);
        $responseBody = $response->body();

        if ($response->successful()) {
            return response()->json(['message' => 'API call successful', 'card' => $card]);
        } else {

            return $this->handleCallbackTwo();
        }

        return response()->json(['error' => 'API call failed', 'message' => $response->body()], $response->status());
    }





    public function simnumber(Request $request)
    {
        $tenant_id = $request->query('tenant');

        if($tenant_id == null){
            $tenant_id = "admin2";
        }
        tenancy()->initialize($tenant_id);

         $order_id = $request->query('order_id');
         $number = substr($order_id, 0, -1);
        $sim_number = $request->query('sim_number');


        // $orders = Order::where('order_id', $order_id)
        //     ->with('customer')
        //     ->with('reseller')
        //     ->with('wholesalepackage')
        //     ->with('wholesalepackageoption')
        //     ->with('portingdetails')
        //     ->orderBy('id', 'desc');

        $orders = Order::where('order_id', $order_id)
        ->orderBy('id', 'desc')
        ->get();

     $simcard = SimCard::where('status','Available')->where('sim_card_code',$sim_number)->first();


     if( $simcard){


        $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

/*
        $cards = [];
        $response = Http::withHeaders([
            'Authorization' => $accessToken
            ])
            ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index=0&range=100&layout_id=31914000003282799');

            if ($response->successful()) {
                $return_cards = json_decode($response, true);

                foreach($return_cards['job_list'] as $card){
                    $cards[] = $card;
            }

            }


            $matching_card = null;

            foreach ($cards as $card) {
                if (isset($card['id']) && substr($card['id'], -7) === $number) {
                    $matching_card = $card;
                    break;
                }
            }

            if ($matching_card) {

                $jobID = $matching_card['id'];

            } else {
                // No matching card found
                $jobID = "123456789178974";
            }
            
*/
     
        $cards = [];
        $index = 0;
        $found_matching_card = false;

        do {
            $response = Http::withHeaders([
                'Authorization' => $accessToken
            ])
            ->get("https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index={$index}&range=100&layout_id=31914000003282799");

            if ($response->successful()) {
                $return_cards = json_decode($response, true);

                if (empty($return_cards['job_list'])) {
                    // No more cards fetching
                    break;
                }

                foreach ($return_cards['job_list'] as $card) {
                    $cards[] = $card;
                }

                $order_id = $request->query('order_id');
                $number = substr($order_id, 0, -1);
                $sim_number = $request->query('sim_number');
                $matching_card = null;

                foreach ($cards as $card) {
                    if (isset($card['id']) && substr($card['id'], -7) === $number) {
                        $matching_card = $card;
                        $found_matching_card = true;
                        break 2; // Break both foreach and do-while
                    }
                }

                // Increment index
                $index += 100;
            } else {
                break;
            }
        } while (!$found_matching_card);

        if ($found_matching_card == true) {
            // Matching card found
            $jobID = $matching_card['id'];
        }
        else{
            // No matching card found
            $jobID = "123456789178974";
        }
       

        $data=[];
        $headers = [
            'Authorization' => $accessToken,
        ];

        $data = [

            'customfield_shorttext115' => $sim_number,
        ];


        $queryString = http_build_query($data);

        $url = "https://orchestly.zoho.com/blueprint/api/buroserv/job/{$jobID}?{$queryString}";


        $response = Http::withHeaders($headers)->post($url, $data);
        $responseBody = $response->body();

        if ($response->successful()) {



            $cards = [];
            $response = Http::withHeaders([
                'Authorization' => $accessToken
                ])
                ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$jobID);

            if ($response->successful()) {
                $card = json_decode($response, true);
                $card = $card['job_details'];
            }

            return response()->json(['success' => 'API call successful','card' => $card]);

        }
     }
     else{

        return response()->json(['error' => 'API call failed', 'message' => $response->body()], $response->status());
     }


    }


     public function otpverify(Request $request)
    {

        $order_id = $request->query('order_id', null);
        $number = substr($order_id, 0, -1);
        $code = $request->query('code', null);

        $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
     
/*
        $cards = [];
        $response = Http::withHeaders([
            'Authorization' => $accessToken
            ])
            ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index=0&range=100&layout_id=31914000003282799');

            if ($response->successful()) {
                $return_cards = json_decode($response, true);

                foreach($return_cards['job_list'] as $card){
                    $cards[] = $card;
            }

            }

            $matching_card = null;

            foreach ($cards as $card) {
                if (isset($card['id']) && substr($card['id'], -7) === $number) {
                    $matching_card = $card;
                    break;
                }
            }

            if ($matching_card) {
                // Matching card found
                $jobID = $matching_card['id'];

            } else {
                // No matching card found
                $jobID = "123456789178974";
            }
*/
     
     	$cards = [];
        $index = 0;
        $found_matching_card = false;

        do {
            $response = Http::withHeaders([
                'Authorization' => $accessToken
            ])
            ->get("https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index={$index}&range=100&layout_id=31914000003282799");

            if ($response->successful()) {
                $return_cards = json_decode($response, true);

                if (empty($return_cards['job_list'])) {
                    // No more cards fetching
                    break;
                }

                foreach ($return_cards['job_list'] as $card) {
                    $cards[] = $card;
                }

                $order_id = $request->query('order_id');
                $number = substr($order_id, 0, -1);
                $sim_number = $request->query('sim_number');
                $matching_card = null;

                foreach ($cards as $card) {
                    if (isset($card['id']) && substr($card['id'], -7) === $number) {
                        $matching_card = $card;
                        $found_matching_card = true;
                        break 2; // Break both foreach and do-while
                    }
                }

                // Increment index
                $index += 100;
            } else {
                break;
            }
        } while (!$found_matching_card);

        if ($found_matching_card == true) {
            // Matching card found
            $jobID = $matching_card['id'];
        }
        else{
            // No matching card found
            $jobID = "123456789178974";
        }
     	

        $data=[];
        $headers = [
            'Authorization' => $accessToken,
        ];

        $data['customfield_shorttext88'] = $code;
        $data['customfield_shorttext105'] = "Success";
        $queryString = http_build_query($data);

        $url = "https://orchestly.zoho.com/blueprint/api/buroserv/job/{$jobID}?{$queryString}";


        $response = Http::withHeaders($headers)->post($url, $data);
        $responseBody = $response->body();

        if ($response->successful()) {

            $cards = [];
            $response = Http::withHeaders([
                'Authorization' => $accessToken
                ])
                ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$jobID);

            if ($response->successful()) {
                $card = json_decode($response, true);
                $card = $card['job_details'];
            }

            return response()->json(['success' => true, 'card' => $card]);
        }

        return response()->json(['error' => 'API call failed', 'message' => $response->body()], $response->status());


    }

    public function octaneSimcardStatus($sim_number){

        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:queryResources>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <queryPooledResourcesRequest>
                     <queryValue>'.$sim_number.'</queryValue>
                  </queryPooledResourcesRequest>
               </pr:queryResources>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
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
            if((string) $element->errorCode === "0"){
                if($element->success && $element->errorCode==0 && $element->queryPooledResources->internalStatus === "AVAILABLE" && $element->queryPooledResources->providerStatus === "r"){
                    $res = [
                        'errorCode'=> 0,
                        'message'=>'status sucess',
                    ];
                    return $res;
                }else{
                    $res = [
                        'errorCode'=> 1,
                        'message'=>$element->errorMessage
                    ];
                    return $res;
                }
            }
        }


        } catch (\Throwable $th) {
            return $th;
        }

        // $soapWrapper = app(SoapWrapper::class);

        // $data = [
        //     'username' => env('OCTANE_USERNAME'),
        //     'password' => env('OCTANE_PASSWORD'),
        //     'simNo' =>$sim_number,
        //     // 'simNo' => '491703534',
        // ];


        // $serviceRequest = new OctaneSimCardStatusRequest($data);

        // $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbPooledResource?wsdl";

        // $soapWrapper->add('UtbPooledResources', function ($service) use ($endpoint){
        //     $service
        //         ->wsdl($endpoint) // The WSDL endpoint
        //         ->trace(true);  // Optional: (parameter: true/false)
        // });

        // $simcard_status_response = $soapWrapper->call('UtbPooledResources.queryResources', [
        //     new \SoapVar($serviceRequest->getXmlBody(), XSD_ANYXML)
        // ]);


        // $simcard_status_return = $simcard_status_response->return;
        // if($simcard_status_return->success && $simcard_status_return->errorCode==0 && $simcard_status_return->queryPooledResources->internalStatus === "AVAILABLE" && $simcard_status_return->queryPooledResources->providerStatus === "r"){
        //     $res = [
        //         'errorCode'=> 0,
        //         'message'=>'status sucess',
        //     ];
        //     return $res;
        // }else{
        //     $res = [
        //         'errorCode'=> 1,
        //         'message'=>$simcard_status_return->errorMessage
        //     ];
        //     return $res;
        // }
    }

    public function octaneReserveMobileNumber($sim_number){


        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:reserveResources>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <reservePooledResourcesRequest>
                     <resourceType>WME_MSN</resourceType>
                     <numResources>1</numResources>
                     <customerRequestedDate>
                        <date>'.Carbon::now()->format('Y-m-d').'</date>
                     </customerRequestedDate>
                  </reservePooledResourcesRequest>
               </pr:reserveResources>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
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
            if($element->success && $element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'reserve sucess',
                    'value' => $element->reservedPooledResources->resourceValue
                ];
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return $res;
            }
            break;
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }


        // $soapWrapper = app(SoapWrapper::class);
        // $data = [
        //     'username' => env('OCTANE_USERNAME'),
        //     'password' => env('OCTANE_PASSWORD'),
        //     'simNo' => $sim_number,
        //     // 'simNo' => '491703421',
        // ];
        // $serviceRequest = new OctaneReserveMobileNumberRequest($data);

        // $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbPooledResource?wsdl";

        // // $soapWrapper->add('UtbPooledResources', function ($service) use ($endpoint){
        // //     $service
        // //         ->wsdl($endpoint) // The WSDL endpoint
        // //         ->trace(true);  // Optional: (parameter: true/false)
        // // });

        // $reserve_mobile_response = $soapWrapper->call('UtbPooledResources.reserveResources', [
        //     new \SoapVar($serviceRequest->getXmlBody(), XSD_ANYXML)
        // ]);
        // $reserve_mobile_return = $reserve_mobile_response->return;
        // if($reserve_mobile_return->success && $reserve_mobile_return->errorCode==0){
        //     $res = [
        //         'errorCode'=> 0,
        //         'message'=>'reserve sucess',
        //         'value' => $reserve_mobile_return->reservedPooledResources->resourceValue
        //     ];
        //     return $res;
        // }else{
        //     $res = [
        //         'errorCode'=> 1,
        //         'message'=>$reserve_mobile_return->errorMessage,
        //         'value' => '0'
        //     ];
        //     return $res;
        // }

    }

    public function octaneSelectReserveNumber($mobile_number){



        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:selectResource>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <selectPooledResourceRequest>
                     <resource>'.$mobile_number.'</resource>
                     <resourceType>WME_MSN</resourceType>
                  </selectPooledResourceRequest>
               </pr:selectResource>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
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
            if($element->success && $element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'reserve sucess',
                    'value' => $mobile_number
                ];
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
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

    public function setOctaneStreetName($line_one,$line_two){
        return substr($line_one . $line_two, 0, 40);
    }


    public function octaneMobileOrderCreate($mobile_number,$order,$sim_number){
        if($order->street_name == null){
            $street_name = $this->setOctaneStreetName($order->end_user_address_line_one,$order->end_user_address_line_two);
        }else{
            $street_name = $order->street_name;
        }

        if($order->street_no == null){
            $street_no = "";
        }else{
            $street_no = $order->street_no;
        }

        if($order->street_type == null){
            $street_type = "";
        }else{
            $street_type = $order->street_type;
        }

        if($order->unit_type == null){
            $unit_type = "";
        }else{
            $unit_type = $order->unit_type;
        }

        if($order->unit_no == null){
            $unit_no = "";
        }else{
            $unit_no = $order->unit_no;
        }

        $option = WholesalePackageOption::find($order->wholesale_package_option_id);
        $vendor_product = VendorProduct::find($option->vendor_inventory_id);

        try {
            $curl = curl_init();
            if($order->sim_type != 'eSIM')
            {
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                            <soapenv:Header />
                            <soapenv:Body>
                            <ord:orderCreate>
                                <login>
                                    <password>'.env('OCTANE_PASSWORD').'</password>
                                    <userName>'.env('OCTANE_USERNAME').'</userName>
                                </login>
                                <createRequest>
                                    <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                    <orderType>SRVC_ORD</orderType>
                                    <orderAction>ADD_WME_NEW</orderAction>
                                    <orderItems>
                                        <wmeNewReqItem>
                                        <lineType>R</lineType>
                                        <lineName>'.$order->order_id.'</lineName>
                                        <department>'.$order->order_id.'</department>
                                        <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                        <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                        <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                        <orderItemAddress>
                                            <locality>'.$order->city.'</locality>
                                            <postcode>'.$order->postal_code.'</postcode>
                                            <streetName>'.$street_name.'</streetName>
                                                <streetNumber>'.$street_no.'</streetNumber>
                                                <streetType>'.$street_type.'</streetType>
                                                <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                <subAddressType>'.$unit_type.'</subAddressType>
                                        </orderItemAddress>
                                        <msn>'.$mobile_number.'</msn>
                                        <simNo>'.$sim_number.'</simNo>
                                        <cycleNo>1</cycleNo>
                                        <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                        <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                        </wmeNewReqItem>
                                    </orderItems>
                                </createRequest>
                            </ord:orderCreate>
                            </soapenv:Body>
                        </soapenv:Envelope>';
            }
            else
            {
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                            <soapenv:Header />
                            <soapenv:Body>
                            <ord:orderCreate>
                                <login>
                                    <password>'.env('OCTANE_PASSWORD').'</password>
                                    <userName>'.env('OCTANE_USERNAME').'</userName>
                                </login>
                                <createRequest>
                                    <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                    <orderType>SRVC_ORD</orderType>
                                    <orderAction>ADD_WME_NEW</orderAction>
                                    <orderItems>
                                        <wmeNewReqItem>
                                        <lineType>R</lineType>
                                        <lineName>'.$order->order_id.'</lineName>
                                        <department>'.$order->order_id.'</department>
                                        <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                        <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                        <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                        <orderItemAddress>
                                            <locality>'.$order->city.'</locality>
                                            <postcode>'.$order->postal_code.'</postcode>
                                            <streetName>'.$street_name.'</streetName>
                                                <streetNumber>'.$street_no.'</streetNumber>
                                                <streetType>'.$street_type.'</streetType>
                                                <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                <subAddressType>'.$unit_type.'</subAddressType>
                                        </orderItemAddress>
                                        <msn>'.$mobile_number.'</msn>
                                        <isEsim>true</isEsim>
                                        <isQRcode>true</isQRcode>
                                        <cycleNo>1</cycleNo>
                                        <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                        <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                        </wmeNewReqItem>
                                    </orderItems>
                                </createRequest>
                            </ord:orderCreate>
                            </soapenv:Body>
                        </soapenv:Envelope>';
            }
        //return $postData;
// dd($postData);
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
        foreach ($xpath as $element) {
            if($element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'order create success',
                    'value' => $element->orderId
                ];
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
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

    public function octaneMobilePortOrderCreate($mobile_number,$order,$sim_number){
        // $street_name = $this->setOctaneStreetName($order->end_user_address_line_one,$order->end_user_address_line_two);

        if($order->street_name == null){
            $street_name = $this->setOctaneStreetName($order->end_user_address_line_one,$order->end_user_address_line_two);
        }else{
            $street_name = $order->street_name;
        }

        if($order->street_no == null){
            $street_no = "";
        }else{
            $street_no = $order->street_no;
        }

        if($order->street_type == null){
            $street_type = "";
        }else{
            $street_type = $order->street_type;
        }


        if($order->unit_type == null){
            $unit_type = "";
        }else{
            $unit_type = $order->unit_type;
        }

        if($order->unit_no == null){
            $unit_no = "";
        }else{
            $unit_no = $order->unit_no;
        }

        $option = WholesalePackageOption::find($order->wholesale_package_option_id);
        $vendor_product = VendorProduct::find($option->vendor_inventory_id);

        if($order->portingdetails != null){
            if($order->portingdetails->loosing_carrier_account != null){
                $lossing_carrier_account = $order->portingdetails->loosing_carrier_account;
            }else{
                $lossing_carrier_account = " ";
            }
        }
        if($order->portingdetails->date_of_birth != null){
            $lossing_carrier_dob = Carbon::parse($order->portingdetails->date_of_birth)->format('d/m/Y');
        }else{
            $lossing_carrier_dob = "01/01/1970";
        }
        try {
            $curl = curl_init();
            if($order->portingdetails != null){
                if($order->portingdetails->port_payment_type == "postpaid"){
                    if($order->sim_type != 'eSIM')
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header />
                                    <soapenv:Body>
                                    <ord:orderCreate>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <createRequest>
                                                <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <orderType>SRVC_ORD</orderType>
                                            <orderAction>ADD_WME_PORT</orderAction>
                                            <orderItems>
                                                <wmePortInReqItem>
                                                <lineType>R</lineType>
                                                <lineName>'.$order->order_id.'</lineName>
                                                <department>'.$order->order_id.'</department>
                                                <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                                <serviceTerm>0</serviceTerm>
                                                <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                                <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                                <orderItemAddress>
                                                        <locality>'.$order->city.'</locality>
                                                        <postcode>'.$order->postal_code.'</postcode>
                                                        <streetName>'.$street_name.'</streetName>
                                                        <streetNumber>'.$street_no.'</streetNumber>
                                                        <streetType>'.$street_type.'</streetType>
                                                        <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                        <subAddressType>'.$unit_type.'</subAddressType>
                                                </orderItemAddress>
                                                <msn>'.$mobile_number.'</msn>
                                                <simNo>'.$sim_number.'</simNo>
                                                <cycleNo>1</cycleNo>
                                                <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                                <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                                <arn>'.$lossing_carrier_account.'</arn>
                                                </wmePortInReqItem>
                                            </orderItems>
                                        </createRequest>
                                    </ord:orderCreate>
                                    </soapenv:Body>
                                </soapenv:Envelope>';
                    }
                    else
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header />
                                    <soapenv:Body>
                                    <ord:orderCreate>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <createRequest>
                                                <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <orderType>SRVC_ORD</orderType>
                                            <orderAction>ADD_WME_PORT</orderAction>
                                            <orderItems>
                                                <wmePortInReqItem>
                                                <lineType>R</lineType>
                                                <lineName>'.$order->order_id.'</lineName>
                                                <department>'.$order->order_id.'</department>
                                                <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                                <serviceTerm>0</serviceTerm>
                                                <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                                <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                                <orderItemAddress>
                                                        <locality>'.$order->city.'</locality>
                                                        <postcode>'.$order->postal_code.'</postcode>
                                                        <streetName>'.$street_name.'</streetName>
                                                        <streetNumber>'.$street_no.'</streetNumber>
                                                        <streetType>'.$street_type.'</streetType>
                                                        <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                        <subAddressType>'.$unit_type.'</subAddressType>
                                                </orderItemAddress>
                                                <msn>'.$mobile_number.'</msn>
                                                <isEsim>true</isEsim>
                                                <isQRcode>true</isQRcode>
                                                <cycleNo>1</cycleNo>
                                                <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                                <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                                <arn>'.$lossing_carrier_account.'</arn>
                                                </wmePortInReqItem>
                                            </orderItems>
                                        </createRequest>
                                    </ord:orderCreate>
                                    </soapenv:Body>
                                </soapenv:Envelope>';
                    }

                }
                else
                {
                    if($order->sim_type != 'eSIM')
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                <soapenv:Header />
                                <soapenv:Body>
                                <ord:orderCreate>
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <createRequest>
                                            <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                        <orderType>SRVC_ORD</orderType>
                                        <orderAction>ADD_WME_PORT</orderAction>
                                        <orderItems>
                                            <wmePortInReqItem>
                                            <lineType>R</lineType>
                                            <lineName>'.$order->order_id.'</lineName>
                                            <department>'.$order->order_id.'</department>
                                            <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                            <serviceTerm>0</serviceTerm>
                                            <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                            <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                            <orderItemAddress>
                                                    <locality>'.$order->city.'</locality>
                                                    <postcode>'.$order->postal_code.'</postcode>
                                                    <streetName>'.$street_name.'</streetName>
                                                    <streetNumber>'.$street_no.'</streetNumber>
                                                    <streetType>'.$street_type.'</streetType>
                                                    <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                    <subAddressType>'.$unit_type.'</subAddressType>
                                            </orderItemAddress>
                                            <msn>'.$mobile_number.'</msn>
                                            <simNo>'.$sim_number.'</simNo>
                                            <cycleNo>1</cycleNo>
                                            <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                            <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                            <dob>'.$lossing_carrier_dob.'</dob>
                                            </wmePortInReqItem>
                                        </orderItems>
                                    </createRequest>
                                </ord:orderCreate>
                                </soapenv:Body>
                            </soapenv:Envelope>';
                    }
                    else
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header />
                                    <soapenv:Body>
                                    <ord:orderCreate>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <createRequest>
                                                <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <orderType>SRVC_ORD</orderType>
                                            <orderAction>ADD_WME_PORT</orderAction>
                                            <orderItems>
                                                <wmePortInReqItem>
                                                <lineType>R</lineType>
                                                <lineName>'.$order->order_id.'</lineName>
                                                <department>'.$order->order_id.'</department>
                                                <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                                <serviceTerm>0</serviceTerm>
                                                <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                                <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                                <orderItemAddress>
                                                        <locality>'.$order->city.'</locality>
                                                        <postcode>'.$order->postal_code.'</postcode>
                                                        <streetName>'.$street_name.'</streetName>
                                                        <streetNumber>'.$street_no.'</streetNumber>
                                                        <streetType>'.$street_type.'</streetType>
                                                        <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                        <subAddressType>'.$unit_type.'</subAddressType>
                                                </orderItemAddress>
                                                <msn>'.$mobile_number.'</msn>
                                                <isEsim>true</isEsim>
                                                <isQRcode>true</isQRcode>
                                                <cycleNo>1</cycleNo>
                                                <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                                <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                                <dob>'.$lossing_carrier_dob.'</dob>
                                                </wmePortInReqItem>
                                            </orderItems>
                                        </createRequest>
                                    </ord:orderCreate>
                                    </soapenv:Body>
                    </soapenv:Envelope>';
                    }

                }
            }
        //return $postData;
// dd($postData);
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
//return $response;
        curl_close($curl);

        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            if($element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'order create success',
                    'value' => $element->orderId
                ];
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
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

    public function nunport(Request $request){
        $sim_number = 491703257; // Set the SIM number here or get it from the request
        $reserve_result = $this->octaneReserveMobileNumber($sim_number);
        if($reserve_result['errorCode'] == 0){
            $mobile_number = 'your_mobile_number_here'; // Set the mobile number here or get it from the request
            $select_result = $this->octaneSelectReserveNumber($mobile_number);

            // Check if selection was successful
            if($select_result['errorCode'] == 0){
                // Both reservation and selection were successful
                // Return success response or perform any other actions
                return response()->json(['message' => 'Reservation and selection success']);
            }else{
                // Selection failed, return error response or handle accordingly
                return response()->json(['message' => 'Selection failed', 'error' => $select_result['message']], 500);
            }
        }else{
            // Reservation failed, return error response or handle accordingly
            return response()->json(['message' => 'Reservation failed', 'error' => $reserve_result['message']], 500);
        }
    }




    public function finish(Request $request){

        $order_id = $request->query('order_id');
        $sim_number = $request->query('sim_number');
        $new_mobile_number = $request->query('new_mobile_number');
        $dob = $request->query('Date_Of_Birth');
        $loosing_carrier_account = $request->query('Account_Number');
        $tenant_id = $request->query('tenant');
        if($tenant_id != null && $tenant_id != "admin2"){
            $tenant_service_response = $this->tenantServiceActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account);
//return response($tenant_service_response, 200)->header('Content-Type', 'text/plain');
            if($tenant_service_response['success'] && (isset($tenant_service_response['type']) && isset($tenant_service_response['type']) == "octane-order-create")){
                $admin_service_response = $this->adminServieActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$tenant_service_response['octane_order_id'],"other");
                return $admin_service_response;
            }else{
                $res= [
                    'success'=>false,
                    'id' => 'UnSuccessfull'
                ];

                return $res;
            }

        }else{
            $admin_service_response = $this->adminServieActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,0,0,"admin2");

            return $admin_service_response;
        }

    }


        public function tenantServiceActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account){
        tenancy()->initialize($tenant_id);
        $order = Order::where('order_id', $order_id)
        ->where(function ($query) {
             $query->where('order_status', 'new-order')
                   ->orWhere('order_status', 'pending');
        })
            ->with('customer')
            ->with('reseller')
            ->with('wholesalepackage')
            ->with('wholesalepackageoption')
            ->with('portingdetails')
            ->first();

        if(is_null($sim_number)){

                if(isset($order->portingdetails) && $order->portingdetails != null){

                    //$statusResponse = $this->octaneSimcardStatus($order_id);

                        if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                            $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                        }

                        if($dob != null){
                            $order->portingdetails->date_of_birth = $dob;
                            $order->portingdetails->save();
                        }

                        if($loosing_carrier_account != null){
                            $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                            $order->portingdetails->save();
                        }

                            $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number);
                            if($orderCreateResponse['errorCode']==0){
                                if($order)
                                {

                                    $octaneOrderID = $orderCreateResponse['value'];
                                    //$simcard = SimCard::where('sim_card_code', $sim_number)->first();

                                    // dd($octaneOrderID);
                                    Order::where('order_id', $order_id) ->update([
                                        'order_status' => 'order-lodged',
                                        'mobile_number' => $order->portingdetails->mobile_number,
                                        'octane_order_id' => $octaneOrderID,
                                        //'simcard_id' => $simcard->id,
                                        //'sim_card_code' => $simcard->sim_card_code,
                                    ]);

                                        $res= [
                                            'success'=>true,
                                            'id' => 'Successfull',
                                            'type'=>'octane-order-create',
                                            'octane_order_id' => $octaneOrderID,
                                        ];

                                        return $res;
                                    // return response()->json(['success' => true, 'id' => 'Successfull']);
                                }
                            }else{

                                $trace_log = new OctaneTraceLog();
                                $trace_log->order_id = $order_id;
                                $trace_log->octane_order_id = 0;
                                //$trace_log->sim_card_code = $sim_number;
                                $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                                $trace_log->response = $orderCreateResponse['message'];
                                $trace_log->save();
                                $res= [
                                    'success'=>false,
                                    'body' => $orderCreateResponse['message']
                                ];

                                return $res;
                            }


                }else{

                        //reserve mobible number when simcard status success


                            $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number);
                            if($orderCreateResponse['errorCode']==0){
                                if($order)
                                {

                                    $octaneOrderID = $orderCreateResponse['value'];
                                    //$simcard = SimCard::where('sim_card_code', $sim_number)->first();
                                    // dd($octaneOrderID);
                                    Order::where('order_id', $order_id) ->update([
                                        'order_status' => 'order-lodged',
                                        'mobile_number' => $new_mobile_number,
                                        'octane_order_id' => $octaneOrderID,
                                        //'simcard_id' => $simcard->id,
                                        //'sim_card_code' => $simcard->sim_card_code,
                                    ]);


                                        $res= [
                                            'success'=>true,
                                            'id' => 'Successfull',
                                            'type'=>'octane-order-create',
                                            'octane_order_id' => $octaneOrderID,
                                        ];

                                        return $res;
                                    // return response()->json(['success' => true, 'id' => 'Successfull']);
                                }
                            }else{
                                        $trace_log = new OctaneTraceLog();
                                        $trace_log->order_id = $order_id;
                                        $trace_log->octane_order_id = 0;
                                        //$trace_log->sim_card_code = $sim_number;
                                        $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                        $trace_log->response = $orderCreateResponse['message'];
                                        $trace_log->save();
                                        $res= [
                                            'success'=>false,
                                            'body' => $orderCreateResponse['message']
                                        ];

                                        return $res;
                                        // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                            }

                }

        }else{
            if(isset($order->portingdetails) && $order->portingdetails != null){

                $statusResponse = $this->octaneSimcardStatus($sim_number);
    
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                        $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                    }

                    if($dob != null){
                        $order->portingdetails->date_of_birth = $dob;
                        $order->portingdetails->save();
                    }

                    if($loosing_carrier_account != null){
                        $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                        $order->portingdetails->save();
                    }

                    $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number);
//return $orderCreateResponse;
                        //Send selcomm request and save customer data in DB
                    if($orderCreateResponse['errorCode']==0){
                        if($order)
                        {

                            $octaneOrderID = $orderCreateResponse['value'];
                            $simcard = SimCard::where('sim_card_code', $sim_number)->first();
                            // dd($octaneOrderID);
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $order->portingdetails->mobile_number,
                                'octane_order_id' => $octaneOrderID,
                                'simcard_id' => $simcard->id,
                                'sim_card_code' => $simcard->sim_card_code,
                            ]);

                            SimCard::where('sim_card_code', $sim_number)
                                ->update([
                                    'mobile_number' =>$order->portingdetails->mobile_number,
                                    'status' => 'Allocated',
                                    'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                ]);

                                $res= [
                                    'success'=>true,
                                    'id'=> 'Successfull',
                                    'type'=>'octane-order-create',
                                    'octane_order_id' => $octaneOrderID,
                                    'sim_card_code' => $simcard->sim_card_code
                                ];

                            return $res;
                        }
                    }else{

                        $trace_log = new OctaneTraceLog();
                        $trace_log->order_id = $order_id;
                        $trace_log->octane_order_id = 0;
                        $trace_log->sim_card_code = $sim_number;
                        $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                        $trace_log->response = $orderCreateResponse['message'];
                        $trace_log->save();
                        $res= [
                            'success'=>false,
                            'body'=> $orderCreateResponse['message']
                        ];

                        return $res;
                        // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                        // Notification::make()
                        //     ->title('Error')
                        //     ->duration(20000)
                        //     ->body('Order not created, an error occurred: ' . $orderCreateResponse['message'])
                        //     ->status('danger') // This sets the notification to be an error notification
                        //     ->send();
                    }


                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        'body'=> $statusResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }else{
                $statusResponse = $this->octaneSimcardStatus($sim_number);
            //return $statusResponse;
                    //reserve mobible number when simcard status success
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number);


                    if($orderCreateResponse['errorCode']==0){
                        if($order)
                        {

                            $octaneOrderID = $orderCreateResponse['value'];
                            $simcard = SimCard::where('sim_card_code', $sim_number)->first();
                            // dd($octaneOrderID);
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $new_mobile_number,
                                'octane_order_id' => $octaneOrderID,
                                'simcard_id' => $simcard->id,
                                'sim_card_code' => $simcard->sim_card_code,
                            ]);

                            SimCard::where('sim_card_code', $sim_number)
                                ->update([
                                    'mobile_number' =>$new_mobile_number,
                                    'status' => 'Allocated',
                                    'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                ]);
                                $res= [
                                    'success'=>true,
                                    'id'=> 'Successfull',
                                    'type'=>'octane-order-create',
                                    'octane_order_id' => $octaneOrderID,
                                    'sim_card_code' => $simcard->sim_card_code
                                ];

                                return $res;
                            // return response()->json(['success' => true, 'id' => 'Successfull']);
                        }
                    }else{
                                $trace_log = new OctaneTraceLog();
                                $trace_log->order_id = $order_id;
                                $trace_log->octane_order_id = 0;
                                $trace_log->sim_card_code = $sim_number;
                                $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                $trace_log->response = $orderCreateResponse['message'];
                                $trace_log->save();
                                $res= [
                                    'success'=>false,
                                    'body' => $orderCreateResponse['message']
                                ];

                                return $res;
                                // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                    }

                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        'body' => $statusResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }
        }

    }

    public function adminServieActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$octane_order_id,$from_portal){
        tenancy()->initialize("admin2");
        $order = Order::where('order_id', $order_id)
        ->where(function ($query) {
             $query->where('order_status', 'new-order')
                   ->orWhere('order_status', 'pending');
        })
            ->with('customer')
            ->with('reseller')
            ->with('wholesalepackage')
            ->with('wholesalepackageoption')
            ->with('portingdetails')
            ->first();
    
    	if($from_portal == "admin2")
        {
            //find reseller
            $reseller = Reseller::where('id', $order->reseller_id)
            ->select('tenant_id')
            ->first();

            if($reseller != 'admin2')
            {
                $res= [
                    'success'=>false,
                    'body' => 'other reseller order activations are not allowed via this portal'
                ];

                return $res;
            }
        }


        if(is_null($sim_number)){

            if(isset($order->portingdetails) && $order->portingdetails != null){

                //$statusResponse = $this->octaneSimcardStatus($order_id);

                    if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                        $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                    }

                    if($dob != null){
                        $order->portingdetails->date_of_birth = $dob;
                        $order->portingdetails->save();
                    }

                    if($loosing_carrier_account != null){
                        $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                        $order->portingdetails->save();
                    }
                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                //$simcard = SimCard::where('sim_card_code', $sim_number)->first();

                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $order->portingdetails->mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    //'simcard_id' => $simcard->id,
                                    //'sim_card_code' => $simcard->sim_card_code,
                                ]);

                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{

                            $trace_log = new OctaneTraceLog();
                            $trace_log->order_id = $order_id;
                            $trace_log->octane_order_id = 0;
                            //$trace_log->sim_card_code = $sim_number;
                            $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                            $trace_log->response = $orderCreateResponse['message'];
                            $trace_log->save();
                            $res= [
                                'success'=>false,
                                'body' => $orderCreateResponse['message']
                            ];

                            return $res;
                        }
                    }else{

                        /// do the reset without admin
                        if($octane_order_id != 0  ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $order->portingdetails->mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                //'sim_card_code' => $sim_number,
                            ]);

                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }


                    }

            }else{

                    //reserve mobible number when simcard status success

                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                //$simcard = SimCard::where('sim_card_code', $sim_number)->first();
                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $new_mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    //'simcard_id' => $simcard->id,
                                    //'sim_card_code' => $simcard->sim_card_code,
                                ]);



                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{
                                    $trace_log = new OctaneTraceLog();
                                    $trace_log->order_id = $order_id;
                                    $trace_log->octane_order_id = 0;
                                    //$trace_log->sim_card_code = $sim_number;
                                    $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                    $trace_log->response = $orderCreateResponse['message'];
                                    $trace_log->save();
                                    $res= [
                                        'success'=>false,
                                        'body' => $orderCreateResponse['message']
                                    ];

                                    return $res;
                                    // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                        }
                    }else{

                        //do the rest for reseller
                        if($octane_order_id != 0 ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $new_mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                //'sim_card_code' => $sim_number,
                            ]);
                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }

                    }
            }

        }else{

            if(isset($order->portingdetails) && $order->portingdetails != null){

                $statusResponse = $this->octaneSimcardStatus($sim_number);
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                        $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                    }


                    if($dob != null){
                        $order->portingdetails->date_of_birth = $dob;
                        $order->portingdetails->save();
                    }

                    if($loosing_carrier_account != null){
                        $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                        $order->portingdetails->save();
                    }
                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                $simcard = SimCard::where('sim_card_code', $sim_number)->first();

                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $order->portingdetails->mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    'simcard_id' => $simcard->id,
                                    'sim_card_code' => $simcard->sim_card_code,
                                ]);

                                if($tenant_id == "admin2"){
                                    SimCard::where('sim_card_code', $sim_number)
                                    ->update([
                                        'mobile_number' =>$order->portingdetails->mobile_number,
                                        'status' => 'Allocated',
                                        'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                    ]);
                                }

                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{

                            $trace_log = new OctaneTraceLog();
                            $trace_log->order_id = $order_id;
                            $trace_log->octane_order_id = 0;
                            $trace_log->sim_card_code = $sim_number;
                            $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                            $trace_log->response = $orderCreateResponse['message'];
                            $trace_log->save();
                            $res= [
                                'success'=>false,
                                'body' => $orderCreateResponse['message']
                            ];

                            return $res;
                        }
                    }else{

                        /// do the reset without admin
                        if($octane_order_id != 0  ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $order->portingdetails->mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                'sim_card_code' => $sim_number,
                            ]);


                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }

                    }

                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        'body' => $orderCreateResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }else{
                $statusResponse = $this->octaneSimcardStatus($sim_number);
                    //reserve mobible number when simcard status success
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {


                                $octaneOrderID = $orderCreateResponse['value'];
                                $simcard = SimCard::where('sim_card_code', $sim_number)->first();
                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $new_mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    'simcard_id' => $simcard->id,
                                    'sim_card_code' => $simcard->sim_card_code,
                                ]);

                                SimCard::where('sim_card_code', $sim_number)
                                    ->update([
                                        'mobile_number' =>$new_mobile_number,
                                        'status' => 'Allocated',
                                        'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                    ]);
                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{
                                    $trace_log = new OctaneTraceLog();
                                    $trace_log->order_id = $order_id;
                                    $trace_log->octane_order_id = 0;
                                    $trace_log->sim_card_code = $sim_number;
                                    $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                    $trace_log->response = $orderCreateResponse['message'];
                                    $trace_log->save();
                                    $res= [
                                        'success'=>false,
                                        'body' => $orderCreateResponse['message']
                                    ];

                                    return $res;
                                    // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                        }
                    }else{


                        //do the rest for reseller
                        if($octane_order_id != 0 ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $new_mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                'sim_card_code' => $sim_number,
                            ]);
                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }

                    }

                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        'body' => $statusResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }
        }
    }




    private function handleSuccessfulResponse($responseData)
    {
        $responseData = json_decode($responseData, true);
        $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
        $orderid = substr($responseData['id'], -7);
        $jobID = $responseData['id'];

        $headers = [
            'Authorization' => $accessToken,
        ];

        $data['customfield_shorttext89'] = $orderid;

        $url = "https://orchestly.zoho.com/blueprint/api/buroserv/job/{$jobID}";
        $response = Http::asForm()->withHeaders($headers)->post($url, $data);

        $responseBody = $response->body();

        if ($response->successful()) {
            return $this->index();
        } else {
            dd($responseBody);
        }
    }

    private function fetchCardDetails($cardId)
    {
        $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $cards = [];
        $response = Http::withHeaders([
            'Authorization' => $accessToken
            ])->get('https://orchestly.zoho.com/blueprint/api/buroserv/job' . $cardId);

        if ($response->successful()) {
            return json_decode($response->body(), true)['job_details'];
        }

        return null; // or handle the failure case accordingly
    }

    public function octaneReserveMobileNumbertwo(){


        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:reserveResources>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <reservePooledResourcesRequest>
                     <resourceType>WME_MSN</resourceType>
                     <numResources>5</numResources>
                     <customerRequestedDate>
                        <date>'.Carbon::now()->format('Y-m-d').'</date>
                     </customerRequestedDate>
                  </reservePooledResourcesRequest>
               </pr:reserveResources>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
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
            if($element->success && $element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'reserve sucess',
                    'value' => $element->reservedPooledResources->resourceValue
                ];
                return response()->json(['success' => 'API call successful','res' =>$element]);
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return response()->json(['success' => 'API call successful','res' =>$res]);
                return $res;
            }
            break;
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }
    }

    public function octaneSelectReserveNumbertwo(Request $request){


        $mobile_number = $request->query('mobile_number');
        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:selectResource>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <selectPooledResourceRequest>
                     <resource>'.$mobile_number.'</resource>
                     <resourceType>WME_MSN</resourceType>
                  </selectPooledResourceRequest>
               </pr:selectResource>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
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
            if($element->success && $element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'reserve sucess',
                    'value' => $mobile_number
                ];
                return response()->json(['success' => 'API call successful','res' =>$element]);
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return response()->json(['success' => 'API call successful','res' =>$element]);
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }



    }

    public function savetoken(Request  $request){

        $accessToken = $request->query('accessToken');
        $refresh_token = $request->query('refresh_token');


       $token = ZohoOauth::on('mysql')->create([
           'access_token' => $accessToken,
           'refresh_token' => 123,
           'expires_at' => now()->addHour(), // Example for expiration time, adjust as needed
           'token_type' => 'Bearer',
           'api_domain' => 'https://www.modified-domain.com',
           // Add more columns and values as needed
       ]);

    }

}
