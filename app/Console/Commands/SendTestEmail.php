<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use App\Models\OrderDetails;
class SendTestEmail extends Command
{
    protected $signature = 'email:test';
    protected $description = 'Send a test email';

    public function handle()
    {
        $order = OrderDetails::on('mysql')->where('service_id', 1423678)->first();
        // dd($order);
        $maildata = [
                        "email" => $order->reseller_email,
                        "title" => 'NBN '. $order->order_type. ' Activated '. $order->reference
                    ];

                    Mail::send('nbn_email.nbn-service-activated', ['order' => $order], function ($message) use ($maildata) {
                        $message->to($maildata["email"])
                            ->subject($maildata["title"]);
                    });            
    }
}