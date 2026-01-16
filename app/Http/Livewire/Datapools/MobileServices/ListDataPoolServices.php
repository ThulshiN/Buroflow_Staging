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
use Filament\Forms;
use App\Models\MobileService;
use App\Models\SelcommServiceOrder;
use Filament\Tables\Actions\BulkAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Session;
use GuzzleHttp\Client;
use App\Http\Requests\RemoveServicesFromPoolRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use Throwable;
use Filament\Notifications\Notification;
use App\Models\WholesalePackageOption;
use App\Models\WholesalePackage;
use App\Models\RetailPackage;
use App\Models\RetailPackageOption;
use App\Models\Reseller;
use Illuminate\Support\Facades\Http;
use Closure;
use Illuminate\Database\Eloquent\Model;
use SimpleXMLElement;
use App\Models\VendorProduct;
use Carbon\Carbon;
use App\Models\ServicesLog;

class ListDataPoolServices extends Component implements HasTable,HasForms
{
    use InteractsWithTable;
    use InteractsWithForms;

    public $tenant_id;

    public $datapool_id;
    public $destination_datapool_id;
    public $is_Retail_Billing;
    public $reseller_id;
    public $datapool;

    protected $soapWrapper;
    public $current_date_ymd;

    public $match_retail_package_ids =[];
    public $mobile_plan_id;

    public $new_wholesale_package;
    public $new_retail_package;
    public $new_wholesale_package_option;
    public $new_retail_package_option;
    public $new_vendor_product;

    public $reseller_tenant_id;

    public function render()
    {
        return view('livewire.datapools.mobile-services.list-data-pool-services');
    }

    public function mount($datapool_id): void
    {
        //Get Tenant ID
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        // Use the $datapool_id parameter to perform actions or retrieve data pool
        $this->datapool_id = $datapool_id;
        $this->datapool = DataPool::find($datapool_id);

         //Set Reseller ID
         $this->reseller_id = $this->datapool->reseller_id;

        $this->current_date_ymd = now()->format('Y-m-d');

        //Retrieve Reseller
        $reseller = Reseller::where('id',$this->datapool->reseller_id)->first();
        if ($reseller !== null)
        {
            $this->reseller_tenant_id = $reseller->tenant_id;
            $this->is_Retail_Billing = $reseller->retail_billing;
        }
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
            TextColumn::make('data_limit')->label('Data Limit(GB)')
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
            TextColumn::make('status_in_datapool')->label('Status')->enum([
                0 => 'OPT-IN PENDING',
                1 => 'OPTED-IN',
                2 => 'OPT-OUT PENDING',
                3 => 'OPTED-OUT',
                4 => 'N/A'
            ])
            ->getStateUsing(function (MobileService $record) {
                if($record->status_in_datapool == 0 || $record->status_in_datapool == 2)
                {
                    //Fetch Status In Datapool
                    $username = env('OCTANE_USERNAME');
                    $password = env('OCTANE_PASSWORD');

                    $response = Http::withBasicAuth($username, $password)
                                ->get(env('OCTANE_BASE_URL').'/api/v1/datapool', [
                                    'custno'    => env('OCTANE_DEFAULT_CUSTNO','445151'),
                                    'lineseqno' => $this->datapool->lineseq_no
                                ]);

                    if ($response->OK()) {
                        $responseData = $response->json();

                        if($responseData['success'] == "true")
                        {
                            // Fetching consumer data
                            if (isset($responseData['consumers']) && is_array($responseData['consumers']) && count($responseData['consumers']) > 0)
                            {
                                $consumers = $responseData['consumers'];
                                $dataPoolStatusConsumer = null;

                                foreach ($consumers as $consumer) {
                                    if ($consumer['lineseqno'] == $record->lineSeqNo) {
                                        $dataPoolStatusConsumer = $consumer['dataPoolStatus'];

                                        break;
                                    }
                                }

                                if ($dataPoolStatusConsumer !== null) {

                                    if($dataPoolStatusConsumer == "OPT-OUT PENDING")
                                    {
                                        $record->update(['status_in_datapool' => 2
                                                        ]);
                                    }
                                    else if($dataPoolStatusConsumer == "OPTED-IN")
                                    {
                                        $record->update(['status_in_datapool' => 1
                                                        ]);
                                    }

                                    else if($dataPoolStatusConsumer == "OPT-IN PENDING")
                                    {
                                        $record->update(['status_in_datapool' => 0
                                                        ]);
                                    }

                                    return $dataPoolStatusConsumer;
                                }
                                else
                                {
                                    return "PENDING";
                                }
                            }
                            else
                            {
                                return "N/A";
                            }
                        }
                        else
                        {
                            return "N/A";
                        }
                    }
                    else
                    {
                        return "N/A";
                    }
                }
                else if($record->status_in_datapool == 1)
                {
                    return 'OPTED-IN';
                }
                else
                {
                    return 'OPTED-OUT';
                }

            })

        ];
    }

    protected function getTableActions(): array
    {
        return [
            Action::make('remove_service')
            ->label('Remove')
            ->color('danger')
            ->icon('heroicon-o-trash')
            ->hidden(fn ($record) => $record->status_in_datapool !== 1)
            ->action(function (MobileService $record, array $data): void {
               try
                {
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


                            $effective_date_ymd = $effectiveDate->format('Y-m-d');
                        }
                    }

                    $wholesalePackageOption = WholesalePackageOption::find($wholesale_package_option_id);

                    if($wholesalePackageOption != null && $effective_date_ymd !== null)
                    {
                        $vendorProduct = $wholesalePackageOption->getVendor($wholesalePackageOption->vendor_inventory_id);

                        if($vendorProduct != null)
                        {
                            //Get Vendor Product Code
                            $vendor_product_code = $vendorProduct->vendor_product_code;

                            //Find Wholesale and Retail Packages Options with vendor Product
                            $this->new_wholesale_package        = WholesalePackage::find($wholesale_package_id);
                            $this->new_wholesale_package_option = WholesalePackageOption::find($wholesale_package_option_id);
                            $this->new_retail_package           = RetailPackage::find($retail_package_id);
                            $this->new_retail_package_option    = RetailPackageOption::find($retail_package_option_id);
                            $this->new_vendor_product           = $vendorProduct;

                            if($vendor_product_code != null)
                            {
                                if($vendorProduct->id != $record->vendor_product_id)
                                {
                                    //Remove Consumer from Pool
                                    $curl = curl_init();
                                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                                <soapenv:Header/>
                                                <soapenv:Body>
                                                <ord:orderCreateBulk>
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
                                                                <orderAction>WME_OPT_OUT_CONSUMER</orderAction>
                                                                <custReqDate>'.$effective_date_ymd.'</custReqDate>
                                                                <orderItems>
                                                                    <WmeOptOutConsumerReqItem>
                                                                        <serviceNumber>'.$record->mobile_number.'</serviceNumber>
                                                                    </WmeOptOutConsumerReqItem>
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

                                    // Use the registered namespace prefixes in the XPath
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
                                                $tenant_datapool = DataPool::where('datapool_id',$this->datapool->datapool_id)->first();

                                                //Find tenant service on tenant db
                                                $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                $tenant_service->update([
                                                    'notes' => $order_id,
                                                    'status_in_datapool' => 2,
                                                    'background_job_status' => 'Remove-Pending-Change-Plan-Pending',
                                                    'background_job_order_id' => $order_id

                                                /* We dont need these as we handle thsese in admin side
                                                    'background_vendor_product_code' => $vendor_product_code,
                                                    'background_wholesale_package_id' =>$wholesale_package_id,
                                                    'background_wholesale_package_option_id' => $wholesale_package_option_id,
                                                    'background_retail_package_id' =>$retail_package_id,
                                                    'background_retail_package_option_id' =>$retail_package_option_id,
                                                    'background_vendor_product_id' => $vendorProduct->id,
                                                    'background_effective_date' => $effective_date
                                                */
                                                ]);
                                            
                                                //Add Trace Log in Tenant
                                                $tenant_service_log = new ServicesLog();
                                                $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                                $tenant_service_log->order_id = $tenant_service->order_id;
                                                $tenant_service_log->action = 'remove service from pool';
                                                $tenant_service_log->octane_order_id = $order_id;
                                                $tenant_service_log->notes = 'From datapool id :'.$this->datapool->datapool_id.' - '.$effective_date;
                                                $tenant_service_log->performed_by = auth()->user()->name;
                                                $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                $tenant_service_log->save();
                                            }

                                            //Save in Admin Database always for any reseller
                                            tenancy()->initialize("admin2");

                                            //Find wholesale and retail packages and options in admin db
                                            $admin_new_wholesale_package        = WholesalePackage::where('wholesale_package_code',$this->new_wholesale_package->wholesale_package_code)->first();
                                            $admin_new_wholesale_package_option = WholesalePackageOption::where('wholesale_package_id', $admin_new_wholesale_package->id)
                                                                                    ->where('wholesale_package_option_code',  $this->new_wholesale_package_option->wholesale_package_option_code)
                                                                                    ->first();

                                            if($this->new_retail_package != null)
                                            {
                                                $admin_new_retail_package         = RetailPackage::where('retail_package_code',$this->new_retail_package->retail_package_code)->first();
                                            }

                                            if($this->new_retail_package_option != null && $admin_new_retail_package != null)
                                            {
                                                $admin__new_retail_package_option = RetailPackageOption::where('retail_package_id', $admin_new_retail_package->id)
                                                                                    ->where('retail_package_option_code',  $this->new_retail_package_option->retail_package_option_code)
                                                                                    ->first();
                                            }

                                            $admin_new_vendor_product         = VendorProduct::where('vendor_product_code',$this->new_vendor_product->vendor_product_code)->first();

                                            //Find admin service on admin db
                                            $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                            $admin_service->update([
                                                                'notes' => $order_id,
                                                                'status_in_datapool' => 2,
                                                                'background_job_status' => 'Remove-Pending-Change-Plan-Pending',
                                                                'background_job_order_id' => $order_id,
                                                                'background_vendor_product_code' => $admin_new_vendor_product->vendor_product_code,
                                                                'background_wholesale_package_id' =>$admin_new_wholesale_package->id,
                                                                'background_wholesale_package_option_id' => $admin_new_wholesale_package_option->id,
                                                                // 'background_retail_package_id' => $admin_new_retail_package->id,
                                                                // 'background_retail_package_option_id' =>$admin__new_retail_package_option->id,
                                            					'background_retail_package_id' => isset($admin_new_retail_package) ? $admin_new_retail_package->id : null,
                                                                'background_retail_package_option_id' => isset($admin__new_retail_package_option) ? $admin__new_retail_package_option->id : null,
                                                            	'background_effective_date' => $effective_date
                                                            ]);
                                        
                                        	//Add Trace Log in Admin
                                            $admin_service_log = new ServicesLog();
                                            $admin_service_log->mobile_number = $admin_service->mobile_number;
                                            $admin_service_log->order_id = $admin_service->order_id;
                                            $admin_service_log->action = 'remove service from pool';
                                            $admin_service_log->octane_order_id = $order_id;
                                            $admin_service_log->notes = 'From datapool id :'.$this->datapool->datapool_id.' - '.$effective_date;
                                            $admin_service_log->performed_by = auth()->user()->name;
                                            $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                            $admin_service_log->save();

                                            if($effective_date == 'immediate')
                                            {
                                                Notification::make()
                                                ->title('Remove service request submitted')
                                                ->success()
                                                ->body('Service will be removed within aproximately 30 mins')
                                                ->persistent()
                                                ->send();
                                            }
                                            else
                                            {
                                                Notification::make()
                                                ->title('Remove service request submitted')
                                                ->success()
                                                ->body('Service will be removed on pool refresh')
                                                ->persistent()
                                                ->send();
                                            }

                                        }
                                        else
                                        {
                                            Notification::make()
                                            ->title('Error: Remove service failed')
                                            ->danger()
                                            ->persistent()
                                            ->send();
                                        }
                                    }
                                }
                                else
                                {
                                    //Remove Consumer from Pool Directly
                                    $curl = curl_init();
                                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                                <soapenv:Header/>
                                                <soapenv:Body>
                                                <ord:orderCreateBulk>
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
                                                                <orderAction>WME_OPT_OUT_CONSUMER</orderAction>
                                                                <custReqDate>'.$effective_date_ymd.'</custReqDate>
                                                                <orderItems>
                                                                    <WmeOptOutConsumerReqItem>
                                                                        <serviceNumber>'.$record->mobile_number.'</serviceNumber>
                                                                    </WmeOptOutConsumerReqItem>
                                                                </orderItems>
                                                        </orderCreate>
                                                    </orders>
                                                </ord:orderCreateBulk>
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

                                    // Register namespaces
                                    $xml->registerXPathNamespace('S', 'http://schemas.xmlsoap.org/soap/envelope/');
                                    $xml->registerXPathNamespace('ns2', 'http://order.frontend.ws.utilibill.com.au/');

                                    // Use the registered namespace prefixes in the XPath
                                    $xpath = $xml->xpath('//ns2:orderCreateBulkResponse');

                                    foreach ($xpath as $element)
                                    {
                                        $errorCode = (string) $element->ordersCreateResponse->orderResponse->errorCode;

                                        if ($errorCode === "0") {
                                            $order_id = (string) $element->ordersCreateResponse->orderResponse->orderId;

                                            if($this->reseller_tenant_id != "admin2")
                                            {
                                                tenancy()->initialize($this->reseller_tenant_id);

                                                //Find tenant service on tenant db
                                                $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                $tenant_service->update([
                                                    'notes' => $order_id,
                                                    'status_in_datapool' => 2,
                                                    'background_job_status' => 'Remove-Pending',
                                                    'background_job_order_id' => $order_id,
                                                /* We Do not this in tenant as we handle those in admin and copy to tenant in background job
                                                    'background_wholesale_package_id' =>$wholesale_package_id,
                                                    'background_wholesale_package_option_id' => $wholesale_package_option_id,
                                                    'background_retail_package_id' =>$retail_package_id,
                                                    'background_retail_package_option_id' =>$retail_package_option_id,
                                                    'background_vendor_product_id' => $vendorProduct->id
                                                */
                                                ]);
                                            
                                            	//Add Trace Log in Tenant
                                                $tenant_service_log = new ServicesLog();
                                                $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                                $tenant_service_log->order_id = $tenant_service->order_id;
                                                $tenant_service_log->action = 'remove service from pool';
                                                $tenant_service_log->octane_order_id = $order_id;
                                                $tenant_service_log->notes = 'From datapool id :'.$this->datapool->datapool_id;
                                                $tenant_service_log->performed_by = auth()->user()->name;
                                                $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                $tenant_service_log->save();

                                            }

                                            //Save in Admin Database always for any reseller
                                            tenancy()->initialize("admin2");

                                            //Find admin service on admin db
                                            $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                            $admin_service->update([
                                                                'notes' => $order_id,
                                                                'status_in_datapool' => 2,
                                                                'background_job_status' => 'Remove-Pending',
                                                                'background_job_order_id' => $order_id,
                                                                // 'background_wholesale_package_id' =>$wholesale_package_id,
                                                                // 'background_wholesale_package_option_id' => $wholesale_package_option_id,
                                                                // 'background_retail_package_id' =>$retail_package_id,
                                                                // 'background_retail_package_option_id' =>$retail_package_option_id,
                                                                // 'background_vendor_product_id' => $vendorProduct->id
                                                            ]);
                                        
                                            //Add Trace Log in Admin
                                            $admin_service_log = new ServicesLog();
                                            $admin_service_log->mobile_number = $admin_service->mobile_number;
                                            $admin_service_log->order_id = $admin_service->order_id;
                                            $admin_service_log->action = 'remove service from pool';
                                            $admin_service_log->octane_order_id = $order_id;
                                            $admin_service_log->notes = 'From datapool id :'.$this->datapool->datapool_id;
                                            $admin_service_log->performed_by = auth()->user()->name;
                                            $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                            $admin_service_log->save();

                                            if($effective_date == 'immediate')
                                            {
                                                Notification::make()
                                                ->title('Remove service request submitted')
                                                ->success()
                                                ->body('Service will be removed within aproximately 15 mins')
                                                ->persistent()
                                                ->send();
                                            }
                                            else
                                            {
                                                Notification::make()
                                                ->title('Remove service request submitted')
                                                ->success()
                                                ->body('Service will be removed on pool refresh')
                                                ->persistent()
                                                ->send();
                                            }

                                        }
                                        else
                                        {
                                            Notification::make()
                                            ->title('Error: Remove service failed')
                                            ->danger()
                                            ->persistent()
                                            ->send();
                                        }
                                    }
                                }
                            }

                        }
                    }

                }
                catch(Throwable $e)
                {
                //dd($e);
                    Notification::make()
                    ->title('Error: Exception error removing service from Data Pool')
                    ->danger()
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('Ok')
                            ->button()
                            ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                        ])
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
                        WholesalePackage::where('datapool',0)->where('reseller_id',$this->reseller_id)
                             ->where('status','active')
                            ->pluck('wholesale_package_name', 'id')
                            ->toArray())
                    ->required()
                    ->searchable()
                    ->reactive()
                    ->afterStateUpdated(fn(callable $set) => $set('wholesale_option', null)),
                    Forms\Components\Select::make('wholesale_option')
                        ->label('Wholesale Option')
                        ->searchable()
                        ->options(function (callable $get) {
                            $wholesalePackage = WholesalePackage::find($get('wholesale_package'));

                            if (!$wholesalePackage) {
                                return WholesalePackageOption::pluck('wholesale_package_option_name', 'id')->toArray();
                            }

                            return $wholesalePackage->wholesalepackageoption->pluck('wholesale_package_option_name', 'id')->toArray();
                        })
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleOptionSelectChange($state)),
                    Forms\Components\Select::make('retail_package')
                        ->label('Retail Package')
                        // ->hidden(!$this->is_Retail_Billing)
                		// ->hidden(function(MobileService $record){
                		// $reseller = Reseller::select('retail_billing')
                		// ->where('id', $record->reseller_id)
                		// ->first();
                		// return $reseller->retail_billing === 'no';
                		// })
                        ->hidden($this->is_Retail_Billing === 'no')
                        ->searchable()
                        ->options(function () {
                            return  RetailPackage::where('reseller_id',$this->reseller_id)->whereIn('id',$this->match_retail_package_ids)->pluck('retail_package_name','id');
                        })
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(fn(callable $set) => $set('retail_option', null)),
                    Forms\Components\Select::make('retail_option')
                        ->label('Retail Option')
                        ->searchable()
                		// ->hidden(function(MobileService $record){
                		// $reseller = Reseller::select('retail_billing')
                		// ->where('id', $record->reseller_id)
                		// ->first();
                		// return $reseller->retail_billing === 'no';
                		// })
                        ->hidden($this->is_Retail_Billing === 'no')
                       // ->hidden(!$this->is_Retail_Billing)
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
            ->modalHeading('Remove Service')
            ->modalSubheading('Are you sure you\'d like to remove this service from this pool?')
            ->modalButton('Yes')
             ,
            Action::make('transfer_service')
            ->label('Transfer')
            ->icon('heroicon-o-arrow-left')
            ->hidden(fn ($record) => $record->status_in_datapool !== 1)
            ->action(function (MobileService $record,array $data): void {
                try
                {
                    //Find Current Datapool
                    $dataPool = DataPool::find($this->datapool_id);
                    $datapoolAvailability = $this->checkLimit($dataPool);
                    if($datapoolAvailability >=300){
                        Notification::make()
                                ->title('Error: Data pool limit exceeded.')
                                ->danger()
                                ->persistent()
                                ->send();
                        return;
                    }                    //Find Destination Datapool
                    $this->destination_datapool_id = $data['dataPoolID'];
                    $destination_datapool = Datapool::find($this->destination_datapool_id);
                    $effective_date              = $data['effective_date'];

                    //Set Effective Date
                    if($effective_date !== null)
                    {
                        if($effective_date == 'immediate')
                        {
                            $isNextPoolRefresh = false;
                        }
                        else
                        {
                            $isNextPoolRefresh = true;
                        }
                    }


                    //Add Service Number to an Array
                    $service_nos = [$record->mobile_number];

                    //Call API
                    $response = $this->transferApiCall($dataPool,$service_nos,$destination_datapool,$isNextPoolRefresh);

                    if($response != null)
                    {
                        if(isset($response['orderDetails']))
                        {
                            if($response['orderDetails'][0]['success'] == "true")
                            {
                                $order_id = $response['orderDetails'][0]['orderId'];

                                if($isNextPoolRefresh == false)
                                {
                                    if($this->reseller_tenant_id != "admin2")
                                    {
                                        tenancy()->initialize($this->reseller_tenant_id);

                                        //Find tenant service on tenant db
                                        $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                        //Find tenant datapool on tenant db
                                        $tenant_datapool = Datapool::where('datapool_id',$destination_datapool->datapool_id)->first();

                                        $tenant_service->update([
                                            'datapool_id' => $tenant_datapool->id,
                                            'notes' => $order_id,
                                            'status_in_datapool' => 0
                                            //'data_limit' => Null
                                             ]);
                                    
                                        //Add Trace Log in Tenant
                                        $tenant_service_log = new ServicesLog();
                                        $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                        $tenant_service_log->order_id = $tenant_service->order_id;
                                        $tenant_service_log->action = 'transfer service from pool';
                                        $tenant_service_log->octane_order_id = $order_id;
                                        $tenant_service_log->notes = 'From datapool :'.$this->datapool->datapool_id.' - To datapool id :'.$destination_datapool->datapool_id;
                                        $tenant_service_log->performed_by = auth()->user()->name;
                                        $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                        $tenant_service_log->save();

                                    }

                                    //Save in Admin Database always for any reseller
                                    tenancy()->initialize("admin2");

                                    //Find admin service on admin db
                                    $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                    //Find datapool in admin db
                                    $admin_datapool = Datapool::where('datapool_id',$destination_datapool->datapool_id)->first();

                                    $admin_service->update([
                                                    'datapool_id' => $admin_datapool->id,
                                                    'notes' => $order_id,
                                                    'status_in_datapool' => 0
                                                    //'data_limit' => Null
                                                     ]);
                                
                                    //Add Trace Log in Admin
                                    $admin_service_log = new ServicesLog();
                                    $admin_service_log->mobile_number = $admin_service->mobile_number;
                                    $admin_service_log->order_id = $admin_service->order_id;
                                    $admin_service_log->action = 'transfer service from pool';
                                    $admin_service_log->octane_order_id = $order_id;
                                    $admin_service_log->notes = 'From datapool :'.$this->datapool->datapool_id.' - To datapool id :'.$destination_datapool->datapool_id;
                                    $admin_service_log->performed_by = auth()->user()->name;
                                    $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                    $admin_service_log->save();
                                
                                	//Change service Parent Datapool in BW

                                    //find admin datapool
                                    $new_admin_datapool =  DataPool::find($admin_service->datapool_id);

                                    $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$admin_service->mobile_service_id)
                                        ->where('is_bu',false)
                                        ->orderBy('id', 'asc')->first();

                                    $completed_bw_selcomm_datapool_service_order = SelcommServiceOrder::where('status','completed')
                                        ->where('order_id',$new_admin_datapool->order_id)
                                        ->where('is_bu',false)
                                        ->orderBy('id', 'asc')->first();

                                    if(isset($completed_bw_selcomm_service_order) && $completed_bw_selcomm_service_order != null
                                    && isset($completed_bw_selcomm_datapool_service_order) && $completed_bw_selcomm_datapool_service_order != null){
                                        $bw_metadata = [
                                            "service_reference" => $completed_bw_selcomm_service_order->service_reference,
                                            "parent_datapool_reference"  => $completed_bw_selcomm_datapool_service_order->service_reference
                                        ];
                                        $bw_json = json_encode($bw_metadata);
                                        $bw_base64MetaData = base64_encode($bw_json);
                                        $bw_selcom_service_order = new SelcommServiceOrder();
                                        $bw_selcom_service_order->service_id = $admin_service->order_id;
                                        $bw_selcom_service_order->order_id = $admin_service->order_id;
                                        $bw_selcom_service_order->action_type = 'change-parent-datapool';
                                        $bw_selcom_service_order->status = 'pending';
                                        $bw_selcom_service_order->attempt = 0;
                                        $bw_selcom_service_order->response = "";
                                        $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                        $bw_selcom_service_order->contact_code = $admin_service->reseller_id;
                                        $bw_selcom_service_order->is_bu = false;
                                        $bw_selcom_service_order->save();

                                    }

                                    Notification::make()
                                    ->title('Service transfer request has been submitted')
                                    ->success()
                                    ->body('Transfer will complete within approximately 15 mins')
                                    // ->actions([
                                    //     \Filament\Notifications\Actions\Action::make('Ok')
                                    //         ->button()
                                    //         ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                                    //     ])
                                    ->persistent()
                                    ->send();
                                }
                                else
                                {

                                    if($this->reseller_tenant_id != "admin2")
                                    {
                                        tenancy()->initialize($this->reseller_tenant_id);

                                        //Find tenant service on tenant db
                                        $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                        //Find tenant datapool on tenant db
                                        $tenant_datapool = Datapool::where('datapool_id',$destination_datapool->datapool_id)->first();

                                        $tenant_service->update
                                        ([
                                            'notes' => $order_id,
                                            'status_in_datapool' => 2,
                                            'background_job_status' => 'Transfer-Pending',
                                            'background_job_order_id' => $order_id,
                                            'background_job_datapool_id' => $tenant_datapool->id
                                        ]);
                                    
                                        //Add Trace Log in Tenant
                                        $tenant_service_log = new ServicesLog();
                                        $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                        $tenant_service_log->order_id = $tenant_service->order_id;
                                        $tenant_service_log->action = 'transfer service from pool';
                                        $tenant_service_log->octane_order_id = $order_id;
                                        $tenant_service_log->notes = 'From datapool :'.$this->datapool->datapool_id.' - To datapool id :'.$destination_datapool->datapool_id.' - on pool refresh' ;
                                        $tenant_service_log->performed_by = auth()->user()->name;
                                        $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                        $tenant_service_log->save();
                                    }

                                    //Save in Admin Database always for any reseller
                                    tenancy()->initialize("admin2");

                                    //Find admin service on admin db
                                    $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                    //Find datapool in admin db
                                    $admin_datapool = Datapool::where('datapool_id',$destination_datapool->datapool_id)->first();

                                    $admin_service->update
                                            ([
                                                'notes' => $order_id,
                                                'status_in_datapool' => 2,
                                                'background_job_status' => 'Transfer-Pending',
                                                'background_job_order_id' => $order_id,
                                                'background_job_datapool_id' => $admin_datapool->id
                                            ]);
                                
                                    //Add Trace Log in Admin
                                    $admin_service_log = new ServicesLog();
                                    $admin_service_log->mobile_number = $admin_service->mobile_number;
                                    $admin_service_log->order_id = $admin_service->order_id;
                                    $admin_service_log->action = 'transfer service from pool';
                                    $admin_service_log->octane_order_id = $order_id;
                                    $admin_service_log->notes = 'From datapool :'.$this->datapool->datapool_id.' - To datapool id :'.$destination_datapool->datapool_id.' - on pool refresh';
                                    $admin_service_log->performed_by = auth()->user()->name;
                                    $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                    $admin_service_log->save();

                                    Notification::make()
                                    ->title('Service transfer request has been submitted')
                                    ->success()
                                    ->body('Transfer will complete on pool refresh')
                                    // ->actions([
                                    //     \Filament\Notifications\Actions\Action::make('Ok')
                                    //         ->button()
                                    //         ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                                    //     ])
                                    ->persistent()
                                    ->send();
                                }

                            }

                        }
                        else
                        {
                            Notification::make()
                            ->title('Error: Transfer service failed')
                            ->danger()
                            ->actions([
                                \Filament\Notifications\Actions\Action::make('Ok')
                                    ->button()
                                    ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                                ])
                            ->persistent()
                            ->send();

                        }
                    }
                    else
                    {
                        Notification::make()
                        ->title('Error: Transfer service failed')
                        ->danger()
                        ->actions([
                            \Filament\Notifications\Actions\Action::make('Ok')
                                ->button()
                                ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                            ])
                        ->persistent()
                        ->send();

                    }
                }
                catch(Throwable $e)
                {
                dd($e);
                    Notification::make()
                    ->title('Error: Exception error transferring service from Data Pool')
                    ->danger()
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('Ok')
                            ->button()
                            ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                        ])
                    ->persistent()
                    ->send();
                }

            })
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
                Forms\Components\Select::make('dataPoolID')
                    ->label('Destination Data Pool')
                    ->options(DataPool::query()->where('reseller_id',$this->datapool->reseller_id)->whereNot('datapool_id', 0)->whereNot('id', $this->datapool_id)->whereNot('status', 3)->pluck('description', 'id'))
                    ->required(),
            ])
        ];
    }

    protected function getTableBulkActions(): array
    {
        return [
            BulkAction::make('Remove Services')
                ->deselectRecordsAfterCompletion()
                ->requiresConfirmation()
                ->color('danger')
                ->icon('heroicon-o-trash')
                ->action(function (Collection $records, array $data ) :void{
                    $records->each(function ($record) use ($data) {
                        try
                        {
                            //Initizalize  current tenant
                            tenancy()->initialize($this->tenant_id);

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
                                    $effective_date_ymd = $this->current_date_ymd;
                                }
                                else
                                {
                                    $currentDate = Carbon::now();
                                    $currentDayOfMonth = $currentDate->day;;

                                    if ($currentDayOfMonth >= 27)
                                    {
                                        $effectiveDate = $currentDate->addMonthNoOverflow()->startOfMonth()->addDays(26);
                                    }
                                    else
                                    {
                                        $effectiveDate = $currentDate->startOfMonth()->addDays(26);
                                    }


                                    $effective_date_ymd = $effectiveDate->format('Y-m-d');
                                }
                            }

                            $wholesalePackageOption = WholesalePackageOption::find($wholesale_package_option_id);

                            if($wholesalePackageOption != null && $effective_date_ymd !== null)
                            {
                                $vendorProduct = $wholesalePackageOption->getVendor($wholesalePackageOption->vendor_inventory_id);

                                if($vendorProduct != null)
                                {
                                    //Get Vendor Product Code
                                    $vendor_product_code = $vendorProduct->vendor_product_code;

                                    //Find Wholesale and Retail Packages Options with vendor Product
                                    $this->new_wholesale_package        = WholesalePackage::find($wholesale_package_id);
                                    $this->new_wholesale_package_option = WholesalePackageOption::find($wholesale_package_option_id);
                                    $this->new_retail_package           = RetailPackage::find($retail_package_id);
                                    $this->new_retail_package_option    = RetailPackageOption::find($retail_package_option_id);
                                    $this->new_vendor_product           = $vendorProduct;

                                    if($vendor_product_code != null)
                                    {
                                        if($vendorProduct->id != $record->vendor_product_id)
                                        {
                                            //Remove Consumer from Pool
                                            $curl = curl_init();
                                            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                                        <soapenv:Header/>
                                                        <soapenv:Body>
                                                        <ord:orderCreateBulk>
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
                                                                        <orderAction>WME_OPT_OUT_CONSUMER</orderAction>
                                                                        <custReqDate>'.$effective_date_ymd.'</custReqDate>
                                                                        <orderItems>
                                                                            <WmeOptOutConsumerReqItem>
                                                                                <serviceNumber>'.$record->mobile_number.'</serviceNumber>
                                                                            </WmeOptOutConsumerReqItem>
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

                                            // Use the registered namespace prefixes in the XPath
                                            $xpath = $xml->xpath('//ns2:orderCreateBulkResponse');

                                            foreach ($xpath as $element)
                                            {
                                                $errorCode = (string) $element->ordersCreateResponse->orderResponse->errorCode;

                                                if ($errorCode === "0")
                                                {
                                                    $order_id = (string) $element->ordersCreateResponse->orderResponse->orderId;

                                                    if($this->reseller_tenant_id != "admin2")
                                                    {
                                                        tenancy()->initialize($this->reseller_tenant_id);

                                                        //Find tenant service on tenant db
                                                        $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                        $tenant_service->update([
                                                            'notes' => $order_id,
                                                            'status_in_datapool' => 2,
                                                            'background_job_status' => 'Remove-Pending-Change-Plan-Pending',
                                                            'background_job_order_id' => $order_id
                                                        /* We Do not this in tenant as we handle those in admin and copy to tenant in background job
                                                            'background_vendor_product_code' => $vendor_product_code,
                                                            'background_wholesale_package_id' =>$wholesale_package_id,
                                                            'background_wholesale_package_option_id' => $wholesale_package_option_id,
                                                            'background_retail_package_id' =>$retail_package_id,
                                                            'background_retail_package_option_id' =>$retail_package_option_id,
                                                            'background_vendor_product_id' => $vendorProduct->id,
                                                            'background_effective_date' => $effective_date
                                                        */
                                                        ]);
                                                    
                                                        //Add Trace Log in Tenant
                                                        $tenant_service_log = new ServicesLog();
                                                        $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                                        $tenant_service_log->order_id = $tenant_service->order_id;
                                                        $tenant_service_log->action = 'remove service from pool';
                                                        $tenant_service_log->octane_order_id = $order_id;
                                                        $tenant_service_log->notes = 'From datapool id :'.$this->datapool->datapool_id.' - '.$effective_date;
                                                        $tenant_service_log->performed_by = auth()->user()->name;
                                                        $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                        $tenant_service_log->save();
                                                    }

                                                    //Save in Admin Database always for any reseller
                                                    tenancy()->initialize("admin2");

                                                    //Find wholesale and retail packages and options in admin db
                                                    $admin_new_wholesale_package        = WholesalePackage::where('wholesale_package_code',$this->new_wholesale_package->wholesale_package_code)->first();
                                                    $admin_new_wholesale_package_option = WholesalePackageOption::where('wholesale_package_id', $admin_new_wholesale_package->id)
                                                                                            ->where('wholesale_package_option_code',  $this->new_wholesale_package_option->wholesale_package_option_code)
                                                                                            ->first();

                                                    if($this->new_retail_package != null)
                                                    {
                                                        $admin_new_retail_package         = RetailPackage::where('retail_package_code',$this->new_retail_package->retail_package_code)->first();
                                                    }

                                                    if($this->new_retail_package_option != null && $admin_new_retail_package != null)
                                                    {
                                                        $admin__new_retail_package_option = RetailPackageOption::where('retail_package_id', $admin_new_retail_package->id)
                                                                                            ->where('retail_package_option_code',  $this->new_retail_package_option->retail_package_option_code)
                                                                                            ->first();
                                                    }

                                                    $admin_new_vendor_product         = VendorProduct::where('vendor_product_code',$this->new_vendor_product->vendor_product_code)->first();

                                                    //Find admin service on admin db
                                                    $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                    $admin_service->update([
                                                        'notes' => $order_id,
                                                        'status_in_datapool' => 2,
                                                        'background_job_status' => 'Remove-Pending-Change-Plan-Pending',
                                                        'background_job_order_id' => $order_id,
                                                        'background_vendor_product_code' => $admin_new_vendor_product->vendor_product_code,
                                                        'background_wholesale_package_id' =>$admin_new_wholesale_package->id,
                                                        'background_wholesale_package_option_id' => $admin_new_wholesale_package_option->id,
                                                        // 'background_retail_package_id' => $admin_new_retail_package->id,
                                                        // 'background_retail_package_option_id' =>$admin__new_retail_package_option->id,
                                                    	'background_retail_package_id' => isset($admin_new_retail_package) ? $admin_new_retail_package->id : null,
                                                        'background_retail_package_option_id' => isset($admin__new_retail_package_option) ? $admin__new_retail_package_option->id : null,
                                                        'background_effective_date' => $effective_date
                                                    ]);
                                                
                                                    //Add Trace Log in Admin
                                                    $admin_service_log = new ServicesLog();
                                                    $admin_service_log->mobile_number = $admin_service->mobile_number;
                                                    $admin_service_log->order_id = $admin_service->order_id;
                                                    $admin_service_log->action = 'remove service from pool';
                                                    $admin_service_log->octane_order_id = $order_id;
                                                    $admin_service_log->notes = 'From datapool id :'.$this->datapool->datapool_id.' - '.$effective_date;
                                                    $admin_service_log->performed_by = auth()->user()->name;
                                                    $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                    $admin_service_log->save();

                                                    if($effective_date == 'immediate')
                                                    {
                                                        Notification::make()
                                                        ->title('Remove service request submitted')
                                                        ->success()
                                                        ->body('Service will be removed within aproximately 30 mins')
                                                        ->persistent()
                                                        ->send();
                                                    }
                                                    else
                                                    {
                                                        Notification::make()
                                                        ->title('Remove service request submitted')
                                                        ->success()
                                                        ->body('Service will be removed on pool refresh')
                                                        ->persistent()
                                                        ->send();
                                                    }
                                                }
                                                else
                                                {
                                                    Notification::make()
                                                    ->title('Error: Remove service failed')
                                                    ->danger()
                                                    ->persistent()
                                                    ->send();
                                                }
                                            }
                                        }
                                        else
                                        {
                                            //Remove Consumer from Pool Directly
                                            $curl = curl_init();
                                            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                                        <soapenv:Header/>
                                                        <soapenv:Body>
                                                        <ord:orderCreateBulk>
                                                            <login>
                                                                <password>'.env('OCTANE_PASSWORD').'</password>
                                                                <userName>'.env('OCTANE_USERNAME').'</userName>
                                                            </login>
                                                            <!--Optional:-->
                                                            <orders>
                                                                <!--Zero or more repetitions:-->
                                                                <orderCreate>
                                                                        <custNo>'.env('OCTANE_DEFAULT_CUSTNO','445151').'</custNo>
                                                                        <orderType>SRVC_ORD</orderType>
                                                                        <orderAction>WME_OPT_OUT_CONSUMER</orderAction>
                                                                        <custReqDate>'.$effective_date_ymd.'</custReqDate>
                                                                        <orderItems>
                                                                            <WmeOptOutConsumerReqItem>
                                                                                <serviceNumber>'.$record->mobile_number.'</serviceNumber>
                                                                            </WmeOptOutConsumerReqItem>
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

                                            // Use the registered namespace prefixes in the XPath
                                            $xpath = $xml->xpath('//ns2:orderCreateBulkResponse');

                                            foreach ($xpath as $element)
                                            {
                                                $errorCode = (string) $element->ordersCreateResponse->orderResponse->errorCode;

                                                if ($errorCode === "0")
                                                {
                                                    $order_id = (string) $element->ordersCreateResponse->orderResponse->orderId;

                                                    if($this->reseller_tenant_id != "admin2")
                                                    {
                                                        tenancy()->initialize($this->reseller_tenant_id);

                                                        //Find tenant service on tenant db
                                                        $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                        $tenant_service->update([
                                                            'notes' => $order_id,
                                                            'status_in_datapool' => 2,
                                                            'background_job_status' => 'Remove-Pending',
                                                            'background_job_order_id' => $order_id
                                                        /* We Do not this in tenant as we handle those in admin and copy to tenant in background job
                                                            'background_wholesale_package_id' =>$wholesale_package_id,
                                                            'background_wholesale_package_option_id' => $wholesale_package_option_id,
                                                            'background_retail_package_id' =>$retail_package_id,
                                                            'background_retail_package_option_id' =>$retail_package_option_id,
                                                            'background_vendor_product_id' => $vendorProduct->id
                                                        */
                                                            ]);
                                                    
                                                    
                                                        //Add Trace Log in Tenant
                                                        $tenant_service_log = new ServicesLog();
                                                        $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                                        $tenant_service_log->order_id = $tenant_service->order_id;
                                                        $tenant_service_log->action = 'remove service from pool';
                                                        $tenant_service_log->octane_order_id = $order_id;
                                                        $tenant_service_log->notes = 'From datapool id :'.$this->datapool->datapool_id.' - '.$effective_date;
                                                        $tenant_service_log->performed_by = auth()->user()->name;
                                                        $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                        $tenant_service_log->save();
                                                    }

                                                    //Save in Admin Database always for any reseller
                                                    tenancy()->initialize("admin2");

                                                    //Find admin service on admin db
                                                    $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                    $admin_service->update([
                                                                    'notes' => $order_id,
                                                                    'status_in_datapool' => 2,
                                                                    'background_job_status' => 'Remove-Pending',
                                                                    'background_job_order_id' => $order_id
                                                                    // 'background_wholesale_package_id' =>$wholesale_package_id,
                                                                    // 'background_wholesale_package_option_id' => $wholesale_package_option_id,
                                                                    // 'background_retail_package_id' =>$retail_package_id,
                                                                    // 'background_retail_package_option_id' =>$retail_package_option_id,
                                                                    // 'background_vendor_product_id' => $vendorProduct->id
                                                                    ]);
                                                
                                                    //Add Trace Log in Admin
                                                    $admin_service_log = new ServicesLog();
                                                    $admin_service_log->mobile_number = $admin_service->mobile_number;
                                                    $admin_service_log->order_id = $admin_service->order_id;
                                                    $admin_service_log->action = 'remove service from pool';
                                                    $admin_service_log->octane_order_id = $order_id;
                                                    $admin_service_log->notes = 'From datapool id :'.$this->datapool->datapool_id.' - '.$effective_date;
                                                    $admin_service_log->performed_by = auth()->user()->name;
                                                    $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                    $admin_service_log->save();

                                                    if($effective_date == 'immediate')
                                                    {
                                                        Notification::make()
                                                        ->title('Remove service request submitted')
                                                        ->success()
                                                        ->body('Service will be removed within aproximately 15 mins')
                                                        ->persistent()
                                                        ->send();
                                                    }
                                                    else
                                                    {
                                                        Notification::make()
                                                        ->title('Remove service request submitted')
                                                        ->success()
                                                        ->body('Service will be removed on pool refresh')
                                                        ->persistent()
                                                        ->send();
                                                    }

                                                }
                                                else
                                                {
                                                    Notification::make()
                                                    ->title('Error: Remove service failed')
                                                    ->danger()
                                                    ->persistent()
                                                    ->send();
                                                }

                                            }
                                        }
                                    }

                                }
                            }

                        }
                        catch(Throwable $e)
                        {
                        dd($e);
                            Notification::make()
                            ->title('Error: Exception error removing service from Data Pool')
                            ->danger()
                            ->actions([
                                \Filament\Notifications\Actions\Action::make('Ok')
                                    ->button()
                                    ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                                ])
                            ->persistent()
                            ->send();
                        }

                    });

                //Usual DB Operation Without API Call
                //  $records->each(function ($record) {

                //         $record->update(['datapool_id' => NULL]);

                //     });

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
                          WholesalePackage::where('datapool',0)->where('reseller_id',$this->reseller_id)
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
                                return WholesalePackageOption::pluck('wholesale_package_option_name', 'id')->toArray();
                            }

                            return $wholesalePackage->wholesalepackageoption->pluck('wholesale_package_option_name', 'id')->toArray();
                        })
                        ->required()
                        ->searchable()
                        ->reactive()
                        ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleOptionSelectChange($state)),
                    Forms\Components\Select::make('retail_package')
                        ->label('Retail Package')
                        ->hidden($this->is_Retail_Billing === 'no')
                        ->options(function () {
                            return  RetailPackage::where('reseller_id',$this->reseller_id)->whereIn('id',$this->match_retail_package_ids)->pluck('retail_package_name','id');
                        })
                        ->required()
                        ->searchable()
                        ->reactive()
                        ->afterStateUpdated(fn(callable $set) => $set('retail_option', null)),
                    Forms\Components\Select::make('retail_option')
                        ->label('Retail Option')
                        ->hidden($this->is_Retail_Billing === 'no')
                        ->options(function (callable $get) {
                            $retailPackage = RetailPackage::find($get('retail_package'));

                            if ($retailPackage !== null) {
                                return  RetailPackageOption::where('retail_package_id',$retailPackage->id)->where('vendor_inventory_id',$this->mobile_plan_id)->pluck('retail_package_option_name', 'id')->toArray();
                                //return RetailPackageOption::pluck('retail_package_option_name', 'id')->toArray();
                            }

                            //return $retailPackage->retailpackageoption->pluck('retail_package_option_name', 'id')->toArray();
                        })
                        ->searchable()
                        ->required(),
                ])
                ->requiresConfirmation()
                ->modalHeading('Remove Services')
                ->modalSubheading('Are you sure you\'d like to remove these services from this pool?')
                ->modalButton('Yes')
                ,
                BulkAction::make('Transfer Services')
                ->icon('heroicon-o-arrow-left')
                ->action(function (Collection $records, array $data): void {
                    try
                    {
                        //Find Current Datapool
                        $dataPool = DataPool::find($this->datapool_id);

                        //Find Destination Datapool
                        $this->destination_datapool_id = $data['dataPoolID'];
                        $destination_datapool = Datapool::find($this->destination_datapool_id);
                        $effective_date              = $data['effective_date'];

                        //Set Effective Date
                        if($effective_date !== null)
                        {
                            if($effective_date == 'immediate')
                            {
                                $isNextPoolRefresh = false;
                            }
                            else
                            {
                                $isNextPoolRefresh = true;
                            }
                        }


                        // Collect mobile numbers
                        $service_numbers = $records->map(function ($record) {
                            return $record->mobile_number;
                        })->toArray();

                        // Call API
                        $response = $this->transferApiCall($dataPool, $service_numbers, $destination_datapool,$isNextPoolRefresh);

                        if($response != null)
                        {
                            if(isset($response['orderDetails']))
                            {
                                if($response['orderDetails'][0]['success'] == "true")
                                {
                                    $order_id = $response['orderDetails'][0]['orderId'];

                                    if($isNextPoolRefresh == false)
                                    {

                                        if($this->reseller_tenant_id != "admin2")
                                        {
                                            tenancy()->initialize($this->reseller_tenant_id);

                                            $records->each(function ($record) use ($order_id,$destination_datapool)
                                            {
                                                //Find tenant service on tenant db
                                                $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                //Find tenant datapool on tenant db
                                                $tenant_datapool = Datapool::where('datapool_id',$destination_datapool->datapool_id)->first();

                                                $tenant_service->update(['datapool_id' => $tenant_datapool->id,
                                                                'notes' => $order_id,
                                                                'status_in_datapool' => 0
                                                                //'data_limit' => Null
                                                            ]);
                                            
                                                //Add Trace Log in Tenant
                                                $tenant_service_log = new ServicesLog();
                                                $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                                $tenant_service_log->order_id = $tenant_service->order_id;
                                                $tenant_service_log->action = 'transfer service from pool';
                                                $tenant_service_log->octane_order_id = $order_id;
                                                $tenant_service_log->notes = 'From datapool :'.$this->datapool->datapool_id.' - To datapool id :'.$destination_datapool->datapool_id;
                                                $tenant_service_log->performed_by = auth()->user()->name;
                                                $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                $tenant_service_log->save();
                                            });

                                        }

                                        //Save in Admin Database always for any reseller
                                        tenancy()->initialize("admin2");


                                        // Update datapool_id in the database
                                        $records->each(function ($record) use ($order_id,$destination_datapool)
                                        {
                                            //Find admin service on admin db
                                            $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                            //Find datapool in admin db
                                            $admin_datapool = Datapool::where('datapool_id',$destination_datapool->datapool_id)->first();

                                            $admin_service->update(['datapool_id' => $admin_datapool->id,
                                                            'notes' => $order_id,
                                                            'status_in_datapool' => 0
                                                            //'data_limit' => Null
                                                        ]);
                                        
                                            //Add Trace Log in Admin
                                            $admin_service_log = new ServicesLog();
                                            $admin_service_log->mobile_number = $admin_service->mobile_number;
                                            $admin_service_log->order_id = $admin_service->order_id;
                                            $admin_service_log->action = 'transfer service from pool';
                                            $admin_service_log->octane_order_id = $order_id;
                                            $admin_service_log->notes = 'From datapool :'.$this->datapool->datapool_id.' - To datapool id :'.$destination_datapool->datapool_id;
                                            $admin_service_log->performed_by = auth()->user()->name;
                                            $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                            $admin_service_log->save();
                                        
                                            //Change service Parent Datapool in BW

                                            //find admin datapool
                                            $new_admin_datapool =  DataPool::find($admin_service->datapool_id);

                                            $completed_bw_selcomm_service_order = SelcommServiceOrder::where('status','completed')
                                                ->where('order_id',$admin_service->mobile_service_id)
                                                ->where('is_bu',false)
                                                ->orderBy('id', 'asc')->first();

                                            $completed_bw_selcomm_datapool_service_order = SelcommServiceOrder::where('status','completed')
                                                ->where('order_id',$new_admin_datapool->order_id)
                                                ->where('is_bu',false)
                                                ->orderBy('id', 'asc')->first();

                                            if(isset($completed_bw_selcomm_service_order) && $completed_bw_selcomm_service_order != null
                                            && isset($completed_bw_selcomm_datapool_service_order) && $completed_bw_selcomm_datapool_service_order != null){
                                                $bw_metadata = [
                                                    "service_reference" => $completed_bw_selcomm_service_order->service_reference,
                                                    "parent_datapool_reference"  => $completed_bw_selcomm_datapool_service_order->service_reference
                                                ];
                                                $bw_json = json_encode($bw_metadata);
                                                $bw_base64MetaData = base64_encode($bw_json);
                                                $bw_selcom_service_order = new SelcommServiceOrder();
                                                $bw_selcom_service_order->service_id = $admin_service->order_id;
                                                $bw_selcom_service_order->order_id = $admin_service->order_id;
                                                $bw_selcom_service_order->action_type = 'change-parent-datapool';
                                                $bw_selcom_service_order->status = 'pending';
                                                $bw_selcom_service_order->attempt = 0;
                                                $bw_selcom_service_order->response = "";
                                                $bw_selcom_service_order->metadata = $bw_base64MetaData;
                                                $bw_selcom_service_order->contact_code = $admin_service->reseller_id;
                                                $bw_selcom_service_order->is_bu = false;
                                                $bw_selcom_service_order->save();

                                            }
                                        });

                                        Notification::make()
                                        ->title('Service transfer request has been submitted')
                                        ->success()
                                        ->body('Transfer will complete within approximately 15 mins')
                                        ->actions([
                                            \Filament\Notifications\Actions\Action::make('Ok')
                                                ->button()
                                                ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                                            ])
                                        ->persistent()
                                        ->send();
                                    }
                                    else
                                    {
                                        if($this->reseller_tenant_id != "admin2")
                                        {
                                            tenancy()->initialize($this->reseller_tenant_id);

                                            $records->each(function ($record) use ($order_id,$destination_datapool)
                                            {
                                                //Find tenant service on tenant db
                                                $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                //Find tenant datapool on tenant db
                                                $tenant_datapool = Datapool::where('datapool_id',$destination_datapool->datapool_id)->first();

                                                $tenant_service->update
                                                        ([
                                                            'notes' => $order_id,
                                                            'status_in_datapool' => 2,
                                                            'background_job_status' => 'Transfer-Pending',
                                                            'background_job_order_id' => $order_id,
                                                            'background_job_datapool_id' =>$tenant_datapool->id
                                                        ]);
                                            
                                                //Add Trace Log in Tenant
                                                $tenant_service_log = new ServicesLog();
                                                $tenant_service_log->mobile_number = $tenant_service->mobile_number;
                                                $tenant_service_log->order_id = $tenant_service->order_id;
                                                $tenant_service_log->action = 'transfer service from pool';
                                                $tenant_service_log->octane_order_id = $order_id;
                                                $tenant_service_log->notes = 'From datapool :'.$this->datapool->datapool_id.' - To datapool id :'.$destination_datapool->datapool_id.' - on pool refresh' ;
                                                $tenant_service_log->performed_by = auth()->user()->name;
                                                $tenant_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                $tenant_service_log->save();
                                            
                                             });

                                        }

                                        //Save in Admin Database always for any reseller
                                        tenancy()->initialize("admin2");

                                        // Update datapool_id in the database
                                        $records->each(function ($record) use ($order_id,$destination_datapool)
                                        {
                                            //Find admin service on admin db
                                            $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                            //Find datapool in admin db
                                            $admin_datapool = Datapool::where('datapool_id',$destination_datapool->datapool_id)->first();
                                            $admin_service->update
                                                    ([
                                                        'notes' => $order_id,
                                                        'status_in_datapool' => 2,
                                                        'background_job_status' => 'Transfer-Pending',
                                                        'background_job_order_id' => $order_id,
                                                        'background_job_datapool_id' => $admin_datapool->id
                                                    ]);
                                        
                                            //Add Trace Log in Admin
                                            $admin_service_log = new ServicesLog();
                                            $admin_service_log->mobile_number = $admin_service->mobile_number;
                                            $admin_service_log->order_id = $admin_service->order_id;
                                            $admin_service_log->action = 'transfer service from pool';
                                            $admin_service_log->octane_order_id = $order_id;
                                            $admin_service_log->notes = 'From datapool :'.$this->datapool->datapool_id.' - To datapool id :'.$destination_datapool->datapool_id.' - on pool refresh';
                                            $admin_service_log->performed_by = auth()->user()->name;
                                            $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                            $admin_service_log->save();
                                        });

                                            Notification::make()
                                            ->title('Service transfer request has been submitted')
                                            ->success()
                                            ->body('Transfer will complete on pool refresh')
                                            ->actions([
                                                \Filament\Notifications\Actions\Action::make('Ok')
                                                    ->button()
                                                    ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                                                ])
                                            ->persistent()
                                            ->send();
                                    }


                                }
                                else
                                {
                                    Notification::make()
                                    ->title('Error: Transfer service failed')
                                    ->danger()
                                    ->actions([
                                        \Filament\Notifications\Actions\Action::make('Ok')
                                            ->button()
                                            ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                                        ])
                                    ->persistent()
                                    ->send();

                                }

                            }
                            else
                            {
                                Notification::make()
                                ->title('Error: Transfer service failed')
                                ->danger()
                                ->actions([
                                    \Filament\Notifications\Actions\Action::make('Ok')
                                        ->button()
                                        ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                                    ])
                                ->persistent()
                                ->send();

                            }
                        }
                        else
                        {
                            Notification::make()
                            ->title('Error: Transfer service failed')
                            ->danger()
                            ->actions([
                                \Filament\Notifications\Actions\Action::make('Ok')
                                    ->button()
                                    ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                                ])
                            ->persistent()
                            ->send();

                        }
                    }
                    catch(Throwable $e)
                    {
                    dd($e);
                        Notification::make()
                        ->title('Error: Exception error transferring service from Data Pool')
                        ->danger()
                        ->actions([
                            \Filament\Notifications\Actions\Action::make('Ok')
                                ->button()
                                ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                            ])
                        ->persistent()
                        ->send();
                    }

                })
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
                    Forms\Components\Select::make('dataPoolID')
                        ->label('Destination Data Pool')
                        ->options(DataPool::query()->where('reseller_id',$this->datapool->reseller_id)->whereNot('datapool_id', 0)->whereNot('id', $this->datapool_id)->whereNot('status', 3)->pluck('description', 'id'))
                        ->required(),
                ])
        ];
    }


    public function transferApiCall($current_dataPool,$service_numbers,$new_datapool,$isNextPoolRefresh)
    {
        try
        {
            $username                = env('OCTANE_USERNAME');
            $password                = env('OCTANE_PASSWORD');
            $cust_no                 = env('OCTANE_DEFAULT_CUSTNO','445151');
            $current_lineseq_no      = $current_dataPool->lineseq_no;
            $new_datapool_id         = $new_datapool->datapool_id;
            $new_lineseq_no          = $new_datapool->lineseq_no;
            $service_numbers         = $service_numbers;

            $client = new Client();

            $apiUrl = env('OCTANE_BASE_URL')."/api/v1/datapool/transfer";

            $requestData = [
                'custno'               => $cust_no,
                'lineseqno'            => $current_lineseq_no,
                'newProviderId'        => $new_datapool_id,
                'newProviderLineseqno' => $new_lineseq_no,
                'serviceNumbers'       => $service_numbers,
                'isNextPoolRefresh'    => $isNextPoolRefresh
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

    public function isTableRecordSelectable(): ?Closure
    {
        return fn (Model $record): bool => $record->status_in_datapool == 1;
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
