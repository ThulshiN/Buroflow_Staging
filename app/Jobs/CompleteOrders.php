<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;
use App\Http\Requests\OrderQueryRequest;
use App\Http\Requests\GetServiceDetailRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Models\Tenant;
class CompleteOrders implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        tenancy()->initialize('admin2');
        try {
            $soapWrapper = app(SoapWrapper::class);
        $orders = Order::where('order_status','order-lodged')
            ->with('customer')
            ->with('reseller')
            ->with('wholesalepackage')
            ->with('wholesalepackageoption')
            ->with('portingdetails')
            ->orderBy('id', 'desc')->get();
            foreach ($orders as $order) {
                // dd($order);

                $data = [
                    'username' => env('OCTANE_USERNAME'),
                    'password' => env('OCTANE_PASSWORD'),
                    'order_id' => $order->octane_order_id
                    // 'order_id' => "155316"
                ];

                $orderQueryRequest = new OrderQueryRequest($data);

                $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbOrder?wsdl";


                $soapWrapper->add('UtbOrder', function ($utborder) use ($endpoint){
                    $utborder
                        ->wsdl($endpoint) // The WSDL endpoint
                        ->trace(true);  // Optional: (parameter: true/false)
                });

                $response = $soapWrapper->call('UtbOrder.orderQuery', [
                    new \SoapVar($orderQueryRequest->getXmlBody(), XSD_ANYXML)
                ]);

                $response_return = $response->return;
                // dd($response_return);
                // dd($response_return->orderQueryResponse->orderItems);
                // dd($response_return->orderQueryResponse->orderItems->wmeNewReqItem->msn);
                if($response_return->success && $response_return->errorCode==0){
                    if($response_return->orderQueryResponse->internalStatus === "COMPLETE"){
                        $is_exists_mobile_service= MobileService::where('mobile_number',$response_return->orderQueryResponse->orderItems->wmeNewReqItem->msn)->first();
                        if($is_exists_mobile_service == null){
                            $mobileService = new MobileService();
                            $mobileService->mobile_service_id = $order->order_id;
                            $mobileService->company_id = $order->company_id;
                            $mobileService->vendor_id = $order->vendor_id;
                            $mobileService->vendor_account_id = $order->vendor_account_id;
                            $mobileService->vendor_product_id = $order->vendor_product_id;
                            $mobileService->reseller_id = $order->reseller_id;
                            $mobileService->wholesale_package_id = $order->wholesale_package_id;
                            $mobileService->wholesale_package_option_id = $order->wholesale_package_option_id;
                            $mobileService->retail_account_id = $order->customer_id;
                            $mobileService->retail_package_id = $order->retail_package_id;
                            $mobileService->retail_package_option_id = $order->retail_package_option_id;
                            $mobileService->datapool_id = $order->data_pool_id;
                            $mobileService->retail_discount_MRC_dollar = $order->retails_discount_mrc_dollar;
                            $mobileService->retail_discount_MRC_percentage = $order->retails_discount_mrc_precentage;
                            $mobileService->order_id = $order->order_id;
                            $mobileService->cost_centre = $order->cost_centre;
                            $mobileService->end_user_name = $order->end_user_name;
                            $mobileService->mobile_number = $response_return->orderQueryResponse->orderItems->wmeNewReqItem->msn;
                            $mobileService->service_address_line_1 = $order->end_user_address_line_one;
                            $mobileService->service_address_line_2 = $order->end_user_address_line_two;
                            $mobileService->city = $order->city;
                            $mobileService->country = $order->country;
                            $mobileService->state = $order->state;
                            $mobileService->postal_code = $order->postal_code;
                            $mobileService->end_user_email = $order->end_user_email;
                            $mobileService->user_date_of_birth = $order->end_user_date_of_birth;

                            $mobileService->service_status='active';
                            $mobileService->wholesale_package_option_id = $order->wholesale_package_option_id;
                            // $mobileService->save();

                            //Update the simcard table with allocated it

                            // Update order_status column
                            $order->order_status = "completed";
                            // $order->save();

                            // return response()->json(['success' => true, 'id' => 'Successfull']);
                        }

                    }
                }
            }
        } catch (\Throwable $th) {
            dd($th);
        }


    }
}
