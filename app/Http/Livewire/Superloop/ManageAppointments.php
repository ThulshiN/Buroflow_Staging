<?php
namespace App\Http\Livewire\Superloop;

use Closure;
use Livewire\Component;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Blade;
use Filament\Forms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use App\Models\AppointmentDetail;

class ManageAppointments extends Component implements HasForms
{
    use InteractsWithForms;

    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $privateKeyFile;
    private $passphrase = "Bm@8T4mo";
    public $appointment = null;
    public $message = null;
    public $from_date;
    public $slots;
    public $slotId;
    public $selectedSlot = [];
    public $orderId;
    public $appointmentId;    
    public $responseID;
    public $tenant_id;
    public $cardId;

    public function __construct()
    {
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function mount($orderId = null, $appointmentId = null, $cardId = null)
    {
	$this->cardId = $cardId;
        $this->orderId = $orderId;
        $this->appointmentId = $appointmentId;
	if (tenant()) {
            $this->tenant_id = tenant()->id;
        }
    }


    public function getFormSchema(): array
    {
        return [
            Forms\Components\Grid::make(2)
                ->schema([
                    Forms\Components\DatePicker::make('from_date')
                        ->label('From Date')
                        ->required()
						->reactive(),
                    ViewField::make('slots')
                        ->label('Appointment Slots')
                        ->view('superloop.manageappointments', [
                            'slots' => fn () => $this->appointment,
                        ])
   						->reactive()
                        ->visible(fn () => filled($this->appointment))
                        ->columnSpanFull(),
                    Forms\Components\Hidden::make('slotId')
                        ->reactive(),
                ]),
        ];
    }


    public function submit(): void
    {
        $state = $this->form->getState();
        $fromDate = $state['from_date'];

        try {
            $slots = $this->getSlots($fromDate, $this->orderId);
            $this->appointment = $slots;
        } catch (\Exception $e) {
            $this->message = 'Error: ' . $e->getMessage();
        }
//dd($slots);
    }

    public function reschedule()
    {
        try {
            if (empty($this->selectedSlot)) {
                $this->message = 'No slot selected.';
                return;
            }

            $token = $this->getToken();
            $Slp_accessToken = $token['access_token'];

            $slot = $this->selectedSlot;
            $appointmentRequestId = $this->responseID;
//dd($this->responseID);
            $slotId = $slot['slotId'];
            $slotType = $slot['slotType'];
            $startTime = $slot['startTime'];
            $endTime = $slot['endTime'];

            $response = Http::withHeaders([
                'Content-Type' => 'application/json;charset=UTF-8',
                'X-API-VERSION' => '7',
                'Authorization' => "Bearer $Slp_accessToken",
            ])->post('https://360-api.superloop.com/api/connect/orders/appointments/request', [
                'appointmentRequestId' => $appointmentRequestId,
                'slotId' => $slotId,
            ]);
//dd($response);
            if ($response->successful()) {
                AppointmentDetail::on('mysql')->create([
                    'current_appointment_id' => $this->appointmentId,
                    'order_id'       => $this->orderId,
                    'qntrl_card_id'  => $this->cardId,
                    'activity'       => 'Rescheduled',
                    'status'         => 'pending',
                    'user_name'      => auth()->user()->name ?? 'system',
                    'tenant'         => $this->tenant_id,
                    'metadata'       => json_encode([
                        'slotData' => [
                            'slotId'    => $slotId,
                            'slotType'  => $slotType,
                            'startTime' => $startTime,
                            'endTime'   => $endTime,
                            'appointmentRequestId' => $appointmentRequestId,
                        ],
                    ]),
                    'attempts'       => 0,
                ]);
	        Notification::make()
                    ->title('Appointment Successfully Rescheduled')
                    ->success()
                    ->persistent()
                    ->send();
            } else {
                Notification::make()
                    ->title('Reschedule request failed with status: ' . $response->status())
                    ->danger()
                    ->persistent()
                    ->send();
            }

        } catch (\Exception $e) {
            $this->message = 'Rescheduling failed: ' . $e->getMessage();

            Notification::make()
                ->title('Error')
                ->body($this->message)
                ->danger()
                ->persistent()
                ->send();
        }
    	return redirect()->route('superloop.show-nbn-order', $this->cardId);
    
    }

    public function slotList($id, $token)
    {
        $attempt = 0;
        $maxAttempts = 10;

        do {
            $response = Http::withHeaders([
                'Content-Type'  => 'application/json;charset=UTF-8',
                'X-API-VERSION' => '7',
                'Authorization' => 'Bearer ' . $token,
            ])->get("https://360-api.superloop.com/api/connect/orders/appointment-requests/requests/{$id}");

            $status = $response->status();
            $body = $response->json();

            if ($status !== 200) {
                sleep(1);
            }

            $attempt++;

        } while ($status !== 200 && $attempt < $maxAttempts);

        if ($status !== 200) {
	      throw new \Exception("Failed to retrieve slot list after {$maxAttempts} attempts.");
        }

        return $body;
    }

    protected function getSlots($fromDate, $orderId)
    {
        $token = $this->getToken();
        $Slp_accessToken = $token['access_token'];

        $response = Http::withHeaders([
            'Content-Type' => 'application/json;charset=UTF-8',
            'X-API-VERSION' => '7',
            'Authorization' => "Bearer $Slp_accessToken",
        ])->post('https://360-api.superloop.com/api/connect/orders/appointment-requests/request', [
            'dateFrom' => $fromDate,
            'orderId' => $orderId,
        ]);

        if (!$response->successful()) {
		$error = $response->json();
    		$errorMessage = $error['apiSubErrors'][0]['message'] ?? 'Something went wrong.';

               Notification::make()
                   ->title($errorMessage)
                   ->danger()
                   ->persistent()
                   ->send();
        }

        $location = $response->header('Location');
        $responseID = $location ? basename($location) : null;

        if (!$responseID) {
              throw new \Exception('Response ID could not be extracted.');
        }

	$this->responseID = $responseID;

        return $this->slotList($responseID, $Slp_accessToken);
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
