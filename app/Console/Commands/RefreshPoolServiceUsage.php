<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use App\Models\MobileService;
use App\Models\VendorProduct;
use App\Models\WholesalePackageOption;
use App\Models\SimCard;
use SimpleXMLElement;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Models\Reseller;

class RefreshPoolServiceUsage extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'service:refreshpoolserviceusage';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refresh data usage of a service which is in a datapool';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try
        {
            tenancy()->initialize('admin2');

            $admin_services = MobileService::where('service_status', 'active')
                                            ->whereNotNull('datapool_id')
            								//->where('datapool_id',132)
                                            ->get();

        	$count= 0;

            foreach($admin_services as $admin_service){
                try
                {

                    tenancy()->initialize('admin2');

                    $vendor_product = VendorProduct::find($admin_service->vendor_product_id);

                    if($vendor_product != null)
                    {
                        $data_quota = $vendor_product->included_data*1024*1024*1024;
                    }
                    else
                    {
                        $data_quota = 0;
                    }

                    $balanceResponse = $this->getDataBalance($admin_service->lineSeqNo);
                    if($balanceResponse != null){
                        if(isset($balanceResponse['data_used'])){
                            $dataUsed = (float) $balanceResponse['data_used'];
                            $dataQuota = (float) $balanceResponse['data_quota'];
                            $dataRemaining = (float) $balanceResponse['data_remaining'];
                            $dataExpireDate = (string) $balanceResponse['data_expire_date'];

                            //Update admin records always
                            $admin_service->data_used = $dataUsed;
                            $admin_service->data_quota = $dataQuota;
                            $admin_service->data_remaining = $dataRemaining;
                            $admin_service->data_expire_date = $dataExpireDate;
                            $admin_service->save();

                            //Fetch Reseller in adminDB to select the tenant
                            $service_reseller_in_adminDB = Reseller::find($admin_service->reseller_id);
                            $service_reseller_tenant_id = $service_reseller_in_adminDB->tenant_id;


                            //If tenant is not admin update that tenant as well
                            if($service_reseller_tenant_id != "admin2")
                            {
                                tenancy()->end();
                                tenancy()->initialize($service_reseller_tenant_id);

                                //Identify tenant service & update that service
                                $tenant_service = MobileService::where('mobile_number',$admin_service->mobile_number )->first();

                                if($tenant_service != null)
                                {
                                    $tenant_service->data_used = $dataUsed;
                                    $tenant_service->data_quota = $dataQuota;
                                    $tenant_service->data_remaining = $dataRemaining;
                                    $tenant_service->data_expire_date = $dataExpireDate;
                                    $tenant_service->save();
                                }

                                tenancy()->end();
                            }

                            $this->info('Successfully Refreshed :'.$admin_service->mobile_number." -- ".$count+1);
							$count = $count+1;
                        }
                    }
                    tenancy()->end();
                }
                catch(\Exception $e)
                {
                    $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
                    tenancy()->end();
                    continue;
                }

            }

        }
        catch(\Exception $e)
        {
            $this->error($e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        }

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
        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {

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
                    if(strpos($accountDesc, 'Allowance') !== false){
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

                        }
                    }
                }

                foreach ($element->balances->balance as $balanceItem) {
                    foreach ($balanceItem->type as $type) {
                        $subType = $balanceItem->subType;
                        $unit = $balanceItem->unit;
                        $type = (string) $type;

                    	//if ($unit == "Data" && ($subType == "CORE" || $subType == "POOL"))
                        if ($unit == "Data" && ($subType == "POOL"))
                        {
                        	break;
                        }
                    	else
                        {
                        	continue;
                        }


                    }

					//if ($type == "DATA" && ($subType == "CORE" || $subType == "POOL"))
                    if ($type == "DATA" && ($subType == "POOL"))
                    {
                        // dd($queryItem);
                        foreach ($queryItem->creditValue as $cv) {
                            foreach ($queryItem->expDate as $exdate) {
                                $expDate = (string) $exdate;
                                break;
                            }
                        }
                        foreach ($balanceItem->allowance as $allowance) {
                            $data_allowance = $allowance;
                            //$data_allowance_e = sprintf('%d', $data_allowance);
                            //$i = floor(log($data_allowance_e) / log(1024));
                            //$sizes = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
                            //if ($i != 0 && $data_allowance_e != 0) {
                                //$data_allowance = sprintf('%.02F', $data_allowance_e / pow(1024, $i)) * 1;
                            //} else {
                                //$data_allowance = 0;
                            //}
                        }
                        foreach ($balanceItem->used as $used) {
                            $data_used = $used;
                            //$data_used_e = sprintf('%d', $data_used);
                            //$i = floor(log($data_used_e) / log(1024));
                            //if ($i != 0 && $data_used_e != 0) {
                                //$data_used = sprintf('%.02F', $data_used_e / pow(1024, $i)) * 1;
                            //} else {
                                //$data_used = 0;
                            //}
                        }
                        foreach ($balanceItem->balance as $balance) {
                            $data_balance = $balance;
                            //$data_balance_e = sprintf('%d', $data_balance);
                            //$i = floor(log($data_balance_e) / log(1024));
                            //if ($i != 0 && $data_balance_e != 0) {
                                //$data_balance = sprintf('%.02F', $data_balance_e / pow(1024, $i)) * 1;
                            //} else {
                                //$data_balance = 0;
                            //}
                        }

                        //$dateOnly = Carbon::parse($expDate)->format('Y-m-d');
                        //$creditValue =  $cv;
                        // $remainingData = sprintf('%d', $creditValue);
                        // $i = floor(log($remainingData) / log(1024));
                        // $sizes = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
                        // if($i != 0 && $remainingData != 0){
                        //     $j=sprintf('%.02F', $remainingData / pow(1024, $i)) * 1 ;
                        // }else{
                        //     $j = 0;
                        // }
                        $data = [
                            'data_quota' => $data_allowance,
                            'data_used' => $data_used,
                            'data_remaining' => $data_balance,
                            'data_expire_date' =>$dateOnly
                        ];
                        return $data;

                        break;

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
            //dd($th);
            $data = [
                'data_quota' => 0,
                'data_used' => 0,
                'data_remaining' => 0,
                'data_expire_date' =>Carbon::now()->toDateString()
            ];
            return $data;
        }


    }
}
