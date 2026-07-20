<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Models\ServicesLog;
use App\Models\OctaneOrders;

class PendingOctaneOrders extends Command
{
    protected $signature = 'octane:pendingordersstatusemail {tenant}';
    protected $description = 'Pending Octane Orders Report';

    public function handle()
    {
        $tenant = $this->argument('tenant');
        tenancy()->initialize($tenant);

        $maildata = [
            "email" => ["thulshibitzify@gmail.com","akshar.gajjar@buroserv.com.au","dhi.panambalana@buroserv.com.au","ritu.agarwal@buroserv.com.au"],
            "title" => "Pending Octane Orders Today",
            "body" => "Please find the attached report for your review.",
        ];

        $today = Carbon::today()->toDateString();
        $orders = ServicesLog::select(
            'services_log.mobile_number',
            'services_log.order_id',
            'services_log.octane_order_id',
            'services_log.action',
        	'services_log.performed_by',
        	'services_log.performed_by_tenant',
            'services_log.notes',
            'services_log.created_at', // Ensure created_at is included
        )
        ->where('services_log.action', '!=', 'terminated-by-port-out')
        ->whereDate('services_log.created_at', Carbon::today())
        ->get();
    

        foreach ($orders as $order) {

            $effectiveDate = '';
        	$octaneOrderStatus = '';
            // check admin DB for metadata effective date
            $octaneOrder = OctaneOrders::where('octane_order_id', $order->octane_order_id)->first();


            //Check tenant DB for metadata effective date if not found in admin DB
            if (!$octaneOrder && !empty($order->performed_by_tenant) && $order->performed_by_tenant != 'System') {

                // switch to order tenant
                tenancy()->initialize($order->performed_by_tenant);
                $octaneOrder = OctaneOrders::where('octane_order_id', $order->octane_order_id)->first();
                tenancy()->initialize($tenant);
            }



            //Check metadata
            if ($octaneOrder && !empty($octaneOrder->metadata)) {

                $decodedMetadata = base64_decode($octaneOrder->metadata);
    			$metadata = json_decode($decodedMetadata, true);

                if (isset($metadata['effective_date']) && $metadata['effective_date'] == 'anniversary_date') {
                    $effectiveDate = 'Anniversary Date';
                	$octaneOrderStatus = $octaneOrder->status;
                }
            }

            $order->effective_date_type = $effectiveDate;
            $order->buroflow_status = $octaneOrderStatus;
            //Check Octane status
            $element = $this->orderQuery($order->octane_order_id);

            if (isset($element['value']->orderQueryResponse->internalStatus)) {

                foreach ($element['value']->orderQueryResponse->internalStatus as $e2) {

                    $value = (string) $e2;
                    break;

                }

                $order->status = $value;

            } else {

                $order->status = 'N/A';

            }
        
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
    	
    	// Remove completed orders
		$pendingorders = $orders->filter(function ($order) {
    		return strtolower($order->status) != 'complete';
		})->values();

        $totalOrders = $pendingorders->count();

        if ($totalOrders > 0) {
            $csvFileName = storage_path('app/Pending_Octane_Orders.csv');
            $csvFile = fopen($csvFileName, 'w');
            $csvHeader = ['Octane order ID','Mobile Number', 'Order ID', 'Action', 'Octane Status','Buroflow Status','Effective Date','Performed By','Performed By Tenant','Created At'];
            fputcsv($csvFile, $csvHeader);

            foreach ($pendingorders as $order) {
                fputcsv($csvFile, [
                	$order->octane_order_id,
                    $order->mobile_number,
                    $order->order_id,
                    $order->action,
                    $order->status ?? 'N/A',
                	$order->buroflow_status,
                	$order->effective_date_type,
                	$order->performed_by,
                	$order->performed_by_tenant,
                    $order->created_at,
                ]);
            }

            fclose($csvFile);

            Mail::send('reports.emails.pending_octane_orders_email', [
                'totalOrders' => $totalOrders
            ], function ($message) use ($maildata, $csvFileName) {
                $message->to($maildata["email"])
                    ->subject($maildata["title"])
                    ->attach($csvFileName, [
                        'as' => 'Pending_Octane_Orders.csv',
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
