<?php

namespace App\Http\Livewire\Datapools\MobileServices;


use Livewire\Component;
use Filament\Tables\Contracts\HasTable;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Actions\Action;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Database\Eloquent\Relations\Relation;
use App\Models;
use App\Models\DataPool;
use App\Models\Reseller;
use Filament\Forms;
use App\Models\MobileService;
use App\Models\WholesalePackage;
use App\Models\WholesalePackageOption;
use Filament\Tables\Actions\BulkAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Session;
use Filament\Tables\Actions\EditAction;
use GuzzleHttp\Client;
use throwable;
use Filament\Notifications\Notification;
use App\Models\ServicesLog;

class ManageServiceDataLimits extends Component implements HasTable,HasForms
{
    use InteractsWithTable;
    use InteractsWithForms;

    public $tenant_id;

    public $datapool_id;
    public $destination_datapool_id;

    public $current_datapool;
    public $reseller_tenant_id;

    public function render()
    {
        return view('livewire.datapools.mobile-services.manage-service-data-limits');
    }

    public function mount($datapool_id): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        // Use the $datapool_id parameter to perform actions or retrieve data pool
        $this->datapool_id = $datapool_id;
    
   		$this->current_datapool = DataPool::find($this->datapool_id);

        //Set reseller tenant_id
        $reseller = Reseller::where('id', $this->current_datapool->reseller_id)->first();
        $this->reseller_tenant_id = $reseller->tenant_id;
    }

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
            TextColumn::make('wholesale_package_id')->label('W/S Package')
                ->getStateUsing(function (MobileService $record) {

                    $packageName = WholesalePackage::where('id', $record->wholesale_package_id)
                        ->value('wholesale_package_name');

                    return $packageName ?? 'N/A';
                })
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->searchable()
                ->sortable()
                ->default('N/A'),
            TextColumn::make('wholesale_package_option_id')->label('W/S Option')
                ->getStateUsing(function (MobileService $record) {

                    $packageName = WholesalePackageOption::where('id', $record->wholesale_package_option_id)
                        ->value('wholesale_package_option_name');

                    return $packageName ?? 'N/A';
                })
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->searchable()
                ->sortable()
                ->default('N/A'),
            TextColumn::make('service_status')->label('Status')->enum([
                0 => 'Active',
                1 => 'Stolen',
                2 => 'Terminated',
            ]),
            TextColumn::make('data_limit')->label('Data Limit (GB)')
                ->getStateUsing(function (MobileService $record) {
                    if($record->data_limit !== null)
                    {
                        $data_limit_GB = $record->data_limit / pow(1024, 3);
                        $data_limit_GB = number_format($data_limit_GB, 2, '.', '');

                        return $data_limit_GB;
                    }
                    else
                    {
                        return '-';
                    }

                })
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->default('N/A')
                ->searchable()
                ->sortable(),
            // TextColumn::make('data_quota')->label('Data Quota (GB)')
            //     ->getStateUsing(function (MobileService $record) {
            //         $data_quota_GB = $record->data_quota / pow(1024, 3);
            //         $data_quota_GB = number_format($data_quota_GB, 2, '.', '');

            //         return $data_quota_GB;
            //     })
            //     ->extraAttributes(['class' => 'p-px text-sm'])
            //     ->default('N/A')
            //     ->searchable()
            //     ->sortable()

        ];
    }

    protected function getTableActions(): array
    {
        return [
            EditAction::make('set_data_limit')
            ->label('Update Data Limit')
            ->color('success')
            ->icon('heroicon-o-pencil')
            ->hidden(fn ($record) => $record->status_in_datapool !== 1)
            ->successNotificationTitle('Data Limit Updated')
            ->action(function (MobileService $record, array $data): void {
                try
                {
                    //Limit In Bytes
                    $updated_data_limit_KB = $data['dataLimit']*1024*1024*1024;

                    $response = $this->updateDataLimitApiCall($record,$updated_data_limit_KB);

                    if($response != null)
                    {
                        if($response['errorCode'] === 0)
                        {
                            if ($response['orderDetails'][0]['success'])
                            {
                                $order_id = $response['orderDetails'][0]['orderId'];

								//Save in tenant DB if selected reseller is not admin2
                                if($this->reseller_tenant_id != "admin2")
                                {
                                    tenancy()->initialize($this->reseller_tenant_id);

                                    //Find tenant service on tenant db
                                    $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                    $tenant_service->update(['data_limit' => $updated_data_limit_KB,
                                    'notes' => $order_id]);
                                
                                 	//Add Trace Log in Tenant
                                    $tenant_service_log = new ServicesLog();
                                    $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                    $tenant_service_log->order_id = $tenant_service->order_id;
                                    $tenant_service_log->action = 'update service data limit';
                                    $tenant_service_log->octane_order_id = $order_id;
                                    $tenant_service_log->notes = 'set limit to '.$updated_data_limit_KB.' KB' ;
                                    $tenant_service_log->performed_by = auth()->user()->name;
                                    $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                    $tenant_service_log->save();
                                }

                                //Save in Admin Database always for any reseller
                                tenancy()->initialize("admin2");

                                //Find admin service on admin db
                                $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                $admin_service->update(['data_limit' => $updated_data_limit_KB,
                                                        'notes' => $order_id]);
                            
                                //Add Trace Log in Admin
                                $admin_service_log = new ServicesLog();
                                $admin_service_log->mobile_number = $admin_service->mobile_number;
                                $admin_service_log->order_id = $admin_service->order_id;
                                $admin_service_log->action = 'update service data limit';
                                $admin_service_log->octane_order_id = $order_id;
                                $admin_service_log->notes = 'set limit to '.$updated_data_limit_KB.' KB' ;
                                $admin_service_log->performed_by = auth()->user()->name;
                                $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                $admin_service_log->save();

                                Notification::make()
                                ->title('Data limit update request submitted')
                                ->success()
                                // ->actions([
                                //     Action::make('Ok')
                                //         ->button()
                                //         ->url(route('datapools.index'), shouldOpenInNewTab: false)
                                //     ])
                                ->persistent()
                                ->send();
                            }
                            else
                            {
                                Notification::make()
                                // ->title('An Error Has Been Occurred While Trying To Update Data Limit')
                                ->title('Error: Data limit update failed')
                                ->danger()
                                // ->actions([
                                //     Action::make('Ok')
                                //         ->button()
                                //         ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                                //     ])
                                ->persistent()
                                ->send();
                            }
                        }
                        else
                        {
                            Notification::make()
                            // ->title('An Error Has Been Occurred While Trying To Update Data Limit')
                            ->title('Error: Data limit update failed')
                            ->danger()
                            // ->actions([
                            //     Action::make('Ok')
                            //         ->button()
                            //         ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                            //     ])
                            ->persistent()
                            ->send();
                        }
                    }
                    else
                    {
                        Notification::make()
                        // ->title('An Error Has Been Occurred While Trying To Update Data Limit')
                        ->title('Error: Data limit update failed')
                        ->danger()
                        // ->actions([
                        //     Action::make('Ok')
                        //         ->button()
                        //         ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                        //     ])
                        ->persistent()
                        ->send();
                    }

                }
                catch(Throwable $e)
                {
                //dd($e);
                    Notification::make()
                    // ->title('An Error Has Been Occurred While Trying To Update Data Limit')
                    ->title('Error: Exception error updating Data Limit')
                    ->danger()
                    // ->actions([
                    //     Action::make('Ok')
                    //         ->button()
                    //         ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                    //     ])
                    ->persistent()
                    ->send();
                }

            })
            ->form([
                Forms\Components\TextInput::make('dataLimit')
                    ->label('New Data Limit (GB)')
                    ->required(),
            ])
            //->requiresConfirmation()
            ->modalHeading('New Data Limit (GB)')
            ->modalButton('Update')
        ];
    }

    public function updateDataLimitApiCall($service,$data_limit)
    {
        try
        {
            $username   = env('OCTANE_USERNAME');
            $password   = env('OCTANE_PASSWORD');
            $cust_no    = env('OCTANE_DEFAULT_CUSTNO');
            $lineseq_no = $service->lineSeqNo;

            $client = new Client();

            $apiUrl = env('OCTANE_BASE_URL').'/api/v1/datapool/modify-consumer-data-limit';

            $requestData = [
                'consumerServices' => [
                    [
                        'custNo' => $cust_no,
                        'lineSeqNo' => $lineseq_no,
                        'dataLimit' => $data_limit
                    ]
                ]
            ];

            $response = $client->post($apiUrl, [
                'json' => $requestData,
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'auth' => [$username, $password],
            ]);

            if ($response->getStatusCode() == 200)
            {
                $responseData = $response->getBody()->getContents();
                $data = json_decode($responseData, true);

                if($data != null)
                {
                    return $data;
                }
            }
        }
        catch(Throwable $e)
        {
            $data = null;
        }

        return $data;
    }

}

