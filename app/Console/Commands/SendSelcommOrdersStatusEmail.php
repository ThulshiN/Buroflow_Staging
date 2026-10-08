<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Models\SelcommServiceOrder;

class SendSelcommOrdersStatusEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'selcomm:ordersstatusemail {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Selcomm Activity Status';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tenant = $this->argument('tenant');
        tenancy()->initialize($tenant);

        $maildata = [
            // "email" => ["thulshinavodya@gmail.com"],
            "email" => ["thulshibitzify@gmail.com","Akshar.Gajjar@buroserv.com.au","Ritu.Agarwal@buroserv.com.au","provisioning@buroserv.com.au","dhirendra.panambalana@buroserv.com.au","waranga.perera@bitzify.com"],
            "title" => "Selcomm Activity History",
            "body" => "Please find the attached report for your review.",
        ];

        $today = Carbon::today()->toDateString();

        $orders = SelcommServiceOrder::select(
            'selcomm_service_orders.order_id',
            'selcomm_service_orders.action_type',
        	'selcomm_service_orders.service_reference',
            'selcomm_service_orders.status',
            DB::raw("CASE
                        WHEN selcomm_service_orders.status = 'pending'
                        THEN selcomm_trace_logs.response
                        ELSE NULL
                     END as response"),
            DB::raw("DATE_FORMAT(selcomm_service_orders.created_at, '%Y-%m-%d %H:%i:%s') as created_at"),
        	'mobile_services.mobile_number'
        )
        ->leftJoin('selcomm_trace_logs', function ($join) {
            $join->on('selcomm_service_orders.order_id', '=', 'selcomm_trace_logs.order_id')
                 ->whereRaw('selcomm_trace_logs.id = (
                    SELECT MAX(id)
                    FROM selcomm_trace_logs
                    WHERE selcomm_trace_logs.order_id = selcomm_service_orders.order_id
                )');
        })
        ->leftJoin('mobile_services', 'selcomm_service_orders.order_id', '=', 'mobile_services.order_id')
        ->whereDate('selcomm_service_orders.updated_at', Carbon::today())
        ->get();

        $totalOrders = $orders->count();

        if ($totalOrders > 0) {
            $csvFileName = storage_path('app/Selcomm_Orders_Status.csv');
            $csvFile = fopen($csvFileName, 'w');
            $csvHeader = ['Order ID','Mobile Number', 'Action Type','Service Reference', 'Status', 'Response', 'Created At'];
            fputcsv($csvFile, $csvHeader);
            foreach ($orders as $order) {
                fputcsv($csvFile, [
                    $order->order_id,
                	$order->mobile_number,
                    $order->action_type,
                	$order->service_reference,
                    $order->status,
                    $order->response,
                    $order->created_at,
                ]);
            }
            fclose($csvFile);

            Mail::send('reports.emails.selcomm_orders_email', [
                'totalOrders' => $totalOrders
            ], function ($message) use ($maildata, $csvFileName) {
                $message->to($maildata["email"])
                    ->subject($maildata["title"])
                    ->attach($csvFileName, [
                        'as' => 'Selcomm_Orders_Status.csv',
                        'mime' => 'text/csv',
                    ]);
            });

            // Delete file after sending email
            unlink($csvFileName);
        }

        return Command::SUCCESS;
    }
}
