<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;

class QntrlTokenController extends Controller
{
    private $clientId = "sl-360-buroserv";
    private $passphrase = "Bm@8T4mo";
    private $privateKeyFile;
	private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";


    public function __construct()
    {
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function handleTokenRequest(Request $request)
    {
        $payload = $request->input('input');
        $cardId = $payload['card_id'] ?? null;
		Log::warning($cardId);
        $token = $this->getToken();
        $accessToken = $token['access_token'] ?? null;
		Log::warning($token);
        if ($cardId && $accessToken) {
            $formData = [
                'customfield_longtext9' => $accessToken,
            ];
            $this->updateQntrlCard($cardId, $formData);
        } else {
            Log::warning("Card ID or Access Token missing.");
        }

        return response()->json(['status' => 'received']);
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
        $now = CarbonImmutable::now('Australia/Brisbane');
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
        return strtoupper(bin2hex(random_bytes(16)));
    }

    private function getPrivateKey()
    {
        $privateKey = openssl_pkey_get_private(file_get_contents($this->privateKeyFile), $this->passphrase);

        if (!$privateKey) {
            throw new \Exception("Invalid private key or passphrase.");
        }

        return $privateKey;
    }
}
