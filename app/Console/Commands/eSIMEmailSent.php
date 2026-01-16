<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\Reseller;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Intervention\Image\ImageManagerStatic as Image;

class eSIMEmailSent extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send:esim-emails {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send emails to users for eSim orders and update order status.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tenant = $this->argument('tenant');
        
        tenancy()->initialize('admin2');

        try {
            $orders = Order::select('orders.order_id', 'orders.end_user_email', 'orders.reseller_id')
                ->where('sim_type', 'eSIM')
                ->where('order_status', 'new-order')
                ->get();

            foreach ($orders as $order) {
                $reseller = Reseller::select('reseller_short_name', 'tenant_id')->where('id', $order->reseller_id)->first();
            if($reseller->tenant_id != 'admin2'){
                $qrCodeLink = "https://{$reseller->tenant_id}.simactivate.com.au";
            }
            elseif($reseller->tenant_id == 'admin2'){
            	$qrCodeLink = "https://buroserv.simactivate.com.au";
            }
                $qrCode = QrCode::create($qrCodeLink);
                $writer = new PngWriter();
                $result = $writer->write($qrCode);

                $qrPng = $result->getString();
                $image = Image::make($qrPng);

                if ($reseller && !empty($order->end_user_email)) {
                    $maildata = [
                        "email" => $order['end_user_email'],
                        "title" => "Welcome to " . $reseller->reseller_short_name . " Mobile",
                        "reseller_short_name" => $reseller->reseller_short_name,
                        "tenant_id" => $reseller->tenant_id,
                        "qrCode" => (string) $image->encode('png'),
                    ];

                    Mail::send('esim.esim_email', [
                        'order' => $order,
                        'reseller_short_name' => $reseller->reseller_short_name,
                        'tenant_id' => $reseller->tenant_id,
                        'qrCode' => $maildata["qrCode"]
                    ], function ($message) use ($maildata) {
                        $message->to($maildata["email"])
                            ->subject($maildata["title"]);
                        $message->embedData($maildata["qrCode"], 'QrCode.png', 'image/png');
                    });

                    Order::where('order_id', $order->order_id)
                        ->update(['order_status' => 'pending']);
                }
            }
        } catch (\Exception $e) {
            $this->error('An error occurred: ' . $e->getMessage());
            Log::error('Error in sending eSim emails: ' . $e->getMessage());
            return Command::FAILURE;
        }

        tenancy()->end();

        tenancy()->initialize($tenant);
        try {
            $orders = Order::select('orders.order_id')
                ->where('sim_type', 'eSIM')
                ->where('order_status', 'new-order')
                ->get();
            foreach ($orders as $order) {
                Order::where('order_id', $order->order_id)
                    ->update(['order_status' => 'pending']);
            }
        } catch (\Exception $e) {
            $this->error('An error occurred: ' . $e->getMessage());
            Log::error('Error in sending eSim emails: ' . $e->getMessage());
            return Command::FAILURE;
        }
        tenancy()->end();
    }
}
