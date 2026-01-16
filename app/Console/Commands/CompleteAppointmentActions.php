<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;
use App\Models\AppointmentDetail;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;

class CompleteAppointmentActions extends Command
{
    protected $signature = 'complete:appointment';
    protected $description = 'Completes pending rescheduled appointments';

    private string $privateKeyFile;

    private const API_URL = 'https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token';
    private const CLIENT_ID = 'sl-360-buroserv';
    private const PASSPHRASE = 'Bm@8T4mo';
    private const ZOHO_BASE_URL = 'https://orchestly.zoho.com/blueprint/api/buroserv/job';

    public function __construct()
    {
        parent::__construct();
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function handle()
    {
        $pendingAppointments = AppointmentDetail::on('mysql')
            ->where('status', 'pending')
            ->get();

        foreach ($pendingAppointments as $appointment) {
            if ($appointment->activity === 'Rescheduled') {
                $token = $this->getToken();
                $accessToken = $token['access_token'] ?? null;

                if (!$accessToken) {
                    continue;
                }

                $metadata = json_decode($appointment->metadata, true);
                $appointmentRequestId = $metadata['slotData']['appointmentRequestId'] ?? null;

                if (!$appointmentRequestId) {
                    continue;
                }

                $response = Http::withHeaders([
                    'Content-Type' => 'application/json;charset=UTF-8',
                    'X-API-VERSION' => '7',
                    'Authorization' => "Bearer $accessToken",
                ])->get("https://360-api.superloop.com/api/connect/orders/appointments/requests/{$appointmentRequestId}");

                if ($response->successful()) {
                    $responseData = $response->json();

                    // $this->updateQntrlCard($appointment->qntrl_card_id, $responseData, $appointment->activity);

                    $appointment->status = 'completed';
                    $appointment->attempts += 1;
                    $appointment->new_appointment_id = $responseData['nbnAppointmentId'] ?? null;
                    $appointment->save();
                }
            }
        }

        return Command::SUCCESS;
    }

    public function updateQntrlCard($cardId, $appointment, $activity)
    {
        $token = ZohoOauth::on('mysql')->orderBy('id', 'desc')->first();
        $accessToken = 'Zoho-oauthtoken ' .$token->access_token;

        if (!$cardId || !$accessToken) {
            return;
        }

        $formData = [];
		// dd($appointment);
        if ($activity === 'Rescheduled') {
        	// Parse timezone offset
                $timezoneOffset = $appointment['timezoneOffset'] ?? '+00:00';

                // Convert startTime and endTime to DateTime objects with correct offset
                $startTime = !empty($appointment['startTime']) ? new \DateTime($appointment['startTime']) : null;
                $endTime   = !empty($appointment['endTime']) ? new \DateTime($appointment['endTime']) : null;

                // Apply timezone offset
                $tz = new \DateTimeZone($timezoneOffset);
                if ($startTime) $startTime->setTimezone($tz);
                if ($endTime) $endTime->setTimezone($tz);
        
            $formData = [
                'customfield_shorttext60' => $appointment['id'] ?? '',
                'customfield_shorttext148' => $appointment['nbnAppointmentId'] ?? '',
                'customfield_shorttext142' => $startTime ? $startTime->format('Y-m-d\TH:i:sP') : null,
                'customfield_shorttext134' => $endTime ? $endTime->format('Y-m-d\TH:i:sP') : null,
                'customfield_shorttext146' => isset($appointment['timezoneOffset']) ? str_replace(':', '', $appointment['timezoneOffset']) : '',
                'customfield_dropdown20' => !empty($appointment['priorityAssist']) && $appointment['priorityAssist'] === true ? '31914000001903308' : '31914000001903309',
                'customfield_date23' => !empty($appointment['bookedOn']) && strtotime($appointment['bookedOn']) !== false ? date('Y-m-d\TH:i:sO', strtotime($appointment['bookedOn'])) : '',
                'customfield_shorttext145' => $appointment['demandType'] ?? '',
                'customfield_shorttext133' => 'Booked',
                'customfield_date24' => !empty($appointment['bookedOn']) && strtotime($appointment['bookedOn']) !== false ? date('Y-m-d\TH:i:sO', strtotime($appointment['bookedOn'])) : '',
                'customfield_shorttext147' => 'Yes',
            ];
        }
            $response = Http::asForm()->withHeaders([
            'Authorization' => $accessToken
            ])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$cardId, $formData);

        return $response;
    }

    private function getToken(): array
    {
        $jwt = $this->getJWT();

        $post_data = [
            'grant_type' => 'client_credentials',
            'client_id' => self::CLIENT_ID,
            'client_assertion_type' => 'urn:ietf:params:oauth:client-assertion-type:jwt-bearer',
            'client_assertion' => $jwt,
        ];

        $response = Http::asForm()->post(self::API_URL, $post_data);

        return $response->json();
    }

    private function getJWT(): string
    {
        $now = CarbonImmutable::now()->timezone('Australia/Brisbane');
        $expiry = $now->addHour();

        $payload = [
            'jti' => $this->generateJTI(),
            'iss' => self::CLIENT_ID,
            'sub' => self::CLIENT_ID,
            'aud' => self::API_URL,
            'exp' => $expiry->timestamp,
            'iat' => $now->timestamp,
            'nbf' => $now->timestamp,
        ];

        return JWT::encode($payload, $this->getPrivateKey(), 'RS256');
    }

    private function generateJTI(): string
    {
        return strtoupper(bin2hex(openssl_random_pseudo_bytes(16)));
    }

    private function getPrivateKey()
    {
        return openssl_pkey_get_private(
            file_get_contents($this->privateKeyFile),
            self::PASSPHRASE
        );
    }
}
