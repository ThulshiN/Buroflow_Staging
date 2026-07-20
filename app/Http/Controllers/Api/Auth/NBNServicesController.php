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
    
    public function __construct()
    {
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
        $this->aaptCancel = new AaptCancel();
    	
    }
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

    public function render()
    {
        return view('livewire.superloop.manage-appointments');
    }

}
