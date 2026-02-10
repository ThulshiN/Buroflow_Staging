<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use App\Models\RadiusIP;

class RadiusIPExhausted extends Command
{
    protected $signature = 'radius:ip_exhausted';
    protected $description = 'Send email once the available Radius IP addresses drop below 10';

    public function handle()
    {
        // Base query
        $baseQuery = RadiusIP::on('mysql')
            ->where('buroflow_reference', '')
            ->whereNull('status');

        // Separate counts
        $ipoeCount  = (clone $baseQuery)->where('ipoe', true)->count();
        $pppoeCount = (clone $baseQuery)->where('pppoe', true)->count();

        // Recipients
        $recipients = ["Devendran.Pineni@buroserv.com.au","Akshar.Gajjar@buroserv.com.au","Ritu.Agarwal@buroserv.com.au","thulshi.karunawansha@bitzify.com"];

        $alertsSent = false;

        if ($ipoeCount < 10) {
            $this->sendExhaustedEmail('IPOE', $ipoeCount, $recipients);
            $alertsSent = true;
        }

        if ($pppoeCount < 20) {
            $this->sendExhaustedEmail('PPPOE', $pppoeCount, $recipients);
            $alertsSent = true;
        }

        if (!$alertsSent) {
            $this->info("Sufficient IPs available for both IPOE and PPPOE.");
        }
    }

    /**
     * Send alert email
     */
    protected function sendExhaustedEmail(string $serviceType, int $count, array $recipients)
    {
        $title = "Radius IP Exhausted - {$serviceType} ({$count} remaining)";

        Mail::send('superloop.ip_exhausted', [
            'service_type' => $serviceType,
            'remaining'    => $count,
        ], function ($message) use ($recipients, $title) {
            $message->to($recipients)->subject($title);
        });

        $this->info("Email sent for {$serviceType} IP exhaustion ({$count} left).");
    }
}
