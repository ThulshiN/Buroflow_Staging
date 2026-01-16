<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GetSuperloopToken extends Command
{
    protected $signature = 'api:get-tokens';
    protected $description = 'Get access token and superloop token from buroserv API';

    public function handle()
    {
    
    	$username = 'buroflow';
        $password = 'qehf73j2*fdsh712jhkasdu7GHyt62jH';

        // Step 1: Get access token
        try {
            $response = Http::asForm()->post('https://api.buroserv.com.au/token', [
                'username' => $username,
                'password' => $password,
            ]);

            if (!$response->successful()) {
                $this->error('Failed to get access token. HTTP Status: ' . $response->status());
                Log::error('Failed to get access token: ' . $response->body());
                return 1;
            }

            $body = $response->json();
            $accessToken = $body['access_token'] ?? null;

            if (!$accessToken) {
                $this->error('Access token not found in response.');
                Log::error('Access token missing in response: ' . $response->body());
                return 1;
            }

            $this->info("Access token: " . $accessToken);
            Log::info('Access token retrieved successfully');

        } catch (\Exception $e) {
            $this->error('Error while requesting access token: ' . $e->getMessage());
            Log::error('Exception while requesting access token: ' . $e->getMessage());
            return 1;
        }

        // Step 2: Use access token to get superloop token
        try {
            $response2 = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
            ])->get('https://api.buroserv.com.au/superloop/token');

            if (!$response2->successful()) {
                $this->error('Failed to get superloop token. HTTP Status: ' . $response2->status());
                Log::error('Failed to get superloop token: ' . $response2->body());
                return 1;
            }

            $body2 = $response2->json();
            $superloopToken = $body2['superloop'] ?? null;

            if (!$superloopToken) {
                $this->error('Superloop token not found in response.');
                Log::error('Superloop token missing in response: ' . $response2->body());
                return 1;
            }

            $this->info("Superloop token: " . $superloopToken);
            Log::info('Superloop token retrieved successfully');
        	return $superloopToken;

        } catch (\Exception $e) {
            $this->error('Error while requesting superloop token: ' . $e->getMessage());
            Log::error('Exception while requesting superloop token: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
