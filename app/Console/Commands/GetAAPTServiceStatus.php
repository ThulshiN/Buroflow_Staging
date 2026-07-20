<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\NBNServiceActionLog;
use App\Console\Commands\AaptCancel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;

class GetAAPTServiceStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'service:check-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check services with "In Progress" status and update if Decommissioned';

    protected $aaptCancel;

    public function __construct()
    {
        parent::__construct();
        $this->aaptCancel = new AaptCancel();
    }

    public function handle()
    {
        $logs = NBNServiceActionLog::where('status', 'In Progress')
            ->where('metadata->carrier', 'AAPT')
            ->get();

        foreach ($logs as $log) {
            $metadata = json_decode($log->metadata, true);

            $serviceId = $metadata['service_id'] ?? null;
            $username = $log->username ?? null;
            $cardId = $metadata['card_id'] ?? null;

            if (!$serviceId) {
                $this->warn("No service_id found in metadata for log ID: {$log->id}");
                continue;
            }

            $this->info("Checking service ID: {$serviceId}");

            $status = $this->aaptCancel->getServiceStatus($serviceId);
            $this->info("Service status for ID {$serviceId}: {$status}");

            if ($status === 'Decommissioned') {
                // Always start formData with this field
                $formData = ['customfield_dropdown4' => '31914000014247560'];

                if ($username) {
                    $radiusResult = $this->terminateRadiusEntries($username);

                    if ($radiusResult['deleted']) {
                        $log->delete_radius = 1;
                        $this->info("RADIUS entries deleted and log updated for username: {$username}");

                        // Merge radius deletion formData into main formData
                        $formData = array_merge($formData, $radiusResult['formData']);
                    } else {
                        $this->warn("No RADIUS entries deleted for username: {$username}");
                    }
                } else {
                    $this->warn("No username found in metadata for log ID: {$log->id}");
                }

                if ($cardId) {
                    $this->updateQntrlCard($cardId, $formData);
                } else {
                    $this->warn("No card_id found in metadata for log ID: {$log->id}");
                }

                $log->status = 'Terminated';
                $log->save();

                $this->info("Log ID {$log->id} updated to Terminated.");
            }
        }

        return 0;
    }

    private function terminateRadiusEntries(string $username): array
    {
        $trimmedUsername = trim($username);
        $formData = [];

        $radcheckDeleted = Radcheck::where('username', $trimmedUsername)->delete();
        $radreplyDeleted = Radreply::where('username', $trimmedUsername)->delete();
        $radusergroupDeleted = Radusergroup::where('username', $trimmedUsername)->delete();

        $classicRadiusDeleted = ($radcheckDeleted + $radreplyDeleted + $radusergroupDeleted) > 0;

        $deleted = $classicRadiusDeleted;
        if ($deleted) {
            $formData['customfield_shorttext29'] = 'Yes';
        }

        return [
            'formData' => $formData,
            'deleted' => $deleted,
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
        $formData = array_filter($fields, fn ($value) => $value !== null);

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
}
