<?php

namespace App\Http\Livewire\Datapools;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use App\Models\DataPool;
use App\Models\MobileService;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use App\Http\Requests\GetServiceDataConsumptionDetailsRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use throwable;
use Filament\Notifications\Notification;
//use Filament\Notifications\Actions\Action;
use SimpleXMLElement;
use Carbon\Carbon;
use Filament\Tables\Actions\Action;
use App\Models\VendorProduct;

class DataConsumption extends Component implements HasTable
{
    use InteractsWithTable;

    public $tenant_id;

    public $datapool_id;

    protected $soapWrapper;

    public function render()
    {
        return view('livewire.datapools.data-consumption');
    }

    public function mount($datapool_id): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        // Use the $datapool_id parameter to perform actions or retrieve data pool
        $this->datapool_id = $datapool_id;
    }

    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    ];

    protected function getTableQuery(): Builder|Relation
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        $tenant = $this->tenant_id;
        tenancy()->initialize($tenant);

        $mobile_services_in_pool = MobileService::where('datapool_id', $this->datapool_id)
                                                    ->orderBy('created_at', 'DESC');

        return $mobile_services_in_pool;
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('mobile_number')->label('Service Number')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->default('N/A')
                ->sortable()
                ->searchable(),
            TextColumn::make('data_used')->label('Used')
            ->getStateUsing(function (MobileService $record) {
                $formattedUsed = $this->formatBytes($record->data_used);

                if($formattedUsed != null)
                {
                    return $formattedUsed;

                }
                else
                {
                    return "N/A";
                }

            /*
                 $balanceResponse = $this->getDataBalance($record->lineSeqNo);
                if($balanceResponse != null){
                    if(isset($balanceResponse['data_used'])){
                    	$dataUsed = (float) $balanceResponse['data_used'];
                        $dataQuota = (float) $balanceResponse['data_quota'];
                        $dataRemaining = (float) $balanceResponse['data_remaining'];
                        $dataExpireDate = (string) $balanceResponse['data_expire_date'];

                        $record->data_used = $dataUsed;
                        $record->data_quota = $dataQuota;
                        $record->data_remaining = $dataRemaining;
                        $record->data_expire_date = $dataExpireDate;
                        $record->save();

                        $formattedUsed = $this->formatBytes($record->data_used);

                        if($formattedUsed != null)
                        {
                            return $formattedUsed;

                        }
                        else
                        {
                            return "N/A";
                        }
                    }

                } */

                // try
                // {

                //     $curl = curl_init();
                //     $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:mob="http://mobileservice.frontend.ws.utilibill.com.au/">
                //                 <soapenv:Header/>
                //                 <soapenv:Body>
                //                 <mob:queryBalanceV3>
                //                     <!--Optional:-->
                //                     <login>
                //                         <password>'.env('OCTANE_PASSWORD').'</password>
                //                         <userName>'.env('OCTANE_USERNAME').'</userName>
                //                     </login>
                //                     <!--Optional:-->
                //                     <queryBalanceRequest>
                //                         <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                //                         <lineSeqNo>'.$record->lineSeqNo.'</lineSeqNo>
                //                     </queryBalanceRequest>
                //                 </mob:queryBalanceV3>
                //                 </soapenv:Body>
                //             </soapenv:Envelope>';

                //     curl_setopt_array($curl, array(
                //         CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbMobile?wsdl',
                //         CURLOPT_RETURNTRANSFER => true,
                //         CURLOPT_ENCODING => '',
                //         CURLOPT_MAXREDIRS => 10,
                //         CURLOPT_TIMEOUT => 0,
                //         CURLOPT_FOLLOWLOCATION => true,
                //         CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                //         CURLOPT_CUSTOMREQUEST => 'POST',
                //         CURLOPT_POSTFIELDS => $postData,
                //         CURLOPT_HTTPHEADER => array(
                //             'Content-Type: text/xml;charset=utf-8',
                //             'Accept: application/xml',
                //         ),
                //     ));

                //     $response = curl_exec($curl);
                //     curl_close($curl);

                //     $xml = new SimpleXMLElement($response);
                //     $xpath = $xml->xpath('//return');

                //     foreach ($xpath as $element)
                //     {

                //         $errorCode = (string) $element->errorCode;

                //         //Get used_data and data_quota if there is no error
                //         if( $errorCode == 0)
                //         {

                //             //total usage
                //             $data_used = 0;
                //             $data_quota = 0;
                //             $balances = $element->balances;

                //             $dataBalances = [];

                //             foreach ($balances->balance as $balance) {

                //                 if ((string) $balance->type === 'DATA') {

                //                     $dataBalances[] = [
                //                         'type' => (string) $balance->type,
                //                         'allowanceFmt' => (int) $balance->allowanceFmt,
                //                         'usedFmt' => (int) $balance->usedFmt,
                //                     ];


                //                     $data_quota = $data_quota + (int) $balance->allowanceFmt;
                //                     $data_used = $data_used + (int) $balance->usedFmt;


                //                 }
                //             }

                //             $record->update(['data_used' => $data_used/(1024 * 1024 * 1024 * 100),
                //                             'data_quota' => $data_quota/(1024 * 1024 * 1024 * 100)]);

                //         }
                //         else
                //         {
                //             $data_quota = 'N/A';
                //             $data_used  = 'N/A';

                //             $record->update(['data_used' => -1,
                //                             'data_quota' => -1]);
                //         }
                //     }

                //     if($data_used != 'N/A')
                //     {
                //         $data_used = $record->data_used ;
                //         $data_used = number_format($data_used, 2, '.', '');

                //         return $data_used;
                //     }
                //     else
                //     {
                //         return $data_used;
                //     }

                // }
                // catch(Throwable $e)
                // {
                //     $data_quota = 'N/A';
                //     $data_used  = 'N/A';

                //     $record->update(['data_used' => -1,
                //                     'data_quota' => -1]);

                //     return $data_used;
                // }

            })
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->default('N/A')
                ->searchable()
                ->sortable(),
            TextColumn::make('data_quota')->label('Quota')
                ->getStateUsing(function (MobileService $record) {

                    $vendor_product = VendorProduct::find($record->vendor_product_id);

                    if($vendor_product != null)
                    {
                        $formattedQuota= $this->formatBytes($vendor_product->included_data*1024*1024*1024);

                        if($formattedQuota != null)
                        {
                            return $formattedQuota;
                        }
                        else
                        {
                            return "N/A";
                        }

                        // $formattedTotal = formatBytes($total);
                        // $formattedUsed = formatBytes($used);
                        // $formattedRemaining = formatBytes($remaining);

                        // $data_quota = $record->data_quota;

                        // if($data_quota != -1)
                        // {
                        //     $data_quota = $data_quota;
                        //     $data_quota = number_format($data_quota, 2, '.', '');

                        //     return $data_quota;
                        // }
                        // else
                        // {
                        //     $data_quota = 'N/A';

                        //     return $data_quota;
                        // }
                    }


                })
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->default('N/A')
                ->searchable()
                ->sortable(),
            TextColumn::make('Usage')
            ->getStateUsing(function (MobileService $record) {
                $vendor_product = VendorProduct::find($record->vendor_product_id);

                if($vendor_product)
                {
                    $data_quota = $vendor_product->included_data*1024*1024*1024;
                    $data_used  = $record->data_used;

                    if($data_quota != -1 && $data_used != -1)
                    {
                        if ($data_quota > 0) {
                            $usagePercentage = number_format(($data_used / $data_quota) * 100, 2);
                        } else {
                            $usagePercentage = 0.00;
                        }

                        // Determine the color based on $usagePercentage
                        if ($usagePercentage > 130) {
                            $color = '#7B1818';
                        } elseif ($usagePercentage > 100) {
                            $color = 'red';
                        } elseif ($usagePercentage > 85) {
                            $color = 'orange';
                        } else {
                            $color = 'green';
                        }

                            return new HtmlString('
                            <div style="width: 300px; height: 20px; background-color: #f0f0f0; border-radius: 4px; overflow: hidden; position: relative;">
                                <div style="width:' . $usagePercentage . '%; height: 100%; background-color: ' . $color . '; text-align: center; line-height: 20px; position: absolute;">
                                </div>
                                <div style="position: absolute; width: 100%; text-align: center; line-height: 20px; color: black; font-weight: bold; text-shadow: 0 0 5px white, 0 0 10px white, 0 0 15px white;">
                                    ' . $usagePercentage . '%
                                </div>
                            </div>'
                        );
                    }

                }

            })->label('Usage')
                ->extraAttributes(['class' => 'p-px text-sm', 'style' => 'width: 150px;'])
                ->tooltip('Data may be outdated. Click refresh to see real-time data'),

        ];
    }

    protected function getTableActions(): array
    {
        return [
            Action::make('refresh')
            ->label('Refresh')
            ->color('success')
            ->icon('heroicon-s-refresh')
            ->action(function (MobileService $record, array $data){
                try
                {
                    $balanceResponse = $this->getDataBalance($record->lineSeqNo);
                    if($balanceResponse != null){
                        if(isset($balanceResponse['data_used'])){
                            $dataUsed = (float) $balanceResponse['data_used'];
                            $dataQuota = (float) $balanceResponse['data_quota'];
                            $dataRemaining = (float) $balanceResponse['data_remaining'];
                            $dataExpireDate = (string) $balanceResponse['data_expire_date'];

                            $record->data_used = $dataUsed;
                            $record->data_quota = $dataQuota;
                            $record->data_remaining = $dataRemaining;
                            $record->data_expire_date = $dataExpireDate;
                            $record->save();

                            $formattedUsed = $this->formatBytes($record->data_used);

                            if($formattedUsed != null)
                            {
                                return $formattedUsed;

                            }
                            else
                            {
                                return "N/A";
                            }
                        }

                    }
                }
                catch(Throwable $e)
                {
                    Notification::make()
                    ->title('Error: Exception error')
                    ->danger()
                    ->persistent()
                    ->send();
                }
            })
        ];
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

// 	function formatBytes($bytes, $precision = 2) {
//         //$units = ['GB', 'TB'];

//         //$bytes = max($bytes, 0);
//        // $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
//         //$pow = min($pow, count($units) - 1);

//         //$bytes /= (1 << (10 * $pow));

//         //return round($bytes, $precision) . ' ' . $units[$pow];

//         //$scientificNotation = "1.1906048E8"; //credit value
//         if($bytes != null && $bytes != 0.0 )
//         {
//             $remainingData = $bytes;
//             $i = floor(log($remainingData) / log(1024));
//             $sizes = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
//             $j=sprintf('%.02F', $remainingData / pow(1024, $i)) * 1 .' '. $sizes[$i];
//             //echo $j;
//             //return round($bytes, $precision) . ' ' . $sizes[$j];

//         }
//         else {
//             $j = 0;
//         }
//         return $j;

//     }

    function formatBytes($bytes, $precision = 2)
    {
        if ($bytes !== null && $bytes != 0) {
            return round($bytes / pow(1024, 3), $precision) . ' GB';
        }

        return '0 GB';
    }
}
