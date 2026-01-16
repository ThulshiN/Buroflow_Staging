<?php

namespace App\Http\Livewire\Datapools\MobileServices;

use Livewire\Component;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Actions\BulkAction;
use Illuminate\Database\Eloquent\Collection;
use Filament\Tables\Concerns\InteractsWithTable;
use Illuminate\Database\Eloquent\Relations\Relation;
use App\Models;
use App\Models\MobileService;
use App\Models\DataPool;
use App\Http\Requests\ChangeRatePlanOfServiceRequest;
use App\Http\Requests\AddServicesToPoolRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use throwable;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms;
use App\Models\WholesalePackageOption;
use App\Models\WholesalePackage;
use App\Models\RetailPackage;
use App\Models\RetailPackageOption;
use App\Models\Reseller;
use SimpleXMLElement;
use App\Models\VendorProduct;
use App\Models\OctaneOrders;
use Carbon\Carbon;
use App\Models\ServicesLog;
use Illuminate\Support\Facades\Http;


class AddNewServicesList extends Component implements HasTable
{
    use InteractsWithTable;
    use InteractsWithForms;

    public $tenant_id;
    public $datapool_id;
    public $reseller_id;
    public $is_Retail_Billing;


    protected $soapWrapper;
    public $current_date_ymd;
    public $current_date_dmy;

    public $match_retail_package_ids = [];
    public $mobile_plan_id;

    public $reseller_tenant_id;
    public $current_datapool;

    public function mount($datapool_id): void
    {
        //Get Tenant ID
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        //Set Datapool ID & Fetch Reseller ID on any tenant
        $this->datapool_id = $datapool_id;
        $this->current_datapool = DataPool::find($datapool_id);

        //Set Reseller ID
        $this->reseller_id =  $this->current_datapool->reseller_id;

        $this->current_date_ymd = now()->format('Y-m-d');
        $this->current_date_dmy = now()->format('d-m-Y');

        //Identify whether current Reseller doing Retail Billing
        $reseller = Reseller::where('id',$this->reseller_id)->first();
        if ($reseller !== null)
        {
            //Set reseller tenant_id
            $reseller = Reseller::where('id', $this->reseller_id)->first();
            $this->reseller_tenant_id = $reseller->tenant_id;

            //Identify whether current Reseller doing Retail Billing
            $this->is_Retail_Billing = $reseller->retail_billing;
        
        }
    }

    public function render()
    {
        return view('livewire.datapools.mobile-services.add-new-services-list');
    }

    protected function getTableQuery(): Builder|Relation
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        $tenant = $this->tenant_id;
        tenancy()->initialize($tenant);
        $mobile_services_to_be_added = MobileService::whereNull('datapool_id')
                                                    ->whereNull('background_job_status')
                                                    ->where('reseller_id',$this->reseller_id)
                                                    ->where('service_status','Active')
                                                    ->orderBy('created_at', 'DESC');

        return $mobile_services_to_be_added;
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
            TextColumn::make('data_quota')->label('Quota (GB)')
                ->getStateUsing(function (MobileService $record) {
                    $data_quota_GB = $record->data_quota / pow(1024, 3);
                    $data_quota_GB = number_format($data_quota_GB, 2, '.', '');

                    return $data_quota_GB;
                })
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->default('N/A')
                ->searchable()
                ->sortable()
        ];
    }

    protected function getTableActions(): array
    {
        return [
            Action::make('add_to_pool')
            ->label('Add To Pool')
            ->color('success')
            ->icon('heroicon-s-plus-circle')
            ->action(function (MobileService $record, array $data){
                try
                {
                    $datapoolAvailability = $this->checkLimit($this->current_datapool);
                    if($datapoolAvailability >=300){
                        Notification::make()
                                ->title('Error: Data pool limit exceeded.')
                                ->danger()
                                ->persistent()
                                ->send();
                        return;
                    } 
                    //Get Wholsale/Retail Package & Option
                    $wholesale_package_id        = $data['wholesale_package'];
                    $wholesale_package_option_id = $data['wholesale_option'];
                   // $retail_package_id           = $data['retail_package'];
                    // $retail_package_option_id    = $data['retail_option'];
                    $retail_package_id = isset($data['retail_package']) ? $data['retail_package'] : null;
                    $retail_package_option_id = isset($data['retail_option']) ? $data['retail_option'] : null;
                    $effective_date              = $data['effective_date'];

                    //Set Effective Date
                    if($effective_date !== null)
                    {
                        if($effective_date == 'immediate')
                        {
                            $effective_date_dmy = $this->current_date_dmy;
                            $effective_date_ymd = $this->current_date_ymd;

                        }
                        else
                        {
                            $currentDate = Carbon::now();
                            $currentDayOfMonth = $currentDate->day;

                            if ($currentDayOfMonth >= 27)
                            {
                                $effectiveDate = $currentDate->addMonthNoOverflow()->startOfMonth()->addDays(26);
                            }
                            else
                            {
                                $effectiveDate = $currentDate->startOfMonth()->addDays(26);
                            }

                            $effective_date_dmy = $effectiveDate->format('d-m-Y');

                            $effective_date_ymd = $effectiveDate->format('Y-m-d');
                        }
                    }

                    $wholesalePackageOption = WholesalePackageOption::find($wholesale_package_option_id);

                    if($wholesalePackageOption != null && $effective_date_dmy !== null && $effective_date_ymd != null)
                    {
                        $vendorProduct = $wholesalePackageOption->getVendor($wholesalePackageOption->vendor_inventory_id);

                        if($vendorProduct != null)
                        {
                            //Get Vendor Product Code
                            $vendor_product_code = $vendorProduct->vendor_product_code;

                            if($vendor_product_code != null)
                            {
                                if($vendorProduct->id != $record->vendor_product_id)
                                {
                                    //Find new Packages
                                    $wholesalePackage = WholesalePackage::find($wholesale_package_id);
                                    $wholesalePackageOption = WholesalePackageOption::find($wholesale_package_option_id);
                                    $retailPackage = RetailPackage::find($retail_package_id);
                                    $retailPackageOption = RetailPackageOption::find($retail_package_option_id);
                                
                                    //Find Existing Plans
                                    $existingWholesalePackage = WholesalePackage::find($record->wholesale_package_id);
                                    $existingWholesalePackageOption = WholesalePackageOption::find($record->wholesale_package_option_id);
                                    if(isset($record->retail_package_id)){
                                        $existingRetailPackage = RetailPackage::find($record->retail_package_id);
                                    }
                                    if(isset($record->retail_package_option_id)){
                                        $existingRetailPackageOption = RetailPackageOption::find($record->retail_package_option_id);
                                    }

                                    //Change Plan Request
                                    $curl = curl_init();
                                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                                <soapenv:Header/>
                                                <soapenv:Body>
                                                <ord:orderCreate>
                                                    <login>
                                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                                    </login>
                                                    <createRequest>
                                                        <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                                        <orderType>SRVC_ORD</orderType>
                                                        <orderAction>CHANGE_WME_PLAN</orderAction>
                                                        <orderItems>
                                                            <wmeModifyPlanReqItem>
                                                            <lineSeqNo>'.$record->lineSeqNo.'</lineSeqNo>
                                                            <planno>'.$vendor_product_code.'</planno>
                                                            <custReqDate>'.$effective_date_dmy.'</custReqDate>
                                                            </wmeModifyPlanReqItem>
                                                        </orderItems>
                                                    </createRequest>
                                                </ord:orderCreate>
                                                </soapenv:Body>
                                            </soapenv:Envelope>';

                                    curl_setopt_array($curl, array(
                                            CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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
                                        $errorCode = (string) $element->errorCode;
                                        if ($errorCode === "0")
                                        {
                                            $order_id = (string) $element->orderId;

                                            //Save in tenant DB if selected reseller is not admin2
                                            if($this->reseller_tenant_id != "admin2")
                                            {
                                                tenancy()->initialize($this->reseller_tenant_id);

                                                //Set reseller id to 1 as this is tenant db
                                                $reseller_id = 1;

                                                //Find Datapool in tenant db
                                                $tenant_datapool = DataPool::where('datapool_id',$this->current_datapool->datapool_id)->first();

                                                //Find tenant service on tenant db
                                                $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                $tenant_service->update(['background_job_status'   => 'Change-Plan-Pending-Add-Pending',
                                                                'background_job_datapool_id'       => $tenant_datapool->id,
                                                                'background_job_order_id'          => $order_id
                                                            /* We Do not Need these all fields in tenant as admin will handle the package change & add to pool
                                                                'background_job_order_id' => $order_id,
                                                                'background_vendor_product_code' => $vendor_product_code,
                                                                'background_wholesale_package_id' => $wholesale_package_id,
                                                                'background_wholesale_package_option_id' => $wholesale_package_option_id,
                                                                'background_retail_package_id' => $retail_package_id,
                                                                'background_retail_package_option_id' => $retail_package_option_id
                                                            */
                                                ]);
                                            
                                                //Add Trace Log in Tenant
                                                $tenant_service_log = new ServicesLog();
                                                $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                                $tenant_service_log->order_id = $tenant_service->order_id;
                                                $tenant_service_log->action = 'add service to pool';
                                                $tenant_service_log->octane_order_id = $order_id;
                                                $tenant_service_log->notes = 'To datapool id :'.$tenant_datapool->datapool_id;
                                                $tenant_service_log->performed_by = auth()->user()->name;
                                                $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                $tenant_service_log->save();
                                            }

                                            //Save in Admin Database always for any reseller
                                            tenancy()->initialize("admin2");

                                            if($this->tenant_id != 'admin2') //From Other Tenant
                                            {
                                                $admin_datapool = DataPool::where('datapool_id',$this->current_datapool->datapool_id)->first();
                                                $admin_datapool_id = $admin_datapool->id;
                                            }
                                            else  //From Admin Tenant
                                            {
                                                $admin_datapool_id = $this->datapool_id;
                                            }

                                            //Find admin service on admin db
                                            $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                            //Set Update Service Action Background Job
    										// $metadata = [
    										// "wholesale_package_id" => isset($wholesalePackage) ? $wholesalePackage->wholesale_package_code : null,
    										// "wholesale_package_option_id" => isset($wholesalePackageOption) ? $wholesalePackageOption->wholesale_package_option_code : null,
    										// "retail_package_id" => isset($retailPackage) ? $retailPackage->retail_package_code : null,
    										// "retail_package_option_id" =>isset($retailPackageOption) ? $retailPackageOption->retail_package_option_code : null,
    										// "effective_date" =>isset($effective_date) ? $effective_date : "anniversary_date",
    										// ];
    										// 
    										
                                        	$metadata = [
                                                "wholesale_package_id" => isset($wholesalePackage) ? $wholesalePackage->wholesale_package_code : $existingWholesalePackage->wholesale_package_option_code,
                                                "wholesale_package_option_id" => isset($wholesalePackageOption) ? $wholesalePackageOption->wholesale_package_option_code : $existingWholesalePackageOption->wholesale_package_option_code,
                                                "retail_package_id" => $retailPackage != null ? $retailPackage->retail_package_code : null,
                                                "retail_package_option_id" => $retailPackageOption != null ? $retailPackageOption->retail_package_option_code : null,
                                                "effective_date" =>isset($effective_date) ? $effective_date : "anniversary_date",
                                            ];
                                        
                                            // Convert array to JSON
                                            $json = json_encode($metadata);

                                            // Encode JSON to Base64
                                            $base64MetaData = base64_encode($json);
                                            $octane_order = new OctaneOrders();
                                            $octane_order->service_id = $admin_service->mobile_service_id;
                                            $octane_order->octane_order_id = $order_id;
                                            $octane_order->action_type = 'service-plan-change';
                                            $octane_order->status = 'pending';
                                            $octane_order->attempt = 0;
                                            $octane_order->metadata = $base64MetaData;
                                            $octane_order->save();

                                            $admin_service->update(['background_job_status' => 'Change-Plan-Pending-Add-Pending',
                                                            'background_job_datapool_id' => $admin_datapool_id,
                                                            'background_job_order_id' => $order_id
                                                        /* We Do not Need these all fields as the package change logic will handle package change
                                                            'background_vendor_product_code' => $vendor_product_code,
                                                            'background_wholesale_package_id' => $wholesale_package_id,
                                                            'background_wholesale_package_option_id' => $wholesale_package_option_id,
                                                            'background_retail_package_id' => $retail_package_id,
                                                            'background_retail_package_option_id' => $retail_package_option_id
                                                        */
                                            ]);
                                        
                                            //Add Trace Log in Admin
                                            $admin_service_log = new ServicesLog();
                                            $admin_service_log->mobile_number = $admin_service->mobile_number;
                                            $admin_service_log->order_id = $admin_service->order_id;
                                            $admin_service_log->action = 'add service to pool';
                                            $admin_service_log->octane_order_id = $order_id;
                                            $admin_service_log->notes = 'To datapool id :'.$this->current_datapool->datapool_id;
                                            $admin_service_log->performed_by = auth()->user()->name;
                                            $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                            $admin_service_log->save();


                                            // Show success messages
                                            Notification::make()
                                            ->title('Service add request submitted')
                                            ->body('Service will be added within appoximately 30 mins')
                                            ->success()
                                            ->persistent()
                                            ->send();

                                            return redirect()->to('/datapools/' . $this->datapool_id);
                                        }
                                        else
                                        {
                                            Notification::make()
                                            ->title('Error: Service add failed')
                                            ->danger()
                                            ->persistent()
                                            ->send();
                                        }
                                    }

                                }
                                else
                                {
                                    $datapool = DataPool::find($this->datapool_id);

                                    if($datapool != null)
                                    {
                                        //Add Consumers to Pool Directly
                                        $curl = curl_init();
                                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                                    <soapenv:Header/>
                                                    <soapenv:Body>
                                                    <ord:orderCreateBulk>
                                                        <!--Optional:-->
                                                        <login>
                                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                                        </login>
                                                        <!--Optional:-->
                                                        <orders>
                                                            <!--Zero or more repetitions:-->
                                                            <orderCreate>
                                                                <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                                                <orderType>SRVC_ORD</orderType>
                                                                <orderAction>WME_OPT_IN_CONSUMER</orderAction>
                                                                <custReqDate>'.$effective_date_ymd.'</custReqDate>
                                                                <orderItems>
                                                                <WmeOptInConsumerReqItem>
                                                                    <providerId>'.$datapool->datapool_id.'</providerId>
                                                                    <serviceNumber>'.$record->mobile_number.'</serviceNumber>
                                                                    </WmeOptInConsumerReqItem>
                                                                    </orderItems>
                                                            </orderCreate>
                                                        </orders>
                                                    </ord:orderCreateBulk>
                                                    </soapenv:Body>
                                                </soapenv:Envelope>';

                                        curl_setopt_array($curl, array(
                                                CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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

                                        // Register namespaces
                                        $xml->registerXPathNamespace('S', 'http://schemas.xmlsoap.org/soap/envelope/');
                                        $xml->registerXPathNamespace('ns2', 'http://order.frontend.ws.utilibill.com.au/');

                                        // Use XPath to select the relevant node
                                        $xpath = $xml->xpath('//ns2:orderCreateBulkResponse');

                                        foreach ($xpath as $element)
                                        {
                                            $errorCode = (string) $element->ordersCreateResponse->orderResponse->errorCode;

                                            if ($errorCode === "0")
                                            {
                                                $order_id = (string) $element->ordersCreateResponse->orderResponse->orderId;

                                                //Save in tenant DB if selected reseller is not admin2
                                                if($this->reseller_tenant_id != "admin2")
                                                {
                                                    tenancy()->initialize($this->reseller_tenant_id);

                                                    //Find Datapool in tenant db
                                                    $tenant_datapool = DataPool::where('datapool_id',$this->current_datapool->datapool_id)->first();

                                                    //Find tenant service on tenant db
                                                    $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                    $tenant_service->update(['datapool_id' => $tenant_datapool->id,
                                                                'notes' => $order_id,
                                                                'status_in_datapool' => 0,
                                                                // 'wholesale_package_id' => $wholesale_package_id,
                                                                // 'wholesale_package_option_id' => $wholesale_package_option_id,
                                                                // 'retail_package_id' => $retail_package_id,
                                                                // 'retail_package_option_id' => $retail_package_option_id,
                                                    ]);
                                                
                                                

                                                    //Add Trace Log in Tenant
                                                    $tenant_service_log = new ServicesLog();
                                                    $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                                    $tenant_service_log->order_id = $tenant_service->order_id;
                                                    $tenant_service_log->action = 'add service to pool';
                                                    $tenant_service_log->octane_order_id = $order_id;
                                                    $tenant_service_log->notes = 'To datapool id :'.$tenant_datapool->datapool_id;
                                                    $tenant_service_log->performed_by = auth()->user()->name;
                                                    $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                    $tenant_service_log->save();
                                                }

                                                //Save in Admin Database always for any reseller
                                                tenancy()->initialize("admin2");

                                                if($this->tenant_id != 'admin2') //From Other Tenant
                                                {
                                                    $admin_datapool = DataPool::where('datapool_id',$this->current_datapool->datapool_id)->first();
                                                    $admin_datapool_id = $admin_datapool->id;
                                                }
                                                else  //From Admin Tenant
                                                {
                                                    $admin_datapool_id = $this->datapool_id;
                                                }

                                                //Find admin service on admin db
                                                $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                $admin_service->update(['datapool_id' => $admin_datapool_id,
                                                                'notes' => $order_id,
                                                                'status_in_datapool' => 0,
                                                                // 'wholesale_package_id' => $wholesale_package_id,
                                                                // 'wholesale_package_option_id' => $wholesale_package_option_id,
                                                                // 'retail_package_id' => $retail_package_id,
                                                                // 'retail_package_option_id' => $retail_package_option_id,
                                                                ]);
                                            
                                                //Add Trace Log in Admin
                                                $admin_service_log = new ServicesLog();
                                                $admin_service_log->mobile_number = $admin_service->mobile_number;
                                                $admin_service_log->order_id = $admin_service->order_id;
                                                $admin_service_log->action = 'add service to pool';
                                                $admin_service_log->octane_order_id = $order_id;
                                                $admin_service_log->notes = 'To datapool id :'.$this->current_datapool->datapool_id;
                                                $admin_service_log->performed_by = auth()->user()->name;
                                                $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                $admin_service_log->save();

                                                if($effective_date == 'immediate')
                                                {
                                                    // Show success messages
                                                    Notification::make()
                                                    ->title('Service add request submitted')
                                                    ->body('Service will be added within appoximately 15 mins')
                                                    ->success()
                                                    ->persistent()
                                                    ->send();
                                                }
                                                else
                                                {
                                                    // Show success messages
                                                    Notification::make()
                                                    ->title('Service add request submitted')
                                                    ->body('Service will be added on pool refresh')
                                                    ->success()
                                                    ->persistent()
                                                    ->send();
                                                }

                                                return redirect()->to('/datapools/' . $this->datapool_id);
                                            }
                                            else
                                            {
                                                Notification::make()
                                                ->title('Error: Service add failed')
                                                ->danger()
                                                ->persistent()
                                                ->send();
                                            }
                                        }
                                    }
                                    else
                                    {
                                        Notification::make()
                                        ->title('Error: Fetch for Data Pool add service failed')
                                        ->danger()
                                        ->persistent()
                                        ->send();
                                    }

                                }

                            }
                            else
                            {
                                Notification::make()
                                ->title('Error: Fetch for Vendor Product Code failed')
                                ->danger()
                                ->persistent()
                                ->send();
                            }
                        }
                        else
                        {
                            Notification::make()
                            ->title('Error: Fetch for Vendor Product Code failed')
                            ->danger()
                            ->persistent()
                            ->send();
                        }
                    }
                    else
                    {
                        Notification::make()
                        ->title('Error: Fetch for Wholesale Package failed')
                        ->danger()
                        ->persistent()
                        ->send();
                    }

                }
                catch(Throwable $e)
                {
                dd($e);
                    Notification::make()
                    ->title('Error: Exception error adding service to Data Pool')
                    ->danger()
                    ->persistent()
                    ->send();
                }
            })

            ->modalHeading('Select Wholesale/Retail Package And Option')
                ->form([
                    Forms\Components\Select::make('effective_date')
                                    ->label("Effective Date")
                                    // ->reactive()
                                    // ->inline()
                                    ->default('anniversary_date')
                                    ->options([
                                        'immediate' => 'Immediate',
                                        'anniversary_date' => 'On Pool Refresh',
                                ]),
                    Forms\Components\Select::make('wholesale_package')
                    ->label('Wholesale Package')
                    ->options(
                        WholesalePackage::where('datapool',1)->where('reseller_id',$this->reseller_id)
                     		 ->where('status','active')      
                    		->pluck('wholesale_package_name', 'id')
                            ->toArray())
                    ->required()
                    ->searchable()
                    ->reactive()
                    ->afterStateUpdated(fn(callable $set) => $set('wholesale_option', null)),
                    Forms\Components\Select::make('wholesale_option')
                        ->label('Wholesale Option')
                        ->options(function (callable $get) {
                            $wholesalePackage = WholesalePackage::find($get('wholesale_package'));

                            if (!$wholesalePackage) {
                                return WholesalePackageOption::whereNotNull('wholesale_package_option_name')
                                    ->pluck('wholesale_package_option_name', 'id')
                                    ->toArray();
                            }

                            return $wholesalePackage->wholesalepackageoption->whereNotNull('wholesale_package_option_name')->pluck('wholesale_package_option_name', 'id')->toArray();
                        })
                        ->reactive()
                        ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleOptionSelectChange($state))
                        ->required()
                        ->searchable(),
                    Forms\Components\Select::make('retail_package')
                        ->label('Retail Package')
                        ->hidden($this->is_Retail_Billing === 'no')
                        ->required()
                        ->searchable()
                        ->reactive()
                        ->afterStateUpdated(fn(callable $set) => $set('retail_option', null))
                        ->options(function () {
                            return  RetailPackage::where('reseller_id',$this->reseller_id)->whereIn('id',$this->match_retail_package_ids)->pluck('retail_package_name','id');
                        }),
                    Forms\Components\Select::make('retail_option')
                        ->label('Retail Option')
                        ->hidden($this->is_Retail_Billing === 'no')
                        ->searchable()
                        ->options(function (callable $get) {
                            $retailPackage = RetailPackage::find($get('retail_package'));

                            if ($retailPackage !== null) {
                                return  RetailPackageOption::where('retail_package_id',$retailPackage->id)->where('vendor_inventory_id',$this->mobile_plan_id)->pluck('retail_package_option_name', 'id')->toArray();
                                //return RetailPackageOption::pluck('retail_package_option_name', 'id')->toArray();
                            }

                            //return $retailPackage->retailpackageoption->pluck('retail_package_option_name', 'id')->toArray();
                        })
                        ->required(),
                ])
            ->requiresConfirmation()
            ->modalHeading('Add Service')
            ->modalSubheading('Are you sure you\'d like to add this service to the pool?')
            ->modalButton('Yes')
        ];
    }

    public function onResellerWholesaleOptionSelectChange($state)
    {
        if($state != null){
            $wholesaleOption = WholesalePackageOption::find($state);
            // $wholesale_package_id = ->wholesale_package_id;
            // $wholesale_package = WholesalePackage::find($wholesale_package_id);
            $vendor_product = VendorProduct::find($wholesaleOption->vendor_inventory_id);
            $mobile_plan_name = $vendor_product->vendor_product_name;
            $this->mobile_plan_id = $vendor_product->id;

            $related_retail_package_options = RetailPackageOption::where('vendor_inventory_id',$vendor_product->id)->get();
            $map_retail_package_ids=[];
            $map_retail_package_option_ids=[];
            foreach($related_retail_package_options as $related_retail_package_option){
                $map_retail_package_ids[] = $related_retail_package_option->retail_package_id;
            }
            // $encode_id_array = json_encode($map_retail_package_ids);
            $this->match_retail_package_ids = $map_retail_package_ids;
            // dd($this->match_retail_package_ids);
            // public $match_retail_package_ids = [];
            // public $match_retail_package_option_ids = [];
            // $this->select_retail_package_id = $related_retail_package_option->retail_package_id;

        }
    }
    
	public function checkLimit($new_datapool)
    {
        $new_lineseq_no = $new_datapool->lineseq_no;

        $response = Http::withBasicAuth(env('OCTANE_USERNAME'), env('OCTANE_PASSWORD'))
            ->get(env('OCTANE_BASE_URL').'/api/v1/datapool', [
                'custno'    => env('OCTANE_DEFAULT_CUSTNO'),
                'lineseqno' => $new_lineseq_no
            ]);

        if ($response->ok()) {
            $responseData = $response->json();

            if($responseData['success'] == "true")
            {
                $countConsumers = $responseData['provider']['countConsumers'];
                return $countConsumers;
            }
        }
    }

}
