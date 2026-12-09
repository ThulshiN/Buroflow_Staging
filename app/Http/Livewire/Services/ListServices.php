<?php

namespace App\Http\Livewire\Services;

use App\Models\MobileService;
use App\Models\User;
use App\Models\Order;
use App\Models\OctaneOrders;
use App\Models\ServicesLog;
use Illuminate\Support\HtmlString;
use Filament\Tables;
use Filament\Tables\Actions\LinkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\MultiSelectFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use App\Models\Reseller;
use DB;
use App\Models\Tenant;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Columns\BadgeColumn;
use App\Http\Requests\OctaneServiceSuspendRequest;
use CodeDredd\Soap\Facades\Soap;
use SimpleXMLElement;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Models\ResellerWholesalePackage;
use App\Models\RetailPackage;
use App\Models\WholesalePackage;
use App\Models\RetailPackageOption;
use App\Models\WholesalePackageOption;
use App\Models\DataPool;
use App\Models\CustomerAddress;
use App\Models\SimCard;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Components;
use Filament\Forms;
use Closure;
use Carbon\Carbon;
use App\Models\VendorProduct;
use Illuminate\Support\Facades\Mail;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Intervention\Image\ImageManagerStatic as Image;
use Illuminate\Support\Facades\Http;
class ListServices extends Component implements Tables\Contracts\HasTable,HasForms
{

    use Tables\Concerns\InteractsWithTable;
    use InteractsWithForms;
    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    	'tableColumnSearchQueries' => ['except' => []],
    ];

    public $services;
    public $service_status;
    public $select_wholesale_package_id;
    public $show_reseller_retail_packages=false;
    public $show_reseller_wholesale_options_packages= false;
    public $select_retail_package_id;
    public $show_reseller_retail_options_packages=false;
    public $wholesale_data_allownce_size="0.00";
    public $effective_date="anniversary_date";
    public $aniversary_date;
    public $wholesale_package_option_id;
    public $datapool;
    public $show_data_pool_input;
    public $retail_package_id;
    public $retail_package_option_id;
    public $match_retail_package_ids = [];
    public $match_retail_package_option_ids = [];
    public $mobile_plan_id;
    public $ws_previous_id = 0;
    public $change_wholesale_option_id_show = true;
    public $user;
	public $sim_type;
    public $sim_type_sim_swap;
    public $email;
    public $hide_email_field = false;
    public $hide_simcard_field = true;

	public $allow_plan_change = true;
    public $tenant_id;

    public function mount(): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }else{
        	abort(403, 'Tenant context not initialized.');
        }
    }

    protected function getTableQuery(): Builder
    {
    	tenancy()->initialize($this->tenant_id);
        $services = MobileService::with('customers')
        ->with('reseller')
        ->orderBy('id', 'desc');
        return $services;
    }

    // public function getTableRecordKey(Customer $record): string
    // {
    //     return uniqid();
    // }

    protected function getTableColumns(): array
    {
        return [
            BadgeColumn::make('service_status')
                ->label('Status')
                ->color(fn (string $state): string => match ($state) {
                    'Suspended' => 'warning',
                    'Terminated' => 'danger',
                    'Active' => 'success',
                })
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('order_id')->label('Order ID')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('reseller.reseller_short_name')->label('Reseller')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->wrap()
                ->hidden($this->tenant_id !== "admin2")
                 ->searchable(isIndividual:true, isGlobal:true),
//             TextColumn::make('cost_centre_name')->label('Cost Centre')
//                 ->extraAttributes(['class' => 'p-px text-sm'])
//                 ->sortable()
//                 // ->getStateUsing( function (MobileService $record){
//                 //     $cost_centre = $record->getCostCentre($record->order_id);
//                 //     if( $cost_centre != null){
//                 //         return $cost_centre->name;
//                 //     }
//                 //     return "";

//                 //  })
//                  ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('created_at')->label('Date Ordered')
                 ->extraAttributes(['class' => 'p-px text-sm'])
                 ->dateTime('Y-m-d H:i:s')
                 ->wrap()
                 ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('mobile_number')->label('Mobile')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->getStateUsing( function (MobileService $record){
                    $mobileNumber = $record->mobile_number;
                    if (is_numeric($mobileNumber) && !str_starts_with($mobileNumber, '0')) {
                        $mobileNumber = '0' . $mobileNumber;
                    }

                    return $mobileNumber;

                 })
                 ->url(function (MobileService $record) {
                    $order = $record->getOrderID($record->mobile_service_id);
                    if ($order !== null) {
                        return route('orders.view.complete.order', ['id' => $order->id]);
                    }
                    return null;
                })
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('sim_card_code')->label('SIM Card #')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true)
                ->getStateUsing( function (MobileService $record){
                    if($record->sim_card_code != null){
                        return $record->sim_card_code;
                    }else{
                        if($record->simcard_id != 0){
                            $simcard_deatils = $record->getSimCard($record->simcard_id);
                            if( $simcard_deatils != null){
                                return $simcard_deatils->sim_card_code;
                            }
                        }
                        return "";
                    }


                 }),
        	TextColumn::make('sim_type')
                 ->label('SIM Type')
                 ->extraAttributes(['class' => 'p-px text-sm'])
                 ->sortable()
                 ->wrap()
                 ->searchable(
                    isIndividual: true,
                    isGlobal: true,
                    query: function ($query, $search) {
                        $query->whereHas('orders', function ($query) use ($search) {
                            $query->where('sim_type', 'like', "%{$search}%");
                        });
                    }
                )
                 ->getStateUsing( function (MobileService $record) {
                    return optional($record->orders)->sim_type;
                }),
            TextColumn::make('wholesale_plan')->label('Wholesale Plan')
                 ->extraAttributes(['class' => 'p-px text-sm'])
                 ->sortable()
                 ->wrap()
                 ->searchable(isIndividual:true, isGlobal:true,
                    query: function ($query, $search) {
                        $query->whereHas('wholesale_packages', function ($query) use ($search) {
                            $query->where('wholesale_package_name', 'like', "%{$search}%");
                        });
                    }
                )
                 ->getStateUsing( function (MobileService $record){
                     $plan_details = $record->getWholesalePlan($record->wholesale_package_id);
                     if( $plan_details != null){
                         return $plan_details;
                     }
                     return "";

                  }),
            TextColumn::make('wholesale_plan_option')->label('Wholesale Option')
                  ->extraAttributes(['class' => 'p-px text-sm'])
                  ->sortable()
                  ->wrap()
                  ->searchable(isIndividual:true, isGlobal:true,
                    query: function ($query, $search) {
                        $query->whereHas('wholesale_package_option', function ($query) use ($search) {
                            $query->where('wholesale_package_option_name', 'like', "%{$search}%");
                        });
                    }
                )
                  ->getStateUsing( function (MobileService $record){
                      $plan_details = $record->getWholesaleOption($record->wholesale_package_option_id);
                      if( $plan_details != null){
                          return $plan_details;
                      }
                      return "";

                   }),
            TextColumn::make('end_user_name')->label('End User')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->wrap()
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('retail_account_id')->label('Retail Account')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->getStateUsing( function (MobileService $record){
                    $customer_id = $record->getCustomer($record->mobile_service_id);
                    if($customer_id !== null){
                        return $customer_id;
                    }
                    return '';

                 })
        		 ->hidden(function () {
        			$reseller = Reseller::select('retail_billing')
                            ->where('tenant_id', $this->tenant_id)
                            ->first();

        		 	return $reseller->retail_billing === 'no';
                 })
                 ->searchable(isIndividual:true, isGlobal:true),

        ];
    }

//    public function simcardList($record){
//         $this->user = User::find(auth()->user()->id);
//         $reseller = Reseller::where('id',$record->reseller_id)->first();
//         if($this->user->tenant_role === 'admin2' && $reseller->tenant_id != "admin2" ){
//             tenancy()->initialize($reseller->tenant_id);
//             return SimCard::where('status','Available')->where('reseller_id',$record->reseller_id)->get()->pluck('sim_card_code','sim_card_code');
//             tenancy()->end();
//         }else{
//             return SimCard::where('status','Available')->where('reseller_id',$record->reseller_id)->get()->pluck('sim_card_code','sim_card_code');
//         }
//     }

    public function simcardList($record){
        $this->user = User::find(auth()->user()->id);
        $reseller = Reseller::where('id',$record->reseller_id)->first();
        // if($this->user->tenant_role === 'admin2' && $reseller->tenant_id != "admin2" ){
        //     tenancy()->initialize($reseller->tenant_id);
        //     return SimCard::where('status','Available')->where('reseller_id',1)->get()->pluck('sim_card_code','sim_card_code');
        //     tenancy()->end();
        // }else{
        //     return SimCard::where('status','Available')->where('reseller_id',$record->reseller_id)->get()->pluck('sim_card_code','sim_card_code');
        // }
        if($this->user->tenant_role === 'admin2' || $this->user->tenant_role === 'user')
        {
            return SimCard::where('status','Available')->where('reseller_id',$record->reseller_id)->get()->pluck('sim_card_code','sim_card_code');
        }
    }

    public function sim_type_select($state)
    {
        if ($state != null) {
            $this->sim_type_sim_swap = $state;
            if ($state == "eSIM") {
                $this->hide_simcard_field = true;
                $this->hide_email_field = false;
            } else if ($state == "Physical"){
                $this->hide_simcard_field = false;
                $this->hide_email_field = true;
            }
        }
    }

    protected function getTableFilters(): array
    {
        return [
            // MultiSelectFilter::make('currentTeam')->relationship('currentTeam', 'name'),
        ];
    }

    // public function getTableRecordKey(Customer $record): string
    // {
    //     return '';
    // }

    protected  function getTableActions(): array
    {

            return [
                // Action::make('order details')
                //     ->iconButton()
                //     ->icon('heroicon-s-plus-circle')
                //     ->url(fn (Order $record): string => route('orders.show', $record)),
                Tables\Actions\ActionGroup::make([

                    // Tables\Actions\ViewAction::make(),
                    Action::make('Service Details')
                        ->label('Service Details')
                        ->iconButton()
                        ->openUrlInNewTab()
                        ->icon('gmdi-view-agenda-o')
                        // ->url(fn ($record) => "javascript:openViewRecordModal({$record->id})"),
                        ->url(function (MobileService $record) {
                            $order = $record->getOrderID($record->mobile_service_id);
                            if ($order !== null) {
                                return route('orders.view.complete.order', ['id' => $order->id]);
                            }
                            return null;
                        }),
                    Tables\Actions\Action::make('Service Barr')
                        ->label('Service Barr')
                        ->size('lg')
                        ->action(function (MobileService $record, array $data): void {
                            // $this->redirect('/services');
                        	$reseller = Reseller::where('id',$record->reseller_id)->first();
                            $res = $this->barMobileService($record);
                            if($res !== null){
                                $xml = new SimpleXMLElement($res);
                                $xpath = $xml->xpath('//return');
                                foreach ($xpath as $element) {
                                    if((string) $element->errorCode === "0"){
                                        tenancy()->initialize("admin2");
                                        $octane_order = new OctaneOrders();
                                        $octane_order->service_id = $record->mobile_service_id;
                                        $octane_order->octane_order_id = $element->orderId;
                                        $octane_order->action_type = 'service-suspend';
                                        $octane_order->status = 'pending';
                                        $octane_order->attempt = 0;
                                        $octane_order->metadata = "";

                                        $octane_order->save();

										if($reseller != null && $reseller->tenant_id != "admin2"){
                                            tenancy()->initialize($reseller->tenant_id);
                                            $service_log = new ServicesLog();
                                            $service_log->mobile_number = $record->mobile_number;
                                            $service_log->order_id =$record->order_id;
                                            $service_log->action = 'service-suspend';
                                            $service_log->octane_order_id = $element->orderId;
                                        	$service_log->notes = 'Service suspend';
                                            $service_log->performed_by = auth()->user()->name;
                                            $service_log->performed_by_tenant = $this->tenant_id;
                                            $service_log->save();

                                            tenancy()->initialize('admin2');
                                            $service_log = new ServicesLog();
                                            $service_log->mobile_number = $record->mobile_number;
                                            $service_log->order_id =$record->order_id;
                                            $service_log->action = 'service-suspend';
                                            $service_log->octane_order_id = $element->orderId;
                                        	$service_log->notes = 'Service suspend';
                                            $service_log->performed_by = auth()->user()->name;
                                            $service_log->performed_by_tenant = $this->tenant_id;
                                            $service_log->save();
                                        }else{
                                            tenancy()->initialize('admin2');
                                            $service_log = new ServicesLog();
                                            $service_log->mobile_number = $record->mobile_number;
                                            $service_log->order_id =$record->order_id;
                                            $service_log->action = 'service-suspend';
                                            $service_log->octane_order_id = $element->orderId;
                                        	$service_log->notes = 'Service suspend';
                                            $service_log->performed_by = auth()->user()->name;
                                            $service_log->performed_by_tenant = $this->tenant_id;
                                            $service_log->save();
                                        }
                                        // $record->service_status = 'suspended';
                                        // $record->save();
                                        Notification::make('suspend success')
                                            ->title('Success')
                                            ->duration(5000)
                                            ->body('Suspension request submitted. Service will be suspended within approximately 15 mins.')
                                            ->status('success') // This sets the notification to be an error notification
                                            ->send();
                                            break;
                                    }else{
                                        Notification::make('suspend error')
                                        ->title('Error')
                                        ->duration(5000)
                                        ->body("Error: Service suspension failed.")
                                        ->status('danger') // This sets the notification to be an error notification
                                        ->send();

                                    }
                                }
                            }else{
                                Notification::make('suspend api error')
                                ->title('Error')
                                ->duration(5000)
                                ->body("Error: Service suspension failed - Octane API error.")
                                ->status('danger') // This sets the notification to be an error notification
                                ->send();
                            }




                        })
                        ->visible(function (MobileService $record) {
                            return $record->service_status === 'Active';
                        })
                        ->form([
                        ])
                        ->requiresConfirmation()
                        ->modalSubheading(' ')
                        ->color('warning')
                        ->icon('gmdi-discount-o'),
                    Tables\Actions\Action::make('Service Unbarr')
                        ->label('Service Unbarr')
                        ->action(function (MobileService $record, array $data): void {
                            // $this->redirect('/services');
                        	$reseller = Reseller::where('id',$record->reseller_id)->first();
                            $res = $this->unBarMobileService($record);
                            if($res !== null){
                                $xml = new SimpleXMLElement($res);
                                $xpath = $xml->xpath('//return');
                                foreach ($xpath as $element) {
                                    if((string) $element->errorCode === "0"){
                                        tenancy()->initialize("admin2");
                                        $octane_order = new OctaneOrders();
                                        $octane_order->service_id = $record->mobile_service_id;
                                        $octane_order->octane_order_id = $element->orderId;
                                        $octane_order->action_type = 'service-reactivate';
                                        $octane_order->status = 'pending';
                                        $octane_order->attempt = 0;
                                        $octane_order->metadata = "";
                                        $octane_order->save();

                                    	if($reseller != null && $reseller->tenant_id != "admin2"){
                                            tenancy()->initialize($reseller->tenant_id);
                                            $service_log = new ServicesLog();
                                            $service_log->mobile_number = $record->mobile_number;
                                            $service_log->order_id =$record->order_id;
                                            $service_log->action = 'service-reactivate';
                                            $service_log->octane_order_id = $element->orderId;
                                        	$service_log->notes = 'Service reactivate';
                                            $service_log->performed_by = auth()->user()->name;
                                            $service_log->performed_by_tenant = $this->tenant_id;
                                            $service_log->save();

                                            tenancy()->initialize('admin2');
                                            $service_log = new ServicesLog();
                                            $service_log->mobile_number = $record->mobile_number;
                                            $service_log->order_id =$record->order_id;
                                            $service_log->action = 'service-reactivate';
                                            $service_log->octane_order_id = $element->orderId;
                                        	$service_log->notes = 'Service reactivate';
                                            $service_log->performed_by = auth()->user()->name;
                                            $service_log->performed_by_tenant = $this->tenant_id;
                                            $service_log->save();
                                        }else{
                                            tenancy()->initialize('admin2');
                                            $service_log = new ServicesLog();
                                            $service_log->mobile_number = $record->mobile_number;
                                            $service_log->order_id =$record->order_id;
                                            $service_log->action = 'service-reactivate';
                                            $service_log->octane_order_id = $element->orderId;
                                        	$service_log->notes = 'Service reactivate';
                                            $service_log->performed_by = auth()->user()->name;
                                            $service_log->performed_by_tenant = $this->tenant_id;
                                            $service_log->save();
                                        }

                                        Notification::make('reactivate success')
                                            ->title('Success')
                                            ->duration(5000)
                                            ->body('Reactivation request submitted.  Service will be reactivated within approximately 15 mins.')
                                            ->status('success') // This sets the notification to be an error notification
                                            ->send();
                                            break;
                                    }else{
                                        Notification::make('reactivate error')
                                        ->title('Error')
                                        ->duration(5000)
                                        ->body("Error: Service reactivation failed.")
                                        ->status('danger') // This sets the notification to be an error notification
                                        ->send();

                                    }
                                }
                            }else{
                                Notification::make('reactivate error')
                                ->title('Error')
                                ->duration(5000)
                                ->body("Error: Service reactivation failed - Octane API error")
                                ->status('danger') // This sets the notification to be an error notification
                                ->send();
                            }



                        })
                		->visible(function (MobileService $record) {
                            return $record->service_status === 'Suspended';
                        })
                        ->form([
                        ])
                        ->requiresConfirmation()
                        ->modalSubheading(' ')
                        ->color('success')
                        ->icon('grommet-connect'),
                    Tables\Actions\Action::make('Service Change Plan')
                        ->label('Change Package/Option')

                        ->hidden(
                            function (MobileService $record) {
                                $octane_order = OctaneOrders::where('status', 'pending')->where('action_type','service-plan-change')->where('service_id',$record->id)->first();
                                if (!$octane_order) {
                                    return false; // not disabled if no other record found
                                }
                                return true;
                            }
                        )
                        ->action(function (MobileService $record, array $data): void {
						tenancy()->initialize($this->tenant_id);

                        //Retrieve Reseller ID of the Record
                        $reseller = Reseller::where('id',$record->reseller_id)->first();
                        if ($reseller !== null)
                        {
                            //Set reseller tenant_id
                            $reseller_tenant_id = $reseller->tenant_id;

                            if($this->allow_plan_change == true)
                            {
                                if($data['wholesale_package_id']!= null && $data['wholesale_package_option_id'] != null && isset($data['datapool']))
                                {
                                    try
                                    {
                                        //Find Dest Datapool
                                        $dest_datapool = DataPool::find($data['datapool']);
										$datapoolAvailability = $this->checkLimit($dest_datapool);
                                        if($datapoolAvailability >=300){
                                        	Notification::make()
                                                        ->title('Error: Data pool limit exceeded.')
                                                        ->danger()
                                                        ->persistent()
                                                        ->send();
                                                return;
                                        }
                                        if(isset($data['effective_date']) && $data['effective_date'] == "anniversary_date")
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
                                            //$current_date_dmy = Carbon::now()->startOfMonth()->addDays(26)->format('d-m-Y');
                                        }
                                        else
                                        {
                                            $effective_date_dmy = now()->format('d-m-Y');
                                            $effective_date_ymd = now()->format('Y-m-d');
                                        }

                                        $wholesalePackageOption = WholesalePackageOption::find($data['wholesale_package_option_id']);

                                        if($wholesalePackageOption != null)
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
                                                        //Find New Packages
                                                        $wholesalePackage = WholesalePackage::find($data['wholesale_package_id']);
                                                        $wholesalePackageOption = WholesalePackageOption::find($data['wholesale_package_option_id']);
                                                        if(isset($data['retail_package_id'])){
                                                            $retailPackage = RetailPackage::find($data['retail_package_id']);
                                                        }
                                                        if(isset($data['retail_package_option_id'])){
                                                            $retailPackageOption = RetailPackageOption::find($data['retail_package_option_id']);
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


                                                                //Find Existing Packages
                                                                $existingWholesalePackage = WholesalePackage::find($record->wholesale_package_id);
                                                                $existingWholesalePackageOption = WholesalePackageOption::find($record->wholesale_package_option_id);
                                                                if(isset($record->retail_package_id)){
                                                                    $existingRetailPackage = RetailPackage::find($record->retail_package_id);
                                                                }
                                                                if(isset($record->retail_package_option_id)){
                                                                    $existingRetailPackageOption = RetailPackageOption::find($record->retail_package_option_id);
                                                                }

                                                                $metadata = [
                                                                    "wholesale_package_id" => isset($wholesalePackage) ? $wholesalePackage->wholesale_package_code : $existingWholesalePackage->wholesale_package_code,
                                                                    "wholesale_package_option_id" => isset($wholesalePackageOption) ? $wholesalePackageOption->wholesale_package_option_code : $existingWholesalePackageOption->wholesale_package_option_code,
                                                                    "retail_package_id" => isset($retailPackage) ? $retailPackage->retail_package_code : null,
                                                                    "retail_package_option_id" =>isset($retailPackageOption) ? $retailPackageOption->retail_package_option_code : null,
                                                                    "effective_date" =>isset($data['effective_date']) ? $data['effective_date'] : "anniversary_date",
                                                                ];
                                                                // Convert array to JSON
                                                                $json = json_encode($metadata);

                                                                // Encode JSON to Base64
                                                                $base64MetaData = base64_encode($json);
                                                                tenancy()->initialize("admin2");
                                                                $octane_order = new OctaneOrders();
                                                                $octane_order->service_id = $record->mobile_service_id;
                                                                $octane_order->octane_order_id = $order_id;
                                                                $octane_order->action_type = 'service-plan-change';
                                                                $octane_order->status = 'pending';
                                                                $octane_order->attempt = 0;
                                                                $octane_order->metadata = $base64MetaData;
                                                                $octane_order->save();

                                                            	tenancy()->initialize($this->tenant_id);
                                                                $reseller = Reseller::where('id',$record->reseller_id)->first();
                                                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                                                    tenancy()->initialize($reseller->tenant_id);
                                                                    $service_log = new ServicesLog();
                                                                    $service_log->mobile_number = $record->mobile_number;
                                                                    $service_log->order_id =$record->order_id;
                                                                    $service_log->action = 'service-plan-change';
                                                                    $service_log->octane_order_id = $element->orderId;
                                                                    $service_log->performed_by = auth()->user()->name;
                                                                    $service_log->performed_by_tenant = $this->tenant_id;
                                                                    $service_log->save();

                                                                    tenancy()->initialize('admin2');
                                                                    $service_log = new ServicesLog();
                                                                    $service_log->mobile_number = $record->mobile_number;
                                                                    $service_log->order_id =$record->order_id;
                                                                    $service_log->action = 'service-plan-change';
                                                                    $service_log->octane_order_id = $element->orderId;
                                                                    $service_log->performed_by = auth()->user()->name;
                                                                    $service_log->performed_by_tenant = $this->tenant_id;
                                                                    $service_log->save();
                                                                }else{
                                                                    tenancy()->initialize('admin2');
                                                                    $service_log = new ServicesLog();
                                                                    $service_log->mobile_number = $record->mobile_number;
                                                                    $service_log->order_id =$record->order_id;
                                                                    $service_log->action = 'service-plan-change';
                                                                    $service_log->octane_order_id = $element->orderId;
                                                                    $service_log->performed_by = auth()->user()->name;
                                                                    $service_log->performed_by_tenant = $this->tenant_id;
                                                                    $service_log->save();
                                                                
                                                                	if($reseller->tenant_id != 'admin2'){
                                                                        tenancy()->initialize($reseller->tenant_id);
                                                                        $service_log = new ServicesLog();
                                                                        $service_log->mobile_number = $record->mobile_number;
                                                                        $service_log->order_id =$record->order_id;
                                                                        $service_log->action = 'service-plan-change';
                                                                        $service_log->octane_order_id = $element->orderId;
                                                                        $service_log->performed_by = auth()->user()->name;
                                                                        $service_log->performed_by_tenant = $this->tenant_id;
                                                                        $service_log->save();
                                                                    }
                                                                }

                                                                // $record->update(['background_job_status' => 'Change-Plan-Pending-Add-Pending',
                                                                //                 'background_job_datapool_id' => $data['datapool'],
                                                                //                 'background_job_order_id' => $order_id,
                                                                //                 'background_vendor_product_code' => $vendor_product_code,
                                                                //                 'background_wholesale_package_id' => $data['wholesale_package_id'],
                                                                //                 'background_wholesale_package_option_id' => $data['wholesale_package_option_id'],
                                                                //                 'background_retail_package_id' => $data['retail_package_id'],
                                                                //                 'background_retail_package_option_id' => $data['retail_package_option_id']
                                                                //                 ]);

                                                        /* New Code */
                                                                //Save in tenant DB if selected reseller is not admin2
                                                                if($reseller_tenant_id != "admin2")
                                                                {
                                                                    tenancy()->initialize($reseller_tenant_id);

                                                                    //Set reseller id to 1 as this is tenant db
                                                                    $reseller_id = 1;

                                                                    //Find Datapool in tenant db
                                                                    $tenant_datapool = DataPool::where('datapool_id',$dest_datapool->datapool_id)->first();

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
                                                                    $tenant_service_log = new servicesLog();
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

                                                                $admin_datapool = DataPool::where('datapool_id',$dest_datapool->datapool_id)->first();
                                                                $admin_datapool_id = $admin_datapool->id;

                                                                //Find admin service on admin db
                                                                $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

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
                                                                $admin_service_log->notes = 'To datapool id :'.$dest_datapool->datapool_id;
                                                                $admin_service_log->performed_by = auth()->user()->name;
                                                                $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                                $admin_service_log->save();
                                                    /* End New Code*/

                                                                if($dest_datapool != null)
                                                                {
                                                                    $datapool_name = $dest_datapool->description;
                                                                }

                                                                Notification::make('Change plan success')
                                                                ->title('Success')
                                                                ->duration(5000)
                                                                ->body('Plan change request submitted.  Plan will be updated within approximately 15 mins.'."<br>".
                                                                        'Service will be added to '.$datapool_name.' within appoximately 30 mins')

                                                                ->status('success') // This sets the notification to be an error notification
                                                                ->send();

                                                            }
                                                            else
                                                            {
                                                                Notification::make('Change plan error')
                                                                ->title('Error')
                                                                ->duration(5000)
                                                                ->body("Error: Plan change failed :".$element->errorMessage)
                                                                ->status('danger') // This sets the notification to be an error notification
                                                                ->send();
                                                            }
                                                        }

                                                    }
                                                    else
                                                    {
                                                        //$datapool = DataPool::find($data['datapool']);

                                                        if($dest_datapool != null)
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
                                                                                            <providerId>'.$dest_datapool->datapool_id.'</providerId>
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
                                                                            $tenant_datapool = DataPool::where('datapool_id',$dest_datapool->datapool_id)->first();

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

                                                                        $admin_datapool = DataPool::where('datapool_id',$dest_datapool->datapool_id)->first();
                                                                        $admin_datapool_id = $admin_datapool->id;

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
                                                                        $admin_service_log->notes = 'To datapool id :'.$dest_datapool->datapool_id;
                                                                        $admin_service_log->performed_by = auth()->user()->name;
                                                                        $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                                        $admin_service_log->save();

                                                                        Notification::make('Change plan success')
                                                                        ->title('Success')
                                                                        ->duration(5000)
                                                                        ->body('Plan change request submitted.  Plan will be updated within approximately 15 mins.'."<br>".
                                                                                'Service will be added to '.$dest_datapool->description.' within appoximately 30 mins')

                                                                        ->status('success') // This sets the notification to be an error notification
                                                                        ->send();

                                                                    }
                                                                    else
                                                                    {
                                                                        $record->update([
                                                                        'wholesale_package_id' => $data['wholesale_package_id'],
                                                                        'wholesale_package_option_id' => $data['wholesale_package_option_id'],
                                                                        'retail_package_id' => $data['retail_package_id'],
                                                                        'retail_package_option_id' => $data['retail_package_option_id']
                                                                        ]);

                                                                        Notification::make()
                                                                        ->title('Error: Service add failed')
                                                                        ->duration(5000)
                                                                        ->danger()
                                                                        ->send();

                                                                        Notification::make('Change plan success')
                                                                        ->title('Success')
                                                                        ->duration(5000)
                                                                        ->body('Plan change request submitted. Plan will be updated within approximately 15 mins.')
                                                                        ->status('success') // This sets the notification to be an success notification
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
                                        catch(\Throwable $e)
                                        {
                                            Notification::make()
                                            ->title('Error: Exception error adding service to Data Pool')
                                            ->danger()
                                            ->persistent()
                                            ->send();
                                        }
                                }


                                else if($data['wholesale_package_option_id'] != null){
                                    if(isset($data['effective_date']) && $data['effective_date'] == "anniversary_date")
                                    {
                                        $effective_date = "anniversary_date";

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
                                        $date     = $effectiveDate->format('d-m-Y');
                                        $date_ymd = $effectiveDate->format('Y-m-d');
                                    }
                                    else
                                    {
                                        $effective_date = "immediate";

                                        $date = Carbon::now()->format('d-m-Y');
                                        $date_ymd =  Carbon::now()->format('Y-m-d');
                                    }

                                    //Find New Packages
                                    $wholesalePackage = WholesalePackage::find($data['wholesale_package_id']);
                                    $wholesalePackageOption = WholesalePackageOption::find($data['wholesale_package_option_id']);
                                    if(isset($data['retail_package_id'])){
                                        $retailPackage = RetailPackage::find($data['retail_package_id']);
                                    }
                                    if(isset($data['retail_package_option_id'])){
                                        $retailPackageOption = RetailPackageOption::find($data['retail_package_option_id']);
                                    }
                                    $vendorProduct = VendorProduct::find($wholesalePackageOption->vendor_inventory_id);
                                    // dd($wholesalePackage->wholesale_package_code);



                                    //Check whether service is in a datapool
                                    if($record->datapool_id != null)
                                    {
                                        $is_record_in_pool = true;
                                    }
                                    else
                                    {
                                        $is_record_in_pool = false;
                                    }

                                    //record is not in a datapool or record is in a datapool but new package is pool compatible
                                    if(($is_record_in_pool == false) || ($is_record_in_pool == true && $vendorProduct->datapool == 1 ) )
                                    {
                                        if($vendorProduct != null){
                                            $res = $this->changeMobilePlan($record,$vendorProduct->vendor_product_code,$date);
                                            if($res !== null){
                                                $xml = new SimpleXMLElement($res);
                                                $xpath = $xml->xpath('//return');
                                                foreach ($xpath as $element) {
                                                    if((string) $element->errorCode === "0"){

                                                        //Find Existing Plans
                                                        $existingWholesalePackage = WholesalePackage::find($record->wholesale_package_id);
                                                        $existingWholesalePackageOption = WholesalePackageOption::find($record->wholesale_package_option_id);
                                                        if(isset($record->retail_package_id)){
                                                            $existingRetailPackage = RetailPackage::find($record->retail_package_id);
                                                        }
                                                        if(isset($record->retail_package_option_id)){
                                                            $existingRetailPackageOption = RetailPackageOption::find($record->retail_package_option_id);
                                                        }

                                                       $metadata = [
                                                            "wholesale_package_id" => isset($wholesalePackage) ? $wholesalePackage->wholesale_package_code : $existingWholesalePackage->wholesale_package_code,
                                                            "wholesale_package_option_id" => isset($wholesalePackageOption) ? $wholesalePackageOption->wholesale_package_option_code : $existingWholesalePackageOption->wholesale_package_option_code,
                                                            "retail_package_id" => isset($retailPackage) ? $retailPackage->retail_package_code : null,
                                                            "retail_package_option_id" =>isset($retailPackageOption) ? $retailPackageOption->retail_package_option_code : null,
                                                            "effective_date" =>isset($data['effective_date']) ? $data['effective_date'] : null,
                                                        ];
                                                        // Convert array to JSON
                                                        $json = json_encode($metadata);

                                                        // Encode JSON to Base64
                                                        $base64MetaData = base64_encode($json);
                                                        tenancy()->initialize("admin2");
                                                        $octane_order = new OctaneOrders();
                                                        $octane_order->service_id = $record->mobile_service_id;
                                                        $octane_order->octane_order_id = $element->orderId;
                                                        $octane_order->action_type = 'service-plan-change';
                                                        $octane_order->status = 'pending';
                                                        $octane_order->attempt = 0;
                                                        $octane_order->metadata = $base64MetaData;
                                                        $octane_order->save();

                                                        $reseller = Reseller::where('id',$record->reseller_id)->first();
                                                        if($reseller != null && $reseller->tenant_id != "admin2"){
                                                                    tenancy()->initialize($reseller->tenant_id);
                                                                    $service_log = new ServicesLog();
                                                                    $service_log->mobile_number = $record->mobile_number;
                                                                    $service_log->order_id =$record->order_id;
                                                                    $service_log->action = 'service-plan-change';
                                                                    $service_log->octane_order_id = $element->orderId;
                                                                    $service_log->performed_by = auth()->user()->name;
                                                                    $service_log->performed_by_tenant = $this->tenant_id;
                                                                    $service_log->save();

                                                                    tenancy()->initialize('admin2');
                                                                    $service_log = new ServicesLog();
                                                                    $service_log->mobile_number = $record->mobile_number;
                                                                    $service_log->order_id =$record->order_id;
                                                                    $service_log->action = 'service-plan-change';
                                                                    $service_log->octane_order_id = $element->orderId;
                                                                    $service_log->performed_by = auth()->user()->name;
                                                                    $service_log->performed_by_tenant = $this->tenant_id;
                                                                    $service_log->save();
                                                                }else{
                                                                    tenancy()->initialize('admin2');
                                                                    $service_log = new ServicesLog();
                                                                    $service_log->mobile_number = $record->mobile_number;
                                                                    $service_log->order_id =$record->order_id;
                                                                    $service_log->action = 'service-plan-change';
                                                                    $service_log->octane_order_id = $element->orderId;
                                                                    $service_log->performed_by = auth()->user()->name;
                                                                    $service_log->performed_by_tenant = $this->tenant_id;
                                                                    $service_log->save();
                                                                }
                                                        // 11134682
                                                        // $record->wholesale_package_id = isset($data['wholesale_package_id']) ? $data['wholesale_package_id'] : $record->wholesale_packawholesale_package_idge_option_id;
                                                        // $record->wholesale_package_option_id = isset($data['wholesale_package_option_id']) ? $data['wholesale_package_option_id'] : $record->wholesale_package_option_id;
                                                        // $record->retail_package_id = isset($data['retail_package_id']) ? $data['retail_package_id'] : $record->retail_package_id;
                                                        // $record->retail_package_option_id = isset($data['retail_package_option_id']) ? $data['retail_package_option_id'] : $record->retail_package_option_id;
                                                        // $record->save();
                                                        Notification::make('change plan success')
                                                            ->title('Success')
                                                            ->duration(5000)
                                                            ->body('Plan change request submitted.  Plan will be updated within approximately 15 mins.')

                                                            ->status('success') // This sets the notification to be an error notification
                                                            ->send();
                                                            break;
                                                    }else{
                                                        Notification::make('change plan error')
                                                        ->title('Error')
                                                        ->duration(5000)
                                                        ->body("Error: Plan change failed :".$element->errorMessage)
                                                        ->status('danger') // This sets the notification to be an error notification
                                                        ->send();

                                                    }
                                                }
                                            }else{
                                                Notification::make()
                                                    ->title('Error')
                                                    ->duration(5000)
                                                    ->body("Error: Plan change failed - Octane API error.")
                                                    ->status('danger') // This sets the notification to be an error notification
                                                    ->send();
                                            }

                                        }else{
                                            Notification::make()
                                                    ->title('Error')
                                                    ->duration(5000)
                                                    ->body("Error: Plan is not valid.")
                                                    ->status('danger') // This sets the notification to be an error notification
                                                    ->send();
                                        }
                                    }
                                    else //record is in a pool and new plan is non pooling plan
                                    {
                                        //Remove Consumer from Pool First & set a background job to plan change after removing from the pool
                                        // dd('r.f.p');
                                        $order_id = $this->removeServiceFromPool($date_ymd,$record->mobile_number);

                                        if($order_id != null)
                                        {
                                            //set current reseller id and reseller_tenant_id
                                            $reseller_id = $record->reseller_id;
                                            $reseller = Reseller::where('id',$reseller_id)->first();
                                            if ($reseller !== null)
                                            {
                                                $reseller_tenant_id = $reseller->tenant_id;

                                                if($reseller_tenant_id != "admin2")
                                                {
                                                    tenancy()->initialize($reseller_tenant_id);

                                                    //Find tenant service on tenant db
                                                    $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                    $tenant_service->update([
                                                        'notes' => $order_id,
                                                        'status_in_datapool' => 2,
                                                        'background_job_status' => 'Remove-Pending-Change-Plan-Pending',
                                                        'background_job_order_id' => $order_id

                                                    ]);
                                                }

                                                //Save in Admin Database always for any reseller
                                                tenancy()->initialize("admin2");

                                                //Find wholesale and retail packages and options in admin db
                                                $admin_new_wholesale_package        = WholesalePackage::where('wholesale_package_code',$wholesalePackage->wholesale_package_code)->first();

                                                if($admin_new_wholesale_package != null)
                                                {
                                                    $admin_new_wholesale_package_option = WholesalePackageOption::where('wholesale_package_id', $admin_new_wholesale_package->id)
                                                    ->where('wholesale_package_option_code',  $wholesalePackageOption->wholesale_package_option_code)
                                                    ->first();

                                                }

                                                if(isset($retailPackage))
                                                {
                                                    $admin_new_retail_package  = RetailPackage::where('retail_package_code',$retailPackage->retail_package_code)->first();
                                                }
                                                else
                                                {
                                                    $admin_new_retail_package = null;
                                                }

                                                if(isset($retailPackageOption) && $admin_new_retail_package != null)
                                                {
                                                    $admin__new_retail_package_option = RetailPackageOption::where('retail_package_id', $admin_new_retail_package->id)
                                                                                            ->where('retail_package_option_code',  $retailPackageOption->retail_package_option_code)
                                                                                            ->first();
                                                }
                                                else
                                                {
                                                    $admin__new_retail_package_option = null;
                                                }

                                                $admin_new_vendor_product         = VendorProduct::where('vendor_product_code',$vendorProduct->vendor_product_code)->first();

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
                                                    'background_retail_package_id' => isset($admin_new_retail_package) ? $admin_new_retail_package->id : null,
                                                    'background_retail_package_option_id' =>isset($admin__new_retail_package_option) ? $admin__new_retail_package_option->id : null,
                                                    'background_effective_date' => $effective_date
                                                ]);

                                                if($effective_date == 'immediate')
                                                {
                                                    Notification::make('change plan success')
                                                    ->title('Success')
                                                    ->duration(5000)
                                                    ->body('Plan change request submitted.  Plan will be updated within approximately 30 mins.')

                                                    ->status('success')
                                                    ->send();
                                                }
                                                else
                                                {
                                                    Notification::make('change plan success')
                                                    ->title('Success')
                                                    ->duration(5000)
                                                    ->body('Plan change request submitted.  Plan will be updated on anniverary date.')

                                                    ->status('success')
                                                    ->send();
                                                }
                                                tenancy()->initialize('admin2');
                                                $service_log = new ServicesLog();
                                                $service_log->mobile_number = $record->mobile_number;
                                                $service_log->order_id =$record->order_id;
                                                $service_log->action = 'service-plan-change';
                                                $service_log->octane_order_id = $order_id;
                                                $service_log->performed_by = auth()->user()->name;
                                                $service_log->performed_by_tenant = $this->tenant_id;
                                                $service_log->save();

                                            }
                                            else{
                                                Notification::make('change plan error')
                                                ->title('Error')
                                                ->duration(5000)
                                                ->body("Error: Plan change failed : Reseller is Null")
                                                ->status('danger') // This sets the notification to be an error notification
                                                ->send();

                                            }

                                        }
                                        else{
                                            Notification::make('change plan error')
                                            ->title('Error')
                                            ->duration(5000)
                                            ->body("Error: Plan change failed")
                                            ->status('danger') // This sets the notification to be an error notification
                                            ->send();

                                        }

                                    }

                                }
                            }
                            else
                            {
                                Notification::make()
                                ->title('Problem Changing Plans in Octane')
                                ->duration(5000)
                                ->body('Changes to a plan with the same included data are only allowed on 27th of the month.')
                                ->status('danger')
                                ->send();
                            }
                        }
                        else
                        {
                            Notification::make()
                            ->title('Problem Changing Plans in Octane')
                            ->duration(5000)
                            ->body('reseller not fetching failed')
                            ->status('danger')
                            ->send();
                        }

                        })
                        ->form([
                            // Forms\Components\DatePicker::make('aniversary_date')
                            // ->label('Anniversary Date')
                            // ->required(),
                            Forms\Components\Select::make('effective_date')
                                    ->label("Effective Date")
                                    // ->reactive()
                                    // ->inline()
                                    ->default('anniversary_date')
                                    ->options([
                                        'immediate' => 'Immediate',
                                        'anniversary_date' => 'Anniversary Date',
                                        ])
                                    ->reactive()
                                    ->afterStateUpdated(function ($state) {
                                        if($state != null){
                                            $this->effective_date = $state;
                                        }
                                    }),
                            Forms\Components\Select::make('wholesale_package_id')
                                ->label("Wholesale Package")
                                ->searchable()
                                ->required()
                                ->reactive()
                                ->afterStateUpdated(function ($state) {
                                    if($state != null){
                                            $this->change_wholesale_option_id_show = false;
                                            $this->select_wholesale_package_id = $state;
                                            $wholesale_package = WholesalePackage::find($state);
                                            // $this->wholesale_mrc = $wholesale_package->wholesale_mrc;
                                            if( $this->tenant_id == "admin2"){
                                                $this->show_reseller_retail_packages = true;
                                            }else{
                                                $this->show_reseller_retail_packages = false;
                                            }
                                            $this->show_reseller_wholesale_options_packages = true;


                                    }else{
                                        $this->form->state['wholesale_package_option_id'] = null;
                                        $this->change_wholesale_option_id_show = true;
                                        $this->wholesale_package_option_id = " ";
                                    }
                                    // Clear the dependent fields when the selection changes.
                                    // if($this->select_wholesale_package_id != null && $state != $this->select_wholesale_package_id){
                                    //     // dd('djdjdj');


                                    // }

                                })
                                // ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleSelectChange($state))
                                ->options(function (MobileService $record) {
                                    return  WholesalePackage::where('reseller_id',$record->reseller_id)->where('status', 'active')->pluck('wholesale_package_name','id');;
                            }),

                            Forms\Components\Select::make('wholesale_package_option_id')
                                ->label("Wholesale Package Option")
                                ->searchable()
                                ->disablePlaceholderSelection()
                                ->reactive()

                                // ->hidden($this->change_wholesale_option_id_show)
                                // ->hidden(fn (Closure $get): bool => $get('change_wholesale_option_id_show') == false)
                                ->required()
                                // ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleOptionSelectChange($state))
                                ->afterStateUpdated(fn (MobileService $record,$state) => $this->onResellerWholesaleOptionSelectChange($record,$state))
                                        ->options(function () {
                                            return  WholesalePackageOption::where('wholesale_package_id',$this->select_wholesale_package_id)->whereNotNull('vendor_inventory_id')->where('vendor_inventory_id', '>', 0)->where('vendor_inventory_id', '!=', '')->orderBy('data_allownce', 'asc')->get()->mapWithKeys(function ($wholesale_package_option) {
                                                if($wholesale_package_option !== null ){

                                                    return [$wholesale_package_option->id => $wholesale_package_option->wholesale_package_option_code . ' - ' . $wholesale_package_option->wholesale_package_option_name];

                                                }
                                            });
                                        }),
                            Forms\Components\Select::make('datapool')
                                ->label("Datapool")
                        		->reactive()
                                //->hidden(fn (Closure $get): bool => $get('show_data_pool_input') == false)
                                ->hidden(function (MobileService $record){
                                    if($record->datapool_id == null && $this->show_data_pool_input == true)
                                    {
                                        return false;
                                    }
                                    else
                                    {
                                        return true;
                                    }
                                })
                                ->required(function (MobileService $record){
                                    if($record->datapool_id == null)
                                    {
                                        return true;
                                    }
                                    else
                                    {
                                        return false;
                                    }
                                })

                                ->options(function (MobileService $record) {
                                    if($record->datapool_id == null)
                                    {
                                        return  DataPool::where('reseller_id',$record->reseller_id)->whereNot('datapool_id', 0)->whereNot('status', 3)->pluck('description', 'id');
                                    }
                                }),
                            Forms\Components\Select::make('retail_package_id')
                                ->label("Retail Package")
                                ->searchable()
                                ->reactive()
                        		->hidden(function(MobileService $record){
                                    $reseller = Reseller::select('retail_billing')
                                    ->where('id', $record->reseller_id)
                                    ->first();
                                    return $reseller->retail_billing === 'no';
                                })
                                ->afterStateUpdated(fn ($state) => $this->onResellerRetailsSelectChange($state))
                                ->options(function (MobileService $record) {
                                    return  RetailPackage::where('reseller_id',$record->reseller_id)->where('status', 'active')->whereIn('id',$this->match_retail_package_ids)->pluck('retail_package_name','id');
                            }),
                            Forms\Components\Select::make('retail_package_option_id')
                                ->label("Retail Package Option")
                                ->searchable()
                                ->disablePlaceholderSelection()
                        		->hidden(function(MobileService $record){
                                    $reseller = Reseller::select('retail_billing')
                                    ->where('id', $record->reseller_id)
                                    ->first();
                                    return $reseller->retail_billing === 'no';
                                })
                                // ->afterStateUpdated(fn ($state) => $this->onResellerRetailOptionSelectChange($state))
                                ->options(function () {
                                    return  RetailPackageOption::where('retail_package_id',$this->select_retail_package_id)->whereNotNull('vendor_inventory_id')->where('vendor_inventory_id', '>', 0)->where('vendor_inventory_id', '!=', '')->orderBy('data_allownce', 'asc')->where('vendor_inventory_id',$this->mobile_plan_id)->get()->mapWithKeys(function ($retail_package_option) {
                                        if($retail_package_option !== null ){
                                            return [$retail_package_option->id => $retail_package_option->retail_package_option_code . ' - ' . $retail_package_option->retail_package_option_name];

                                        }
                                    });
                                }),
                        ])
                        ->requiresConfirmation()
                        ->modalSubheading(' ')
                        ->color('primary')
                        ->icon('gmdi-change-circle-s'),
                    Tables\Actions\Action::make('Service Change Plan two')
                        ->label(new HtmlString('Change Package/Option<span class="label" style="background-color: #FF6500; color: white; padding: 5px 10px; border-radius: 5px;">
                        pending
                    </span>
                    '))
                    ->extraAttributes([
                        'style' => '  color: #333;                             '  // Adding inline CSS
                    ])
                        ->disabled(true)
                        ->hidden(
                            function (MobileService $record) {
                                $octane_order = OctaneOrders::where('status', 'pending')->where('action_type','service-plan-change')->where('service_id',$record->id)->first();
                                if (!$octane_order) {
                                    return true; // not disabled if no other record found
                                }
                                return false;
                            }
                        )
                        ->action(function (MobileService $record, array $data): void {
							                            tenancy()->initialize($this->tenant_id);

                            //Retrieve Reseller ID of the Record
                            $reseller = Reseller::where('id',$record->reseller_id)->first();
                            if ($reseller !== null)
                            {
                                //Set reseller tenant_id
                                $reseller_tenant_id = $reseller->tenant_id;

                                if($this->allow_plan_change == true)
                                {
                                    if($data['wholesale_package_id']!= null && $data['wholesale_package_option_id'] != null && isset($data['datapool']))
                                    {
                                        try
                                        {
                                            //Find Dest Datapool
                                            $dest_datapool = DataPool::find($data['datapool']);
                                            $datapoolAvailability = $this->checkLimit($dest_datapool);
                                            if($datapoolAvailability >=300){
                                                Notification::make()
                                                        ->title('Error: Data pool limit exceeded.')
                                                        ->danger()
                                                        ->persistent()
                                                        ->send();
                                                return;
                                            }
                                            if(isset($data['effective_date']) && $data['effective_date'] == "anniversary_date")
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
                                                //$current_date_dmy = Carbon::now()->startOfMonth()->addDays(26)->format('d-m-Y');
                                            }
                                            else
                                            {
                                                $effective_date_dmy = now()->format('d-m-Y');
                                                $effective_date_ymd = now()->format('Y-m-d');
                                            }

                                            $wholesalePackageOption = WholesalePackageOption::find($data['wholesale_package_option_id']);

                                            if($wholesalePackageOption != null)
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
                                                            //Find New Packages
                                                            $wholesalePackage = WholesalePackage::find($data['wholesale_package_id']);
                                                            $wholesalePackageOption = WholesalePackageOption::find($data['wholesale_package_option_id']);
                                                            if(isset($data['retail_package_id'])){
                                                                $retailPackage = RetailPackage::find($data['retail_package_id']);
                                                            }
                                                            if(isset($data['retail_package_option_id'])){
                                                                $retailPackageOption = RetailPackageOption::find($data['retail_package_option_id']);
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


                                                                    //Find Existing Packages
                                                                    $existingWholesalePackage = WholesalePackage::find($record->wholesale_package_id);
                                                                    $existingWholesalePackageOption = WholesalePackageOption::find($record->wholesale_package_option_id);
                                                                    if(isset($record->retail_package_id)){
                                                                        $existingRetailPackage = RetailPackage::find($record->retail_package_id);
                                                                    }
                                                                    if(isset($record->retail_package_option_id)){
                                                                        $existingRetailPackageOption = RetailPackageOption::find($record->retail_package_option_id);
                                                                    }

                                                                    $metadata = [
                                                                        "wholesale_package_id" => isset($wholesalePackage) ? $wholesalePackage->wholesale_package_code : $existingWholesalePackage->wholesale_package_code,
                                                                        "wholesale_package_option_id" => isset($wholesalePackageOption) ? $wholesalePackageOption->wholesale_package_option_code : $existingWholesalePackageOption->wholesale_package_option_code,
                                                                        "retail_package_id" => isset($retailPackage) ? $retailPackage->retail_package_code : null,
                                                                        "retail_package_option_id" =>isset($retailPackageOption) ? $retailPackageOption->retail_package_option_code : null,
                                                                        "effective_date" =>isset($data['effective_date']) ? $data['effective_date'] : "anniversary_date",
                                                                    ];
                                                                    // Convert array to JSON
                                                                    $json = json_encode($metadata);

                                                                    // Encode JSON to Base64
                                                                    $base64MetaData = base64_encode($json);
                                                                    tenancy()->initialize("admin2");
                                                                    $octane_order = new OctaneOrders();
                                                                    $octane_order->service_id = $record->mobile_service_id;
                                                                    $octane_order->octane_order_id = $order_id;
                                                                    $octane_order->action_type = 'service-plan-change';
                                                                    $octane_order->status = 'pending';
                                                                    $octane_order->attempt = 0;
                                                                    $octane_order->metadata = $base64MetaData;
                                                                    $octane_order->save();

                                                                    $reseller = Reseller::where('id',$record->reseller_id)->first();
                                                                    if($reseller != null && $reseller->tenant_id != "admin2"){
                                                                        tenancy()->initialize($reseller->tenant_id);
                                                                        $service_log = new ServicesLog();
                                                                        $service_log->mobile_number = $record->mobile_number;
                                                                        $service_log->order_id =$record->order_id;
                                                                        $service_log->action = 'service-plan-change';
                                                                        $service_log->octane_order_id = $element->orderId;
                                                                        $service_log->performed_by = auth()->user()->name;
                                                                        $service_log->performed_by_tenant = $this->tenant_id;
                                                                        $service_log->save();

                                                                        tenancy()->initialize('admin2');
                                                                        $service_log = new ServicesLog();
                                                                        $service_log->mobile_number = $record->mobile_number;
                                                                        $service_log->order_id =$record->order_id;
                                                                        $service_log->action = 'service-plan-change';
                                                                        $service_log->octane_order_id = $element->orderId;
                                                                        $service_log->performed_by = auth()->user()->name;
                                                                        $service_log->performed_by_tenant = $this->tenant_id;
                                                                        $service_log->save();
                                                                    }else{
                                                                        tenancy()->initialize('admin2');
                                                                        $service_log = new ServicesLog();
                                                                        $service_log->mobile_number = $record->mobile_number;
                                                                        $service_log->order_id =$record->order_id;
                                                                        $service_log->action = 'service-plan-change';
                                                                        $service_log->octane_order_id = $element->orderId;
                                                                        $service_log->performed_by = auth()->user()->name;
                                                                        $service_log->performed_by_tenant = $this->tenant_id;
                                                                        $service_log->save();
                                                                    }

                                                                    // $record->update(['background_job_status' => 'Change-Plan-Pending-Add-Pending',
                                                                    //                 'background_job_datapool_id' => $data['datapool'],
                                                                    //                 'background_job_order_id' => $order_id,
                                                                    //                 'background_vendor_product_code' => $vendor_product_code,
                                                                    //                 'background_wholesale_package_id' => $data['wholesale_package_id'],
                                                                    //                 'background_wholesale_package_option_id' => $data['wholesale_package_option_id'],
                                                                    //                 'background_retail_package_id' => $data['retail_package_id'],
                                                                    //                 'background_retail_package_option_id' => $data['retail_package_option_id']
                                                                    //                 ]);

                                                            /* New Code */
                                                                    //Save in tenant DB if selected reseller is not admin2
                                                                    if($reseller_tenant_id != "admin2")
                                                                    {
                                                                        tenancy()->initialize($reseller_tenant_id);

                                                                        //Set reseller id to 1 as this is tenant db
                                                                        $reseller_id = 1;

                                                                        //Find Datapool in tenant db
                                                                        $tenant_datapool = DataPool::where('datapool_id',$dest_datapool->datapool_id)->first();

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
                                                                        $tenant_service_log = new servicesLog();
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

                                                                    $admin_datapool = DataPool::where('datapool_id',$dest_datapool->datapool_id)->first();
                                                                    $admin_datapool_id = $admin_datapool->id;

                                                                    //Find admin service on admin db
                                                                    $admin_service = MobileService::where('mobile_number',$record->mobile_number)->first();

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
                                                                    $admin_service_log->notes = 'To datapool id :'.$dest_datapool->datapool_id;
                                                                    $admin_service_log->performed_by = auth()->user()->name;
                                                                    $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                                    $admin_service_log->save();
                                                        /* End New Code*/

                                                                    if($dest_datapool != null)
                                                                    {
                                                                        $datapool_name = $dest_datapool->description;
                                                                    }

                                                                    Notification::make('Change plan success')
                                                                    ->title('Success')
                                                                    ->duration(5000)
                                                                    ->body('Plan change request submitted.  Plan will be updated within approximately 15 mins.'."<br>".
                                                                            'Service will be added to '.$datapool_name.' within appoximately 30 mins')

                                                                    ->status('success') // This sets the notification to be an error notification
                                                                    ->send();

                                                                }
                                                                else
                                                                {
                                                                    Notification::make('Change plan error')
                                                                    ->title('Error')
                                                                    ->duration(5000)
                                                                    ->body("Error: Plan change failed :".$element->errorMessage)
                                                                    ->status('danger') // This sets the notification to be an error notification
                                                                    ->send();
                                                                }
                                                            }

                                                        }
                                                        else
                                                        {
                                                            //$datapool = DataPool::find($data['datapool']);

                                                            if($dest_datapool != null)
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
                                                                                                <providerId>'.$dest_datapool->datapool_id.'</providerId>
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
                                                                                $tenant_datapool = DataPool::where('datapool_id',$dest_datapool->datapool_id)->first();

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

                                                                            $admin_datapool = DataPool::where('datapool_id',$dest_datapool->datapool_id)->first();
                                                                            $admin_datapool_id = $admin_datapool->id;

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
                                                                            $admin_service_log->notes = 'To datapool id :'.$dest_datapool->datapool_id;
                                                                            $admin_service_log->performed_by = auth()->user()->name;
                                                                            $admin_service_log->performed_by_tenant = isset($this->tenant_id) ? $this->tenant_id : null;
                                                                            $admin_service_log->save();

                                                                            Notification::make('Change plan success')
                                                                            ->title('Success')
                                                                            ->duration(5000)
                                                                            ->body('Plan change request submitted.  Plan will be updated within approximately 15 mins.'."<br>".
                                                                                    'Service will be added to '.$dest_datapool->description.' within appoximately 30 mins')

                                                                            ->status('success') // This sets the notification to be an error notification
                                                                            ->send();

                                                                        }
                                                                        else
                                                                        {
                                                                            $record->update([
                                                                            'wholesale_package_id' => $data['wholesale_package_id'],
                                                                            'wholesale_package_option_id' => $data['wholesale_package_option_id'],
                                                                            'retail_package_id' => $data['retail_package_id'],
                                                                            'retail_package_option_id' => $data['retail_package_option_id']
                                                                            ]);

                                                                            Notification::make()
                                                                            ->title('Error: Service add failed')
                                                                            ->duration(5000)
                                                                            ->danger()
                                                                            ->send();

                                                                            Notification::make('Change plan success')
                                                                            ->title('Success')
                                                                            ->duration(5000)
                                                                            ->body('Plan change request submitted. Plan will be updated within approximately 15 mins.')
                                                                            ->status('success') // This sets the notification to be an success notification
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
                                            catch(\Throwable $e)
                                            {
                                            // dd($e);
                                                Notification::make()
                                                ->title('Error: Exception error adding service to Data Pool')
                                                ->danger()
                                                ->persistent()
                                                ->send();
                                            }
                                    }


                                    else if($data['wholesale_package_option_id'] != null){
                                        if(isset($data['effective_date']) && $data['effective_date'] == "anniversary_date")
                                        {
                                            $effective_date = "anniversary_date";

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
                                            $date     = $effectiveDate->format('d-m-Y');
                                            $date_ymd = $effectiveDate->format('Y-m-d');
                                        }
                                        else
                                        {
                                            $effective_date = "immediate";

                                            $date = Carbon::now()->format('d-m-Y');
                                            $date_ymd =  Carbon::now()->format('Y-m-d');
                                        }

                                        //Find New Packages
                                        $wholesalePackage = WholesalePackage::find($data['wholesale_package_id']);
                                        $wholesalePackageOption = WholesalePackageOption::find($data['wholesale_package_option_id']);
                                        if(isset($data['retail_package_id'])){
                                            $retailPackage = RetailPackage::find($data['retail_package_id']);
                                        }
                                        if(isset($data['retail_package_option_id'])){
                                            $retailPackageOption = RetailPackageOption::find($data['retail_package_option_id']);
                                        }
                                        $vendorProduct = VendorProduct::find($wholesalePackageOption->vendor_inventory_id);
                                        // dd($wholesalePackage->wholesale_package_code);



                                        //Check whether service is in a datapool
                                        if($record->datapool_id != null)
                                        {
                                            $is_record_in_pool = true;
                                        }
                                        else
                                        {
                                            $is_record_in_pool = false;
                                        }

                                        //record is not in a datapool or record is in a datapool but new package is pool compatible
                                        if(($is_record_in_pool == false) || ($is_record_in_pool == true && $vendorProduct->datapool == 1 ) )
                                        {
                                            if($vendorProduct != null){
                                                $res = $this->changeMobilePlan($record,$vendorProduct->vendor_product_code,$date);
                                                if($res !== null){
                                                    $xml = new SimpleXMLElement($res);
                                                    $xpath = $xml->xpath('//return');
                                                    foreach ($xpath as $element) {
                                                        if((string) $element->errorCode === "0"){

                                                            //Find Existing Plans
                                                            $existingWholesalePackage = WholesalePackage::find($record->wholesale_package_id);
                                                            $existingWholesalePackageOption = WholesalePackageOption::find($record->wholesale_package_option_id);
                                                            if(isset($record->retail_package_id)){
                                                                $existingRetailPackage = RetailPackage::find($record->retail_package_id);
                                                            }
                                                            if(isset($record->retail_package_option_id)){
                                                                $existingRetailPackageOption = RetailPackageOption::find($record->retail_package_option_id);
                                                            }

                                                           $metadata = [
                                                                "wholesale_package_id" => isset($wholesalePackage) ? $wholesalePackage->wholesale_package_code : $existingWholesalePackage->wholesale_package_code,
                                                                "wholesale_package_option_id" => isset($wholesalePackageOption) ? $wholesalePackageOption->wholesale_package_option_code : $existingWholesalePackageOption->wholesale_package_option_code,
                                                                "retail_package_id" => isset($retailPackage) ? $retailPackage->retail_package_code : null,
                                                                "retail_package_option_id" =>isset($retailPackageOption) ? $retailPackageOption->retail_package_option_code : null,
                                                                "effective_date" =>isset($data['effective_date']) ? $data['effective_date'] : null,
                                                            ];
                                                            // Convert array to JSON
                                                            $json = json_encode($metadata);

                                                            // Encode JSON to Base64
                                                            $base64MetaData = base64_encode($json);
                                                            tenancy()->initialize("admin2");
                                                            $octane_order = new OctaneOrders();
                                                            $octane_order->service_id = $record->mobile_service_id;
                                                            $octane_order->octane_order_id = $element->orderId;
                                                            $octane_order->action_type = 'service-plan-change';
                                                            $octane_order->status = 'pending';
                                                            $octane_order->attempt = 0;
                                                            $octane_order->metadata = $base64MetaData;
                                                            $octane_order->save();

                                                            $reseller = Reseller::where('id',$record->reseller_id)->first();
                                                            if($reseller != null && $reseller->tenant_id != "admin2"){
                                                                        tenancy()->initialize($reseller->tenant_id);
                                                                        $service_log = new ServicesLog();
                                                                        $service_log->mobile_number = $record->mobile_number;
                                                                        $service_log->order_id =$record->order_id;
                                                                        $service_log->action = 'service-plan-change';
                                                                        $service_log->octane_order_id = $element->orderId;
                                                                        $service_log->performed_by = auth()->user()->name;
                                                                        $service_log->performed_by_tenant = $this->tenant_id;
                                                                        $service_log->save();

                                                                        tenancy()->initialize('admin2');
                                                                        $service_log = new ServicesLog();
                                                                        $service_log->mobile_number = $record->mobile_number;
                                                                        $service_log->order_id =$record->order_id;
                                                                        $service_log->action = 'service-plan-change';
                                                                        $service_log->octane_order_id = $element->orderId;
                                                                        $service_log->performed_by = auth()->user()->name;
                                                                        $service_log->performed_by_tenant = $this->tenant_id;
                                                                        $service_log->save();
                                                                    }else{
                                                                        tenancy()->initialize('admin2');
                                                                        $service_log = new ServicesLog();
                                                                        $service_log->mobile_number = $record->mobile_number;
                                                                        $service_log->order_id =$record->order_id;
                                                                        $service_log->action = 'service-plan-change';
                                                                        $service_log->octane_order_id = $element->orderId;
                                                                        $service_log->performed_by = auth()->user()->name;
                                                                        $service_log->performed_by_tenant = $this->tenant_id;
                                                                        $service_log->save();
                                                                    }
                                                            // 11134682
                                                            // $record->wholesale_package_id = isset($data['wholesale_package_id']) ? $data['wholesale_package_id'] : $record->wholesale_packawholesale_package_idge_option_id;
                                                            // $record->wholesale_package_option_id = isset($data['wholesale_package_option_id']) ? $data['wholesale_package_option_id'] : $record->wholesale_package_option_id;
                                                            // $record->retail_package_id = isset($data['retail_package_id']) ? $data['retail_package_id'] : $record->retail_package_id;
                                                            // $record->retail_package_option_id = isset($data['retail_package_option_id']) ? $data['retail_package_option_id'] : $record->retail_package_option_id;
                                                            // $record->save();
                                                            Notification::make('change plan success')
                                                                ->title('Success')
                                                                ->duration(5000)
                                                                ->body('Plan change request submitted.  Plan will be updated within approximately 15 mins.')

                                                                ->status('success') // This sets the notification to be an error notification
                                                                ->send();
                                                                break;
                                                        }else{
                                                            Notification::make('change plan error')
                                                            ->title('Error')
                                                            ->duration(5000)
                                                            ->body("Error: Plan change failed :".$element->errorMessage)
                                                            ->status('danger') // This sets the notification to be an error notification
                                                            ->send();

                                                        }
                                                    }
                                                }else{
                                                    Notification::make()
                                                        ->title('Error')
                                                        ->duration(5000)
                                                        ->body("Error: Plan change failed - Octane API error.")
                                                        ->status('danger') // This sets the notification to be an error notification
                                                        ->send();
                                                }

                                            }else{
                                                Notification::make()
                                                        ->title('Error')
                                                        ->duration(5000)
                                                        ->body("Error: Plan is not valid.")
                                                        ->status('danger') // This sets the notification to be an error notification
                                                        ->send();
                                            }
                                        }
                                        else //record is in a pool and new plan is non pooling plan
                                        {
                                            //Remove Consumer from Pool First & set a background job to plan change after removing from the pool
                                            // dd('r.f.p');
                                            $order_id = $this->removeServiceFromPool($date_ymd,$record->mobile_number);

                                            if($order_id != null)
                                            {
                                                //set current reseller id and reseller_tenant_id
                                                $reseller_id = $record->reseller_id;
                                                $reseller = Reseller::where('id',$reseller_id)->first();
                                                if ($reseller !== null)
                                                {
                                                    $reseller_tenant_id = $reseller->tenant_id;

                                                    if($reseller_tenant_id != "admin2")
                                                    {
                                                        tenancy()->initialize($reseller_tenant_id);

                                                        //Find tenant service on tenant db
                                                        $tenant_service = MobileService::where('mobile_number',$record->mobile_number)->first();

                                                        $tenant_service->update([
                                                            'notes' => $order_id,
                                                            'status_in_datapool' => 2,
                                                            'background_job_status' => 'Remove-Pending-Change-Plan-Pending',
                                                            'background_job_order_id' => $order_id

                                                        ]);
                                                    }

                                                    //Save in Admin Database always for any reseller
                                                    tenancy()->initialize("admin2");

                                                    //Find wholesale and retail packages and options in admin db
                                                    $admin_new_wholesale_package        = WholesalePackage::where('wholesale_package_code',$wholesalePackage->wholesale_package_code)->first();

                                                    if($admin_new_wholesale_package != null)
                                                    {
                                                        $admin_new_wholesale_package_option = WholesalePackageOption::where('wholesale_package_id', $admin_new_wholesale_package->id)
                                                        ->where('wholesale_package_option_code',  $wholesalePackageOption->wholesale_package_option_code)
                                                        ->first();

                                                    }

                                                    if(isset($retailPackage))
                                                    {
                                                        $admin_new_retail_package  = RetailPackage::where('retail_package_code',$retailPackage->retail_package_code)->first();
                                                    }
                                                    else
                                                    {
                                                        $admin_new_retail_package = null;
                                                    }

                                                    if(isset($retailPackageOption) && $admin_new_retail_package != null)
                                                    {
                                                        $admin__new_retail_package_option = RetailPackageOption::where('retail_package_id', $admin_new_retail_package->id)
                                                                                                ->where('retail_package_option_code',  $retailPackageOption->retail_package_option_code)
                                                                                                ->first();
                                                    }
                                                    else
                                                    {
                                                        $admin__new_retail_package_option = null;
                                                    }

                                                    $admin_new_vendor_product         = VendorProduct::where('vendor_product_code',$vendorProduct->vendor_product_code)->first();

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
                                                        'background_retail_package_id' => isset($admin_new_retail_package) ? $admin_new_retail_package->id : null,
                                                        'background_retail_package_option_id' =>isset($admin__new_retail_package_option) ? $admin__new_retail_package_option->id : null,
                                                        'background_effective_date' => $effective_date
                                                    ]);

                                                    if($effective_date == 'immediate')
                                                    {
                                                        Notification::make('change plan success')
                                                        ->title('Success')
                                                        ->duration(5000)
                                                        ->body('Plan change request submitted.  Plan will be updated within approximately 30 mins.')

                                                        ->status('success')
                                                        ->send();
                                                    }
                                                    else
                                                    {
                                                        Notification::make('change plan success')
                                                        ->title('Success')
                                                        ->duration(5000)
                                                        ->body('Plan change request submitted.  Plan will be updated on anniverary date.')

                                                        ->status('success')
                                                        ->send();
                                                    }

                                                }
                                                else{
                                                    Notification::make('change plan error')
                                                    ->title('Error')
                                                    ->duration(5000)
                                                    ->body("Error: Plan change failed : Reseller is Null")
                                                    ->status('danger') // This sets the notification to be an error notification
                                                    ->send();

                                                }

                                            }
                                            else{
                                                Notification::make('change plan error')
                                                ->title('Error')
                                                ->duration(5000)
                                                ->body("Error: Plan change failed")
                                                ->status('danger') // This sets the notification to be an error notification
                                                ->send();

                                            }

                                        }

                                    }
                                }
                                else
                                {
                                    Notification::make()
                                    ->title('Problem Changing Plans in Octane')
                                    ->duration(5000)
                                    ->body('Changes to a plan with the same included data are only allowed on 27th of the month.')
                                    ->status('danger')
                                    ->send();
                                }
                            }
                            else
                            {
                                Notification::make()
                                ->title('Problem Changing Plans in Octane')
                                ->duration(5000)
                                ->body('reseller not fetching failed')
                                ->status('danger')
                                ->send();
                            }
                        })
                        ->form([
                            // Forms\Components\DatePicker::make('aniversary_date')
                            // ->label('Anniversary Date')
                            // ->required(),
                            Forms\Components\Select::make('effective_date')
                                    ->label("Effective Date")
                                    // ->reactive()
                                    // ->inline()
                                    ->default('anniversary_date')
                                    ->options([
                                        'immediate' => 'Immediate',
                                        'anniversary_date' => 'Anniversary Date',
     								])
                                    ->reactive()
                                    ->afterStateUpdated(function ($state) {
                                            if($state != null){
                                                    $this->effective_date = $state;
                                            }
                                        }),
                            Forms\Components\Select::make('wholesale_package_id')
                                ->label("Wholesale Package")
                                ->searchable()
                                ->required()
                                ->reactive()
                                // ->afterStateUpdated(function ($state) {
                                //     if($state != null){
                                //             $this->select_wholesale_package_id = $state;
                                //             $wholesale_package = WholesalePackage::find($state);
                                //             // $this->wholesale_mrc = $wholesale_package->wholesale_mrc;
                                //             if(auth()->user()->tenant_role == "admin2"){
                                //                 $this->show_reseller_retail_packages = true;
                                //             }else{
                                //                 $this->show_reseller_retail_packages = false;
                                //             }
                                //             $this->show_reseller_wholesale_options_packages = true;


                                //     }
                                //     // Clear the dependent fields when the selection changes.
                                //     // if($this->select_wholesale_package_id != null && $state != $this->select_wholesale_package_id){
                                //     //     // dd('djdjdj');


                                //     // }

                                //     $this->form->fill([
                                //         'wholesale_package_option_id' => null, // Resetting the wholesale package option
                                //         'datapool' => null, // Resetting the datapool selection
                                //         'retail_package_id' => null, // Resetting the retail package
                                //         'retail_package_option_id' => null, // Resetting the retail package option
                                //     ]);
                                // })
                                ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleSelectChange($state))
                                ->options(function (MobileService $record) {
                                    return  WholesalePackage::where('reseller_id',$record->reseller_id)->pluck('wholesale_package_name','id');;
                            }),

                            Forms\Components\Select::make('wholesale_package_option_id')
                                ->label("Wholesale Package Option")
                                ->searchable()
                                ->disablePlaceholderSelection()
                                ->reactive()
                                ->required()
                                // ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleOptionSelectChange($state))
                                ->afterStateUpdated(fn (MobileService $record,$state) => $this->onResellerWholesaleOptionSelectChange($record,$state))
                                        ->options(function () {
                                            return  WholesalePackageOption::where('wholesale_package_id',$this->select_wholesale_package_id)->whereNotNull('vendor_inventory_id')->where('vendor_inventory_id', '>', 0)->where('vendor_inventory_id', '!=', '')->orderBy('data_allownce', 'asc')->get()->mapWithKeys(function ($wholesale_package_option) {
                                                if($wholesale_package_option !== null ){

                                                    return [$wholesale_package_option->id => $wholesale_package_option->wholesale_package_option_code . ' - ' . $wholesale_package_option->wholesale_package_option_name];

                                                }
                                            });
                                        }),
                            Forms\Components\Select::make('datapool')
                                ->label("Datapool")
                                //->hidden(fn (Closure $get): bool => $get('show_data_pool_input') == false)
                                ->hidden(function (MobileService $record){
                                    if($record->datapool_id == null && $this->show_data_pool_input == true)
                                    {
                                        return false;
                                    }
                                    else
                                    {
                                        return true;
                                    }
                                })
                                ->required(function (MobileService $record){
                                    if($record->datapool_id == null)
                                    {
                                        return true;
                                    }
                                    else
                                    {
                                        return false;
                                    }
                                })

                                ->options(function (MobileService $record) {
                                    if($record->datapool_id == null)
                                    {
                                        return  DataPool::where('reseller_id',$record->reseller_id)->whereNot('datapool_id', 0)->whereNot('status', 3)->pluck('description', 'id');
                                    }
                                }),
                            Forms\Components\Select::make('retail_package_id')
                                ->label("Retail Package")
                                ->searchable()
                                ->reactive()
                                ->afterStateUpdated(fn ($state) => $this->onResellerRetailsSelectChange($state))
                                ->options(function (MobileService $record) {
                                    return  RetailPackage::where('reseller_id',$record->reseller_id)->whereIn('id',$this->match_retail_package_ids)->pluck('retail_package_name','id');;
                            }),
                            Forms\Components\Select::make('retail_package_option_id')
                                ->label("Retail Package Option")
                                ->searchable()
                                ->disablePlaceholderSelection()
                                // ->afterStateUpdated(fn ($state) => $this->onResellerRetailOptionSelectChange($state))
                                ->options(function () {
                                    return  RetailPackageOption::where('retail_package_id',$this->select_retail_package_id)->whereNotNull('vendor_inventory_id')->where('vendor_inventory_id', '>', 0)->where('vendor_inventory_id', '!=', '')->orderBy('data_allownce', 'asc')->where('vendor_inventory_id',$this->mobile_plan_id)->get()->mapWithKeys(function ($retail_package_option) {
                                        if($retail_package_option !== null ){
                                            return [$retail_package_option->id => $retail_package_option->retail_package_option_code . ' - ' . $retail_package_option->retail_package_option_name];

                                        }
                                    });
                                }),
                        ])
                        ->requiresConfirmation()
                        ->modalSubheading(' ')
                        ->color('primary')
                        ->icon('gmdi-change-circle-s'),
                        Tables\Actions\Action::make('Change SIM Card')
                        ->label('SIM Swap')
                        ->action(function (MobileService $record, array $data): void {
                            try
                            {
                                $current = $record->orders;
                                if($current != null)
                                {
                                    if(strtolower($current->sim_type) == "physical" && $data['sim_type_sim_swap']=="Physical")
                                    {
                                        if($data['simcard_id'] != null){
                                            // $newSimCard = SimCard::find($data['simcard_id']);
                                            $res = $this->changeSIMCard($record,$data['simcard_id']);
                                            if($res !== null){
                                                $xml = new SimpleXMLElement($res);
                                                $xpath = $xml->xpath('//return');
                                                foreach ($xpath as $element) {
                                                    if((string) $element->errorCode === "0"){
                                                        // $newSimCard->mobile_number = $record->mobile_number;
                                                        // $newSimCard->status = 'allocated';
                                                        // $newSimCard->save();

                                                        // $oldSimCard = SimCard::find($record->simcard_id);
                                                        // $oldSimCard->mobile_number = "N/A";
                                                        // $oldSimCard->status = 'available';
                                                        // $oldSimCard->save();

                                                        // $record->simcard_id = $newSimCard->id;
                                                        // $record->save();



                                                        $metadata = [
                                                            "new_simcard_id" => $data['simcard_id'],
                                                            "mobile_number" => $record->mobile_number,
                                                            "old_simcard_id" => $record->sim_card_code,
                                                            "reason" => "",
                                                        ];
                                                        // Convert array to JSON
                                                        $json = json_encode($metadata);


                                                        $base64MetaData = base64_encode($json);
                                                        tenancy()->initialize("admin2");
                                                        $octane_order = new OctaneOrders();
                                                        $octane_order->service_id = $record->mobile_service_id;
                                                        $octane_order->octane_order_id = $element->orderId;
                                                        $octane_order->action_type = 'service-sim-change';
                                                        $octane_order->status = 'pending';
                                                        $octane_order->attempt = 0;
                                                        $octane_order->metadata = $base64MetaData;
                                                        $octane_order->save();

                                                    	$reseller = Reseller::where('id',$record->reseller_id)->first();
                                                        if($reseller != null && $reseller->tenant_id != "admin2"){
                                                            tenancy()->initialize($reseller->tenant_id);
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'physical to physical';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();

                                                            tenancy()->initialize('admin2');
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'physical to physical';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();
                                                        }else{
                                                            tenancy()->initialize('admin2');
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'physical to physical';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();
                                                        }

                                                        Notification::make('change sim success')
                                                            ->title('Success')
                                                            ->duration(5000)
                                                            ->body('SIM swap request submitted.  New SIM will be activated within approximately 15 mins.')
                                                            ->status('success') // This sets the notification to be an error notification
                                                            ->send();
                                                            break;
                                                    }else{
                                                        Notification::make('change sim error')
                                                        ->title('Error')
                                                        ->duration(5000)
                                                        ->body("Error: SIM swap failed".$element->errorMessage)
                                                        ->status('danger') // This sets the notification to be an error notification
                                                        ->send();

                                                    }
                                                }
                                            }else{
                                                Notification::make('change sim error')
                                                    ->title('Error')
                                                    ->duration(5000)
                                                    ->body("Error: SIM swap failed - Octane API error.")
                                                    ->status('danger') // This sets the notification to be an error notification
                                                    ->send();
                                            }


                                        }


                                    }

                                    if(strtolower($current->sim_type) == "physical" && $data['sim_type_sim_swap']=="eSIM")
                                    {
                                        // $email = $data['email'];

                                        $simSwap_responese = $this->simSwapToEsim($record->lineSeqNo);

                                        if($simSwap_responese != null)
                                        {
                                            $xml = new SimpleXMLElement($simSwap_responese);
                                            $xpath = $xml->xpath('//return');
                                            foreach ($xpath as $element)
                                            {
                                                if((string) $element->errorCode === "0")
                                                {
                                                    $metadata = [
                                                        "mobile_number" => $record->mobile_number,
                                                        "sim_type" => 'eSIM',
                                                        "old_simcard_id" => $record->sim_card_code,
                                                        "email" => $data['email'],
                                                    ];
                                                    // Convert array to JSON
                                                    $json = json_encode($metadata);


                                                    $base64MetaData = base64_encode($json);
                                                    tenancy()->initialize("admin2");
                                                    $octane_order = new OctaneOrders();
                                                    $octane_order->service_id = $record->mobile_service_id;
                                                    $octane_order->octane_order_id = $element->orderId;
                                                    $octane_order->action_type = 'service-sim-change-esim';
                                                    $octane_order->status = 'pending';
                                                    $octane_order->attempt = 0;
                                                    $octane_order->metadata = $base64MetaData;
                                                    $octane_order->save();

                                                	$reseller = Reseller::where('id',$record->reseller_id)->first();
                                                        if($reseller != null && $reseller->tenant_id != "admin2"){
                                                            tenancy()->initialize($reseller->tenant_id);
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change-esim';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'physical to esim';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();

                                                            tenancy()->initialize('admin2');
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change-esim';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'physical to esim';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();
                                                        }else{
                                                            tenancy()->initialize('admin2');
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change-esim';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'physical to esim';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();
                                                        }

                                                    Notification::make('Sim Swap Successful')
                                                    ->title('Success')
                                                    ->duration(5000)
                                                    ->body("SIM swap request submitted.  New SIM will be activated within approximately 15 mins.")
                                                    ->status('success')
                                                    ->send();
                                                }
                                                else
                                                {
                                                    // dd($simSwap_responese);
                                                    Notification::make('Sim Swap Failed')
                                                    ->title('Error')
                                                    ->duration(5000)
                                                    ->body("Error: Sim Swap Failed")
                                                    ->status('danger')
                                                    ->send();
                                                }
                                            }

                                        }
                                        else
                                        {
                                            // dd($simSwap_responese);
                                            Notification::make('Sim Swap Failed')
                                            ->title('Error')
                                            ->duration(5000)
                                            ->body("Error: Sim Swap Failed")
                                            ->status('danger')
                                            ->send();
                                        }

                                    }

                                    if($current->sim_type == "eSIM" && $data['sim_type_sim_swap']=="Physical")
                                    {

                                        //$simcard_id = $data['simcard_id'];

                                        // $profileState = $this->checkProfileStatus($record->mobile_number);

                                        // if($profileState == "RELEASED")
                                        // {
                                            $res = $this->changeSIMCard($record,$data['simcard_id']);
                                            if($res !== null){
                                                $xml = new SimpleXMLElement($res);
                                                $xpath = $xml->xpath('//return');
                                                foreach ($xpath as $element) {
                                                    if((string) $element->errorCode === "0"){
                                                        // $newSimCard->mobile_number = $record->mobile_number;
                                                        // $newSimCard->status = 'allocated';
                                                        // $newSimCard->save();

                                                        // $oldSimCard = SimCard::find($record->simcard_id);
                                                        // $oldSimCard->mobile_number = "N/A";
                                                        // $oldSimCard->status = 'available';
                                                        // $oldSimCard->save();

                                                        // $record->simcard_id = $newSimCard->id;
                                                        // $record->save();



                                                        $metadata = [
                                                            "new_simcard_id" => $data['simcard_id'],
                                                            "mobile_number" => $record->mobile_number,
                                                            "old_simcard_id" => $record->sim_card_code,
                                                            "reason" => "",
                                                        ];
                                                        // Convert array to JSON
                                                        $json = json_encode($metadata);


                                                        $base64MetaData = base64_encode($json);
                                                        tenancy()->initialize("admin2");
                                                        $octane_order = new OctaneOrders();
                                                        $octane_order->service_id = $record->mobile_service_id;
                                                        $octane_order->octane_order_id = $element->orderId;
                                                        $octane_order->action_type = 'service-sim-change';
                                                        $octane_order->status = 'pending';
                                                        $octane_order->attempt = 0;
                                                        $octane_order->metadata = $base64MetaData;
                                                        $octane_order->save();

                                                    	$reseller = Reseller::where('id',$record->reseller_id)->first();
                                                        if($reseller != null && $reseller->tenant_id != "admin2"){
                                                            tenancy()->initialize($reseller->tenant_id);
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'esim to physical';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();

                                                            tenancy()->initialize('admin2');
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'esim to physical';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();
                                                        }else{
                                                            tenancy()->initialize('admin2');
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'esim to physical';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();
                                                        }

                                                        Notification::make('change sim success')
                                                            ->title('Success')
                                                            ->duration(5000)
                                                            ->body('SIM swap request submitted.  New SIM will be activated within approximately 15 mins.')
                                                            ->status('success') // This sets the notification to be an error notification
                                                            ->send();
                                                            break;
                                                    }else{
                                                        Notification::make('change sim error')
                                                        ->title('Error')
                                                        ->duration(5000)
                                                        ->body("Error: SIM swap failed".$element->errorMessage)
                                                        ->status('danger') // This sets the notification to be an error notification
                                                        ->send();

                                                    }
                                                }
                                            }else{
                                                Notification::make('change sim error')
                                                    ->title('Error')
                                                    ->duration(5000)
                                                    ->body("Error: SIM swap failed - Octane API error.")
                                                    ->status('danger') // This sets the notification to be an error notification
                                                    ->send();
                                            }


                                        // }
                                        // else{


                                        //     $profileState = $this->resetProfileStatus($record->mobile_number);

                                        //     if($profileState == "RELEASED")
                                        //     {
                                        //     $res = $this->changeSIMCard($record,$data['simcard_id']);
                                        //     if($res !== null){
                                        //         $xml = new SimpleXMLElement($res);
                                        //         $xpath = $xml->xpath('//return');
                                        //         foreach ($xpath as $element) {
                                        //             if((string) $element->errorCode === "0"){
                                        //                 // $newSimCard->mobile_number = $record->mobile_number;
                                        //                 // $newSimCard->status = 'allocated';
                                        //                 // $newSimCard->save();

                                        //                 // $oldSimCard = SimCard::find($record->simcard_id);
                                        //                 // $oldSimCard->mobile_number = "N/A";
                                        //                 // $oldSimCard->status = 'available';
                                        //                 // $oldSimCard->save();

                                        //                 // $record->simcard_id = $newSimCard->id;
                                        //                 // $record->save();



                                        //                 $metadata = [
                                        //                     "new_simcard_id" => $data['simcard_id'],
                                        //                     "mobile_number" => $record->mobile_number,
                                        //                     "old_simcard_id" => $record->sim_card_code,
                                        //                     "reason" => "",
                                        //                 ];
                                        //                 // Convert array to JSON
                                        //                 $json = json_encode($metadata);


                                        //                 $base64MetaData = base64_encode($json);
                                        //                 tenancy()->initialize("admin2");
                                        //                 $octane_order = new OctaneOrders();
                                        //                 $octane_order->service_id = $record->mobile_service_id;
                                        //                 $octane_order->octane_order_id = $element->orderId;
                                        //                 $octane_order->action_type = 'service-sim-change';
                                        //                 $octane_order->status = 'pending';
                                        //                 $octane_order->attempt = 0;
                                        //                 $octane_order->metadata = $base64MetaData;
                                        //                 $octane_order->save();

                                        //             	$reseller = Reseller::where('id',$record->reseller_id)->first();
                                        //                 if($reseller != null && $reseller->tenant_id != "admin2"){
                                        //                     tenancy()->initialize($reseller->tenant_id);
                                        //                     $service_log = new ServicesLog();
                                        //                     $service_log->mobile_number = $record->mobile_number;
                                        //                     $service_log->order_id =$record->order_id;
                                        //                     $service_log->action = 'service-sim-change';
                                        //                     $service_log->octane_order_id = $element->orderId;
                                        //                 	$service_log->notes = 'esim to physical';
                                        //                     $service_log->performed_by = auth()->user()->name;
                                        //                     $service_log->performed_by_tenant = $this->tenant_id;
                                        //                     $service_log->save();

                                        //                     tenancy()->initialize('admin2');
                                        //                     $service_log = new ServicesLog();
                                        //                     $service_log->mobile_number = $record->mobile_number;
                                        //                     $service_log->order_id =$record->order_id;
                                        //                     $service_log->action = 'service-sim-change';
                                        //                     $service_log->octane_order_id = $element->orderId;
                                        //                 	$service_log->notes = 'esim to physical';
                                        //                     $service_log->performed_by = auth()->user()->name;
                                        //                     $service_log->performed_by_tenant = $this->tenant_id;
                                        //                     $service_log->save();
                                        //                 }else{
                                        //                     tenancy()->initialize('admin2');
                                        //                     $service_log = new ServicesLog();
                                        //                     $service_log->mobile_number = $record->mobile_number;
                                        //                     $service_log->order_id =$record->order_id;
                                        //                     $service_log->action = 'service-sim-change';
                                        //                     $service_log->octane_order_id = $element->orderId;
                                        //                 	$service_log->notes = 'esim to physical';
                                        //                     $service_log->performed_by = auth()->user()->name;
                                        //                     $service_log->performed_by_tenant = $this->tenant_id;
                                        //                     $service_log->save();
                                        //                 }

                                        //                 Notification::make('change sim success')
                                        //                     ->title('Success')
                                        //                     ->duration(5000)
                                        //                     ->body('SIM swap request submitted.  New SIM will be activated within approximately 15 mins.')
                                        //                     ->status('success') // This sets the notification to be an error notification
                                        //                     ->send();
                                        //                     break;
                                        //             }else{
                                        //                 Notification::make('change sim error')
                                        //                 ->title('Error')
                                        //                 ->duration(5000)
                                        //                 ->body("Error: SIM swap failed".$element->errorMessage)
                                        //                 ->status('danger') // This sets the notification to be an error notification
                                        //                 ->send();

                                        //             }
                                        //         }
                                        //     }else{
                                        //         Notification::make('change sim error')
                                        //             ->title('Error')
                                        //             ->duration(5000)
                                        //             ->body("Error: SIM swap failed - Octane API error.")
                                        //             ->status('danger') // This sets the notification to be an error notification
                                        //             ->send();
                                        //     }


                                        // }
                                        //     Notification::make('Profile Status Confirmation Failed')
                                        //     ->title('Error')
                                        //     ->duration(5000)
                                        //     ->body("Error: Profile Status Confirmation Failed")
                                        //     ->status('danger')
                                        //     ->send();
                                        // }
                                    }
                                    if($current->sim_type == "eSIM" && $data['sim_type_sim_swap']=="eSIM")
                                    {
                                        // $email = $data['email'];

                                        //$profileState = $this->checkProfileStatus($record->mobile_number);

                                        // if($profileState == "RELEASED")
                                        // {
                                            $simSwap_responese = $this->simSwapToEsim($record->lineSeqNo);

                                            if($simSwap_responese != null)
                                            {
                                                $xml = new SimpleXMLElement($simSwap_responese);
                                                $xpath = $xml->xpath('//return');
                                                foreach ($xpath as $element)
                                                {
                                                    if((string) $element->errorCode === "0")
                                                    {
                                                        $metadata = [
                                                            "mobile_number" => $record->mobile_number,
                                                            "sim_type" => 'eSIM',
                                                            "old_simcard_id" => $record->sim_card_code,
                                                        	"email" => $data['email'],
                                                        ];
                                                        // Convert array to JSON
                                                        $json = json_encode($metadata);


                                                        $base64MetaData = base64_encode($json);
                                                        tenancy()->initialize("admin2");
                                                        $octane_order = new OctaneOrders();
                                                        $octane_order->service_id = $record->mobile_service_id;
                                                        $octane_order->octane_order_id = $element->orderId;
                                                        $octane_order->action_type = 'service-sim-change-esim';
                                                        $octane_order->status = 'pending';
                                                        $octane_order->attempt = 0;
                                                        $octane_order->metadata = $base64MetaData;
                                                        $octane_order->save();

                                                    	$reseller = Reseller::where('id',$record->reseller_id)->first();
                                                        if($reseller != null && $reseller->tenant_id != "admin2"){
                                                            tenancy()->initialize($reseller->tenant_id);
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change-esim';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'esim to esim';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();

                                                            tenancy()->initialize('admin2');
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change-esim';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'esim to esim';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();
                                                        }else{
                                                            tenancy()->initialize('admin2');
                                                            $service_log = new ServicesLog();
                                                            $service_log->mobile_number = $record->mobile_number;
                                                            $service_log->order_id =$record->order_id;
                                                            $service_log->action = 'service-sim-change-esim';
                                                            $service_log->octane_order_id = $element->orderId;
                                                        	$service_log->notes = 'esim to esim';
                                                            $service_log->performed_by = auth()->user()->name;
                                                            $service_log->performed_by_tenant = $this->tenant_id;
                                                            $service_log->save();
                                                        }

                                                        Notification::make('Sim Swap Successful')
                                                        ->title('Success')
                                                        ->duration(5000)
                                                        ->body("SIM swap request submitted.  New SIM will be activated within approximately 15 mins.")
                                                        ->status('success')
                                                        ->send();
                                                    }
                                                    else
                                                    {
                                                        // dd($simSwap_responese);
                                                        Notification::make('Sim Swap Failed')
                                                        ->title('Error')
                                                        ->duration(5000)
                                                        ->body("Error: Sim Swap Failed")
                                                        ->status('danger')
                                                        ->send();
                                                    }
                                                }

                                            }
                                            else
                                            {
                                                Notification::make('Sim Swap Failed')
                                                ->title('Error')
                                                ->duration(5000)
                                                ->body("Error: Sim Swap Failed")
                                                ->status('danger')
                                                ->send();
                                            }

                                        // }
                                        // else{
                                        //     $profileState = $this->resetProfileStatus($record->mobile_number);


                                        //     if($profileState == "RELEASED")
                                        //     {
                                        //     $res = $this->changeSIMCard($record,$data['simcard_id']);
                                        //     if($res !== null){
                                        //         $xml = new SimpleXMLElement($res);
                                        //         $xpath = $xml->xpath('//return');
                                        //         foreach ($xpath as $element) {
                                        //             if((string) $element->errorCode === "0"){
                                        //                 // $newSimCard->mobile_number = $record->mobile_number;
                                        //                 // $newSimCard->status = 'allocated';
                                        //                 // $newSimCard->save();

                                        //                 // $oldSimCard = SimCard::find($record->simcard_id);
                                        //                 // $oldSimCard->mobile_number = "N/A";
                                        //                 // $oldSimCard->status = 'available';
                                        //                 // $oldSimCard->save();

                                        //                 // $record->simcard_id = $newSimCard->id;
                                        //                 // $record->save();



                                        //                 $metadata = [
                                        //                     "new_simcard_id" => $data['simcard_id'],
                                        //                     "mobile_number" => $record->mobile_number,
                                        //                     "old_simcard_id" => $record->sim_card_code,
                                        //                     "reason" => "",
                                        //                 ];
                                        //                 // Convert array to JSON
                                        //                 $json = json_encode($metadata);


                                        //                 $base64MetaData = base64_encode($json);
                                        //                 tenancy()->initialize("admin2");
                                        //                 $octane_order = new OctaneOrders();
                                        //                 $octane_order->service_id = $record->mobile_service_id;
                                        //                 $octane_order->octane_order_id = $element->orderId;
                                        //                 $octane_order->action_type = 'service-sim-change';
                                        //                 $octane_order->status = 'pending';
                                        //                 $octane_order->attempt = 0;
                                        //                 $octane_order->metadata = $base64MetaData;
                                        //                 $octane_order->save();

										// 				$reseller = Reseller::where('id',$record->reseller_id)->first();
                                        //                 if($reseller != null && $reseller->tenant_id != "admin2"){
                                        //                     tenancy()->initialize($reseller->tenant_id);
                                        //                     $service_log = new ServicesLog();
                                        //                     $service_log->mobile_number = $record->mobile_number;
                                        //                     $service_log->order_id =$record->order_id;
                                        //                     $service_log->action = 'service-sim-change';
                                        //                     $service_log->octane_order_id = $element->orderId;
                                        //                 	$service_log->notes = 'esim to esim';
                                        //                     $service_log->performed_by = auth()->user()->name;
                                        //                     $service_log->performed_by_tenant = $this->tenant_id;
                                        //                     $service_log->save();

                                        //                     tenancy()->initialize('admin2');
                                        //                     $service_log = new ServicesLog();
                                        //                     $service_log->mobile_number = $record->mobile_number;
                                        //                     $service_log->order_id =$record->order_id;
                                        //                     $service_log->action = 'service-sim-change';
                                        //                     $service_log->octane_order_id = $element->orderId;
                                        //                 	$service_log->notes = 'esim to esim';
                                        //                     $service_log->performed_by = auth()->user()->name;
                                        //                     $service_log->performed_by_tenant = $this->tenant_id;
                                        //                     $service_log->save();
                                        //                 }else{
                                        //                     tenancy()->initialize('admin2');
                                        //                     $service_log = new ServicesLog();
                                        //                     $service_log->mobile_number = $record->mobile_number;
                                        //                     $service_log->order_id =$record->order_id;
                                        //                     $service_log->action = 'service-sim-change';
                                        //                     $service_log->octane_order_id = $element->orderId;
                                        //                 	$service_log->notes = 'esim to esim';
                                        //                     $service_log->performed_by = auth()->user()->name;
                                        //                     $service_log->performed_by_tenant = $this->tenant_id;
                                        //                     $service_log->save();
                                        //                 }

                                        //                 Notification::make('change sim success')
                                        //                     ->title('Success')
                                        //                     ->duration(5000)
                                        //                     ->body('SIM swap request submitted.  New SIM will be activated within approximately 15 mins.')
                                        //                     ->status('success') // This sets the notification to be an error notification
                                        //                     ->send();
                                        //                     break;
                                        //             }else{
                                        //                 Notification::make('change sim error')
                                        //                 ->title('Error')
                                        //                 ->duration(5000)
                                        //                 ->body("Error: SIM swap failed".$element->errorMessage)
                                        //                 ->status('danger') // This sets the notification to be an error notification
                                        //                 ->send();

                                        //             }
                                        //         }
                                        //     }else{
                                        //         Notification::make('change sim error')
                                        //             ->title('Error')
                                        //             ->duration(5000)
                                        //             ->body("Error: SIM swap failed - Octane API error.")
                                        //             ->status('danger') // This sets the notification to be an error notification
                                        //             ->send();
                                        //     }


                                        // }
                                        //     Notification::make('Profile Status Confirmation Failed')
                                        //     ->title('Error')
                                        //     ->duration(5000)
                                        //     ->body("Error: Profile Status Confirmation Failed")
                                        //     ->status('danger')
                                        //     ->send();
                                        // }
                                    }
                                }
                            }
                            catch(\Exception $e)
                            {
                                Notification::make('Sim Swap Failed')
                                ->title('Error')
                                ->duration(5000)
                                ->body("Exception: Sim Swap Failed. ")
                                ->status('danger')
                                ->send();
                            }

                        })
                        ->form([
                            // Forms\Components\Select::make('reason')
                            //     ->label("Reason for SIM Swap")
                            //     ->searchable()
                            //     ->required()
                            //     ->options([
                            //         'lost_or_stolen' => 'Lost or Stolen',
                            //         'damaged' => 'Damaged',
                            //     ]),
                            Forms\Components\Radio::make('sim_type_sim_swap')
                                ->label("Type of SIM")
                                ->options([
                                    'eSIM' => 'e-SIM',
                                    'Physical' => 'Physical'
                                ])
                                ->default('eSIM')
                                ->inline()
                                ->reactive()
                                ->afterStateUpdated(function ($state) {
                                    $this->sim_type_select($state);
                                }),
                            Forms\Components\Select::make('simcard_id')
                                ->label("SIM Card")
                                ->searchable()
                                ->required()
                                ->options(function (MobileService $record) {
                                    return $this->simcardList($record);
                                })
                                // ->hidden(fn(Closure $get): bool => $get('hide_simcard_field')== true)
                                ->hidden(function (MobileService $record){
                                    if($this->hide_simcard_field == true)
                                    {
                                        return true;
                                    }
                                    else
                                    {
                                        return false;
                                    }
                                }),
                            Forms\Components\TextInput::make('email')
                                ->label('Please enter the e-mail address to send the QR-code')
                                //->hidden(fn(Closure $get): bool => $get('hide_email_field') == true)
                                ->default(fn(MobileService $record) => $record->end_user_email)
                                ->required()
                                ->hidden(function (MobileService $record){
                                    if($this->hide_email_field == true)
                                    {
                                        return true;
                                    }
                                    else
                                    {
                                        return false;
                                    }
                                }),
                        ])
                        ->requiresConfirmation()
                        ->modalSubheading(' ')
                        ->color('secondary')
                        ->icon('bi-sim-fill'),
                    Tables\Actions\Action::make('Resend QR Code')
                        ->label('Resend QR Code')
                        ->form([
                            Forms\Components\TextInput::make('user_email')
                                ->label('Please enter the e-mail address to send the QR-code')
                                ->default(fn(MobileService $record) => $record->end_user_email)
                                ->required(),
                        ])
                        ->requiresConfirmation()
                        ->modalSubheading(' ')
                        ->color('primary')
                        ->icon('gmdi-qr-code')
                        ->action(function (MobileService $record, array $data): void {
                            $email = $data['user_email'];
                            $username = env('OCTANE_USERNAME');
                            $password = env('OCTANE_PASSWORD');

                            $response = Http::withBasicAuth($username, $password)
                                ->post(env('OCTANE_BASE_URL', 'https://benzine.telcoinabox.com:443/tiab') . '/api/v1/mobile/resource/getEsimDetails', [
                                    'requestType' => 'SIM Details',
                                    'msn' => $record->mobile_number,
                                ]);

                            if ($response->ok()) {
                                $responseData = $response->json();

                                if ($responseData['success'] === true) {
                                    $simDetails = $responseData['simDetails'];
                                    $qrCodeData = "LPA:". $simDetails['activationCode'];

                                    $qrCode = QrCode::create($qrCodeData);
                                    $writer = new PngWriter();
                                    $result = $writer->write($qrCode);

                                    $qrPng = $result->getString();
                                    $image = Image::make($qrPng);

                                    $mailData = [
                                        "email" => $data['user_email'],
                                        "title" => 'QR Code',
                                        "mobileNumber" => $record->mobile_number,
                                        "qrCode" => (string) $image->encode('png'),
                                    ];

                                    Mail::send('esim.qr_code', $mailData, function ($message) use ($mailData) {
                                        $message->to($mailData["email"])
                                            ->subject($mailData["title"]);
                                        $message->embedData($mailData["qrCode"], 'QrCode.png', 'image/png');
                                    });

                                    Notification::make('QR Code Sent Success')
                                        ->title('Success')
                                        ->duration(5000)
                                        ->body("QR code resent successfully.")
                                        ->status('success')
                                        ->send();
                                } else {
                                    Notification::make('QR Code Sent Error')
                                        ->title('Error')
                                        ->duration(5000)
                                        ->body("Error: Failed to resend QR code.")
                                        ->status('danger')
                                        ->send();
                                }
                            } else {
                                Notification::make('QR Code Sent Error')
                                    ->title('Error')
                                    ->duration(5000)
                                    ->body("Error: Failed to resend QR code.")
                                    ->status('danger')
                                    ->send();
                            }
                        })
                        ->hidden(function (MobileService $record, array $data) {
                            $order = $record->orders;
                            $sim_type = $order->sim_type;
                            if($sim_type == "eSIM"){
                                return false;
                            }
                            return true;
                        }),
                        //->hidden(fn (Order $record) => $this->shouldShowResendQR($record)),
                    Tables\Actions\Action::make('Service Termination')
                        ->label('Service Termination')
                        ->action(function (MobileService $record, array $data): void {
                            $res = $this->terminateMobileService($record);
                            if($res != null){
                                $xml = new SimpleXMLElement($res);
                                $xpath = $xml->xpath('//return');
                                foreach ($xpath as $element) {
                                    if((string) $element->errorCode === "0"){
                                        // $record->service_status = 'terminated';

                                        // $record->save();
                                        tenancy()->initialize("admin2");
                                        $octane_order = new OctaneOrders();
                                        $octane_order->service_id = $record->mobile_service_id;
                                        $octane_order->octane_order_id = $element->orderId;
                                        $octane_order->action_type = 'service-termination';
                                        $octane_order->status = 'pending';
                                        $octane_order->attempt = 0;
                                        $octane_order->metadata = "";
                                        $octane_order->save();

                                    	$reseller = Reseller::where('id',$record->reseller_id)->first();
                                        if($reseller != null && $reseller->tenant_id != "admin2"){
                                          tenancy()->initialize($reseller->tenant_id);
                                          $service_log = new ServicesLog();
                                          $service_log->mobile_number = $record->mobile_number;
                                          $service_log->order_id =$record->order_id;
                                          $service_log->action = 'service-termination';
                                          $service_log->octane_order_id = $element->orderId;
                                          $service_log->notes = 'service terminated';
                                          $service_log->performed_by = auth()->user()->name;
                                          $service_log->performed_by_tenant = $this->tenant_id;
                                          $service_log->save();

                                          tenancy()->initialize('admin2');
                                          $service_log = new ServicesLog();
                                          $service_log->mobile_number = $record->mobile_number;
                                          $service_log->order_id =$record->order_id;
                                          $service_log->action = 'service-termination';
                                          $service_log->octane_order_id = $element->orderId;
                                          $service_log->notes = 'service terminated';
                                          $service_log->performed_by = auth()->user()->name;
                                          $service_log->performed_by_tenant = $this->tenant_id;
                                          $service_log->save();
                                          }else{
                                          tenancy()->initialize('admin2');
                                          $service_log = new ServicesLog();
                                          $service_log->mobile_number = $record->mobile_number;
                                          $service_log->order_id =$record->order_id;
                                          $service_log->action = 'service-termination';
                                          $service_log->octane_order_id = $element->orderId;
                                          $service_log->notes = 'service terminated';
                                          $service_log->performed_by = auth()->user()->name;
                                          $service_log->performed_by_tenant = $this->tenant_id;
                                          $service_log->save();
                                          }

                                        Notification::make('service termination success')
                                            ->title('Success')
                                            ->duration(5000)
                                            ->body('Termination request submitted.  Service will be terminated within approximately 15 mins.')
                                            ->status('success') // This sets the notification to be an error notification
                                            ->send();
                                            break;
                                    }else{
                                        Notification::make('service termination error')
                                        ->title('Error')
                                        ->duration(5000)
                                        ->body("Error: Service termination failed. ")
                                        ->status('danger') // This sets the notification to be an error notification
                                        ->send();

                                    }
                                }
                            }else{
                                Notification::make('service termination error')
                                ->title('Error')
                                ->duration(5000)
                                ->body("Error: Service termination failed - Octane API error.")
                                ->status('danger') // This sets the notification to be an error notification
                                ->send();
                            }

                        })
                        ->form([
                        ])
                        ->requiresConfirmation()
                        ->modalSubheading(' ')
                        ->color('danger')
                        ->icon('iconpark-terminationfile'),
                    // Tables\Actions\Action::make('Update Anniversary Date')
                    //     ->label('Update Anniversary Date')
                    //     ->action(function (MobileService $record, array $data): void {
                    //             $record->aniversary_date =$data['aniversary_date'];
                    //             $record->save();
                    //             Notification::make('aniversary date success')
                    //                 ->title('Success')
                    //                 ->duration(5000)
                    //                 ->body('Successfully Update the anniversary date')
                    //                 ->status('success') // This sets the notification to be an error notification
                    //                 ->send();
                    //     })
                    //     ->form([
                    //         Forms\Components\DatePicker::make('aniversary_date')
                    //         ->label('Anniversary Date')
                    //         ->required()
                    //     ])
                    //     ->requiresConfirmation()
                    //     ->modalSubheading(' ')
                    //     ->color('primary')
                    //     ->icon('gmdi-date-range-o'),
                ])    ,
            ];

    }

    public function onResellerRetailsSelectChange($state)
    {
        if($state != null){
            $this->select_retail_package_id = $state;
            $retail_package = RetailPackage::find($state);
            // $this->retail_mrc = $retail_package->retail_mrc;
            $this->show_reseller_retail_options_packages = true;
        }else{
            $this->selectretail_package_id = 0;
            // $this->retail_mrc = 0;
            $this->show_reseller_retail_options_packages = false;
        }
        // dd($/this->select_retail_package_id);

    }

    public function onResellerWholesaleSelectChange($state){

        if($state != null){
            $this->change_wholesale_option_id_show = false;
            $this->select_wholesale_package_id = $state;

            $wholesale_package = WholesalePackage::find($state);
            // $this->wholesale_mrc = $wholesale_package->wholesale_mrc;
            if( $this->tenant_id == "admin2"){
                $this->show_reseller_retail_packages = true;
            }else{
                $this->show_reseller_retail_packages = false;
            }
            // $this->form->state['wholesale_package_option_id'] = null;
            // $this->form->state['wholesale_package_option_id'] = $this->a();
            $this->show_reseller_wholesale_options_packages = true;
        }else{
            // $this->select_wholesale_package_id = 0;
            // $this->retail_package_option_id='';
            // $this->retail_package_id='';
            // $this->form->state['wholesale_package_option_id'] = null;
            // $this->wholesale_mrc = 0;
            // $this->form->state['wholesale_package_option_id'] = "";
            $this->change_wholesale_option_id_show = true;
            $this->show_reseller_retail_packages = false;
            $this->show_reseller_wholesale_options_packages = false;
            $this->wholesale_package_option_id = "";
            $this->retail_package_id = null;
            $this->retail_package_option_id= null;
        }
        $this->wholesale_package_option_id = " ";

    }

    public function a(){
        return  WholesalePackageOption::where('wholesale_package_id',$this->select_wholesale_package_id)->get()->mapWithKeys(function ($wholesale_package_option) {
            if($wholesale_package_option !== null ){
                return [$wholesale_package_option->id => $wholesale_package_option->wholesale_package_option_code . ' - ' . $wholesale_package_option->wholesale_package_option_name];

            }
        });
    }

    public function onResellerWholesaleOptionSelectChange($record,$state)
    {
        if($state != null){
            $currentWholesalePackageOption = WholesalePackageOption::find($record->wholesale_package_option_id);

            if($currentWholesalePackageOption != null && $this->effective_date == 'immediate')
            {
                $currentVendorProduct = $currentWholesalePackageOption->getVendor($currentWholesalePackageOption->vendor_inventory_id);

                if($currentVendorProduct != null)
                {
                    $included_data = $currentVendorProduct->included_data;

                    if($included_data != null)
                    {
                        $wholesalePackageOption = WholesalePackageOption::find($state);
                        if($wholesalePackageOption != null)
                        {
                            $vendorProduct = $wholesalePackageOption->getVendor($wholesalePackageOption->vendor_inventory_id);

                            if($vendorProduct != null)
                            {
                                if($included_data == $vendorProduct->included_data)
                                {
                                    Notification::make('Immediate package change is unavailable')
                                    ->title('Warning')
                                    ->duration(7500)
                                    ->body('Immediate package change will not be available as data inclusion of selected package is same as current package.')
                                    ->status('warning')
                                    ->send();
                                }
                            }
                        }

                    }
                }
            }

            $wholesaleOption = WholesalePackageOption::find($state);
            $this->wholesale_mrc = $wholesaleOption->price;
            // $wholesale_package_id = ->wholesale_package_id;
            // $wholesale_package = WholesalePackage::find($wholesale_package_id);
            $vendor_product = VendorProduct::find($wholesaleOption->vendor_inventory_id);
            $this->mobile_plan_name = $vendor_product->vendor_product_name;
            $this->mobile_plan_id = $vendor_product->id;
            $this->wholesale_data_allownce_size = $wholesaleOption->data_allownce;
            $related_retail_package_options = RetailPackageOption::where('vendor_inventory_id',$vendor_product->id)->get();
            $map_retail_package_ids=[];
            $map_retail_package_option_ids=[];
            foreach($related_retail_package_options as $related_retail_package_option){
                $map_retail_package_ids[] = $related_retail_package_option->retail_package_id;
            }
            // $encode_id_array = json_encode($map_retail_package_ids);
            $this->match_retail_package_ids = $map_retail_package_ids;
            // dd($wholesaleOption);
            if($vendor_product->datapool){
                $this->show_data_pool_input = true;
                $this->show_data_pool_id=true;
            }else{
                $this->show_data_pool_input = false;
                $this->show_data_pool_id=false;
            }

            $this->show_vendor_plan_text_input = true;
        }else{
            $this->show_vendor_plan_text_input = false;
            $this->show_data_pool_input = false;
            $this->show_data_pool_id=false;
            $this->wholesale_mrc="0.00";
            if( $this->tenant_id == "admin2"){


                $this->show_reseller_retail_packages = ! $this->show_reseller_retail_packages;
            }
        }
    }


    public function barMobileService($mobile_service){
        try {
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
                    <custNo>' . env('OCTANE_DEFAULT_CUSTNO') . '</custNo>
                    <orderType>SRVC_ORD</orderType>
                    <orderAction>ADD_WME_ACCESS</orderAction>
                    <orderItems>
                        <wmeAccessReqItem>
                            <lineSeqNo>'.$mobile_service->lineSeqNo.'</lineSeqNo>
                            <accessLevel>2</accessLevel>
                        </wmeAccessReqItem>
                    </orderItems>
                    </createRequest>
                </ord:orderCreate>
            </soapenv:Body>
        </soapenv:Envelope>';

        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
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

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }

    }

    public function terminateMobileService($mobile_service){
        try {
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
                    <custNo>' . env('OCTANE_DEFAULT_CUSTNO') . '</custNo>
                    <orderType>SRVC_ORD</orderType>
                    <orderAction>ADD_WME_ACCESS</orderAction>
                    <orderItems>
                        <wmeAccessReqItem>
                            <lineSeqNo>'.$mobile_service->lineSeqNo.'</lineSeqNo>
                            <accessLevel>1</accessLevel>
                        </wmeAccessReqItem>
                    </orderItems>
                    </createRequest>
                </ord:orderCreate>
            </soapenv:Body>
        </soapenv:Envelope>';

        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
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

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }

    }

    public function unBarMobileService($mobile_service){
        try {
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
                    <custNo>' . env('OCTANE_DEFAULT_CUSTNO') . '</custNo>
                    <orderType>SRVC_ORD</orderType>
                    <orderAction>ADD_WME_ACCESS</orderAction>
                    <orderItems>
                        <wmeAccessReqItem>
                            <lineSeqNo>'.$mobile_service->lineSeqNo.'</lineSeqNo>
                            <accessLevel>0</accessLevel>
                        </wmeAccessReqItem>
                    </orderItems>
                    </createRequest>
                </ord:orderCreate>
            </soapenv:Body>
        </soapenv:Envelope>';

        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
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

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }

    }

    public function changeMobilePlan($mobile_service,$planNo,$date){
        try {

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
                    <custNo>' . env('OCTANE_DEFAULT_CUSTNO') . '</custNo>
                    <orderType>SRVC_ORD</orderType>
                    <orderAction>CHANGE_WME_PLAN</orderAction>
                    <orderItems>
                        <wmeModifyPlanReqItem>
                            <lineSeqNo>'.$mobile_service->lineSeqNo.'</lineSeqNo>
                            <planno>' . $planNo . '</planno>
                            <custReqDate>' . $date . '</custReqDate>
                        </wmeModifyPlanReqItem>
                    </orderItems>
                    </createRequest>
                </ord:orderCreate>
            </soapenv:Body>
        </soapenv:Envelope>';

        curl_setopt_array($curl, array(
            CURLOPT_URL => env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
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

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }

    }

    public function changeSIMCard($mobile_service,$simNo){
        try {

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
                    <custNo>' . env('OCTANE_DEFAULT_CUSTNO') . '</custNo>
                    <orderType>SRVC_ORD</orderType>
                    <orderAction>CHANGE_WME_SIM</orderAction>
                    <orderItems>
                        <wmeChangeSIMReqItem>
                            <lineSeqNo>'.$mobile_service->lineSeqNo.'</lineSeqNo>
                            <newSIM>' . $simNo . '</newSIM>
                        </wmeChangeSIMReqItem>
                    </orderItems>
                    </createRequest>
                </ord:orderCreate>
            </soapenv:Body>
        </soapenv:Envelope>';

        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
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

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }

    }

    function cleanXMLSIM($xml)
    {

       $response1 = str_replace('<S:Envelope xmlns:S="http://schemas.xmlsoap.org/soap/envelope/" xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Header/>', "", $xml);
       $response2 = str_replace("</S:Body>", "", $response1);
       $response3 = str_replace("<S:Body>", "", $response2);
       $response4 = str_replace("</S:Envelope>", "", $response3);
       //return $response4;
       $cleanXml = simplexml_load_string($response4);
       $json = json_encode($cleanXml);
       $array = json_decode($json, TRUE);
       return $array;
    }

    public function render()
    {
        return view('livewire.services.list-table');
    }

    public function checkProfileStatus($mobile_number)
    {
        try
        {
            $username = env('OCTANE_USERNAME');
            $password = env('OCTANE_PASSWORD');

            $response = Http::withBasicAuth($username, $password)
                            ->post(env('OCTANE_BASE_URL', 'https://benzine.telcoinabox.com:443/tiab').'/api/v1/mobile/resource/getEsimDetails', [
                                'requestType' => 'SIM Details',
                                'msn' => $mobile_number,
                            ]);

            if ($response->ok()) {
                $responseData = $response->json();

                if ($responseData['success'] == "true") {
                    $simDetails = $responseData['simDetails'];
                    $profileState = $simDetails['profileState'];

                    return $profileState;
                } else {

                    return null;

                }
            } else {
                // Handle the case where the HTTP request was not successful
                return null;
            }

        }
        catch (\Exception $e)
        {
            return null;
        }
    }

	public function resetProfileStatus($mobile_number)
    {
        try
        {
            $username = env('OCTANE_USERNAME');
            $password = env('OCTANE_PASSWORD');

            $response = Http::withBasicAuth($username, $password)
                            ->post(env('OCTANE_BASE_URL', 'https://benzine.telcoinabox.com:443/tiab').'api/v1/mobile/resource/manageEsim', [
                                'requestType' => 'SIM Details',
                                'msn' => $mobile_number,
                            ]);

            if ($response->ok()) {
                $responseData = $response->json();

                if ($responseData['success'] == "true") {
                    $simDetails = $responseData['simDetails'];
                    $profileState = $simDetails['profileState'];

                    return $profileState;
                } else {

                    return null;

                }
            } else {
                // Handle the case where the HTTP request was not successful
                return null;
            }

        }
        catch (\Exception $e)
        {
            return null;
        }
    }

    public function simSwapToEsim($line_seqno)
    {
        try
        {
            $curl = curl_init();
            $request = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                        <soapenv:Header/>
                        <soapenv:Body>
                        <ord:orderCreate>
                            <login>
                                <password>'.env('OCTANE_PASSWORD').'</password>
                                <userName>'.env('OCTANE_USERNAME').'</userName>
                            </login>
                            <createRequest>
                                <custNo>' . env('OCTANE_DEFAULT_CUSTNO') . '</custNo>
                                <orderType>SRVC_ORD</orderType>
                                <orderAction>CHANGE_WME_SIM</orderAction>
                                <orderItems>
                                    <wmeChangeSIMReqItem>
                                    <lineSeqNo>'.$line_seqno.'</lineSeqNo>
                                    <newSIM></newSIM>
                                        <esim>true</esim>
                                        <qrCode>true</qrCode>
                                    </wmeChangeSIMReqItem>
                                </orderItems>
                            </createRequest>
                        </ord:orderCreate>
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
                CURLOPT_POSTFIELDS => $request,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: text/xml;charset=utf-8',
                    'Accept: application/xml',
                ),
            ));

            $response = curl_exec($curl);
            curl_close($curl);

            return $response;

        }
        catch (\Exception $e)
        {
            return null;
        }
    }

 	public function removeServiceFromPool($effective_date_ymd,$mobile_number)
    {
        try
        {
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
                                                <serviceNumber>'.$mobile_number.'</serviceNumber>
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

                    return $order_id;
                }
                else
                {
                    return null;
                }
            }
        }
        catch (\Exception $e)
        {
            return null;
        }
    }
	public function checkLimit($new_datapool){
        $new_lineseq_no = $new_datapool->lineseq_no;
        $username = env('OCTANE_USERNAME');
        $password = env('OCTANE_PASSWORD');

        $response = Http::withBasicAuth($username, $password)
                    ->get(env('OCTANE_BASE_URL').'/api/v1/datapool', [
                        'custno'    => env('OCTANE_DEFAULT_CUSTNO'),
                        'lineseqno' => $new_lineseq_no
                    ]);
        if ($response->OK()) {
            $responseData = $response->json();

            if($responseData['success'] == "true")
            {
                $countConsumers = $responseData['provider']['countConsumers'];
            // dd($countConsumers);
                return $countConsumers;
            }
        }
 
    }

}
