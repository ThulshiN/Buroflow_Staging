<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BulkSQ extends Command
{
    protected $signature = 'api:get-locId';
    protected $description = 'Get Superloop location qualification results via Buroserv API';

    public function handle()
    {
        $locIds = ['LOC000120033895','LOC000179958933'];
            $superloopToken = $this->getToken();


        if (!$superloopToken) {
            $this->error('No Superloop token, aborting.');
            return 1;
        }

        foreach ($locIds as $loc) {
    $requestId = $this->locationRequest($superloopToken, $loc);

    if ($requestId) {
        sleep(6); // wait before qualification request

        $locationQualification = $this->locationQualification($superloopToken, $requestId);

        $altTech = $locationQualification['alternativeTechnology'] ?? 'N/A';
        $locId   = $locationQualification['locationId'] ?? $loc;

        $this->info("{$locId} : {$altTech}");
    }
}

        return 0;
    }

    public function getToken()
    {
        $username = 'buroflow';
        $password = 'qehf73j2*fdsh712jhkasdu7GHyt62jH';

        try {
            $response = Http::asForm()->post('https://api.buroserv.com.au/token', [
                'username' => $username,
                'password' => $password,
            ]);

            if (!$response->successful()) {
                Log::error('Failed to get access token: ' . $response->body());
                return null;
            }

            $accessToken = $response->json()['access_token'] ?? null;
            if (!$accessToken) return null;

            $response2 = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
            ])->get('https://api.buroserv.com.au/superloop/token');

            if (!$response2->successful()) {
                Log::error('Failed to get superloop token: ' . $response2->body());
                return null;
            }

            return $response2->json()['superloop'] ?? null;
        } catch (\Exception $e) {
            Log::error('Token retrieval error: ' . $e->getMessage());
            return null;
        }
    }

    public function locationRequest($superloopToken, $locId)
{
    try {
    // dd($superloopToken."  ".$locId);
        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$superloopToken,
            'X-API-VERSION' => '6',
            'Content-Type' => 'application/json'
        ])->post('https://360-api.superloop.com/api/connect/qualifications/request', [
            'sourceType' => 'nbn',
            'locationId' => $locId,
        ]);
// dd($response);
        if (!$response->successful()) {
            Log::error("Failed to request location {$locId}: " . $response->body());
            return null;
        }

        // Get requestId from Location header (same logic as your Postman script)
        $locationHeader = $response->header('Location');
        if ($locationHeader) {
            $parts = explode('/', $locationHeader);
            return end($parts); // requestId
        }

        Log::error("Location header not found in response for {$locId}");
        return null;

    } catch (Exception $e) {
        Log::error("Exception in locationRequest: " . $e->getMessage());
        return null;
    }
}


    public function locationQualification($superloopToken, $requestId)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$superloopToken,
                'X-API-VERSION' => '6',
                'Content-Type' => 'application/json'
            ])->get("https://360-api.superloop.com/api/connect/qualifications/requests/{$requestId}");
// dd($response->body());
            if (!$response->successful()) {
                Log::error("Failed to get qualification {$requestId}: " . $response->body());
                return null;
            }

            return $response->json();
        } catch (\Exception $e) {
            Log::error("Exception in locationQualification: " . $e->getMessage());
            return null;
        }
    }
}
