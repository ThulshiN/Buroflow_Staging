<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Models\NBNServiceActionLog;
use App\Models\RadiusIP;
use App\Console\Commands\AaptCancel;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use Illuminate\Support\Facades\DB;
use App\Models\NbnOrder;


class ProcessAaptTerminations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'aapt:process-terminations';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check AAPT termination requests in progress, confirm status, clean radius, and update logs';

    private AaptCancel $aaptClient;

    public function __construct()
    {
        parent::__construct();
        $this->aaptClient = new AaptCancel();
    }

    public function handle()
    {
        $logs = NBNServiceActionLog::on('mysql')
            ->where('action', 'Termination')
            ->where('status', 'In Progress')
            ->where('metadata->carrier', 'aapt')
            ->get();

        foreach ($logs as $log) {
            $metadata = json_decode($log->metadata, true) ?? [];
            $productOrderID = $metadata['productOrderID'] ?? null;

            if (!$productOrderID) {
                Log::warning("Skipping log {$log->id} — missing productOrderID");
                continue;
            }

            // Call AAPT to check status
            $status = $this->aaptClient->getServiceStatus($log->service_id);

            if (!$status) {
                Log::warning("Log {$log->id}: No status found for Service ID {$log->service_id}");
                continue;
            }

            // If service is actually terminated
            if (in_array($status, ['Decommissioned', 'Disconnected', 'Cancelled'])) {
                $radiusDeleted = $this->terminateRadiusEntries($log->username, $log->service_type);

                // Update metadata with final status
                $metadata['finalStatus'] = $status;

                // Wrap updates in transaction for safety
                DB::connection('mysql')->transaction(function () use ($log, $status, $radiusDeleted) {
                    $log->update([
                        'status'        => 'Terminated',
                        'delete_radius' => $radiusDeleted['radiusStatus'] ?? 0,
                    ]);
					
                    if($log->ipAddress !== null && $log->ipAddress !== '' && $log->ipAddress !== 0 ) {
                        RadiusIP::on('mysql')->where('ip_address', $log->ipAddress)->delete();

                        // Return IP back to pool
                        RadiusIP::on('mysql')->create([
                            'ip_address'         => $log->ipAddress,
                            'buroflow_reference' => '',
                            'user_id'            => null,
                            'pppoe'              => ($log->service_type === 'PPPOE') ? 1 : 0,
                            'ipoe'               => ($log->service_type === 'IPOE') ? 1 : 0,
                            'created_at'         => now(),
                            'updated_at'         => now(),
                            'status'             => null,
                        ]);
                    }

                    // Update Zoho card if available
                    $metadata = json_decode($log->metadata, true) ?? [];
					$cardId   = $metadata['card_id'] ?? null;
                    if ($cardId) {
                        $formData = [
                            'customfield_shorttext133' => $status,  // final service status
                            'customfield_shorttext29'  => 'Yes',   // radius deleted
                            'customfield_dropdown4'    => '31914000009803403',
                        ];
                        $this->updateQntrlCard($cardId, $formData);
                    }
                });
            
				$nbnOrder = NbnOrder::where('service_id', $log->service_id)->first();
            	if ($nbnOrder) {
    				$nbnOrder->service_status = 'Terminated';
    				$nbnOrder->save();
				}

                Log::info("Log {$log->id} marked Terminated (status: {$status}), radius deleted=" . json_encode($radiusDeleted));
            } else {
                Log::info("Log {$log->id}: Service still {$status}");
            }
        }

        return 0;
    }


    private function terminateRadiusEntries(string $username, string $serviceType): array
    {
        $trimmedUsername = trim($username);

        // Check if radius records exist
        $radExists = Radcheck::where('username', $trimmedUsername)->exists() ||
                     Radreply::where('username', $trimmedUsername)->exists() ||
                     Radusergroup::where('username', $trimmedUsername)->exists();

        $classicDeleted = true;

        if ($radExists) {
            $classicDeleted = (
                Radcheck::where('username', $trimmedUsername)->delete() +
                Radreply::where('username', $trimmedUsername)->delete() +
                Radusergroup::where('username', $trimmedUsername)->delete()
            ) > 0;
        }

        // radiusStatus = 1 means all found records deleted, or none found (clean)
        $radiusStatus = ($serviceType === 'PPPOE' && $classicDeleted) ? 1 : 0;

        return [
            'radiusStatus' => $radiusStatus,
        ];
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
        ])->post("https://orchestly.zoho.com/blueprint/api/buroserv/job/{$cardId}", $formData);

        if (!$response->successful()) {
            Log::error("Failed to update card", [
                'cardId' => $cardId,
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return false;
        }

        Log::info("Qntrl card updated successfully", ['cardId' => $cardId]);
        return true;
    }
}
