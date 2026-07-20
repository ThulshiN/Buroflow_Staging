<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Maatwebsite\Excel\Facades\Excel;

class SyncNbnOrders extends Command
{
    protected $signature = 'sync:nbn-orders';
    protected $description = 'Fetch NBN orders from Zoho and export to Excel';

    public function handle()
    {
        $this->info('Starting NBN Orders sync...');

        $token = ZohoOauth::on('mysql')->latest()->first();

        if (!$token) {
            $this->error('No Zoho OAuth token found!');
            return;
        }

        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $layoutIds = [
            '31914000009019507', // Superloop Transfer Order
            '31914000009009787', // Superloop Transfer Order
            '31914000008967923', // Superloop New Order
            '31914000009020091', // Superloop New Order
            '31914000000046029', // AAPT Transfer Order
            '31914000001903207', // AAPT New Order
        ];

        $cards = [];

        foreach ($layoutIds as $layoutId) {
            $startIndex = 1;
            $hasMore = true;

            while ($hasMore) {
                $response = Http::withHeaders([
                    'Authorization' => $accessToken,
                ])->get('https://orchestly.zoho.com/blueprint/api/buroserv/job', [
                    'layout_id'  => $layoutId,
                    'sort_by'    => 'modified_date',
                    'sort_order' => 'descending',
                    'index'      => $startIndex,
                    'range'      => 100,
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $jobList = $data['job_list'] ?? [];

                    $cards = array_merge($cards, $jobList);

                    $hasMore = $data['Next'] ?? (count($jobList) === 100);

                    if ($hasMore) {
                        $startIndex += 100;
                    }
                } else {
                    $this->error("API failed for layout: {$layoutId}");
                    $hasMore = false;
                }
            }
        }

        $this->info("Fetched " . count($cards) . " cards.");

        $exportData = [];

        foreach ($cards as $card) {
			// dd($card);
            // IMPORTANT: fields is already key-value
            $fields = $card['fields'] ?? [];

            $row = [];

            foreach ($fields as $key => $value) {

                // skip empty values (optional)
                if ($value === null || $value === '') {
                    continue;
                }

                $row[$key] = $value;
            }

            if (!empty($row)) {
                $exportData[] = $row;
            }
        }

        // ❌ REMOVE THIS (it was stopping execution)
        // dd($exportData);

        if (empty($exportData)) {
            $this->error('No data to export.');
            return;
        }

        $fileName = 'nbn_orders_' . now()->format('Y_m_d_H_i_s') . '.xlsx';

        Excel::store(
            new class($exportData) implements \Maatwebsite\Excel\Concerns\FromArray {
                private $data;

                public function __construct($data)
                {
                    $this->data = $data;
                }

                public function array(): array
                {
                    if (empty($this->data)) {
                        return [];
                    }

                    $headers = array_keys($this->data[0]);

                    return array_merge(
                        [$headers],
                        array_map(function ($row) use ($headers) {
                            return array_map(fn ($key) => $row[$key] ?? null, $headers);
                        }, $this->data)
                    );
                }
            },
            $fileName,
            'local'
        );

        $this->info("Excel file created successfully: storage/app/{$fileName}");
    }
}