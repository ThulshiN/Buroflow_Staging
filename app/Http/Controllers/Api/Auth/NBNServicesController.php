<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\NBNSpeeds;
use App\Models\Reseller;
use App\Models\Radacct;
use App\Models\RadiusIP;
use App\Models\IPOERadcheck;
use App\Models\IPOERadreply;
use App\Models\IPOERadusergroup;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use App\Models\VAuth;
use App\Models\VStatus;
use App\Models\AppointmentDetail;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Carbon\Carbon;
use SoapClient;
use SoapVar;
use SoapFault;
use App\Console\Commands\AaptCancel;
use App\Models\NBNServiceActionLog;
use Illuminate\Support\Facades\Auth;
use App\Models\NbnOrder;


class NBNServicesController extends Controller
{
    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $passphrase = "Bm@8T4mo";
    private $privateKeyFile;
	protected $aaptCancel;
    
	private const ZOHO_BASE_URL = 'https://orchestly.zoho.com/blueprint/api/buroserv/job';
    private const SUPERLOOP_API_BASE = 'https://360-api.superloop.com/api/connect';
    
    // private const LAYOUT_IDS = [ ];

     // Order Status Constants
     private const ORDER_STATUS_MAPPING = [
        '31914000000046147' => 'Submitted',
        '31914000000046148' => 'Awaiting Transfer',
        '31914000000046150' => 'Cancelled',
        '31914000000046151' => 'Error',
        '31914000000046152' => 'Closed',
        '31914000001903501' => 'Service Delivered',
        '31914000008967953' => 'Appointment Booked',
        '31914000008967954' => 'Awaiting Appointment',
     	'31914000009803403' => 'Terminated',
     	'31914000010021054' => 'Awaiting Order Submission',
     	'31914000010021065' => 'Order Submitted',

    ];

    public function __construct()
    {
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
        $this->aaptCancel = new AaptCancel();
    	
    }
    //listing of NBN services
public function index() 
{
    $reseller = Reseller::find(1);
    $tenant = tenant();

    $token = ZohoOauth::on('mysql')->latest()->first();
    $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

    $cards = [];
    $layoutIds = [
        '31914000009019507', '31914000009009787', '31914000008967923',
        '31914000009020091','31914000000046029', '31914000001903207'
    ];

    foreach ($layoutIds as $layoutId) {
        $response = Http::withHeaders([
            'Authorization' => $accessToken
        ])->get('https://orchestly.zoho.com/blueprint/api/buroserv/job', [
            'layout_id' => $layoutId,
            'sort_by' => 'modified_date',
            'sort_order' => 'descending'
        ]);

        if ($response->successful()) {
            $return_cards = $response->json();

            if ($tenant->id === 'admin2') {
                $cards = array_merge($cards, $return_cards['job_list']);
            } else {
                foreach ($return_cards['job_list'] as $card) {
                    if (!empty($card['fields']['customfield_shorttext46']) &&
                        $card['fields']['customfield_shorttext46'] == $reseller->reseller_id) {
                        $cards[] = $card;
                    }
                }
            }
        } else {
            \Log::error("Zoho API request failed for layout_id {$layoutId}", [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
        }
    }

//     // Process liveStatus and carrier for each card
//     foreach ($cards as &$card) {
//         $fields = $card['fields'] ?? [];

//         // Determine carrier
//         $layout = $card['layout_id'] ?? '';
//         $carrier = match ($layout) {
//             '31914000008967923', '31914000009019507', '31914000009020091', '31914000009009787' => 'Superloop',
//             '31914000000046029', '31914000001903207' => 'AAPT',
//             default => '',
//         };

//         $serviceType = $fields['customfield_shorttext101'] ?? 'PPPOE';

//         if ($serviceType === 'IPOE') {
//             $liveStatus = $this->checkStatus($fields['customfield_shorttext100'] ?? null);
//         } elseif ($serviceType === 'PPPOE' || $carrier === 'AAPT') {
//             $status = $this->checkStatusPPPOE($fields['customfield_shorttext47'] ?? null);
//             $liveStatus = [
//                 'status' => $status,
//                 'age' => null,
//                 'connected_at' => null,
//             ];
//         } else {
//             $liveStatus = ['status' => null, 'age' => null, 'connected_at' => null];
//         }

//         $card['live_status'] = $liveStatus['status'] ?? null;
//         $card['carrier'] = $carrier;
//     }

    return view('api.auth.nbnservices.index', compact('cards'));
}


// public function index()
// {
//     $reseller = Reseller::find(1);
//     $tenant = tenant();

//     $token = ZohoOauth::on('mysql')->latest()->first();
//     $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

//     $cards = [];
//     $layoutIds = [
//         '31914000009019507', '31914000009009787', '31914000008967923',
//         '31914000009020091','31914000000046029', '31914000001903207'
//     ];

//     foreach ($layoutIds as $layoutId) {
//         $startIndex = 1;
//         $hasMore = true;

//         while ($hasMore) {
//             $response = Http::withHeaders([
//                 'Authorization' => $accessToken
//             ])->get('https://orchestly.zoho.com/blueprint/api/buroserv/job', [
//                 'layout_id'  => $layoutId,
//                 'sort_by'    => 'modified_date',
//                 'sort_order' => 'descending',
//                 'index'      => $startIndex,
//                 'range'      => 100
//             ]);

//             if ($response->successful()) {
//                 $return_cards = $response->json();
//                 $jobList = $return_cards['job_list'] ?? [];
//                 $count = count($jobList);

//                 // filter by tenant
//                 if ($tenant->id === 'admin2') {
//                     $cards = array_merge($cards, $jobList);
//                 } else {
//                     foreach ($jobList as $card) {
//                         if (!empty($card['fields']['customfield_shorttext46']) &&
//                             $card['fields']['customfield_shorttext46'] == $reseller->reseller_id) {
//                             $cards[] = $card;
//                         }
//                     }
//                 }

//                 // check if more pages exist
//                 $hasMore = $return_cards['Next'] ?? ($count === 100);
//                 if ($hasMore) {
//                     $startIndex += 100;
//                 }
//             } else {
// 			    Notification::make()
// 			        ->title("Zoho API request failed for layout {$layoutId}")
//         			->body("Status: {$response->status()}, Reason: {$response->reason()}")
//         			->danger()
//         			->send();

//             }
//         }
//     }

//     return view('api.auth.nbnservices.index', compact('cards'));
// }

    // Display a specific service
	public function show($cardId)
	{
		$accessToken = $this->getZohoAccessToken();
		$card = $this->fetchCardDetails($cardId, $accessToken);

		if (!$card) {
			return view('api.auth.nbnservices.show', ['card' => null]);
		}

		// Determine carrier from layout
		$layout = $card['layout_id'];
		$carrier = match ($layout) {
			'31914000008967923',
			'31914000009019507',
			'31914000009020091',
			'31914000009009787' => 'Superloop',
			'31914000000046029',
			'31914000001903207' => 'AAPT',
		};

		// $card = $this->mapOrderStatus($card);
		
		if ($card['customfield_shorttext101'] === 'IPOE') {
			$liveStatus = $this->checkStatus($card['customfield_shorttext100']);
			// $IPOERadcheck = $this->IPOERadcheck();
		} elseif ($card['customfield_shorttext101'] === 'PPPOE' || $carrier === 'AAPT') {
			$status = $this->checkStatusPPPOE($card['customfield_shorttext47']);
			$liveStatus = [
				'status' => $status,
				'age' => null,
				'connected_at' => null,
			];
		}

		if ($carrier === 'Superloop') {
			$orderId = $card['customfield_shorttext35'] ?? null;

			if ($orderId) {
            	$serviceLog = NBNServiceActionLog::on('mysql')->where('service_id',  $orderId)->latest()->first();
			}
			$NbnOrder = NbnOrder::on('mysql')->where('card_id', $card['id'])->first();

			return view('api.auth.nbnservices.show', [
				'card' => $card,
            	'serviceLog' => $serviceLog,
				'liveStatus' => $liveStatus['status'] ?? null,
				'connectionAge' => $liveStatus['connected_at'] ?? null,
            	'NbnOrder' => $NbnOrder,

			]);
		}

		if ($carrier === 'AAPT') {
           $orderId = $card['customfield_shorttext35'] ?? null;
           $serviceLog = NBNServiceActionLog::on('mysql')->where('service_id',  $orderId)->latest()->first();
           $orderStatus = $card['customfield_dropdown4'];
            switch($orderStatus)
            {
                case '31914000000046147':
                    $card['customfield_dropdown4'] =  'Submitted';
                    break;
                case '31914000000046148':
                    $card['customfield_dropdown4'] =  'Awaiting Transfer';
                    break;
                case '31914000000046149':
                    $card['customfield_dropdown4'] =  'Transfer Completed';
                    break;
                case '31914000010021054':
                    $card['customfield_dropdown4'] =  'Awaiting Order Submission';
                    break;
                case '31914000000046150':
                    $card['customfield_dropdown4'] =  'Cancelled';
                    break;
                case '31914000010021065':
                    $card['customfield_dropdown4'] =  'Order Submitted';
                    break;
                case '31914000000046151':
                    $card['customfield_dropdown4'] =  'Error';
                    break;
                case '31914000001903501':
                    $card['customfield_dropdown4'] =  'Service Delivered';
                    break;
                case '31914000000046152':
                    $card['customfield_dropdown4'] =  'Closed';
                    break;
                case '31914000009803403':
                    $card['customfield_dropdown4'] =  'Terminated';
                    break;
                default:
                    $card['customfield_dropdown4'] =  '';
            }

        $cardPlan = $card['customfield_dropdown6'];
        switch($cardPlan)
        {
            case '31914000000046203':
                $card['customfield_dropdown6'] = '25Mbps/5-10Mbps';
                break;
            case '31914000000046204':
                $card['customfield_dropdown6'] =  '25-50Mbps/5-20Mbps';
                break;
            case '31914000000046208':
                $card['customfield_dropdown6'] =  '25-100Mbps/5-40Mbps';
                break;
            case '31914000000046209':
                $card['customfield_dropdown6'] =  '100Mbps/40Mbps';
                break;
            case '31914000000046201':
                $card['customfield_dropdown6'] =  '12Mbps/1Mbps';
                break;
            case '31914000000046202':
                $card['customfield_dropdown6'] =  '25Mbps/5Mbps';
                break;
            case '31914000000046205':
                $card['customfield_dropdown6'] =  '25Mbps/10Mbps';
                break;
            case '31914000000046206':
                $card['customfield_dropdown6'] =  '50Mbps/20Mbps';
                break;
            case '31914000000046207':
                $card['customfield_dropdown6'] =  '100Mbps/20Mbps';
                break;
            case '31914000000046210':
                $card['customfield_dropdown6'] =  '250Mbps/25Mbps';
                break;
            case '31914000000046212':
                $card['customfield_dropdown6'] =  '250Mbps/100Mbps';
                break;
            case '31914000000046211':
                $card['customfield_dropdown6'] =  '500Mbps/200Mbps';
                break;
            case '31914000000046214':
                $card['customfield_dropdown6'] =  '1000Mbps/50Mbps';
                break;
            case '31914000000046213':
                $card['customfield_dropdown6'] =  '1000Mbps/400Mbps';
                break;
            case '31914000000046216':
                $card['customfield_dropdown6'] =  'FW Plus';
                break;
            case '31914000011832277': 
                $card['customfield_dropdown6'] =  '500Mbps/50Mbps';
                break;
            case '31914000011832278': 
                $card['customfield_dropdown6'] =  '750Mbps/50Mbps';
                break;
            case '31914000011832279': 
                $card['customfield_dropdown6'] =  '1000Mbps/100Mbps';
                break;
            case '31914000011832280': 
                $card['customfield_dropdown6'] =  '200-250Mbps/8-20Mbps';
                break;
            case '31914000011832281': 
                $card['customfield_dropdown6'] =  '400Mbps/10-40Mbps';
                break;
            case '31914000011832282': 
                $card['customfield_dropdown6'] =  '2000Mbps/100Mbps';
                break;
            default:
                $card['customfield_dropdown6'] =  '';
        }

        $cardTerm = $card['customfield_dropdown14'];
        switch($cardTerm)
        {
            case '31914000001197934':
                $card['customfield_dropdown14']  =  '0 Months';
                break;
            case '31914000001197935':
                $card['customfield_dropdown14']  =  '12 Months';
                break;
            case '31914000001197936':
                $card['customfield_dropdown14'] =  '24 Months';
                break;
            case '31914000001197937':
                $card['customfield_dropdown14'] =  '36 Months';
                break;
            case '31914000001197938':
                $card['customfield_dropdown14'] =  '48 Months';
                break;
            default:
                $card['customfield_dropdown14'] =  '';
        }
        
        $NbnOrder = NbnOrder::on('mysql')->where('card_id',  $card['id'])->first();

			return view('api.auth.nbnservices.showaapt', [
				'card' => $card,
                'serviceLog' => $serviceLog,
				'liveStatus' => $liveStatus['status'] ?? null,
				'connectionAge' => $liveStatus['connected_at'] ?? null,
            	'NbnOrder' => $NbnOrder,
			]);
		}
	}

	// public function IPOERadcheck(){
	// $result = IPOERadcheck::All();
	// dd($result);
	// }

	public function deleteAppointment(Request $request)
	{
        try {
            $token = $this->getToken(); 
            $accessToken = $token['access_token'];

            $card = json_decode(base64_decode($request->card), true);
            $appointmentId = $card['customfield_shorttext60'];
            $orderId = $card['customfield_shorttext35'];
            $cardId = $card['id'];

            $maxAttempts = 3;
            $attempt = 0;
            $response = null;

            while ($attempt < $maxAttempts) {
                $attempt++;

                $response = Http::withHeaders([
                    'Content-Type' => 'application/json;charset=UTF-8',
                    'X-API-VERSION' => '7',
                    'Authorization' => "Bearer $accessToken",
                ])->post('https://360-api.superloop.com/api/connect/orders/appointment-cancellations/request', [
                    'appointmentId' => (int)$appointmentId,
                ]);

                if ($response->status() === 201) {
                    // Success — break out of retry loop
                    break;
                }

                if ($response->status() === 502) {
                    // Log the 502 error and retry after delay
                    \Log::warning("Attempt {$attempt} - Received 502 Bad Gateway while cancelling appointment ID {$appointmentId}");

                    // Exponential backoff (2, 4, 8 seconds)
                    sleep(pow(2, $attempt));
                    continue;
                }

                // For other errors, no retry needed
                break;
            }

            if ($response && $response->status() === 201) {
                $location = $response->header('Location');
                $responseID = $location ? basename($location) : null;

                // Store in appointment_details
                AppointmentDetail::on('mysql')->create([
                    'appointment_id' => $appointmentId,
                    'order_id'       => $orderId,
                    'qntrl_card_id'  => $cardId,
                    'activity'       => 'Cancelled',
                    'status'         => 'pending',
                    'user_name'      => auth()->user()->name ?? 'system',
                    'tenant'         => $this->tenant_id,
                    'metadata'       => json_encode([
                        'response_id' => $responseID,
                        'raw_location_header' => $location,
                    ]),
                    'attempts'       => $attempt,
                ]);

                Notification::make()
                    ->title("Cancellation request sent successfully.")
                    ->success()
                    ->send();
            } else {
                // Handle failure - show error message from API if available
                $error = $response ? $response->json() : null;
                $errorMessage = $error['apiSubErrors'][0]['message'] ?? 'Failed to cancel appointment.';

                Notification::make()
                    ->title($errorMessage)
                    ->danger()
                    ->send();
            }

            return back();

        } catch (\Exception $e) {
            Notification::make()
                ->title('Error: ' . $e->getMessage())
                ->danger()
                ->send();

            return back();
        }
    }

	public function showAuth($username)
	{
	    $authRecords = VAuth::where('user', $username)
                        ->orderBy('date', 'desc')
                        ->get();

	    return view('api.auth.nbnservices.auth', compact('authRecords', 'username'));
	}

	public function showStatus($username)
	{
	    $service_status = VStatus::where('UserName', $username)
	                    ->where('Updated', '>=', now()->subDays(90))
	                    ->orderByDesc('Updated')
	                    ->get();

	    return view('api.auth.nbnservices.status', compact('service_status', 'username'));
	}



    private function getZohoAccessToken(): string
    {
        $token = ZohoOauth::on('mysql')->latest()->first();
        return 'Zoho-oauthtoken ' . $token->access_token;
    }

    private function fetchCardsFromZoho(string $accessToken, Reseller $reseller, $tenant): array
    {
        $cards = [];
        
        foreach (self::LAYOUT_IDS as $layoutId) {
            $response = Http::withHeaders(['Authorization' => $accessToken])
                ->get(self::ZOHO_BASE_URL, [
                    'layout_id' => $layoutId,
                    'sort_by' => 'modified_date',
                    'sort_order' => 'descending'
                ]);

            if ($response->successful()) {
                $returnCards = $response->json();
                $cards = array_merge($cards, $this->filterCardsByTenant($returnCards['job_list'], $tenant, $reseller));
            } else {
                Log::error("Zoho API request failed for layout_id {$layoutId}", [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
            }
        }
        
        return $cards;
    }

    private function filterCardsByTenant(array $cards, $tenant, Reseller $reseller): array
    {
        return array_filter($cards, function ($card) use ($tenant, $reseller) {
            $field10 = $card['fields']['customfield_shorttext122'] ?? null;

            // Must have customfield_shorttext122 set and not empty/'0'
            if (empty($field10) || $field10 === '0') {
                return false;
            }

            // admin2 tenant sees all cards that meet the customfield_shorttext122 condition
            if ($tenant->id === 'admin2') {
                return true;
            }

            $resellerField = $card['fields']['customfield_shorttext46'] ?? null;

            // Reseller must match and the field must be not empty or '0'
            return !empty($resellerField) &&
                   $resellerField !== '0' &&
                   $resellerField === $reseller->reseller_id;
        });
    }

    private function fetchCardDetails(string $cardId, string $accessToken): ?array
    {
        $response = Http::withHeaders(['Authorization' => $accessToken])
            ->get(self::ZOHO_BASE_URL . '/' . $cardId);
        
        if ($response->successful()) {
            $data = $response->json();
            return $data['job_details'] ?? null;
        }
        
        Log::error("Failed to fetch card details for ID: {$cardId}");
        return null;
    }

    private function mapOrderStatus(array $card): array
    {
        $orderStatus = $card['customfield_dropdown4'] ?? '';
        $card['customfield_dropdown4'] = self::ORDER_STATUS_MAPPING[$orderStatus] ?? '';
        return $card;
    }


    private function getToken()
    {
        $jwt = $this->getJWT();
        $post_data = [
            "grant_type" => "client_credentials",
            "client_id" => $this->clientId,
            "client_assertion_type" => "urn:ietf:params:oauth:client-assertion-type:jwt-bearer",
            "client_assertion" => $jwt
        ];

        $response = Http::asForm()->post($this->api_url, $post_data);

        return $response->json();
    }

    private function getJWT()
    {
        $now = CarbonImmutable::now()->timezone('Australia/Brisbane');
        $expiry = $now->addHour();
        $payload = [
            "jti" => $this->generateJTI(),
            "iss" => $this->clientId,
            "sub" => $this->clientId,
            "aud" => $this->api_url,
            "exp" => $expiry->timestamp,
            "iat" => $now->timestamp,
            "nbf" => $now->timestamp
        ];

        return JWT::encode($payload, $this->getPrivateKey(), 'RS256');
    }

    private function generateJTI()
    {
        return strtoupper(bin2hex(openssl_random_pseudo_bytes(16)));
    }

    private function getPrivateKey()
    {
        $privateKey = openssl_pkey_get_private(file_get_contents($this->privateKeyFile), $this->passphrase);
        return $privateKey;
    }


    public function checkStatus(string $avc): array
    {
        $requestUrl = "https://gsmktipoe.buroserv.com.au/rest/ip/dhcp-server/lease?agent-circuit-id=";
        $fullUrl = $requestUrl . urlencode($avc);

        try {
            $username = env('DHCP_API_USERNAME');
            $password = env('DHCP_API_PASSWORD');

            $response = Http::withBasicAuth($username, $password)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->withOptions(['connect_timeout' => 10, 'timeout' => 30])
                ->get($fullUrl);

            if ($response->successful()) {
                $data = $response->json();

                if (!empty($data)) {
                    $rawAge = $data[0]['age'] ?? null;
                    $formattedAge = $rawAge ? $this->formatAge($rawAge) : 'Unknown';
                    $connectedAt = $rawAge ? $this->calculateConnectedAt($rawAge) : null;

                    return [
                        'status' => 'ONLINE',
                        'age' => $formattedAge,
                        'connected_at' => $connectedAt
                    ];
                } else {
                    return [
                        'status' => 'OFFLINE',
                        'age' => null,
                        'connected_at' => null
                    ];
                }
            }

            return [
                'status' => 'Error: HTTP ' . $response->status(),
                'age' => null,
                'connected_at' => null
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'Exception: ' . $e->getMessage(),
                'age' => null,
                'connected_at' => null
            ];
        }
    }

	function checkStatusPPPOE($username){
    // Filter rows where Username matches $username
		$online = Radacct::where('username', $username)
                     ->whereNull('acctstoptime')
                     ->exists();

    	return $online ? 'ONLINE' : 'OFFLINE';
	}

    private function formatAge(string $age): string
    {
        preg_match('/(?:(\d+)w)?(?:(\d+)d)?(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?/', $age, $matches);

        $labels = ['week', 'day', 'hour', 'minute', 'second'];
        $values = array_slice($matches, 1);
        $parts = [];

        foreach ($values as $i => $val) {
            if (!empty($val)) {
                $parts[] = $val . ' ' . $labels[$i] . ($val > 1 ? 's' : '');
            }
        }

        return $parts ? implode(', ', $parts) : 'Unknown';
    }

    private function calculateConnectedAt(string $age): ?string
    {
        preg_match('/(?:(\d+)w)?(?:(\d+)d)?(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?/', $age, $matches);

        $weeks = isset($matches[1]) ? (int)$matches[1] : 0;
        $days = isset($matches[2]) ? (int)$matches[2] : 0;
        $hours = isset($matches[3]) ? (int)$matches[3] : 0;
        $minutes = isset($matches[4]) ? (int)$matches[4] : 0;
        $seconds = isset($matches[5]) ? (int)$matches[5] : 0;

        $connectedAt = Carbon::now()
            ->subWeeks($weeks)
            ->subDays($days)
            ->subHours($hours)
            ->subMinutes($minutes)
            ->subSeconds($seconds);

        return $connectedAt->format('Y-m-d H:i:s');
    }

    public function suspend(Request $request)
    {
        $serviceId   = $request->input('service_id');
        $username    = $request->input('username');
        $serviceType = $request->input('service_type');
        $password    = $request->input('password');
        $ipAddress   = $request->input('ipAddress');
    
        try {
            if ($serviceType == 'PPPOE') {
                Radcheck::where('username', trim($username))->update(['value' => '']);
            }
        	if($serviceType == 'IPOE'){
            	Radcheck::where('username', trim($username))->update(['value' => 'Reject']);
                IPOERadcheck::where('username', trim($username))->update(['value' => 'Reject']);
            }
            $metadata = [
                'service_id'    => $serviceId,
                'username'      => $username,
                'service_type'  => $serviceType,
                'password'      => $password,
                'ipAddress'     => $ipAddress,
            ];
            $this->logServiceAction('Suspended', $serviceId, $username, $password, $ipAddress, $serviceType,"Completed", $metadata);
    
            Notification::make()
                ->title("Service Suspended")
                ->body("Service ID {$serviceId} has been Suspended.")
                ->success()
                ->send();
        } catch (\Exception $e) {
            Log::error('Exception during suspension', [
                'serviceId' => $serviceId,
                'message' => $e->getMessage(),
            ]);
    
            Notification::make()
                ->title('Error')
                ->body('An unexpected error occurred while suspending the service.')
                ->danger()
                ->send();
        }
    
        return redirect()->route('qntrlservices.index');
    }
    
    public function reactivate(Request $request)
    {
        $serviceId = $request->input('service_id');
        $username = $request->input('username');
        $serviceType = $request->input('service_type');
        $password    = $request->input('password');
        $ipAddress   = $request->input('ipAddress');
    
        try {
            if ($serviceType == 'PPPOE') {
                Radcheck::where('username', trim($username))->update(['value' => $password]);
            }
        	if($serviceType == 'IPOE'){
            	Radcheck::where('username', trim($username))->update(['value' => 'Accept']);
                IPOERadcheck::where('username', trim($username))->update(['value' => 'Accept']);
            }
            $metadata = [
                'service_id'    => $serviceId,
                'username'      => $username,
                'service_type'  => $serviceType,
                'password'      => $password,
                'ipAddress'     => $ipAddress,
            ];
            $this->logServiceAction('Reactivated', $serviceId, $username, $password, $ipAddress, $serviceType,"Completed", $metadata);
    
            Notification::make()
                ->title("Service Reactivated")
                ->body("Service ID {$serviceId} has been Reactivated.")
                ->success()
                ->send();
        } catch (\Exception $e) {
    
            Notification::make()
                ->title('Error')
                ->body("An unexpected error occurred while reactivating the service. {$e}")
                ->danger()
                ->send();
        }
    
        return redirect()->route('qntrlservices.index');
    }



public function aaptcancel(Request $request)
{
    $data = $request->only([
        'contact_name',
        'contact_email',
        'contact_phone',
        'access_id',
        'service_id',
        'card_id',
        'username',
        'ipAddress',
        'password',
        'service_type',
        'customerRequiredDate',
    ]);

    try {
        //Get current service status from AAPT
        $currentStatus = $this->aaptCancel->getServiceStatus($data['service_id']);

        if ($currentStatus === null) {
            Notification::make()
                ->title('Service Status Unknown')
                ->body("Could not fetch current status for Service ID {$data['service_id']}. Cancel request not submitted.")
                ->danger()
                ->send();

            return redirect()->route('superloop.show-nbn-service', $data['card_id']);
        }

        //If already decommissioned → delete radius and log as Terminated
        if ($currentStatus === 'Decommissioned') {

            // Delete radius entries (user-based)
            $radiusDeleted = $this->terminateRadiusEntries($data['username'], $data['service_type']);

            // Delete any assigned IP
            if (!empty($data['ipAddress'])) {
                RadiusIP::on('mysql')->where('ip_address', $data['ipAddress'])->delete();

                // Return IP back to pool
                RadiusIP::on('mysql')->create([
                    'ip_address'         => $data['ipAddress'],
                    'buroflow_reference' => '',
                    'user_id'            => null,
                    'pppoe'              => ($data['service_type'] === 'PPPOE') ? 1 : 0,
                    'ipoe'               => ($data['service_type'] === 'IPOE') ? 1 : 0,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                    'status'             => null,
                ]);
            }

            $metadata = [
                'contact_name'   => $data['contact_name'],
                'contact_email'  => $data['contact_email'],
                'contact_phone'  => $data['contact_phone'],
                'access_id'      => $data['access_id'],
                'service_id'     => $data['service_id'],
                'carrier'        => 'AAPT',
                'card_id'        => $data['card_id'],
                'previousStatus' => $currentStatus,
                'note'           => 'Service already decommissioned in AAPT. Radius entries handled locally.',
            ];

            //Log directly as Terminated
            NBNServiceActionLog::on('mysql')->create([
                'service_id'     => $data['service_id'],
                'username'       => $data['username'],
                'password'       => $data['password'],
                'ipAddress'      => $data['ipAddress'],
                'service_type'   => $data['service_type'],
                'action'         => 'Termination',
                'delete_radius'  => $radiusDeleted ? 1 : 0,
                'delete_dhcp'    => 0,
                'triggered_user' => Auth::user()->name ?? 'system',
                'status'         => 'Terminated',
                'metadata'       => json_encode($metadata),
                'tenant'         => tenant('id') ?? 'unknown',
            ]);

            Notification::make()
                ->title('Service Already Terminated')
                ->body("Service ID {$data['service_id']} was already {$currentStatus} in AAPT. Radius entries " . ($radiusDeleted ? "removed" : "not found") . " and log updated.")
                ->success()
                ->send();

            return redirect()->route('superloop.show-nbn-service', $data['card_id']);
        }

        //If still active → send cancel request to AAPT
        $responseData = $this->aaptCancel->cancelService([
            'name' => $data['contact_name'],
            'email' => $data['contact_email'],
            'phone' => $data['contact_phone'],
            'access_id' => $data['access_id'],
            'serviceOrders' => $data['service_id'],
            'customerRequiredDate' => $data['customerRequiredDate'] ?? null,
        ]);

        $productOrderID = $responseData['productOrderID'] ?? null;

        $metadata = [
            'contact_name'         => $data['contact_name'],
            'contact_email'        => $data['contact_email'],
            'contact_phone'        => $data['contact_phone'],
            'access_id'            => $data['access_id'],
            'service_id'           => $data['service_id'],
            'carrier'              => 'AAPT',
            'card_id'              => $data['card_id'],
            'customerRequiredDate' => $data['customerRequiredDate'] ?? null,
            'productOrderID'       => $productOrderID,
            'previousStatus'       => $currentStatus,
        ];

        $this->logServiceAction(
            'Termination',
            $data['service_id'],
            $data['username'],
            $data['password'],
            $data['ipAddress'],
            $data['service_type'],
            "In Progress",
            $metadata
        );

        Notification::make()
            ->title('Service Termination Request Submitted')
            ->body("Service ID {$data['service_id']} termination in progress. Previous status: {$currentStatus}")
            ->success()
            ->send();

    } catch (SoapFault $e) {
        Notification::make()
            ->title('SOAP Fault')
            ->body("SOAP Fault: " . $e->getMessage())
            ->danger()
            ->send();

    } catch (\Exception $e) {
        Notification::make()
            ->title('Error')
            ->body("An unexpected error occurred: " . $e->getMessage())
            ->danger()
            ->send();
    }

    return redirect()->route('superloop.show-nbn-service', $data['card_id']);
}


	public function cancel(Request $request)
	{
		$serviceId   = $request->input('service_id');
		$username    = $request->input('username');
		$password    = $request->input('password');
		$ipAddress   = $request->input('ipAddress');
		$serviceType = $request->input('service_type');
		$carrier     = $request->input('service_carrier');
		$cardId      = $request->input('card_id');
		$cvlan       = $request->input('cvlan');
		$svlan       = $request->input('svlan');

		$action = 'Termination';

		try {
			$response = null;
			$formData = [];

			if ($carrier === 'Superloop') {
				$token = $this->getToken();
				$accessToken = $token['access_token'] ?? null;

				if (!$accessToken) {
					throw new \Exception('Superloop access token is missing.');
				}

				$getService = Http::withHeaders([
					'Content-Type' => 'application/json;charset=UTF-8',
					'Authorization' => "Bearer {$accessToken}",
					'X-API-VERSION' => '7',
				])->get("https://360-api.superloop.com/api/connect/services/{$serviceId}");

				$data = $getService->json();

				$status = isset($data['cancelledOn']) && $data['cancelledOn'] !== null ? 'cancelled' : 'active';

				if ($status === 'active') {
					$response = Http::withHeaders([
						'Content-Type' => 'application/json',
						'charset' => 'UTF-8',
						'X-API-VERSION' => '7',
						'Authorization' => "Bearer {$accessToken}",
					])->post('https://360-api.superloop.com/api/connect/services/service-cancellations/request', [
						'serviceId' => (int)$serviceId,
						'cancellationDate' => now()->toDateString(),
					]);
               		if ($response && $response->successful()) {
						$metadata = [
							'service_id'   => $serviceId,
							'username'     => $username,
							'password'     => $password,
							'ipAddress'    => $ipAddress,
							'service_type' => $serviceType,
							'carrier'      => $carrier,
							'card_id'      => $cardId,
							'cvlan'        => $cvlan,
							'svlan'        => $svlan,
						];
						$this->logServiceAction('Termination', $serviceId, $username, $password, $ipAddress, $serviceType, "In Progress", $metadata);

						Notification::make()
							->title('Service Termination Request Submitted')
							->body("Service ID {$serviceId} termination in progress.")
							->success()
							->send();
					} else {
						Notification::make()
							->title('Termination Request Failed')
							->body("Failed to terminate service ID {$serviceId}.")
							->danger()
							->send();
					}
				} elseif ($status === 'cancelled') {
					$radiusDeleteFlag = 0;
					$dhcpDeleteFlag = 0;

					if ($serviceType === 'IPOE' || $serviceType === 'PPPOE') {
						$radiusResult = $this->terminateRadiusEntries($username, $serviceType);
						$radiusDeleteFlag = $radiusResult['radiusStatus'] ?? 0;

						if ($serviceType === 'IPOE') {
							$dhcpStatus = $this->terminateDhcpAndInterfaces($ipAddress, $cvlan, $svlan, $cardId);
							$dhcpDeleteFlag = $dhcpStatus === '1' ? 1 : 0;
						}
					}
					
					$metadata = [
						'service_id'   => $serviceId,
						'username'     => $username,
						'password'     => $password,
						'ipAddress'    => $ipAddress,
						'service_type' => $serviceType,
						'carrier'      => $carrier,
						'card_id'      => $cardId,
						'cvlan'        => $cvlan,
						'svlan'        => $svlan,
					];

					$create = NBNServiceActionLog::on('mysql')->create([
						'service_id'     => $serviceId,
						'username'       => $username,
						'password'       => $password,
						'ipAddress'      => $ipAddress,
						'service_type'   => $serviceType,
						'action'         => $action,
						'delete_radius'  => $radiusDeleteFlag,
						'delete_dhcp'    => $dhcpDeleteFlag,
						'triggered_user' => Auth::user()->name ?? 'system',
						'status'         => 'Terminated',
						'metadata'       => json_encode($metadata),
						'tenant'         => tenant('id') ?? 'unknown',
					]);
                
					if ($radiusDeleteFlag === 1) {
						if ($serviceType === 'IPOE') {
							$formData['customfield_shorttext29'] = 'Yes';
							$formData['customfield_shorttext155'] = 'Yes';
						} elseif ($serviceType === 'PPPOE') {
							$formData['customfield_shorttext29'] = 'Yes';
						}
					}

					if ($dhcpDeleteFlag === 1 && $serviceType === 'IPOE') {
						$formData['customfield_shorttext158'] = 'Yes';
						$formData['customfield_shorttext159'] = 'Yes';
					}

					$formData['customfield_shorttext125'] = 'Terminated';
					$formData['customfield_dropdown4'] = '31914000009803403';

					$ipoe = 0;
					$pppoe = 0;
					if ($serviceType === 'IPOE') {
						$ipoe = 1;
					} elseif ($serviceType === 'PPPOE') {
						$pppoe = 1;
					}

                    if($ipAddress !== null && $ipAddress !== '' && $ipAddress !== 0 ){
                        RadiusIP::on('mysql')->where('ip_address', $ipAddress)->delete();

                        RadiusIP::on('mysql')->create([
                            'ip_address'         => $ipAddress,
                            'buroflow_reference' => '',
                            'user_id'            => null,
                            'pppoe'              => $pppoe,
                            'ipoe'               => $ipoe,
                            'created_at'         => now(),
                            'updated_at'         => now(),
                            'status'             => null,
                        ]);
                    }

					$this->updateQntrlCard($cardId, $formData);
                	Notification::make()
					->title('Service Termination Request Submitted')
					->body("Service ID {$serviceId} termination in progress.")
					->success()
					->send();
				}
			}
		} catch (\Exception $e) {
			Notification::make()
				->title('Error')
				->body("An unexpected error occurred while terminating the service. Please try again later. {$e->getMessage()}")
				->danger()
				->send();
		}

		return redirect()->route('superloop.show-nbn-service', $cardId);
	}


	private function terminateRadiusEntries(string $username, string $serviceType): array
	{
		$trimmedUsername = trim($username);

		// Check if radius records exist
		$radExists = Radcheck::where('username', $trimmedUsername)->exists() ||
					Radreply::where('username', $trimmedUsername)->exists() ||
					Radusergroup::where('username', $trimmedUsername)->exists();

		$ipoeExists = IPOERadcheck::where('username', $trimmedUsername)->exists() ||
					IPOERadreply::where('username', $trimmedUsername)->exists() ||
					IPOERadusergroup::where('username', $trimmedUsername)->exists();

		$classicDeleted = true;  // assume true if no records exist
		$ipoeDeleted = true;

		if ($radExists) {
			$classicDeleted = Radcheck::where('username', $trimmedUsername)->delete() +
							Radreply::where('username', $trimmedUsername)->delete() +
							Radusergroup::where('username', $trimmedUsername)->delete() > 0;
		}

		if ($serviceType === 'IPOE' && $ipoeExists) {
			$ipoeDeleted = IPOERadcheck::where('username', $trimmedUsername)->delete() +
						IPOERadreply::where('username', $trimmedUsername)->delete() +
						IPOERadusergroup::where('username', $trimmedUsername)->delete() > 0;
		}

		// radiusStatus = 1 means all found records deleted, or none found (clean)
		if (($serviceType === 'PPPOE' && $classicDeleted) || ($serviceType === 'IPOE' && $classicDeleted && $ipoeDeleted)) {
			$radiusStatus = 1;
		} else {
			$radiusStatus = 0;
		}

		return [
			'radiusStatus' => $radiusStatus
		];
	}


	public function terminateDhcpAndInterfaces(string $ipAddress, string $cvlan, string $svlan, string $cardId): string
	{
		$routers = [
			'eqxmktipoe.buroserv.com.au',
			'gsmktipoe.buroserv.com.au',
		];

		$filterComment = $ipAddress;
		$dhcpName = "Vlan{$svlan}.{$cvlan}";
		$vlanName = "Vlan{$svlan}.{$cvlan}";

		$allDeleted = true;
		$anyExisted = false;

		foreach ($routers as $router) {
			try {
				$deletedForRouter = true;

				$filterId = $this->getMikrotikResourceId($router, 'routing/filter/rule', ['comment' => $filterComment]);
				if ($filterId) {
					$anyExisted = true;
					$deletedForRouter &= $this->deleteMikrotikResource($router, 'routing/filter/rule', $filterId)->successful();
				}

				$dhcpId = $this->getMikrotikResourceId($router, 'ip/dhcp-server', ['name' => $dhcpName]);
				if ($dhcpId) {
					$anyExisted = true;
					$deletedForRouter &= $this->deleteMikrotikResource($router, 'ip/dhcp-server', $dhcpId)->successful();
				}

				$ipAddrId = $this->getMikrotikResourceId($router, 'ip/address', ['interface' => $vlanName]);
				if ($ipAddrId) {
					$anyExisted = true;
					$deletedForRouter &= $this->deleteMikrotikResource($router, 'ip/address', $ipAddrId)->successful();
				}

				$vlanId = $this->getMikrotikResourceId($router, 'interface/vlan', ['name' => $vlanName]);
				if ($vlanId) {
					$anyExisted = true;
					$deletedForRouter &= $this->deleteMikrotikResource($router, 'interface/vlan', $vlanId)->successful();
				}

				$allDeleted &= $deletedForRouter;

			} catch (\Exception $e) {
				Log::error("Failed on router {$router}", ['error' => $e->getMessage()]);
				$allDeleted = false;
			}
		}

		if (!$anyExisted) {
			return '1';
		}

		return $allDeleted ? '1' : '0';
	}

	private function updateQntrlCard($cardId, array $fields)
    {
        $token = ZohoOauth::on('mysql')->latest()->first();
        if (!$token) {
            Log::error("Zoho token not found.");
            return false;
        }

        $accessToken = $token->access_token;
        $formData = array_filter($fields, fn($value) => $value !== null);

        $response = Http::asForm()->withHeaders([
            'Authorization' => "Zoho-oauthtoken {$accessToken}"
        ])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job/' . $cardId, $formData);

        if (!$response->successful()) {
            Log::error("Failed to update card", [
                'cardId' => $cardId,
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return false;
        }

        Log::info("Qntrl card updated successfully", ['cardId' => $cardId]);
        return true;
    }

    private function logServiceAction($action, $serviceId, $username, $password, $ipAddress, $serviceType,$status, array $metadata)
	{
		NBNServiceActionLog::on('mysql')->create([
        	'service_id'     => $serviceId,
        	'username'       => $username,
        	'password'       => $password,
        	'ipAddress'      => $ipAddress,
        	'service_type'   => $serviceType,
        	'action'         => $action,
        	'triggered_user' => Auth::user()->name ?? 'system',
        	'status'		 => $status,
            'metadata'       => json_encode($metadata),
        	'tenant'         => tenant('id') ?? 'unknown',
    	]);
	}

    public function render()
    {
        return view('livewire.superloop.manage-appointments');
    }

}
