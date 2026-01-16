<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;

class UpdateQntrlSuperloop extends Command
{
    protected $signature = 'qntrl:update';
    protected $description = 'Update Qntrl Card Data with Superloop appointment information';

    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $privateKeyFile;
    private $passphrase = "Bm@8T4mo";

    public function __construct()
    {
        parent::__construct();
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function handle()
    {
        $token = ZohoOauth::on('mysql')->latest()->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $layoutIds = ['31914000008967923', '31914000009019507', '31914000009020091', '31914000009009787'];
        $cards = [];

        foreach ($layoutIds as $layoutId) {
            $response = Http::withHeaders([
                'Authorization' => $accessToken
            ])->get('https://orchestly.zoho.com/blueprint/api/buroserv/job', [
                'layout_id' => $layoutId,
                'sort_by' => 'modified_date',
                'sort_order' => 'descending'
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $cards = array_merge($cards, $data['job_list'] ?? []);
            }
        }

        $this->updateAppt($cards, $accessToken);
        return Command::SUCCESS;
    }

    public function updateAppt(array $cards, string $accessToken)
    {
        $token = $this->getToken();
        $Slp_accessToken = $token['access_token'];
    
        foreach ($cards as $card) {
            $cardId = $card['id'] ?? null;
            $orderId = $card['fields']['customfield_shorttext122'] ?? null;
            $appointmentId = $card['fields']['customfield_shorttext60'] ?? null;
            $serviceId = $card['fields']['customfield_shorttext35'] ?? null;

            if (!$cardId) {
                continue;
            }
    
            // Only make the API call if either serviceId or appointmentId is missing/invalid
            if ((empty($serviceId) || $serviceId === '0') || (empty($appointmentId) || $appointmentId === '0')) {
    
                $superloopResponse = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'x-api-version' => '6',
                    'Authorization' => 'Bearer ' . $Slp_accessToken
                ])->get("https://360-api.superloop.com/api/connect/orders/{$orderId}");
    
                if ($superloopResponse->successful()) {
                    $data = $superloopResponse->json();
    
                    $postData = [];
    
                    // Update service ID if missing
                    if (empty($serviceId) || $serviceId === '0') {
                        if (!empty($data['360ServiceId'])) {
                            $postData['customfield_shorttext35'] = $data['360ServiceId'];

                            $serviceResponse = Http::withHeaders([
                                'Content-Type' => 'application/json',
                                'x-api-version' => '5',
                                'Authorization' => 'Bearer ' . $Slp_accessToken
                            ])->get("https://360-api.superloop.com/api/connect/services/{$data['360ServiceId']}");
                            
                            if ($serviceResponse->successful()) {
                                $serviceData = $serviceResponse->json();
                                $postData['customfield_shorttext128'] = $serviceData['bandwidthProfile']['speedDown'] ?? null;
                                $postData['customfield_shorttext124'] = $serviceData['bandwidthProfile']['speedUp'] ?? null;
                                $postData['customfield_shorttext40']  = $serviceData['infrastructure']['productId'] ?? null;
                                $postData['customfield_shorttext106'] = $serviceData['subscriberSTag'] ?? null;
                                $postData['customfield_shorttext114'] = $serviceData['subscriberCTag'] ?? null;
                                $postData['customfield_shorttext100'] = $serviceData['avcId'] ?? null;
                                $postData['customfield_shorttext120'] = $serviceData['poi'] ?? null;
                                $postData['customfield_shorttext123'] = $serviceData['region'] ?? null;
                                $postData['customfield_shorttext119'] = $serviceData['bandwidthProfile']['cvcInclusion'] ?? null;
                            }
                        }
                    }
    
                    // Update appointment fields only if appointmentId is missing
                    if ((empty($appointmentId) || $appointmentId === '0') && !empty($data['appointments'][0]['id'])) {
                        $appointment = $data['appointments'][0];
                        $postData = array_merge($postData, [
                            'customfield_shorttext60' => $appointment['id'],
                            'customfield_shorttext148' => $appointment['nbnAppointmentId'] ?? '',
                            'customfield_shorttext142' => $appointment['startTime'] ?? '',
                            'customfield_shorttext134' => $appointment['endTime'] ?? '',
                            'customfield_shorttext146' => str_replace(':', '', $appointment['timezoneOffset'] ?? ''),
                            'customfield_dropdown20' => !empty($appointment['priorityAssist']) && $appointment['priorityAssist'] === true ? '31914000001903308' : '31914000001903309',
                            'customfield_date23' => !empty($appointment['bookedOn']) && strtotime($appointment['bookedOn']) !== false ? date('Y-m-d\TH:i:sO', strtotime($appointment['bookedOn'])) : '',
                            'customfield_shorttext133' => 'Booked'
                        ]);    

                    }

                    if (!empty($postData)) {
                        $updateResponse = Http::asForm()->withHeaders([
                            'Authorization' => $accessToken
                        ])->post("https://orchestly.zoho.com/blueprint/api/buroserv/job/{$cardId}", $postData);
                        // dd([
                        //     'status' => $updateResponse->status(),
                        //     'body' => $updateResponse->body(),
                        //     'headers' => $updateResponse->headers(),
                        //     'orderId' => $orderId,
                        // ]);

                        if (!$updateResponse->successful()) {
                            \Log::error("Failed to update Qntrl card {$cardId}", [
                                'response' => $updateResponse->body()
                            ]);
                        }
                    }
                } else {
                    \Log::warning("Failed to fetch Superloop data for order ID: {$orderId}");
                }
            }
        }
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
        return openssl_pkey_get_private(file_get_contents($this->privateKeyFile), $this->passphrase);
    }
}
