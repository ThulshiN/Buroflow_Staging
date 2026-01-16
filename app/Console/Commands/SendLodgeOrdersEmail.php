<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;


class SendLodgeOrdersEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'email:sendlodgeorders {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send daily email for stuck in lodged orders';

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
            "email" => ["thulshinavodya@gmail.com", "Akshar.Gajjar@buroserv.com.au","Ritu.Agarwal@buroserv.com.au", "dhirendra.panambalana@buroserv.com.au", "waranga.perera@bitzify.com"],
            "title" => "Lodge Orders",
            "body" => "Please find the attached report for your review.",
        ];

        $today = Carbon::today()->toDateString(); // Format today to 'YYYY-MM-DD'
		$orders = Order::select(
		    'orders.order_id',
		    'resellers.reseller_name',
		    'orders.sim_card_code',
		    'orders.octane_order_id'
		)
		->where('orders.order_status', 'order-lodged') // Fixed the query value for `order_status`
		->where('orders.updated_at', 'like', $today.'%') // Apply the like filter with today's date
		->leftJoin('resellers', 'resellers.id', '=', 'orders.reseller_id')
		->get();
    
        $totalOrders = $orders->count();
 		
        if ($totalOrders > 0) {
            $csvFileName = storage_path('app/Lodged Orders.csv');
            $csvFile = fopen($csvFileName, 'w');
            $csvHeader = ['Order ID','Reseller','Simcard', 'Octane Order Id'];
            fputcsv($csvFile, $csvHeader);
            foreach ($orders as $order) {
                fputcsv($csvFile, [
                    $order->order_id,
                    $order->reseller_name,
                    $order->sim_card_code,
                    $order->octane_order_id,
                ]);
            }
            fclose($csvFile);

            Mail::send('orders.lodge_orders_email', [
                'totalOrders' => $totalOrders
            ], function ($message) use ($maildata, $csvFileName) {
                $message->to($maildata["email"])
                    ->subject($maildata["title"])
                    ->attach($csvFileName, [
                        'as' => 'Lodged Orders.csv',
                        'mime' => 'text/csv',
                    ]);
            });

            $response = response()->download($csvFileName, 'Lodged Orders.csv');
            $response->deleteFileAfterSend(true);
        }
    }
}
