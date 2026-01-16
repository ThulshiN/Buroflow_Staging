<?php

namespace App\Http\Livewire\Datapools;

use Filament\Forms\Contracts\HasForms;
use Livewire\Component;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Models\DataPool;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Wizard;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use App\Http\Requests\CreateDatapoolRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use throwable;
use Filament\Notifications\Notification;
use Filament\Notifications\Actions\Action;
use App\Models\Reseller;
use App\Models\MobileService;
use App\Models\VendorProduct;
use Carbon\Carbon;

use SimpleXMLElement;

class RefreshDataUsage extends Component implements HasForms
{
    use InteractsWithForms;

    public $reseller_id;
    public $datapool;
    public $tenant_id;
    public $reseller_tenant_id;

    protected $soapWrapper;

    public function render()
    {
        return view('livewire.datapools.refresh-data-usage');
    }

    public function mount($id): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        if($this->tenant_id != 'admin2')
        {
            $reseller = Reseller::on('tenant')->first();
            $this->reseller_id = $reseller->id;

            //set reseller tenant_id
            $this->reseller_tenant_id = $reseller->tenant_id;
        }

        // Use the $id parameter to retrieve data pool
        $datapool = DataPool::find($id);
        $this->datapool = $datapool;

    }


    protected function getFormSchema(): array
    {
        return [
        ];
    }

    public function submit()
    {
        try
        {
            tenancy()->initialize($this->tenant_id);

            $services_in_pool = MobileService::where('datapool_id', $this->datapool->id)
                                                    ->orderBy('created_at', 'DESC')->get();

            foreach($services_in_pool as $service){
                try
                {
                    $balanceResponse = $this->getDataBalance($service->lineSeqNo);

                    if($balanceResponse != null){
                        if(isset($balanceResponse['data_used'])){
                            $dataUsed = (float) $balanceResponse['data_used'];
                            $dataQuota = (float) $balanceResponse['data_quota'];
                            $dataRemaining = (float) $balanceResponse['data_remaining'];
                            $dataExpireDate = (string) $balanceResponse['data_expire_date'];

                            $service->data_used = $dataUsed;
                            $service->data_quota = $dataQuota;
                            $service->data_remaining = $dataRemaining;
                            $service->data_expire_date = $dataExpireDate;
                            $service->save();
                        }

                    }

                }
                catch(\Exception $e)
                {
                    //dd($service->mobile_number.' '.$e->getMessage(). ' in ' . $e->getFile() . ' on line ' . $e->getLine());
                }

            }

            Notification::make()
            ->title('Data Usage Refreshed Successfully')
            ->success()
            ->body('Datapool Services Data Usage Refreshed Successfully');

            return redirect()->route('datapools.dataConsumption', $this->datapool->id);

        }
        catch(\Exception $e)
        {
            Notification::make()
            ->title('Exception: Data Usage Refresh Failed')
            ->danger()
            ->persistent()
            ->send();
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

	function formatBytes($bytes, $precision = 2) {
        //$units = ['GB', 'TB'];

        //$bytes = max($bytes, 0);
       // $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        //$pow = min($pow, count($units) - 1);

        //$bytes /= (1 << (10 * $pow));

        //return round($bytes, $precision) . ' ' . $units[$pow];

        //$scientificNotation = "1.1906048E8"; //credit value
        if($bytes != null && $bytes != 0.0 )
        {
            $remainingData = $bytes;
            $i = floor(log($remainingData) / log(1024));
            $sizes = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
            $j=sprintf('%.02F', $remainingData / pow(1024, $i)) * 1 .' '. $sizes[$i];
            //echo $j;
            //return round($bytes, $precision) . ' ' . $sizes[$j];

        }
        else {
            $j = 0;
        }
        return $j;

    }
}

