<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Illuminate\Support\Facades\Http;
use Filament\Notifications\Notification;
use App\Models\ServiceDetail;
use App\Models\ServiceHealthCheck;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;

class ServiceHealthChecks extends Component
{
    public $serviceId;
    public $requestId;
    public $healthData = [];
    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $privateKeyFile;
    private $passphrase = "Bm@8T4mo";
    public $isPolling = false;
    public $pollingStartedAt = null;
    public $healthMessage = null;

    public function __construct()
    {
        parent::__construct();
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function mount($id)
    {
        $service = ServiceDetail::on('mysql')->where('service_id', $id)->first();

        if (!$service) {
            Notification::make()
                ->title('Service not found')
                ->danger()
                ->send();
            return;
        }

        $this->serviceId = $service->service_id;

        $this->getLatestRecord();

    }

    public function getLatestRecord(){
        $latest = ServiceHealthCheck::on('mysql')
            ->where('service_id', $this->serviceId)
        ->whereNotNull('result_json')
        ->whereRaw("JSON_LENGTH(result_json) > 0")
            ->latest()
            ->first();

        if ($latest && $latest->result_json) {

            $data = $latest->result_json;

            $this->healthData = $data;
        }
    }

    // Run new health check & save request ID to database
    public function submit()
    {
        $apiToken = $this->getToken()['access_token'] ?? null;

        if (!$apiToken) {

            Notification::make()
                ->title('Unable to retrieve token')
                ->danger()
                ->send();

            return;
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$apiToken,
            'X-API-VERSION' => '8',
            'Content-Type' => 'application/json',
        ])->post(
            "https://360-api.superloop.com/api/connect/services/health/request",
            [
                'serviceId' => $this->serviceId,
            ]
        );

        if (!$response->successful()) {

            Notification::make()
                ->title('Failed to submit Health Check')
                ->danger()
                ->send();

            return;
        }

        $location = $response->header('Location');

        $this->requestId = basename($location);

        ServiceHealthCheck::on('mysql')->create([
            'service_id' => $this->serviceId,
            'request_id' => $this->requestId,
            'status' => 'Pending',
            'actioned_user' => auth()->user()->name ?? null,
            'tenant_id' => auth()->user()->tenant_id ?? null,
        ]);

        if($this->hasPendingChecks){
            $this->emitSelf('$refresh');
        }


        $this->isPolling = true;
        $this->pollingStartedAt = now();
        $this->healthMessage = null;

        Notification::make()
            ->title('Health Check Request Submitted')
            ->success()
            ->send();
    }

    // Check pending health checks for the service
    public function getHasPendingChecksProperty()
    {
        return ServiceHealthCheck::on('mysql')
            ->where('service_id', $this->serviceId)
            ->where('status', 'pending')
            ->exists();
    }

    // Get the health check status for the service
    public function getHealthCheckResults()
    {
        if (
            $this->isPolling &&
            $this->pollingStartedAt &&
            now()->diffInSeconds($this->pollingStartedAt) >= 60
        ) {
            $this->isPolling = false;

            $this->healthMessage = 
                'Health check is still processing. Click Refresh Results to check again.';

            return;
        }


        $healthChecks = ServiceHealthCheck::on('mysql')
            ->where('service_id', $this->serviceId)
            ->where('status', 'Pending')
            ->get();


        foreach($healthChecks as $checks){

            $apiToken = $this->getToken()['access_token'] ?? null;


            if (!$apiToken) {
                $this->isPolling = false;
                return;
            }


            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$apiToken,
                'X-API-VERSION' => '8',
            ])->get(
                "https://360-api.superloop.com/api/connect/services/health/requests/".$checks->request_id
            );


            if (!$response->successful()) {
                $this->isPolling = false;
                return;
            }


            $statusCode = $response->status();


            if($statusCode === 200){

                $data = $response->json();


                ServiceHealthCheck::on('mysql')
                    ->where('request_id', $checks->request_id)
                    ->update([
                        'status' => $data['status'] ?? 'Unknown',
                        'result_json' => json_encode($data),
                    ]);


                $this->getLatestRecord();

                $this->isPolling = false;
                $this->healthMessage = 'Health check completed successfully.';

                return;


            } elseif($statusCode === 202){

                return;


            } else {

                $this->isPolling = false;

                Notification::make()
                    ->title('Failed to fetch results: '.$checks->request_id)
                    ->danger()
                    ->send();

                return;
            }

        }
    }

    // Generate Token for Superloop API using JWT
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
        return openssl_pkey_get_private(file_get_contents($this->privateKeyFile), $this->passphrase);
    }

    public function render()
    {
        return view('livewire.superloop.service-health-check');
    }
}
