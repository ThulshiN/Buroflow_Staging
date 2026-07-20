<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;

class AuthTokenService
{
    private $apiUrl = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $privateKeyFile;
    private $passphrase = "Bm@8T4mo";

    public function __construct()
    {
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function getToken()
    {
        $jwt = $this->getJWT();

        $response = Http::asForm()->post($this->apiUrl, [
            "grant_type" => "client_credentials",
            "client_id" => $this->clientId,
            "client_assertion_type" => "urn:ietf:params:oauth:client-assertion-type:jwt-bearer",
            "client_assertion" => $jwt
        ]);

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
            "aud" => $this->apiUrl,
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
        return openssl_pkey_get_private(
            file_get_contents($this->privateKeyFile),
            $this->passphrase
        );
    }
}