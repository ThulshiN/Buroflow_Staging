<?php

namespace App\Http\Livewire\Datapools;

use Livewire\Component;
use Illuminate\Support\Arr;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TagsColumn;
use Filament\Tables\Columns\BadgeColumn;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Actions\Action;
use Filament\Tables\Concerns\InteractsWithTable;
use Illuminate\Database\Eloquent\Relations\Relation;
use App\Models\DataPool;
use App\Models\MobileService;
use App\Http\Requests\OrderQueryRequest;
use App\Http\Requests\GetServiceDetailRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Throwable;
use Filament\Notifications\Notification;
use SimpleXMLElement;
use App\Models\SelcommServiceOrder;

class ListDataPools extends Component implements HasTable
{
    use InteractsWithTable;

    public $tenant_id;
    //public $tenant;

    public function render()
    {
        return view('livewire.datapools.list-data-pools');
    }

    public function mount(): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
            tenancy()->initialize($this->tenant_id);
        }
    }

    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    ];

    protected function getTableActions(): array
    {
        return [
            Action::make('manage_pool')
                ->label('Manage Pool')
                ->url(
                    fn (DataPool $record): string => route(
                        'datapools.show',
                        ['datapool' => $record->id]
                    )
                )
                ->color('success')
                ->icon('heroicon-s-pencil')
                ->hidden(fn ($record) => $record->status !== 1),
            Action::make('data_consumption')
                ->label('Data Consumption')
                ->url(
                    fn (DataPool $record): string => route(
                        'datapools.dataConsumption',
                        ['id' => $record->id]
                    )
                )
                ->color('warning')
                ->icon('carbon-progress-bar')
                ->hidden(fn ($record) => $record->status !== 1)
        ];
    }

    protected function getTableQuery(): Builder|Relation
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        //$this->tenant = $this->tenant_id;
        tenancy()->initialize($this->tenant_id);

        $dataPool = DataPool::Query()->whereNot('status',3)->with('reseller')
                                    ->orderBy('created_at', 'DESC');

        return $dataPool;
    }


    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('datapool_id')
            ->getStateUsing(function (DataPool $record) {
                try
                {
                    $datapool_id  = $record->datapool_id;

                    if ($datapool_id == 0)
                    {
                        //Fetch MSN
                        $curl = curl_init();
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                        <soapenv:Header/>
                                        <soapenv:Body>
                                        <ord:orderQuery>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <request>
                                            <orderId>'.$record->order_id.'</orderId>
                                        </request>
                                        </ord:orderQuery>
                                        </soapenv:Body>
                                    </soapenv:Envelope>';

                        curl_setopt_array($curl, array(
                            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder?wsdl',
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

                        foreach ($xpath as $element)
                        {
                            $errorCode_msn = (string) $element->errorCode;
                            if ($errorCode_msn === "0")
                            {
                                $msn = (string) $element->orderQueryResponse->orderItems->wmeNewReqItem->msn;

                                if($msn != null)
                                {
                                    //Fetch Datapool_ID
                                    $curl = curl_init();
                                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:v3="http://v3.service.frontend.ws.utilibill.com.au/">
                                                <soapenv:Header/>
                                                <soapenv:Body>
                                                <v3:getServiceDetail>
                                                    <login>
                                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                                    </login>
                                                    <serviceDetail>
                                                        <serviceDetails>
                                                            <custno>'.env('OCTANE_DEFAULT_CUSTNO').'</custno>
                                                            <serviceNumber>'.$msn.'</serviceNumber>
                                                        </serviceDetails>
                                                    </serviceDetail>
                                                </v3:getServiceDetail>
                                                </soapenv:Body>
                                            </soapenv:Envelope>';

                                curl_setopt_array($curl, array(
                                    CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbServiceV3?wsdl',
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

                                foreach ($xpath as $element)
                                {
                                    $errorCode_lineseq = (string) $element->errorCode;
                                    if ($errorCode_lineseq === "0")
                                    {
                                        $lineSeqno = isset($element->Instances->Instance->serviceNumberDetail->lineSeqno) ? (string) $element->Instances->Instance->serviceNumberDetail->lineSeqno : null;

                                        if($lineSeqno != null)
                                        {
                                            // if($this->tenant_id != 'admin2')
                                            // {
                                            //     //duplicate data to Admin
                                            //     tenancy()->initialize('admin2');
                                            //     $record->update([
                                            //         "lineseq_no" => $lineSeqno
                                            //     ]);
                                            //     tenancy()->end();
                                            // }

                                            // if($this->tenant_id == 'admin2')
                                            // {
                                            //     $current_team_id = 1;
                                            // }
                                            // else{
                                            //     $current_team_id = 0;
                                            // }

                                            if ($record)
                                            {
                                                $tenant_id = $this->tenant_id;
                                                $tenant = Tenant::find($tenant_id);

                                                $tenant->run(function () use ($record,$lineSeqno)
                                                {
                                                    $record->update([
                                                        "lineseq_no" => $lineSeqno
                                                    ]);
                                                });
                                            }
                                        }
                                    }
                                }
                            }

                            }
                        }

                        if($record->lineseq_no != null)
                        {
                            //Fetch Datapool ID
                            $username = env('OCTANE_USERNAME');
                            $password = env('OCTANE_PASSWORD');

                            $response = Http::withBasicAuth($username, $password)
                                        ->get(env('OCTANE_BASE_URL').'/api/v1/datapool', [
                                            'custno'    => env('OCTANE_DEFAULT_CUSTNO','445151'),
                                            'lineseqno' => $record->lineseq_no
                                        ]);

                            if ($response->OK())
                            {
                                $responseData = $response->json();

                                if($responseData['success'] == "true")
                                {
                                    $datapool_id     = $responseData['provider']['memberId'];
                                    $datapool_status = $responseData['provider']['dataPoolStatus'];

                                    $service_no = $responseData['provider']['serviceNumber'];

                                    switch ($datapool_status) {
                                        case 'OPTED-IN PENDING':
                                            $datapool_status = 0;
                                            break;
                                        case 'OPTED-IN':
                                            $datapool_status = 1;
                                            break;
                                        case 'OPTED-OUT PENDING':
                                            $datapool_status = 2;
                                            break;
                                        case 'OPTED-OUT':
                                            $datapool_status = 3;
                                            break;
                                        default:
                                            $datapool_status = 0;
                                    }

                                    if($datapool_id != null && $datapool_status != null)
                                    {

                                        if ($record)
                                        {
                                           $record->update([
                                                "datapool_id" => $datapool_id,
                                                "status"        => $datapool_status,
                                                "service_no"    => $service_no
                                            ]);

                                            //Create Selcomm order only in admin db
     										if($this->tenant_id == "admin2")
                                            {
                                                //Write Selcomm Code
                                                $selcom_service_order = new SelcommServiceOrder();
                                                $selcom_service_order->service_id = $record->order_id;
                                                $selcom_service_order->order_id = $record->order_id;
                                                $selcom_service_order->action_type = 'assign-datapool-service-bw-user';
                                                $selcom_service_order->status = 'pending';
                                                $selcom_service_order->attempt = 0;
                                                $selcom_service_order->response = "";
                                                $selcom_service_order->metadata = "";
                                                $selcom_service_order->contact_code = $record->reseller_id;
                                                $selcom_service_order->is_bu = false;
                                                $selcom_service_order->save();
                                            }

                                        }
                                    }

                                }
                                else
                                {
                                    $datapool_id = "Pending";
                                }

                            }
                            else
                            {

                                $datapool_id = "Pending";
                            }
                        }
                        else
                        {
                            $datapool_id = "Pending";
                        }

                    }

                    return $datapool_id;
                }
                catch(Throwable $e)
                {
                    Notification::make()
                    ->title('Error: data fetch failed for Data Pool ID '.$record->description)
                    ->danger()
                    ->send();

                    $datapool_id = "Pending";
                    return $datapool_id;
                }
            })->label('Data Pool ID')
              ->extraAttributes(['class' => 'p-px text-sm'])
        	  ->searchable(isGlobal:true),
        	TextColumn::make('service_no')
    			->label('Data Pool MSN')
    			->extraAttributes(['class' => 'p-px text-sm'])
    			->searchable(query: function ($query, $search) {
                    $searchWithoutZero = ltrim($search, '0');

                    $query->where(function ($query) use ($search, $searchWithoutZero) {
                        $query->where('service_no', 'like', "%{$search}%");

                        if ($searchWithoutZero !== $search) {
                            $query->orWhere('service_no', 'like', "%{$searchWithoutZero}%");
                        } else {
                            $query->orWhere('service_no', 'like', "%0{$search}%");
                        }
                    });
                })
    			->sortable()
    			->formatStateUsing(fn ($state) => $state && !str_starts_with($state, '0') ? '0' . $state : $state),
            TextColumn::make('reseller.reseller_short_name')->label('Reseller')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->wrap()
                ->hidden(auth()->user()->tenant_role !== "admin2")
                ->searchable(isGlobal:true),
            TextColumn::make('description')->label('Data Pool Name')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->searchable(isGlobal:true)
                ->sortable()
                ->default('Pending'),
            TextColumn::make('data_plan_id')->label('Data Pool Type')->enum([
                11139460 => 'MANUAL TOP-UP',
                11139459 => 'AUTO TOP-UP'
            ])
                ->extraAttributes(['class' => 'p-px text-sm'])
        		->searchable()
                ->default('Pending'),
            TextColumn::make('email_address_1')->label('Email #1')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->default('Pending')
                ->searchable(isGlobal:true),
            // TextColumn::make('status')->label('Status')->enum([
            //     0 => 'Opted-In Pending',
            //     1 => 'Opted-In',
            //     2 => 'Opted-Out Pending',
            //     3 => 'Opted-Out'
            // ]),
            TextColumn::make('active_services')
            ->getStateUsing(function (DataPool $record) {

                $mobile_service_count = MobileService::where('datapool_id', $record->id)->count();

                return $mobile_service_count;
            })
        ];
    }
}
