<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OrderDetails;
use App\Services\AuthTokenService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProcessSuperloopOrders extends Command
{
    protected $signature = 'superloop:process-orders';

    protected $description = 'Check Superloop submitted orders status';

//     public function handle(AuthTokenService $authService)
//     {
//         $this->info('Processing Superloop orders...');

//         // Get API token
//         $token = $authService->getToken();
//         $access_token = $token['access_token'];


//         $orders = OrderDetails::on('mysql')
//             ->where('order_id', 'Order Submitted')
//             ->get();

//         foreach ($orders as $order) {

//             try {

//                 $this->info("Checking Order: {$order->order_id}");


//                 $response = Http::withHeaders([
//                     'Content-Type' => 'application/json;charset=UTF-8',
//                     'X-API-VERSION' => '8',
//                     'Authorization' => 'Bearer '.$access_token,
//                 ])
//                 ->get(
//                     "https://360-api.superloop.com/api/connect/orders/{$order->order_id}"
//                 );


//                 $data = $response->json();


//                 Log::info('Superloop order response', [
//                     'order_id' => $order->order_id,
//                     'response' => $data
//                 ]);

//                 if (($data['status'] ?? null) == 'IN_ERROR') {

//                     $order->order_stage = 'IN Error';
//                     $order->save();

//                     $this->warn(
//                         "Order {$order->order_id} updated to IN Error"
//                     );
//                 }


//             } catch (\Exception $e) {

//                 Log::error('Superloop API error', [
//                     'order_id' => $order->order_id,
//                     'error' => $e->getMessage()
//                 ]);


//                 $this->error(
//                     "Failed Order {$order->order_id}"
//                 );
//             }
//         }


//         $this->info('Completed.');

//         return Command::SUCCESS;
//     }
}