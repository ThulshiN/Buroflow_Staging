<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Models\ServicesLog;

class OctaneActivityHistory extends Command
{
    protected $signature = 'octane:ordersstatusemail {tenant}';
    protected $description = 'Octane Activity Status';

    public function handle()
    {
        $tenant = $this->argument('tenant');
        tenancy()->initialize($tenant);

        $maildata = [
            "email" => ["thulshinavodya@gmail.com","waranga.perera@bitzify.com","Akshar.Gajjar@buroserv.com.au","Ritu.Agarwal@buroserv.com.au","dhirendra.panambalana@buroserv.com.au","provisioning@buroserv.com.au"],
            "title" => "Octane Activity History",
            "body" => "Please find the attached report for your review.",
        ];

        $today = Carbon::today()->toDateString();
        $orders = ServicesLog::select(
            'services_log.mobile_number',
            'services_log.order_id',
            'services_log.octane_order_id',
            'services_log.action',
            'services_log.notes',
            'services_log.created_at' // Ensure created_at is included
        )
        ->whereDate('services_log.created_at', Carbon::today())
        ->get();
    
        foreach ($orders as $order) {
            $element = $this->orderQuery($order->octane_order_id);

            if (isset($element['value']->orderQueryResponse->internalStatus)) {
                foreach ($element['value']->orderQueryResponse->internalStatus as $e2) {
                    $value = (string) $e2;
                    break;
                }
                $order->status = $value;
            } else {
                $order->status = 'N/A'; // Default value if status is not found
            }
        }

        $totalOrders = $orders->count();

        if ($totalOrders > 0) {
            $csvFileName = storage_path('app/Octane_Activity_History.csv');
            $csvFile = fopen($csvFileName, 'w');
            $csvHeader = ['Octane order ID','Mobile Number', 'Order ID', 'Action', 'Status', 'Created At'];
            fputcsv($csvFile, $csvHeader);

            foreach ($orders as $order) {
                fputcsv($csvFile, [
                	$order->octane_order_id,
                    $order->mobile_number,
                    $order->order_id,
                    $order->action,
                    $order->status ?? 'N/A',
                    $order->created_at,
                ]);
            }

            fclose($csvFile);

            Mail::send('reports.emails.octane_orders_email', [
                'totalOrders' => $totalOrders
            ], function ($message) use ($maildata, $csvFileName) {
                $message->to($maildata["email"])
                    ->subject($maildata["title"])
                    ->attach($csvFileName, [
                        'as' => 'Octane_Activity_History.csv',
                        'mime' => 'text/csv',
                    ]);
            });

            unlink($csvFileName); // Delete file after sending email
        }

        return Command::SUCCESS;
    }

    public function orderQuery($octane_order_id)
    {
        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
                <ord:orderQuery>
                    <login>
                        <password>' . env('OCTANE_PASSWORD') . '</password>
                        <userName>' . env('OCTANE_USERNAME') . '</userName>
                    </login>
                    <request>
                        <orderId>' . $octane_order_id . '</orderId>
                    </request>
                </ord:orderQuery>
            </soapenv:Body>
            </soapenv:Envelope>';

            curl_setopt_array($curl, [
                CURLOPT_URL => env('OCTANE_BASE_URL', 'https://benzine.telcoinabox.com/tiab') . '/UtbOrder?wsdl',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $postData,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: text/xml;charset=utf-8',
                    'Accept: application/xml',
                ],
            ]);

            $response = curl_exec($curl);
            curl_close($curl);

            $xml = new \SimpleXMLElement($response);
            $xpath = $xml->xpath('//return');

            foreach ($xpath as $element) {
                if ($element->errorCode == 0) {
                    return [
                        'errorCode' => 0,
                        'message' => 'Order query success',
                        'value' => $element
                    ];
                }
            }

            return [
                'errorCode' => 1,
                'message' => "Order query failed",
                'value' => null
            ];
        } catch (\Throwable $th) {
            return [
                'errorCode' => 2,
                'message' => "Exception occurred",
                'value' => $th->getMessage()
            ];
        }
    }
}
