<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\Models\NbnOrder;


class NBNDailyNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'nbn:daily-notifications';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send daily notifications regarding NBN termination action logs';

    public function handle()
    {
    	$today = Carbon::today()->toDateString();
		$mailData = [
    		'emails' => [
        		'thulshinavodya@gmail.com',
            	'waranga.perera@bitzify.com',
            	'ritu.agarwal@buroserv.com.au',
            	'akshar.gajjar@buroserv.com.au',
            	'dhi.panambalana@buroserv.com.au'
            ],
            'subject' => 'Pending Service Termination Status Update',
            'body' => 'Please find the attached Excel file for your reference.

        The services listed in the attachment have been successfully terminated in Buroflow. However, due to an error, the corresponding status update to "Terminated" on the Qntrl cards is still pending.'
        ];

        $logs = NbnOrder::on('mysql')
            ->select(
                'nbn_orders.reference',
                'nbn_orders.order_type',
                'nbn_orders.reseller',
                'nbn_orders.card_stage',
                'nbn_orders.order_status',
                'nbn_orders.loc_id',
                'nbn_orders.service_status',
                'nbn_orders.service_id',
                'nbn_orders.service_type',
                'nbn_orders.carrier',
        		'nbn_orders.avc_id',
                'nbn_orders.ipAddress',
                'n_b_n_service_action_logs.status',
                'n_b_n_service_action_logs.created_at'
            )
            ->leftJoin(
                'n_b_n_service_action_logs',
                'n_b_n_service_action_logs.service_id',
                '=',
                'nbn_orders.service_id'
            )
            ->where('n_b_n_service_action_logs.action', 'Termination')
            ->where('n_b_n_service_action_logs.created_at', 'like', $today . '%')
            ->get()
            ->map(function ($log) {
                $log->termination_status =
                    ($log->status === 'Terminated' && $log->card_stage === 'Service Terminated')
                        ? 'COMPLETED'
                        : 'PENDING';

                return $log;
            })
            ->toArray();

        if (count($logs) === 0) {
            $this->info('No in-progress terminations found.');
            return;
        }

        $filePath = storage_path('app/NBN_In_Progress_Terminations.csv');
        $file = fopen($filePath, 'w');

        // CSV Header
        fputcsv($file, array_keys((array) $logs[0]));

        // CSV Rows
        foreach ($logs as $log) {
            fputcsv($file, (array) $log);
        }

        fclose($file);

        Mail::raw($mailData['body'], function ($message) use ($mailData, $filePath) {
            $message->to($mailData['emails'])
                ->subject($mailData['subject'])
                ->attach($filePath);
        });

        // Cleanup
        unlink($filePath);

        $this->info('NBN daily termination notification sent successfully.');
    }
}
