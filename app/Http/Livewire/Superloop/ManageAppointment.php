<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Illuminate\Support\Facades\Http;
use Filament\Forms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use App\Models\AppointmentDetail;
use Illuminate\Support\Facades\Log;

class ManageAppointment extends Component implements HasForms
{
    use InteractsWithForms;

    private string $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private string $clientId = "sl-360-buroserv";
    private string $passphrase = "Bm@8T4mo";
    private string $privateKeyFile;

    public $appointment = null;
    public $message = null;
    public $from_date;
    public $selectedSlot = [];
    public $orderId;
    public $appointmentId;
    public $responseID;
    public $tenant_id;
    public $orderDetails;

    public function __construct()
    {
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function mount($orderId, $appointmentId, $orderDetails)
    {
        $this->orderId = $orderId;
        $this->appointmentId = $appointmentId;
        $this->orderDetails = $orderDetails;

        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }
    }

    public function getFormSchema(): array
    {
        return [
            Forms\Components\Grid::make(2)->schema([
                Forms\Components\DatePicker::make('from_date')
                    ->label('From Date')
                    ->required()
                    ->reactive(),

                ViewField::make('slots')
                    ->view('superloop.manageappointments', [
                        'slots' => fn () => $this->appointment,
                    ])
                    ->reactive()
                    ->visible(fn () => filled($this->appointment))
                    ->columnSpan(12),
            ]),
        ];
    }

    public function submit(): void
    {
        try {
            $this->appointment = $this->getSlots(
                $this->form->getState()['from_date'],
                $this->orderId
            );
        } catch (\Exception $e) {
            $this->notifyError($e->getMessage());
        }
    }

    public function reschedule()
    {
        if (empty($this->selectedSlot)) {
            return $this->notifyError('No slot selected.');
        }

        try {
            $accessToken = $this->getAccessToken();

            $response = Http::withHeaders($this->headers($accessToken))
                ->post(
                    'https://360-api.superloop.com/api/connect/orders/appointments/request',
                    [
                        'appointmentRequestId' => $this->responseID,
                        'slotId' => $this->selectedSlot['slotId'],
                    ]
                );

            if (!$response->successful()) {
                return $this->notifyError('Reschedule request failed.');
            }

            AppointmentDetail::on('mysql')->create([
                'current_appointment_id' => $this->appointmentId,
                'order_id' => $this->orderId,
                'activity' => 'Rescheduled',
                'status' => 'pending',
                'user_name' => auth()->user()->name ?? 'system',
                'tenant' => $this->tenant_id,
                'metadata' => json_encode($this->selectedSlot),
                'attempts' => 0,
            ]);

            Notification::make()
                ->title('Appointment Successfully Rescheduled')
                ->success()
                ->persistent()
                ->send();

        } catch (\Exception $e) {
            $this->notifyError($e->getMessage());
        }
    }

    protected function getSlots($fromDate, $orderId)
    {
        $accessToken = $this->getAccessToken();

        $response = Http::withHeaders($this->headers($accessToken))
            ->post(
                'https://360-api.superloop.com/api/connect/orders/appointment-requests/request',
                [
                    'dateFrom' => $fromDate,
                    'orderId' => $orderId,
                ]
            );
	if (!$response->successful()) {

	    $responseBody = json_decode($response->body(), true);
	    $errors = collect($responseBody['apiSubErrors'] ?? [])
 	       ->pluck('message')
 	       ->implode("\n");  

            Notification::make()
                ->title("Failed to request appointment slots.")
                ->body($errors)
		->danger()
                ->send();
	}
        $this->responseID = basename($response->header('Location'));

        return $this->slotList($this->responseID, $accessToken);
    }

    public function slotList($id, $token)
    {
        $attempt = 0;

        do {
            $response = Http::withHeaders($this->headers($token))
                ->get("https://360-api.superloop.com/api/connect/orders/appointment-requests/requests/{$id}");

            $attempt++;
            if ($response->status() !== 200) sleep(1);

        } while ($response->status() !== 200 && $attempt < 10);

        if ($response->status() !== 200) {
            throw new \Exception('Failed to retrieve slot list.');
        }

        return $response->json();
    }

    private function getAccessToken(): string
    {
        $jwt = $this->getJWT();

        $response = Http::asForm()->post($this->api_url, [
            "grant_type" => "client_credentials",
            "client_id" => $this->clientId,
            "client_assertion_type" => "urn:ietf:params:oauth:client-assertion-type:jwt-bearer",
            "client_assertion" => $jwt
        ]);

        if (!$response->successful()) {
            throw new \Exception('Authentication failed.');
        }

        return $response->json()['access_token'];
    }

    private function getJWT(): string
    {
        $now = CarbonImmutable::now()->timezone('Australia/Brisbane');

        $payload = [
            "jti" => strtoupper(bin2hex(random_bytes(16))),
            "iss" => $this->clientId,
            "sub" => $this->clientId,
            "aud" => $this->api_url,
            "exp" => $now->addHour()->timestamp,
            "iat" => $now->timestamp,
            "nbf" => $now->timestamp
        ];

        return JWT::encode($payload, $this->getPrivateKey(), 'RS256');
    }

    private function getPrivateKey()
    {
        return openssl_pkey_get_private(
            file_get_contents($this->privateKeyFile),
            $this->passphrase
        );
    }

    private function headers($token): array
    {
        return [
            'Content-Type' => 'application/json;charset=UTF-8',
            'X-API-VERSION' => '7',
            'Authorization' => "Bearer $token",
        ];
    }

    private function notifyError($message)
    {
        Notification::make()
            ->title($message)
            ->danger()
            ->persistent()
            ->send();
    }

    public function render()
    {
        return view('livewire.superloop.manage-appointment');
    }
}
