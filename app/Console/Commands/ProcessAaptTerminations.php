<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Models\NBNServiceActionLog;
use App\Models\RadiusIP;
use App\Services\SoapClients\AAPTService;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use Illuminate\Support\Facades\DB;
use App\Models\NbnOrder;
use App\Models\ServiceDetail;
use App\Models\OrderDetails;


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
    protected $soap;

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $logs = NBNServiceActionLog::on('mysql')
            ->where('action', 'Termination')
            ->where('status', 'In Progress')
            ->where('metadata->carrier', 'aapt')
            ->get();

    	 $soap = new AAPTService();

        foreach ($logs as $log) {
            $metadata = json_decode($log->metadata, true) ?? [];
            $productOrderID = $metadata['productOrderID'] ?? null;

            if (!$productOrderID) {
                Log::warning("Skipping log {$log->id} — missing productOrderID");
                continue;
            }

            // Call AAPT to check status
            $status = $soap->getService($log->service_id);

            if (!$status) {
                Log::warning("Log {$log->id}: No status found for Service ID {$log->service_id}");
                continue;
            }

            // If service is actually terminated
            if (in_array($status, ['Decommissioned', 'Disconnected', 'Cancelled'])) {
                $radiusDeleted = $this->terminateRadiusEntries($log->username, $log->service_type);

                // Wrap updates in transaction for safety
                DB::connection('mysql')->transaction(function () use ($log, $status, $radiusDeleted) {
                    $log->update([
                        'status'        => 'Terminated',
                        'delete_radius' => $radiusDeleted['radiusStatus'] ?? 0,
                    ]);
					
                    if($log->ipAddress !== null && $log->ipAddress !== '' && $log->ipAddress !== 0 ) {

                        $buroflowReference = OrderDetails::on('mysql')->where('service_id', $log->service_id)->value('reference');

                    		RadiusIP::on('mysql')
                            ->where('buroflow_reference', $buroflowReference)
                            ->update([
                                'buroflow_reference' => '',
                                'status'             => null,
                                'updated_at'         => now(),
                            ]);
                    }
                    $service = ServiceDetail::on('mysql')->where('service_id', $log->service_id)->first();
                	if($service){
                    	$service->service_status = 'Terminated';
                    	$service->save();
                    }
                });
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
        }else {
        	// No radius records found, treat as already deleted
        	$classicDeleted = true;
    	}


        // radiusStatus = 1 means all found records deleted, or none found (clean)
        $radiusStatus = ($serviceType === 'PPPOE' && $classicDeleted) ? 1 : 0;

        return [
            'radiusStatus' => $radiusStatus,
        ];
    }

}
