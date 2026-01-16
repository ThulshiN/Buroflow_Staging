<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Reseller;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Models\NbnOrder;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use DateTime;
class SyncNbnOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * Run using: php artisan sync:nbn-orders
     */
    protected $signature = 'sync:nbn-orders';

    /**
     * The console command description.
     */
    protected $description = 'Fetch NBN orders from Zoho Qntrl API and sync them to the nbn_orders table';

    public function handle()
    {
        $this->info('Starting NBN Orders sync...');

        $token = ZohoOauth::on('mysql')->latest()->first();
        if (!$token) {
            $this->error('No Zoho OAuth token found!');
            return;
        }

        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
        $cards = [];

        $layoutIds = [
            '31914000009019507', // Superloop Transfer Order
            '31914000009009787', // Superloop Transfer Order
            '31914000008967923', // Superloop New Order
            '31914000009020091', // Superloop New Order
            '31914000000046029', // AAPT Transfer Order
            '31914000001903207', // AAPT New Order
        ];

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
                    $return_cards = $response->json();
                    $jobList = $return_cards['job_list'] ?? [];
                    $cards = array_merge($cards, $jobList);

                    $hasMore = $return_cards['Next'] ?? (count($jobList) === 100);
                    if ($hasMore) $startIndex += 100;
                } else {
                    Notification::make()
                        ->title("Zoho API request failed for layout {$layoutId}")
                        ->body("Status: {$response->status()}, Reason: {$response->reason()}")
                        ->danger()
                        ->send();
                    $hasMore = false;
                }
            }
        }

        $this->info("ğ??¦ Fetched " . count($cards) . " cards from Zoho.");

        $createdCount = 0;
        $updatedCount = 0;

        foreach ($cards as $card) {
            $fields = $card['fields'] ?? [];

            // Convert timestamps
            $createdDate = isset($fields['customfield_date3'])
                ? Carbon::createFromTimestampMs((int) $fields['customfield_date3'])->format('Y-m-d H:i:s')
                : null;

            $installationDate = isset($fields['customfield_date4'])
                ? Carbon::createFromTimestampMs((int) $fields['customfield_date4'])->format('Y-m-d H:i:s')
                : null;

            // Map order status codes
            $statusMap = [
                '31914000000046147' => 'Submitted',
                '31914000000046148' => 'Awaiting Transfer',
                '31914000000046149' => 'Transfer Completed',
                '31914000001903501' => 'Service Delivered',
                '31914000000046150' => 'Cancelled',
                '31914000000046151' => 'Error',
                '31914000000046152' => 'Closed',
                '31914000008967953' => 'Appointment Booked',
                '31914000008967954' => 'Awaiting Appointment',
                '31914000010021065' => 'Order Submitted',
                '31914000010021054' => 'Awaiting Order Submission',
                '31914000009803403' => 'Terminated',
            ];

            $orderStatus = $statusMap[$fields['customfield_dropdown4']] ?? '';

            $layout = $card['layout_id'];
            $carrier = match ($layout) {
                '31914000008967923', '31914000009019507', '31914000009020091', '31914000009009787' => 'Superloop',
                '31914000000046029', '31914000001903207' => 'AAPT',
                default => '',
            };

            $scheduleDate = null;
            if (in_array($layout, [
                '31914000009019507',
                '31914000008967923',
                '31914000009020091',
                '31914000009009787',
            ]) && !empty($fields['customfield_date25'])) {
                $scheduleDate = Carbon::createFromTimestampMs((int) $fields['customfield_date25'])->format('Y-m-d H:i:s');
            } elseif ($layout === '31914000001903207' || $layout === '31914000000046029' && !empty($card['due_date_hours'])) {
				$dt = DateTime::createFromFormat('d/m/Y h:i A', $card['due_date_hours']);
				if ($dt !== false) {
				    $scheduleDate = $dt->format('Y-m-d H:i:s');
				} else {
				    $scheduleDate = null;
				}
            }

            if (in_array($layout, [
                '31914000001903207', 
                '31914000008967923', 
                '31914000009020091', 
            ])) {
                $orderType = 'new';
            } elseif (in_array($layout, [
                '31914000000046029', 
                '31914000009019507', 
                '31914000009009787', 
            ])) {
                $orderType = 'transfer';
            } else {
                $orderType = 'unknown';
            }
            $status = $fields['customfield_shorttext125'] ?? '';
            $isSuperloop = in_array($layout, ['31914000008967923', '31914000009019507', '31914000009020091', '31914000009009787']);
            $serviceStatus = ($fields['customfield_dropdown4'] === '31914000009803403') ? 'Terminated' //if order status terminated then status set Terminated
			    				: (($fields['customfield_dropdown4'] === '31914000000046150') ? 'Cancelled' //if order status Cancelled then status set Cancelled
        							: ($isSuperloop ? $status 
            							: ((!empty($fields['customfield_shorttext35']) && $fields['customfield_shorttext35'] != 0) ? 'Activated' : 'Pending Activation')));
        	


            $order = NbnOrder::updateOrCreate(
                ['card_id' => $card['id']],
                [
                    'reference'         => $fields['customfield_shorttext22'] ?? '',
                    'reseller'          => $fields['customfield_shorttext24'] ?? '',
                	'reseller_id'		=> $fields['customfield_shorttext46'] ?? '',
                    'card_stage'        => $card['stage_name'] ?? '',
                    'order_status'      => $orderStatus,
                    'loc_id'            => $fields['customfield_shorttext14'] ?? '',
                    'address'           => trim(($fields['customfield_shorttext23'] ?? '') . ' ' . ($fields['customfield_shorttext9'] ?? '') . ' ' . ($fields['customfield_shorttext8'] ?? '')),
                    'created_date'      => $createdDate,
                    'service_status'    => $serviceStatus,
                    'service_id'        => $fields['customfield_shorttext35'] ?? '',
                    'service_type'      => $fields['customfield_shorttext101'] ?? 'PPPOE',
                    'avc_id'            => $fields['customfield_shorttext100'] ?? '',
                    'end_user'          => $fields['customfield_shorttext21'] ?? '',
                    'carrier'           => $carrier,
                    'username'          => $fields['customfield_shorttext47'] ?? '',
                    'password'          => $fields['customfield_shorttext49'] ?? '',
                    'schedule_date'     => $scheduleDate,
                    'order_type'        => $orderType,
                	'contact_name'      => $fields['customfield_shorttext52'] ?? '',
                	'contact_email'     => $fields['customfield_shorttext10'] ?? '',
                	'contact_phone'     => $fields['customfield_shorttext15'] ?? '',
                	'access_id'         => $fields['customfield_shorttext45'] ?? '',
                	'ipAddress'         => $fields['customfield_shorttext28'] ?? '',
                	'svlan'             => $fields['customfield_shorttext106'] ?? '',
                	'cvlan'        		=> $fields['customfield_shorttext114'] ?? '',
                ]
            );

            $order->wasRecentlyCreated ? $createdCount++ : $updatedCount++;
        }

        $this->info("Sync completed successfully!");
        $this->info("Created: {$createdCount} | Updated: {$updatedCount}");
    }
}
