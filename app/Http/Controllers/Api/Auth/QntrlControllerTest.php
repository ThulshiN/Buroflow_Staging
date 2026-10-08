<?php

namespace App\Http\Controllers\Api\Auth;

use Sammyjo20\Saloon\Http\Auth\AccessTokenAuthenticator;
use Sammyjo20\Saloon\Traits\Sendsdata;
use App\Models\Qntrl;
use App\Models\radCheck;
use App\Models\radUserGroup;
use App\Models\radReply;
use App\Models\RadiusIP;
use App\Models\Reseller;
use App\Models\TenantConfiguration;
use App\Http\Controllers\Controller;
use App\Models\QntrlCard;
use DateTime;
use Carbon\Carbon;
use Filament\Forms\Contracts\HasForms;
use Illuminate\Http\data;
use App\Models\QntrlOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Models\NBNSpeeds;
use DB;
use App\Models\Radacct;
use App\Models\NbnOrder;


use function PHPUnit\Framework\returnSelf;

class QntrlControllerTest extends Controller
{
    protected $check_attribute = "Cleartext-Password";
    protected $reply_attribute = "Framed-IP-Address";
    protected $check_op = ":=";
    protected $reply_op = "=";
    protected $group_groupname = "NBN-UNLIMITED";
    protected $group_priority = 0;
    protected $qntrlData;

    public function store(array $data)    
    {
    	$speed = NBNSpeeds::on('mysql')->find($data['customfield_dropdown6']);
		if ($data['ordersType']) {
		    $layout_id = "31914000001903207"; // Example: Transfer Order
		} else {
		    $layout_id = "31914000000046029"; // Example: Standard Order
		}

        if ($layout_id == '31914000001903207') {
            // New Order
            $speedMap = [
                '12Mbps/1Mbps'            => '31914000000046201',
                '25Mbps/5Mbps'            => '31914000000046202',
                '25Mbps/10Mbps'           => '31914000000046203',
                '25Mbps/10Mbps'           => '31914000000046205',
                '50Mbps/20Mbps'           => '31914000000046204',
                '50Mbps/20Mbps'           => '31914000000046206',
                '100Mbps/20Mbps'          => '31914000000046207',
                '100Mbps/40Mbps'          => '31914000009361996',
                '100Mbps/40Mbps'          => '31914000000046208',
                '100Mbps/40Mbps'          => '31914000000046209',
                '250Mbps/25Mbps'          => '31914000000046210',
                '250Mbps/100Mbps'         => '31914000000046212',
                '500Mbps/200Mbps'         => '31914000000046211',
                '1000Mbps/50Mbps'         => '31914000000046214',
                '1000Mbps/400Mbps'        => '31914000000046213',
                'Fixed Wireless Plus'     => '31914000000046216',
                '500Mbps/50Mbps'          => '31914000011832277',
                '750Mbps/50Mbps'          => '31914000011832278',
                '1000Mbps/100Mbps'        => '31914000011832279',
                '250Mbps/20Mbps'          => '31914000011832280',
                '400Mbps/40Mbps'          => '31914000011832281',
                '2000Mbps/100Mbps'        => '31914000011832282',
            ];

            $orderStatus = '31914000014247710'; // Submitted

            $accessTypeMap = [
                '31914000000046197' => '31914000000046197',
                '31914000000046198' => '31914000000046198',
                '31914000000046199' => '31914000000046199',
                '31914000000046200' => '31914000000046200',
            ];

            $accessMethod = '31914000000046195'; // NBN Transfer
            
            $contractTermMap = [
                '0 Months'  => '31914000014247692',
                '12 Months' => '31914000014247690',
                '24 Months' => '31914000014247688',
                '36 Months' => '31914000014247686',
                '48 Months' => '31914000014247684',
            ];

        } elseif ($layout_id == '31914000000046029') {
            // Transfer Order
            $speedMap = [
                '12Mbps/1Mbps'            => '31914000014247810',
                '25Mbps/5Mbps'            => '31914000014247808',
                '25Mbps/10Mbps'           => '31914000014247804',
                '25Mbps/10Mbps'           => '31914000014247796',
                '50Mbps/20Mbps'           => '31914000014247800',
                '50Mbps/20Mbps'           => '31914000014247792',
                '100Mbps/20Mbps'          => '31914000014247788',
                '100Mbps/40Mbps'          => '31914000014247768',
                '100Mbps/40Mbps'          => '31914000014247786',
                '100Mbps/40Mbps'          => '31914000014247782',
                '250Mbps/25Mbps'          => '31914000014247780',
                '250Mbps/100Mbps'         => '31914000014247778',
                '500Mbps/200Mbps'         => '31914000014247776',
                '1000Mbps/50Mbps'         => '31914000014247774',
                '1000Mbps/400Mbps'        => '31914000014247772',
                'Fixed Wireless Plus'     => '31914000014247770',
                '500Mbps/50Mbps'          => '31914000014247806',
                '750Mbps/50Mbps'          => '31914000014247802',
                '1000Mbps/100Mbps'        => '31914000014247798',
                '250Mbps/20Mbps'          => '31914000014247794',
                '400Mbps/40Mbps'          => '31914000014247790',
                '2000Mbps/100Mbps'        => '31914000014247784',
            ];

            $orderStatus = '31914000014247748'; // Submitted

            $accessTypeMap = [
                    '31914000000046197' => '31914000014247764',
                    '31914000000046198' => '31914000014247766',
                    '31914000000046199' => '31914000014247760',
                    '31914000000046200' => '31914000014247762',
                ];
            $accessMethod = '31914000014247822'; // NBN Transfer

            $contractTermMap = [
                '0 Months'  => '31914000014247832',
                '12 Months' => '31914000014247830',
                '24 Months' => '31914000014247828',
                '36 Months' => '31914000014247826',
                '48 Months' => '31914000014247824',
            ]; 

        }

    	// $data['duedate']="2030-07-31T00:00:00+1000";
    	$NBNSpeed = $speedMap[$speed->speed] ?? null;
        $postData = [
            'title'                   => $data['customfield_shorttext22'].' - '.$data['customfield_shorttext14'], // Buroflow Reference + LOC ID
            'layout_id'               => $layout_id, // Qntrl Layout ID
            'customfield_shorttext53' => $data['user'], // Buroflow User Name (Like Assignee)
            'customfield_shorttext54' => $data['user_email'], // Buroflow User Email (Like Assignee)
            'duedate'                 => $data['duedate'], // Qntrl Default field - Preferred Transfer Date

            'customfield_date5'       => $data['creation_date'], // Customer Authority Date
            'customfield_date3'       => $data['creation_date'], // Card Creation Date
            'customfield_dropdown4'   => $orderStatus, // Order Status
            'customfield_dropdown5'   => $accessTypeMap[$data['customfield_dropdown5']] ?? null, // Access Type
            'customfield_dropdown6'   => $NBNSpeed, // NBN Speed
            'customfield_dropdown9'   => $accessMethod, // Access Method - Type of NBN service
            'customfield_dropdown14'  => $contractTermMap[$data['customfield_dropdown14']] ?? null, // Contract term
            
            'customfield_shorttext11' => $data['customfield_shorttext11'], // Post Code
            'customfield_shorttext13' => $data['customfield_shorttext13'], // State
            'customfield_shorttext14' => $data['customfield_shorttext14'], // Location ID
            'customfield_shorttext17' => $data['serviceProviderName'], // Current ISP

            'customfield_shorttext20' => $data['customfield_shorttext20'], // Unit Number
            'customfield_shorttext22' => $data['customfield_shorttext22'], // Buroflow Reference
            'customfield_shorttext23' => $data['customfield_shorttext23'], // Street Number
            'customfield_shorttext24' => $data['reseller'], // Reseller Name
            'customfield_shorttext25' => $data['customfield_shorttext25'], // Reseller Email

            'customfield_shorttext37' => $data['ntdId'], // NTD ID

            'customfield_shorttext42' => $data['cpiId'], // Copper pair ID (copper services)
            'customfield_shorttext46' => $data['resellerId'], // Reseller ID

            'customfield_shorttext55' => $data['mrc'], // Copper pair ID (copper services)  
            'customfield_shorttext56' => $data['install_fee'], // Reseller ID

            'customfield_shorttext7'  => $data['customfield_shorttext7'], // Reseller Mobile Contact
            'customfield_shorttext8'  => $data['customfield_shorttext8'], // Suburb
            'customfield_shorttext9'  => $data['customfield_shorttext9'], // Street Name

            //New Reseller Customer Details
            'customfield_shorttext16' => $data['retail_account'], // Retail Account Number
            'customfield_shorttext18' => $data['customer_reference'], // Customer Reference
            'customfield_shorttext21' => $data['customer_name'], // Customer Name
            'customfield_shorttext34' => isset($data['site_name']) ? $data['site_name'] : " ", // Site Name
            'customfield_shorttext99' =>  isset($data['avc_id']) ? $data['avc_id'] : " ", //AVC ID

        ];

        $radiusData = ($data['show_radius'] != false) ? [
            'customfield_shorttext47' => $data['rad_user'].$data['realm'], // Radius Username
            'customfield_shorttext49' => $data['rad_pass'], // Radius Password
            'customfield_shorttext28' => $data['rad_ip'], // Radius IP 
            'customfield_shorttext27' => $data['realmId'], // IMS Realm ID
            'customfield_dropdown3'   => $data['customfield_dropdown3'] // Set Internal or External Order Field
        ] : [ 
            'customfield_shorttext47' => $data['ims_user'], // Radius Username
            'customfield_shorttext49' => null, // Radius Password
            'customfield_shorttext28' => null, // Radius IP 
            'customfield_shorttext27' => null, // IMS Realm ID
            'customfield_dropdown3'   => '31914000000046145' // Set Internal or External Order Field - 31914000000046146 = external
	];

        $port_id = ($data['portId'] == null) ? [
                'customfield_shorttext39' => '1',
            ] : [
                'customfield_shorttext39' => $data['portId'],
        ];

        $postData['customfield_shorttext47'] = $radiusData['customfield_shorttext47'];
        $postData['customfield_shorttext49'] = $radiusData['customfield_shorttext49'];
        $postData['customfield_shorttext28'] = $radiusData['customfield_shorttext28'];
        $postData['customfield_shorttext27'] = $radiusData['customfield_shorttext27'];
	    $postData['customfield_dropdown3']   = $radiusData['customfield_dropdown3'];
	    $postData['customfield_shorttext39'] = $port_id['customfield_shorttext39'];

        // Update RadiusIP database table.
        if ($data['show_radius'] != false) {
            $radiusIP = RadiusIP::on('mysql')->where('ip_address',$data['rad_ip'])->first();
            $user_id  = Auth::id();
            
            $radiusIP->buroflow_reference = $data['customfield_shorttext22'];
            $radiusIP->user_id = $user_id;
            // Save to the database table.
            $radiusIP->save();
        }

        // Create Qntrl Card for NBN Transfer
        $token = ZohoOauth::on('mysql')->latest()->first();

        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
        // dd($postData);
        $response = Http::asForm()->withHeaders([
            'Authorization' => $accessToken
            ])->post(
                'https://orchestly.zoho.com/blueprint/api/buroserv/job', $postData);
    	
        // Get Tenant from the host
        $get_http_host = request()->getHost();
        $tenant = strstr($get_http_host, '.', true);

        //Initialize the current tenant
        tenancy()->initialize($tenant);

        if ($response->successful()) {
            $response->json();

            $qntrlCard = new QntrlCard();
            $qntrlCard->qntrl_id = data_get($response->json(), 'id');
            $qntrlCard->buroflow_reference = data_get($response->json(), 'fields.customfield_shorttext22');
            $qntrlCard->scheduled_time = new Carbon($postData['duedate']);
            $qntrlCard->user_id = Auth::id();
            $qntrlCard->raw = $response->body();
            
            $qntrlCard->save();

            // Qntrl Order details for search.
            $qntrlOrder = new QntrlOrder();
            $qntrlOrder->raw = $response->body();
            $qntrlOrder->card_id = data_get($response->json(), 'id');
            $qntrlOrder->creation_date = new Carbon(data_get($response->json(), 'customfield_date3_utc'));
            $qntrlOrder->buroflow_reference = data_get($response->json(), 'fields.customfield_shorttext22');
            $qntrlOrder->location_id = data_get($response->json(), 'fields.customfield_shorttext14');
            $qntrlOrder->retail_account = data_get($response->json(), 'fields.customfield_shorttext16');
            $qntrlOrder->customer_name = data_get($response->json(), 'fields.customfield_shorttext21');
            $qntrlOrder->customer_reference = data_get($response->json(), 'fields.customfield_shorttext18');
            $qntrlOrder->prior_service = data_get($response->json(), 'fields.customfield_shorttext17');
            $qntrlOrder->radius_user = data_get($response->json(), 'fields.customfield_shorttext47');
            $qntrlOrder->aapt_service = data_get($response->json(), 'fields.customfield_shorttext35');

            $qntrlOrder->save();
              
        	
        	$responseBody = $response->json();

        	$layout = $responseBody['layout_id'];

    		if (in_array($layout, [
                '31914000001903207',
            ])) {
                $orderType = 'new';
            } elseif (in_array($layout, [
                '31914000000046029',
            ])) {
                $orderType = 'transfer';
            } else {
                $orderType = 'unknown';
            } 
        	NbnOrder::on('mysql')->create([
            	'reference' 		=> isset($responseBody['fields']['customfield_shorttext22']) ? $responseBody['fields']['customfield_shorttext22'] : null,
                'card_id'           => isset($responseBody['id']) ? $responseBody['id'] : null,
				'order_type'		=> $orderType,
                'reseller_id'       => isset($responseBody['fields']['customfield_shorttext46']) ? $responseBody['fields']['customfield_shorttext46'] : null,
                'reseller'          => isset($responseBody['fields']['customfield_shorttext24']) ? $responseBody['fields']['customfield_shorttext24'] : null,
				'card_stage'		=> isset($responseBody['stage_name']) ? $responseBody['stage_name'] : null,
            	'order_status'      => 'Submitted',
                'loc_id'        	=> isset($responseBody['fields']['customfield_shorttext14']) ? $responseBody['fields']['customfield_shorttext14'] : null,
                'address' 			=> 
                    (isset($responseBody['fields']['customfield_shorttext23']) ? $responseBody['fields']['customfield_shorttext23'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext9']) ? $responseBody['fields']['customfield_shorttext9'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext8']) ? $responseBody['fields']['customfield_shorttext8'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext13']) ? $responseBody['fields']['customfield_shorttext13'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext11']) ? $responseBody['fields']['customfield_shorttext11'] : ''),
            	'created_date'		=> new Carbon(data_get($response->json(), 'customfield_date3_utc')),
                'schedule_date'    	=> new Carbon($postData['duedate']),
                'service_type'      => isset($responseBody['fields']['customfield_shorttext101']) ? $responseBody['fields']['customfield_shorttext101'] : 'PPPOE',
                'end_user'          => isset($responseBody['fields']['customfield_shorttext21']) ? $responseBody['fields']['customfield_shorttext21'] : null,
            	'carrier'			=> 'AAPT',
                'radius_user'       => isset($responseBody['fields']['customfield_shorttext47']) ? $responseBody['fields']['customfield_shorttext47'] : null,
                'radius_password'   => isset($responseBody['fields']['customfield_shorttext49']) ? $responseBody['fields']['customfield_shorttext49'] : null,
            	'contact_name'		=> isset($responseBody['fields']['customfield_shorttext52']) ? $responseBody['fields']['customfield_shorttext52'] : null,
            	'contact_email'     => isset($responseBody['fields']['customfield_shorttext10']) ? $responseBody['fields']['customfield_shorttext10'] : null,
                'contact_phone'     => isset($responseBody['fields']['customfield_shorttext15']) ? $responseBody['fields']['customfield_shorttext15'] : null,
                'ipAddress'         => isset($responseBody['fields']['customfield_shorttext28']) ? $responseBody['fields']['customfield_shorttext28'] : null,            	
            ]);
        }
    
		if ($data['ordersType'] === true) {
		    return to_route('orders.nbn', ['type' => 'new']);
		} elseif ($data['ordersType'] === false) {
		    return to_route('orders.nbn', ['type' => 'transfer']);
		}

    }

	public function QntrlScheduler($QntrlcardId)
    {
    	$token = ZohoOauth::on('mysql')->latest()->first();
    	$accessToken = 'Zoho-oauthtoken ' . $token->access_token;

    	$qntrlCard = QntrlCard::where('qntrl_id', $QntrlcardId)->first();

    	if (!$qntrlCard) {
        	return response()->json(['error' => 'QntrlCard not found'], 404);
    	}

    	$rawData = json_decode($qntrlCard->raw, true); // Adjust 'raw_column' to your actual column name
    	$layoutId = $rawData['layout_id'] ?? null;

    	if (!$layoutId) {
        	return response()->json(['error' => 'layout_id not found in raw data'], 400);
    	}

    	// Step 4: Determine customfield_dropdown4 value
    	$dropdownMap = [
        	'31914000001903207' => '31914000014247706', //New Order
        	'31914000000046029' => '31914000014247738', //Transfer Order
        	];

    	$dropdownValue = $dropdownMap[$layoutId];

    	// Step 5: Send update to Orchestly
    	$response = Http::asForm()->withHeaders([
        	'Authorization' => $accessToken
    	])->post(
        	'https://orchestly.zoho.com/blueprint/api/buroserv/job/' . $QntrlcardId,
        	['customfield_dropdown4' => $dropdownValue]
    	);

    	if ($response->successful()) {
        	$orderStatus = json_decode($response, true);
        	$orderUpdate = $orderStatus['id'];

        	$qntrlCard->status_updated = 'updated';
        	$qntrlCard->save();
    	}

    	return view('api.auth.qntrltest.show', ['card' => $QntrlcardId]);
	}

}