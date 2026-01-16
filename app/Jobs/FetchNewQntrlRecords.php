<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Spatie\Multitenancy\Jobs\NotTenantAware;

class FetchNewQntrlRecords implements ShouldQueue, NotTenantAware
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $lastFetchedTimestamp = cache('lastFetchedTimestamp'); // Get the timestamp of the last fetched record.

        // Fetch records based on timestamp (only records after this timestamp).
        $newRecords = $this->fetchNewRecords($lastFetchedTimestamp);

        // Update the cache.
        $allRecords = Cache::store('redis')->get('all_records', []);
        $allRecords = array_merge($newRecords, $allRecords);
        Cache::store('redis')->put('all_records', $allRecords, now()->addDay());

        // Update the last fetched timestamp cache. Assuming each record has a "modified_date_utc" field.
        if (!empty($newRecords)) {
            $timestamps = array_column($newRecords, 'modified_date_utc');

            if (!empty($timestamps)) {
                $latestTimestamp = max($timestamps);
                cache(['lastFetchedTimestamp' => $latestTimestamp], now()->addDay());
            }
        }

    }

    private function fetchNewRecords($timestamp = null)
    {
        $token = ZohoOauth::latest()->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $Qntrlcards = [];
        $startIndex = 0; // Start from the first record
        $range = 100; // Retrieve 100 records at a time

        while (true) {
            $url = 'https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index=' . $startIndex . '&range=' . $range;

            $response = Http::withHeaders([
                'Authorization' => $accessToken
            ])->get($url);

            if ($response->successful()) {
                $result = json_decode($response->body(), true);

                // Iterate through each fetched record to check its timestamp.
                foreach ($result['job_list'] as $record) {
                    // If the record's timestamp is less than or equal to the last fetched timestamp, stop fetching.
                    if ($timestamp && strtotime($record['modified_date_utc']) <= strtotime($timestamp)) {
                        return $Qntrlcards;  // Return the accumulated records up to this point.
                    }
                    $Qntrlcards[] = $record;
                }

                // If returned records are less than the range, we've fetched all new records.
                if (count($result['job_list']) < $range) {
                    break;
                }
            } else {
                // Handle the error, log it for analysis.
                Log::error('Failed to fetch records from API', ['response' => $response->body()]);
                break; // Exit loop if there's a failed request.
            }

            $startIndex += $range; // Increment by range to get the next set of records.
        }

        return $Qntrlcards;
    }

}
