<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Models\Tenant;
use App\Models\MobileService;
use App\Models\VendorProduct;
use App\Models\WholesalePackageOption;
use App\Models\SimCard;
use SimpleXMLElement;
use Carbon\Carbon;
use App\Http\Requests\GetServiceDataConsumptionDetailsRequest;
class UpdateDataUsage extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'service:updatedatausage {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update Data usage of the service';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tenant = $this->argument('tenant');
        tenancy()->initialize($tenant);
        $gigabyte = 1024 * 1024 * 1024 * 100;
        // try {
            $soapWrapper = app(SoapWrapper::class);
            $services = MobileService::where('service_status','active')->get();

        // $wholesale_package = WholesalePackage::find($order->wholesale_package_id);
            foreach($services as $service){
                $option = WholesalePackageOption::find($service->wholesale_package_option_id);
                $vendor_product = VendorProduct::find($option->vendor_inventory_id);
                $balanceResponse = $this->getDataBalance($service->lineSeqNo);

                $service->data_used = $balanceResponse['data_used'];
                $service->data_quota = $vendor_product->included_data;
                $service->data_remaining = $balanceResponse['data_remaining'];
                $service->data_expire_date = $balanceResponse['data_expire_date'];
                $service->save();

                // $service->update([
                //     'data_used' => $balanceResponse['data_used'],
                //     'data_quota' => $vendor_product->included_data,
                //     'data_remaining' => $balanceResponse['data_remaining'],
                //     'data_expire_date' => $balanceResponse['data_expire_date'],
                // ]);

            }
        // } catch (\Throwable $th) {
        //     dd($th);
        //     return Command::ERROR;
        // }

    }

    public function getDataBalance($lineSeqNo){


        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:mob="http://mobileservice.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
            <mob:queryBalanceV3>
                <!--Optional:-->
                <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                </login>
                <!--Optional:-->
                <queryBalanceRequest>
                    <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                    <lineSeqNo>'. $lineSeqNo.'</lineSeqNo>
                </queryBalanceRequest>
            </mob:queryBalanceV3>
            </soapenv:Body>
        </soapenv:Envelope>';
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbMobile?wsdl',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: text/xml;charset=utf-8',
                'Accept: application/xml',
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);
        // dd($response);
        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            // dd($element);

            if($element->errorCode == 0 ){
                //total usage
                $data_used = "";
                $data_quota = "";
                $creditValue = "";
                $remainingData ="";
                // $dataBalances = [];
                foreach ($element->queryItems as $queryItem) {

                    foreach ($queryItem->accountDesc as $e4) {
                        $accountDesc = (string) $e4;
                        break;
                    }
                    if(strpos($accountDesc, 'Data Allowance') !== false){
                        // dd($queryItem);
                        foreach ($queryItem->creditValue as $cv) {
                            foreach ($queryItem->expDate as $exdate) {
                                $expDate = (string) $exdate;
                                break;
                            }
                            $dateOnly = Carbon::parse($expDate)->format('Y-m-d');
                            $creditValue =  $cv;
                            $remainingData = sprintf('%d', $creditValue);
                            $i = floor(log($remainingData) / log(1024));
                            $sizes = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
                            if($i != 0 && $remainingData != 0){
                                $j=sprintf('%.02F', $remainingData / pow(1024, $i)) * 1 ;
                            }else{
                                $j = 0;
                            }
                            $data = [
                                'data_quota' => 0,
                                'data_used' => 0,
                                'data_remaining' => $j,
                                'data_expire_date' =>$dateOnly
                            ];
                            return $data;

                            break;
                        }
                    }

                }


            }else{
                $data = [
                    'data_quota' => 0,
                    'data_used' => 0,
                    'data_remaining' => 0,
                    'data_expire_date' =>Carbon::now()->toDateString()
                ];
                return $data;
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }


        // $data = [
        //     'username' => env('OCTANE_USERNAME'),
        //     'password' => env('OCTANE_PASSWORD'),
        //     'cust_no' => env('OCTANE_DEFAULT_CUSTNO','382422'),
        //     'lineSeq_no' => $lineSeqNo
        // ];

        // $request = new GetServiceDataConsumptionDetailsRequest($data);

        // $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbMobile?wsdl";

        // $this->soapWrapper = new SoapWrapper();

        // $this->soapWrapper->add('UtbMobilePortBinding', function ($order) use ($endpoint){
        //     $order
        //         ->wsdl($endpoint) // The WSDL endpoint
        //         ->trace(true);  // Optional: (parameter: true/false)
        // });

        // $response = $this->soapWrapper->call('UtbMobilePortBinding.queryBalanceV3', [
        //     new \SoapVar($request->getXmlBody(), XSD_ANYXML)
        // ]);

        // $response_return = $response->return;

        // if ($response != null)
        // {

        //     $errorCode = $response->return->errorCode;


        //     if( $response_return->errorCode === 0)
        //     {
        //         //total data quota
        //         $data_quota = 0;

        //         //total usage
        //         $data_used = 0;

        //         $balances = $response->return->balances;

        //         $dataBalances = [];

        //         foreach ($balances->balance as $balance) {
        //             if ((string) $balance->type === 'DATA') {
        //                 $dataBalances[] = [
        //                     'type' => (string) $balance->type,
        //                     'allowanceFmt' => (int) $balance->allowanceFmt,
        //                     'usedFmt' => (int) $balance->usedFmt,
        //                 ];

        //                 $data_quota = $data_quota + (int) $balance->allowanceFmt;
        //                 $data_used = $data_used + (int) $balance->usedFmt;
        //             }
        //         }

        //         $data = [
        //             'data_quota' => $data_quota,
        //             'data_used' => $data_used
        //         ];
        //         return $data;


        //     }
        // }
    }
}
