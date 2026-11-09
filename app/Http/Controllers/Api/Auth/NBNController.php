<?php

namespace App\Http\Controllers\Api\Auth;
use App\Http\Controllers\Controller;
use App\Models\VAuth;
use App\Models\VStatus;
use App\Models\AppointmentDetail;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\AuthTokenService;

class NBNController extends Controller
{
    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $passphrase = "Bm@8T4mo";
    private $privateKeyFile;
	public  $tenant_id;
    
    public function __construct()
    {
        $this->privateKeyFile = storage_path('app/public/buroserv.key');    	
    	if (tenant()) {
            $this->tenant_id = tenant()->id;
        }
    }
    public function deleteAppointment(Request $request,AuthTokenService $authService)
	{
        try {
            $token = $authService->getToken();
            $accessToken = $token['access_token'];

            $orderId = $request->input('order_id');
            $appointmentId = $request->input('appointment_id');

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
        	->paginate(25);

    	return view(
        	'api.auth.nbnservices.auth',
        	compact('authRecords', 'username')
    	);
	}

	public function showStatus($username)
	{
	    $service_status = VStatus::where('UserName', $username)
	                    ->where('Updated', '>=', now()->subDays(90))
	                    ->orderByDesc('Updated')
	                    ->get();

	    return view('api.auth.nbnservices.status', compact('service_status', 'username'));
	}
}