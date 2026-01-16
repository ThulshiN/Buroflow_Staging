<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;

class LoadInitialQntrlRecords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:cards';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch and cache Qntrl cards from the API';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $allCards = [];
        $page = 1;

        do {
            $cards = $this->fetchRecords($page);
            $allCards = array_merge($allCards, $cards);
            $page++;
        } while (count($cards) > 0);

        Cache::store('redis')->put('all_records', $allCards, now()->addDay());
    }

    private function fetchRecords($page)
    {
        $token = ZohoOauth::latest()->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $Qntrlcards = [];
        $range = 100; // retrieve 100 records at a time

        // Since the API seems to use an index-based approach, compute the starting index from the page number.
        $startIndex = ($page - 1) * $range;

        $response = Http::withHeaders([
            'Authorization' => $accessToken
        ])
        ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index=' . $startIndex . '&range=' . $range);

        if ($response->successful()) {
            $result = json_decode($response->body(), true);
            $Qntrlcards = array_merge($Qntrlcards, $result['job_list']);
        } else {
            // Handle the error accordingly, maybe log it for analysis
            Log::error('Failed to fetch records from API', ['response' => $response->body()]);
        }

        return $Qntrlcards;
    }

}
