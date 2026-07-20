<?php
namespace App\Console\Commands;

use App\Models\OrderDetails;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use Illuminate\Console\Command;
use Firebase\JWT\JWT;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Models\SuperloopToken;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Services\AuthTokenService;


class GetTokenCommand extends Command
{
    protected $signature = 'get:token';
    protected $description = 'Fetch and store the authentication token';

    public function handle(AuthTokenService $authService)
    {
        $token = $authService->getToken();
        $access_token = $token['access_token'];
        dd($access_token);
    }

    // private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    // private $clientId = "sl-360-buroserv";
    // private $privateKeyFile = "public/buroserv.key";
    // private $passphrase = "Bm@8T4mo";

//     public function handle()
//     {

//         $token = $this->getToken();

//         if ($token) {
//             $access_token = $token['access_token'];
// dd($access_token);
//             $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
//             $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

//             $response = Http::withHeaders([
//                 'Authorization' => $accessToken
//                 ])
//                 ->get('https://orchestly.zoho.com.au/blueprint/api/buroservaustralia/job', [
//                     'layout_id' => '1399000001946003',
//                     'sort_by' => 'modified_date',
//                     'sort_order' => 'descending'
//                 ]);

//             if ($response->successful()) {

//                 $return_cards = $response->json();

//                 foreach ($return_cards['job_list'] as $card) {
//                     $cardId = $card['id'];

//                     $response = Http::withHeaders([
//                     'Authorization' => $accessToken
//                     ])->get('https://orchestly.zoho.com.au/blueprint/api/buroservaustralia/job/'.$cardId);

//                     if ($response->successful()) {
//                         $card = json_decode($response, true);
//                         $card = $card['job_details'];

//                         if($card['customfield_shorttext55'] == '' && $card['customfield_dropdown35'] == '1399000001984099'){
//                             $data=[];
//                             $headers = [
//                                 'Authorization' => $accessToken,
//                             ];
                            
//                             $data['customfield_longtext15'] = $access_token;

//                             $queryString = http_build_query($data);

//                             $url = "https://orchestly.zoho.com.au/blueprint/api/buroservaustralia/job/{$cardId}?{$queryString}";


//                             $response = Http::withHeaders($headers)->post($url, $data);
//                             $responseBody = $response->body();
//                         }

//                     }
//                 }
//             }
//         }
//     }

    // private function getToken()
    // {
    //     $jwt = $this->getJWT();
    //     $post_data = [
    //         "grant_type" => "client_credentials",
    //         "client_id" => $this->clientId,
    //         "client_assertion_type" => "urn:ietf:params:oauth:client-assertion-type:jwt-bearer",
    //         "client_assertion" => $jwt
    //     ];

    //     $response = Http::asForm()->post($this->api_url, $post_data);

    //     return $response->json();
    // }

    // private function getJWT()
    // {
    //     $now = CarbonImmutable::now()->timezone('Australia/Brisbane');
    //     $expiry = $now->addHour();
    //     $payload = [
    //         "jti" => $this->generateJTI(),
    //         "iss" => $this->clientId,
    //         "sub" => $this->clientId,
    //         "aud" => $this->api_url,
    //         "exp" => $expiry->timestamp,
    //         "iat" => $now->timestamp,
    //         "nbf" => $now->timestamp
    //     ];

    //     return JWT::encode($payload, $this->getPrivateKey(), 'RS256');
    // }

    // private function generateJTI()
    // {
    //     return strtoupper(bin2hex(openssl_random_pseudo_bytes(16)));
    // }

    // private function getPrivateKey()
    // {
    //     $privateKey = openssl_pkey_get_private(file_get_contents($this->privateKeyFile), $this->passphrase);
    //     return $privateKey;
    // }
}

