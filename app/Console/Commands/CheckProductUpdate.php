<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Http\Requests\OrderQueryRequest;
use App\Http\Requests\GetServiceDetailRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Models\Tenant;
use App\Models\MobileService;
class CheckProductUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'services:accessupdate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check service Access Update';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        tenancy()->initialize('admin2');
        try {
            $soapWrapper = app(SoapWrapper::class);
        $services = MobileService::where('update_access_sent',1)->get();
        foreach ($services as $service) {
            // dd($order);

            $data = [
                'username' => env('OCTANE_USERNAME'),
                'password' => env('OCTANE_PASSWORD'),
                'order_id' => $service->update_access_octane_order_id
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
            // var_dump($response_return);
            // dd($response_return->orderQueryResponse->orderItems->wmeChangeProductReqItem->productCodes->products[0]);
            // dd($response_return->orderQueryResponse->orderItems);
            // dd($response_return->orderQueryResponse->orderItems->wmeNewReqItem->msn);
            if($response_return->success && $response_return->errorCode==0){
                if($response_return->orderQueryResponse->internalStatus === "COMPLETE"){
                        for($i=0;$i<=3;$i++){
                            if($response_return->orderQueryResponse->orderItems->wmeChangeProductReqItem->productCodes->products[$i]->productCode ==  "OBAOC"){
                                $service->outgoing_call = $response_return->orderQueryResponse->orderItems->wmeChangeProductReqItem->productCodes->products[$i]->accessLevel;
                            }else if($response_return->orderQueryResponse->orderItems->wmeChangeProductReqItem->productCodes->products[$i]->productCode ==  "GVMS"){
                                $service->voice_mail = $response_return->orderQueryResponse->orderItems->wmeChangeProductReqItem->productCodes->products[$i]->accessLevel;
                            }else if($response_return->orderQueryResponse->orderItems->wmeChangeProductReqItem->productCodes->products[$i]->productCode ==  "GSMIR"){
                                $service->roaming = $response_return->orderQueryResponse->orderItems->wmeChangeProductReqItem->productCodes->products[$i]->accessLevel;
                            }else if($response_return->orderQueryResponse->orderItems->wmeChangeProductReqItem->productCodes->products[$i]->productCode ==  "CBAID"){
                                $service->international_call = $response_return->orderQueryResponse->orderItems->wmeChangeProductReqItem->productCodes->products[$i]->accessLevel;
                            }
                        }
                        $service->update_access_sent = 0;
                        $service->save();
                        // return response()->json(['success' => true, 'id' => 'Successfull']);
                    }

                }
            }
        } catch (\Throwable $th) {
            return Command::ERROR;
        }

    }
}
