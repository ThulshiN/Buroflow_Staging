<?php

namespace App\Http\Livewire\Orders;

use App\Models\Order;
use App\Models\User;
use Filament\Tables;
use Filament\Tables\Actions\LinkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use DB;
use Closure;
use App\Models\Tenant;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Table;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Forms\Components;
use Filament\Forms;
use Filament\Tables\Actions\ViewAction;
use Illuminate\Support\Facades\Http;
use App\Models\Reseller;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Models\SimCard;
use App\Models\WholesalePackageOption;
use App\Models\VendorProduct;
use App\Models\OctaneTraceLog;
use Illuminate\Support\Str;
use Carbon\Carbon;
use SimpleXMLElement;
use App\Http\Requests\PortBindingServiceRequest;
use App\Http\Requests\OrderCreateRequest;
use App\Http\Requests\OctaneReserveMobileNumberRequest;
use App\Http\Requests\OctaneSelectReserveNumberRequest;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerContactInfo;
use App\Models\PortingDetails;
use CodeDredd\Soap\Facades\Soap;
use Illuminate\Http\Request;
use App\Models\OrdersLog;


class ListOrders extends Component implements Tables\Contracts\HasTable
{

    use Tables\Concerns\InteractsWithTable;
    protected static string $view = 'resources.views.livewire.orders.show-order';



    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    	'tableColumnSearchQueries' => ['except' => []],
    ];

    public $order_status;
    public $orders;
    public $show_porting=false;
    public $porting = "Yes";
    public $order_date_label = "Date Ordered";

    public $tenant_id;

    public function mount($order_status)
    {
		if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        $tenant = $this->tenant_id;
        tenancy()->initialize($tenant);


        $this->order_status = $order_status;
        if($this->order_status == 'new-order'){
            $this->show_porting=true;
        }
        if($this->order_status == 'completed'){
            $this->order_date_label = "Order Date";
        }
        // $this->tableOrderShow($order_status);
    	// No specific status provided, handle as 'all orders'
    	if ($this->order_status === null) {
        $this->order_status = 'all-orders';
    	}

    }

    protected function getTableQuery(): Builder
{
        tenancy()->initialize($this->tenant_id);

        if($this->tenant_id != "admin2" && tenant()->id == "admin2")
        {
            return Order::whereRaw('1 = 0');
        }
    
    if ($this->order_status == 'all-orders') {
        // Fetch all orders regardless of status
        $orders = Order::with('customer', 'reseller', 'wholesalepackage', 'wholesalepackageoption', 'portingdetails')
            ->orderBy('id', 'desc');
    } elseif ($this->order_status == 'rejected') {
        // Fetch rejected orders
        $orders = Order::where('order_status', 'pending')->whereNotNull('rejection_reason')
            ->with('customer', 'reseller', 'wholesalepackage', 'wholesalepackageoption', 'portingdetails')
            ->orderBy('id', 'desc');
    } else {
        // Fetch orders based on status
        $orders = Order::where('order_status', $this->order_status)
            ->with('customer', 'reseller', 'wholesalepackage', 'wholesalepackageoption', 'portingdetails')
            ->orderBy('id', 'desc');
    }

    return $orders;
}


    protected function getTableColumns(): array
    {
        return [

            TextColumn::make('order_id')->label('Order ID')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('rejection_reason')->label('Rejected Reason')
            ->extraAttributes([
                'class' => 'p-px text-sm break-words',
                ])
            ->wrap()
            ->hidden($this->order_status !== "rejected"),

        	BadgeColumn::make('order_status')->label('Status')
            ->extraAttributes([
                'class' => 'p-px text-sm break-words',
                ])
            ->wrap()
            ->searchable(isIndividual:true, isGlobal:true)
            ->formatStateUsing(function ($state) {
                switch ($state) {
                    case 'completed':
                        return 'Completed';
                    case 'new-order':
                        return 'New';
                    case 'rejected':
                        return 'Rejected';
                    case 'order-lodged':
                        return 'Lodged';
                    case 'pending':
                        return 'Pending';
                    case 'cancelled':
                        return 'Cancelled';
                    default:
                        return $state;
                }
            })
        	->color(function ($state) {
       				 $colorMap = [
            			'completed' => 'success',
            			'new-order' => 'info',
            			'rejected' => 'danger',
            			'order-lodged' => 'warning',
            			'pending' => 'primary',
            			'cancelled' => 'secondary',
        			];

        		return $colorMap[$state] ?? '';
   			 })
            ->hidden($this->order_status === "new-order" || $this->order_status === "completed" || $this->order_status === "rejected" || $this->order_status === "order-lodged" || $this->order_status === "pending" || $this->order_status === "cancelled" || $this->order_status == ""),

            TextColumn::make('reseller.reseller_short_name')->label('Reseller Account')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->wrap()
                ->hidden($this->order_status == "completed" || auth()->user()->tenant_role !== "admin2")
                 ->searchable(isIndividual: true, isGlobal: true),
            TextColumn::make('cost_centre_name')->label('Cost Centre')
                 ->extraAttributes(['class' => 'p-px text-sm'])
                 ->sortable()
                //  ->getStateUsing( function (Order $record){
                //     $cost_centre = $record->getCostCentre($record->cost_centre,$record->reseller_id);
                //     if( $cost_centre != null){
                //         return $cost_centre;
                //     }
                //     return "";

                //  })
                  ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('created_at')->label( $this->order_date_label)
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->dateTime('d-m-Y H:m:s')
            ->wrap()
            ->sortable()
            ->searchable(isIndividual: true, isGlobal: true),
            TextColumn::make('order_by_user')->label('Ordered By')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->getStateUsing( function (Order $record){

                    if($record->order_by_user !== null){
                        return ucfirst($record->order_by_user);
                    }else{
                        return "Admin";
                    }
                 })
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('porting')->label('Porting')
    			->extraAttributes(['class' => 'p-px text-sm'])
    			->sortable()
    			->getStateUsing( function (Order $record){
                    if($record->portingdetails !== null){
                        return 'YES';
                    }
                    return 'NO';

    			})
    			->searchable(isIndividual: true, isGlobal: true,
                   query: function ($query, $search) {
        			$search = strtoupper($search);

        			if ($search === 'YES') {
            			$query->whereHas('portingdetails');
        			} elseif ($search === 'NO') {
            			$query->whereDoesntHave('portingdetails');
        			}
                   else{
                        $query->whereRaw('1 = 0');
                    }
    			})
    			->hidden($this->order_status !== "new-order"),
        	TextColumn::make('sim_type')->label('SIM Type')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->getStateUsing( function (Order $record){
                    return $record->sim_type;
                 })
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('sim_card_code')->label('SIM Card #')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true)
                ->getStateUsing( function (Order $record){
                    if($record->simcard_id == 0){
                        if($record->sim_card_code != null){
                            return $record->sim_card_code;
                        }else{
                            return "";
                        }
                    }else{
                        $simcard_deatils = $record->getSIMCard($record->simcard_id);
                        if( $simcard_deatils != null){
                            return $simcard_deatils->sim_card_code;
                        }
                        return "";
                    }


                 })
                ->hidden($this->order_status !== "pending" && $this->order_status !== "order-lodged" && $this->order_status !== "rejected" ),
            // TextColumn::make('tracking')->label('Tracking #')
            //     ->extraAttributes(['class' => 'p-px text-sm'])
            //     ->sortable()
            //     ->hidden($this->order_status !== "pending" && $this->order_status !== "order-lodged" && $this->order_status !== "rejected")
            //     ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('mobile_number')->label('Mobile #')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->hidden($this->order_status === "pending" || $this->order_status === "order-lodged" || $this->order_status === "rejected" || $this->order_status === "new-order" || $this->order_status === "cancelled" || $this->order_status !== "")
                //->url(fn (Order $record): string => route('orders.view.complete.order', ['id' => $record->id]))
                ->url(function (Order $record) {
                    if ($record->id) {
                        return route('orders.view.complete.order', ['id' => $record->id]);
                    }
                    return null;
                })
        		->openUrlInNewTab()
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('mobile_number_two')->label('Mobile #')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->hidden($this->order_status === "completed"  || $this->order_status === "cancelled")
                ->getStateUsing( function (Order $record){
                    $mobileNumber = $record->mobile_number;
                    if (is_numeric($mobileNumber) && !str_starts_with($mobileNumber, '0')) {
                        $mobileNumber = '0' . $mobileNumber;
                    }

                    return $mobileNumber;

                 })
				->searchable(isIndividual: true, isGlobal: true, query: function ($query, $search) {
        				$query->where(function ($query) use ($search) {
            				$query->where('mobile_number', 'like', '%' . ltrim($search, '0') . '%')
                  				->orWhere('mobile_number', 'like', '%' . $search . '%');
        				});
    				}),
        	TextColumn::make('plan')->label('Plan')
                ->extraAttributes([
                    'class' => 'p-px text-sm break-words',
                    ])
                ->wrap()
                ->sortable()
                ->getStateUsing( function (Order $record){
                    if($record->wholesalepackage !== null){
                        return $record->wholesalepackage->wholesale_package_name;
                    }
                    return " ";

                 })
                 ->searchable(isIndividual:true, isGlobal:true,
                 query: function ($query, $search) {
                     $query->whereHas('wholesalepackage', function ($query) use ($search) {
                         $query->where('wholesale_package_name', 'like', "%{$search}%");
                     });
                 }
                )
                ->hidden($this->order_status == "completed"),
            TextColumn::make('end_user_name')->label('End User')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->wrap()
                ->searchable(isIndividual:true, isGlobal:true),
        ];
    }

    // protected function getTableFilters(): array
    // {
    //     return [
    //         SelectFilter::make('order_status')
    //         ->options([
    //             'new-order' => 'New order',
    //             'pending' => 'Pending Confirmation',
    //             'order-lodged' => 'Order Lodged',
    //             'rejected' => 'Rejected',
    //             'cancelled' => 'Cancelled',
    //             'completed' => 'Completed',
    //             ]),
    //     ];
    // }

    // public function getTableRecordKey(Customer $record): string
    // {
    //     return '';
    // }

    public function tableOrderShow($status){
        switch ($status) {
            case 'new-order':
                    $this->show_porting = true;
                break;
            case 'order-lodged':
                // Code to execute if $variable equals value2
                break;
            // You can add more cases as needed
            case 'pending':

                break;
            default:
                // Code to execute if $variable doesn't match any case
                $this->show_porting = true;
        }
    }

    protected function mutateFormDataBeforeFill(array $data): array
{
    $data['user_id'] = auth()->id();

    return $data;
}


    protected function getTableActions(): array
    {

        if($this->order_status == "all-orders" || $this->order_status == "new-order" || $this->order_status == "order-lodged" || $this->order_status == "pending"  ){
            return [
                // Action::make('order details')
                //     ->iconButton()
                //     ->icon('heroicon-s-plus-circle')
                //     ->url(fn (Order $record): string => route('orders.show', $record)),
                Tables\Actions\ActionGroup::make([
                    ViewAction::make('Order Details' )
                        ->iconButton()
                        ->icon('gmdi-view-agenda-o')
                        ->modalHeading('View Order ')
                        ->modalContent(fn (Order $record) => view('livewire.orders.view-order',['order' => $record])),
                    Tables\Actions\Action::make('Update Details')
                    ->color('primary')
                    ->icon('gmdi-edit')
                    ->url(fn (Order $record): string => route('orders.edit', $record)),
                Tables\Actions\Action::make('Activate SIM')
                    ->label('Activate SIM')
                    ->action(function (Order $record, array $data): void {
                        //Get reseller tenant_id
                        $reseller = Reseller::where('id',$record->reseller_id)->first();

                        if($record->sim_type == 'eSIM')
                        {
                            //Get Email
                            $input_email = $data['email'];

                            //Esim Porting Order Activation
                            if(isset($record->portingdetails) && $record->portingdetails != null)
                            {

                                try
                                {
                                    $res = $this->activateService($record->order_id,$record->sim_number,null,null,$record->retail_account_id,$reseller->tenant_id,$input_email);

                                    if ($res['success'])
                                    {
                                         // Show success messages
                                         Notification::make()
                                         ->title('This New SIM is now being activated.')
                                         ->success()
                                         ->persistent()
                                         ->send();
                                    }
                                    else
                                    {
                                        Notification::make()
                                        ->title('SIM card could not be activated. Please contact customer service.')
                                        ->danger()
                                        ->persistent()
                                        ->send();
                                    }

                                }
                                catch (\Exception $e) {

                                    $trace_log = new OctaneTraceLog();
                                    $trace_log->order_id = $record->order_id;
                                    $trace_log->octane_order_id = 0;
                                    //$trace_log->sim_card_code = $sim_number;
                                    $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                                    $trace_log->response = $e->getMessage()."    on line".$e->getLine();
                                    $trace_log->save();

                                   Notification::make()
                                        ->title('SIM card could not be activated. Please contact customer service.')
                                        ->danger()
                                        ->persistent()
                                        ->send();

                                    return;

                                }

                            }

                            //Esim New Number Activation
                            else if(!isset($record->portingdetails) || $record->portingdetails == null)
                            {
                                try
                                {
                                    //Fetch a New number from Octane
                                    $response = $this->octaneReserveMobileNumbertwo();

                                    // $res = $response->getBody()->getContents();
                                    // $data1 = json_decode($res, true);

                                    $data1 = $response->getData(true);
    //dd($data1);
                                    if (isset($data1['success'])) {

                                        $new_mobile_number = $data1['res']['reservedPooledResources']['resourceValue'];
                                        $reserv_mobile_res = $this->octaneSelectReserveNumbertwo($new_mobile_number);
                                        $data = $reserv_mobile_res->getData(true);

                                        if (isset($data['success'])) {
                                            $res = $this->activateService($record->order_id,$record->sim_number,$new_mobile_number,null,null,$reseller->tenant_id,$input_email);

                                            if ($res['success'])
                                            {
                                                 // Show success messages
                                                 Notification::make()
                                                 ->title('This New SIM is now being activated.')
                                                 ->success()
                                                 ->persistent()
                                                 ->send();
                                            }
                                            else
                                            {
                                                Notification::make()
                                                ->title('SIM card could not be activated. Please contact customer service.')
                                                ->danger()
                                                ->persistent()
                                                ->send();
                                            }
                                        }
                                        else
                                        {

                                            $trace_log = new OctaneTraceLog();
                                            $trace_log->order_id = $record->order_id;
                                            $trace_log->octane_order_id = 0;
                                            //$trace_log->sim_card_code = $sim_number;
                                            $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                                            $trace_log->response = "Reserve Selected Mobile Number Api call failed";
                                            $trace_log->save();

                                           Notification::make()
                                                ->title('SIM card could not be activated. Please contact customer service.')
                                                ->danger()
                                                ->persistent()
                                                ->send();
                                        }

                                    }
                                    else
                                    {

                                        $trace_log = new OctaneTraceLog();
                                        $trace_log->order_id = $record->order_id;
                                        $trace_log->octane_order_id = 0;
                                        //$trace_log->sim_card_code = $sim_number;
                                        $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                                        $trace_log->response = "Reserve Mobile Number Api call failed";
                                        $trace_log->save();

                                       Notification::make()
                                                ->title('SIM card could not be activated. Please contact customer service.')
                                                ->danger()
                                                ->persistent()
                                                ->send();

                                        return;
                                    }

                                }
                                catch (\Exception $e) {

                                    $trace_log = new OctaneTraceLog();
                                    $trace_log->order_id = $record->order_id;
                                    $trace_log->octane_order_id = 0;
                                    //$trace_log->sim_card_code = $sim_number;
                                    $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                                    $trace_log->response = $e->getMessage()."    on line".$e->getLine();
                                    $trace_log->save();


                                   Notification::make()
                                                ->title('SIM card could not be activated. Please contact customer service.')
                                                ->danger()
                                                ->persistent()
                                                ->send();

                                    return;

                                }

                            }

                        }
                        //Physical
                        else
                        {
                            //Get Sim No.
                            $input_sim_no = $data['simcard_id'];

                            //Physical Porting Order Activation
                            if(isset($record->portingdetails) && $record->portingdetails != null)
                            {
                                try
                                {
                                    $res = $this->activateService($record->order_id,$input_sim_no,null,null,$record->retail_account_id,$reseller->tenant_id,null);
        //dd($res);
                                    if ($res['success'])
                                    {
                                         // Show success messages
                                         Notification::make()
                                         ->title('This New SIM is now being activated.')
                                         ->success()
                                         ->persistent()
                                         ->send();
                                    }
                                    else
                                    {
                                       Notification::make()
                                                ->title('SIM card could not be activated. Please contact customer service.')
                                                ->danger()
                                                ->persistent()
                                                ->send();
                                    }
                                }
                                catch (\Exception $e) {

                                    $trace_log = new OctaneTraceLog();
                                    $trace_log->order_id = $record->order_id;
                                    $trace_log->octane_order_id = 0;
                                    //$trace_log->sim_card_code = $sim_number;
                                    $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                                    $trace_log->response = $e->getMessage()."    on line".$e->getLine();
                                    $trace_log->save();

                                   Notification::make()
                                                ->title('SIM card could not be activated. Please contact customer service.')
                                                ->danger()
                                                ->persistent()
                                                ->send();

                                    return;

                                }

                            }

                            else
                            {
                                //Physical New Order Activation
                                try
                                {
                                    //Fetch a New number from Octane
                                    $response = $this->octaneReserveMobileNumbertwo();

                                    // $res = $response->getBody()->getContents();
                                    // $data1 = json_decode($res, true);

                                    $data1 = $response->getData(true);
                                    $new_mobile_number = $data1['res']['reservedPooledResources']['resourceValue'];

                                    $reserv_mobile_res = $this->octaneSelectReserveNumbertwo($new_mobile_number);
                                    $data = $reserv_mobile_res->getData(true);

                                    if (isset($data['success'])) {
                                        $res = $this->activateService($record->order_id,$input_sim_no,$new_mobile_number,null,null,$reseller->tenant_id,null);

                                        if ($res['success'])
                                        {
                                            // Show success messages
                                            Notification::make()
                                            ->title('This New SIM is now being activated.')
                                            ->success()
                                            ->persistent()
                                            ->send();
                                        }
                                        else
                                        {
                                        Notification::make()
                                                    ->title('SIM card could not be activated. Please contact customer service.')
                                                    ->danger()
                                                    ->persistent()
                                                    ->send();
                                        }
                                    }
                                    else
                                    {

                                        $trace_log = new OctaneTraceLog();
                                        $trace_log->order_id = $record->order_id;
                                        $trace_log->octane_order_id = 0;
                                        //$trace_log->sim_card_code = $sim_number;
                                        $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                                        $trace_log->response = "Reserve Mobile Number Api call failed";
                                        $trace_log->save();

                                        Notification::make()
                                                    ->title('SIM card could not be activated. Please contact customer service.')
                                                    ->danger()
                                                    ->persistent()
                                                    ->send();
                                    }

                                }
                                catch (\Exception $e) {

                                    $trace_log = new OctaneTraceLog();
                                    $trace_log->order_id = $record->order_id;
                                    $trace_log->octane_order_id = 0;
                                    //$trace_log->sim_card_code = $sim_number;
                                    $trace_log->action_type = "MOBILE SERVICE ACTIVATE FROM BUROFLOW";
                                    $trace_log->response = $e->getMessage()."    on line".$e->getLine();
                                    $trace_log->save();

                                    Notification::make()
                                            ->title('SIM card could not be activated. Please contact customer service.')
                                            ->danger()
                                            ->persistent()
                                            ->send();

                                    return;

                                }
                            }

                        }

                    })
                    ->color('primary')
                    ->form([
                        Forms\Components\Select::make('simcard_id')
                            ->label("SIM Card")
                            ->searchable()
                            ->required()
                            ->options(function (Order $record) {
                                return $this->simcardList($record);
                            })
                            ->hidden(function (Order $record) {
                                if($record->sim_type == 'eSIM'){
                                    return true;
                                }
                            }),
                        Forms\Components\TextInput::make('email')
                            ->label('Please enter the e-mail address to send the QR-code')
                            ->default(fn(Order $record) => $record->end_user_email)
                            ->required()
                            ->hidden(function (Order $record) {
                                if($record->sim_type == 'Physical'){
                                    return true;
                                }
                            }),
                    ])
                    ->hidden($this->order_status !== 'pending')
                    ->requiresConfirmation()
                    ->modalSubheading(' ')
                    ->color('secondary')
                    ->icon('gmdi-sim-card'),
                    Tables\Actions\Action::make('Cancel')
                        ->label('Cancel Order')
                        ->action(function (Order $record): void {
                            $record->order_status = 'cancelled';
                            $record->save();
                        
                        	$reseller = Reseller::where('id',$record->reseller_id)->first();
                        	if($reseller->tenant_id == 'admin2'){
                            	tenancy()->initialize('admin2');
                            	$orders_log = new OrdersLog();
                                $orders_log->order_id = $record->order_id;
                                $orders_log->action = 'Cancelled';
                                $orders_log->performed_by = auth()->user()->name;
                                $orders_log->performed_by_tenant = $this->tenant_id;
                                $orders_log->save();
                            	tenancy()->end();
                            
                            }elseif($reseller->tenant_id != 'admin2'){
                            	tenancy()->initialize('admin2');
                            	$orders_log = new OrdersLog();
                                $orders_log->order_id = $record->order_id;
                                $orders_log->action = 'Cancelled';
                                $orders_log->performed_by = auth()->user()->name;
                                $orders_log->performed_by_tenant = $this->tenant_id;
                                $orders_log->save();
                            	tenancy()->end();
                            
                            	tenancy()->initialize($reseller->tenant_id);
                            	$orders_log = new OrdersLog();
                                $orders_log->order_id = $record->order_id;
                                $orders_log->action = 'Cancelled';
                                $orders_log->performed_by = auth()->user()->name;
                                $orders_log->performed_by_tenant = $this->tenant_id;
                                $orders_log->save();
                            	tenancy()->end();
                            }
                        })
						->hidden( $this->order_status == "order-lodged" || $this->order_status == "all-orders" )
                        ->requiresConfirmation()
                        ->modalSubheading(' ')
                        ->color('danger')
                        ->icon('gmdi-cancel')

                ]),
                Action::make('SIM Sent')
                ->label('SIM Sent')
                ->action(function (Order $record): void {
                    $reseller = Reseller::where('id',$record->reseller_id)->first();
                    if($reseller->tenant_id != 'admin2'){
                        tenancy()->initialize($reseller->tenant_id);
                        $order = Order::where('order_id',$record->order_id)->first();
                        $order->order_status = 'pending';
                        $order->save();

                        tenancy()->initialize('admin2');
                        $order = Order::where('order_id',$record->order_id)->first();
                        $order->order_status = 'pending';
                        $order->save();
                    }
                    
                    $record->order_status = 'pending';
                    $record->save();
                })
                ->hidden( $this->order_status == "order-lodged" || $this->order_status == "pending" || $this->order_status == "all-orders" )
                ->requiresConfirmation()
                ->modalSubheading(' ')
                ->color('primary')
                ->icon('gmdi-sim-card-s')



               ];
        }else if($this->order_status == "completed"){
            return [
                Tables\Actions\ActionGroup::make([
                    ViewAction::make('Order Details' )
                        ->iconButton()
                        ->icon('gmdi-view-agenda-o')
                        ->modalHeading('View Order ')
                        ->modalContent(fn (Order $record) => view('livewire.orders.view-order',['order' => $record])),


                ]),
            ];
        }
    	else if($this->order_status == "rejected"){
            return [
					Tables\Actions\Action::make('Update Details')
                    ->color('primary')
                    ->icon('gmdi-edit')
                    ->url(fn (Order $record): string => route('orders.edit', $record)),
            ];
        }
    	else{
            return [];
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

    public function activateService($order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$tenant_id,$new_email)
    {
        if($tenant_id != null && $tenant_id != "admin2"){
            $tenant_service_response = $this->tenantServiceActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$new_email);
            if($tenant_service_response['success'] && (isset($tenant_service_response['type']) && isset($tenant_service_response['type']) == "octane-order-create")){
                $admin_service_response = $this->adminServieActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$tenant_service_response['octane_order_id'],"other",$new_email);
                return $admin_service_response;
            }else{
                $res= [
                    'success'=>false,
                    'id' => 'UnSuccessfull'
                ];

                return $res;
            }

        }else{
            $admin_service_response = $this->adminServieActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,0,"admin2",$new_email);

            return $admin_service_response;
        }

    }


    public function tenantServiceActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$new_email){
        tenancy()->initialize($tenant_id);
        $order = Order::where('order_id', $order_id)
        ->where(function ($query) {
             $query->where('order_status', 'new-order')
                   ->orWhere('order_status', 'pending');
        })
            ->with('customer')
            ->with('reseller')
            ->with('wholesalepackage')
            ->with('wholesalepackageoption')
            ->with('portingdetails')
            ->first();

        if(is_null($sim_number)){

                if(isset($order->portingdetails) && $order->portingdetails != null){

                    //$statusResponse = $this->octaneSimcardStatus($order_id);

                        if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                            $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                        }

                        if($dob != null){
                            $order->portingdetails->date_of_birth = $dob;
                            $order->portingdetails->save();
                        }

                        if($loosing_carrier_account != null){
                            $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                            $order->portingdetails->save();
                        }

                            $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number,$new_email);
                            if($orderCreateResponse['errorCode']==0){
                                if($order)
                                {

                                    $octaneOrderID = $orderCreateResponse['value'];
                                    //$simcard = SimCard::where('sim_card_code', $sim_number)->first();

                                    // dd($octaneOrderID);
                                    Order::where('order_id', $order_id) ->update([
                                        'order_status' => 'order-lodged',
                                        'mobile_number' => $order->portingdetails->mobile_number,
                                        'octane_order_id' => $octaneOrderID,
                                        //'simcard_id' => $simcard->id,
                                        //'sim_card_code' => $simcard->sim_card_code,
                                    ]);

                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull',
                                        'type'=>'octane-order-create',
                                        'octane_order_id' => $octaneOrderID,
                                    ];

                                    return $res;
                                    // return response()->json(['success' => true, 'id' => 'Successfull']);
                                }
                            }else{

                                $trace_log = new OctaneTraceLog();
                                $trace_log->order_id = $order_id;
                                $trace_log->octane_order_id = 0;
                                //$trace_log->sim_card_code = $sim_number;
                                $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                                $trace_log->response = $orderCreateResponse['message'];
                                $trace_log->save();
                                $res= [
                                    'success'=>false,
                                    'body' => $orderCreateResponse['message']
                                ];

                                return $res;
                            }


                }else{

                        //reserve mobible number when simcard status success


                            $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number,$new_email);
                            if($orderCreateResponse['errorCode']==0){
                                if($order)
                                {

                                    $octaneOrderID = $orderCreateResponse['value'];
                                    //$simcard = SimCard::where('sim_card_code', $sim_number)->first();
                                    // dd($octaneOrderID);
                                    Order::where('order_id', $order_id) ->update([
                                        'order_status' => 'order-lodged',
                                        'mobile_number' => $new_mobile_number,
                                        'octane_order_id' => $octaneOrderID,
                                        //'simcard_id' => $simcard->id,
                                        //'sim_card_code' => $simcard->sim_card_code,
                                    ]);


                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull',
                                        'type'=>'octane-order-create',
                                        'octane_order_id' => $octaneOrderID,
                                    ];

                                    return $res;
                                    // return response()->json(['success' => true, 'id' => 'Successfull']);
                                }
                            }else{
                                        $trace_log = new OctaneTraceLog();
                                        $trace_log->order_id = $order_id;
                                        $trace_log->octane_order_id = 0;
                                        //$trace_log->sim_card_code = $sim_number;
                                        $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                        $trace_log->response = $orderCreateResponse['message'];
                                        $trace_log->save();
                                        $res= [
                                            'success'=>false,
                                            'body' => $orderCreateResponse['message']
                                        ];

                                        return $res;
                                        // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                            }

                }

        }else{
            if(isset($order->portingdetails) && $order->portingdetails != null){

                $statusResponse = $this->octaneSimcardStatus($sim_number);
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                        $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                    }

                    if($dob != null){
                        $order->portingdetails->date_of_birth = $dob;
                        $order->portingdetails->save();
                    }

                    if($loosing_carrier_account != null){
                        $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                        $order->portingdetails->save();
                    }

                    $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number,null);
//dd($orderCreateResponse);
                        //Send selcomm request and save customer data in DB
                    if($orderCreateResponse['errorCode']==0){
                        if($order)
                        {

                            $octaneOrderID = $orderCreateResponse['value'];
                            $simcard = SimCard::where('sim_card_code', $sim_number)->first();
                            // dd($octaneOrderID);
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $order->portingdetails->mobile_number,
                                'octane_order_id' => $octaneOrderID,
                                'simcard_id' => $simcard->id,
                                'sim_card_code' => $simcard->sim_card_code,
                            ]);

                            SimCard::where('sim_card_code', $sim_number)
                                ->update([
                                    'mobile_number' =>$order->portingdetails->mobile_number,
                                    'status' => 'Allocated',
                                    'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                ]);

                                $res= [
                                    'success'=>true,
                                    'id'=> 'Successfull',
                                    'type'=>'octane-order-create',
                                    'octane_order_id' => $octaneOrderID,
                                    'sim_card_code' => $simcard->sim_card_code
                                ];

                            return $res;
                        }
                    }else{

                        $trace_log = new OctaneTraceLog();
                        $trace_log->order_id = $order_id;
                        $trace_log->octane_order_id = 0;
                        $trace_log->sim_card_code = $sim_number;
                        $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                        $trace_log->response = $orderCreateResponse['message'];
                        $trace_log->save();
                        $res= [
                            'success'=>false,
                            'body'=> $orderCreateResponse['message']
                        ];

                        return $res;
                        // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                        // Notification::make()
                        //     ->title('Error')
                        //     ->duration(20000)
                        //     ->body('Order not created, an error occurred: ' . $orderCreateResponse['message'])
                        //     ->status('danger') // This sets the notification to be an error notification
                        //     ->send();
                    }


                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        'body'=> $statusResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }else{
                $statusResponse = $this->octaneSimcardStatus($sim_number);
                    //reserve mobible number when simcard status success
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number,null);


                    if($orderCreateResponse['errorCode']==0){
                        if($order)
                        {

                            $octaneOrderID = $orderCreateResponse['value'];
                            $simcard = SimCard::where('sim_card_code', $sim_number)->first();
                            // dd($octaneOrderID);
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $new_mobile_number,
                                'octane_order_id' => $octaneOrderID,
                                'simcard_id' => $simcard->id,
                                'sim_card_code' => $simcard->sim_card_code,
                            ]);

                            SimCard::where('sim_card_code', $sim_number)
                                ->update([
                                    'mobile_number' =>$new_mobile_number,
                                    'status' => 'Allocated',
                                    'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                ]);
                                $res= [
                                    'success'=>true,
                                    'id'=> 'Successfull',
                                    'type'=>'octane-order-create',
                                    'octane_order_id' => $octaneOrderID,
                                    'sim_card_code' => $simcard->sim_card_code
                                ];

                                return $res;
                            // return response()->json(['success' => true, 'id' => 'Successfull']);
                        }
                    }else{
                                $trace_log = new OctaneTraceLog();
                                $trace_log->order_id = $order_id;
                                $trace_log->octane_order_id = 0;
                                $trace_log->sim_card_code = $sim_number;
                                $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                $trace_log->response = $orderCreateResponse['message'];
                                $trace_log->save();
                                $res= [
                                    'success'=>false,
                                    'body' => $orderCreateResponse['message']
                                ];

                                return $res;
                                // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                    }

                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        'body' => $statusResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }
        }

    }

    public function adminServieActivate($tenant_id,$order_id,$sim_number,$new_mobile_number,$dob,$loosing_carrier_account,$octane_order_id,$from_portal,$new_email){
        tenancy()->initialize("admin2");
        $order = Order::where('order_id', $order_id)
        ->where(function ($query) {
             $query->where('order_status', 'new-order')
                   ->orWhere('order_status', 'pending');
        })
            ->with('customer')
            ->with('reseller')
            ->with('wholesalepackage')
            ->with('wholesalepackageoption')
            ->with('portingdetails')
            ->first();

        if($from_portal == "admin2")
        {
            //find reseller
            $reseller = Reseller::where('id', $order->reseller_id)
            ->select('tenant_id')
            ->first();

            if($reseller->tenant_id != 'admin2')
            {
                Notification::make()
                ->title('Activation Failed')
                ->body('Other reseller order activations are not allowed via buroserv login')
                ->success()
                ->persistent()
                ->send();

                $res= [
                    'success'=>false,
                    'id' => 'UnSuccessfull'
                ];

                return $res;
            }
        }

        if(is_null($sim_number)){

            if(isset($order->portingdetails) && $order->portingdetails != null){

                //$statusResponse = $this->octaneSimcardStatus($order_id);

                    if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                        $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                    }

                    if($dob != null){
                        $order->portingdetails->date_of_birth = $dob;
                        $order->portingdetails->save();
                    }

                    if($loosing_carrier_account != null){
                        $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                        $order->portingdetails->save();
                    }
                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number,$new_email);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                //$simcard = SimCard::where('sim_card_code', $sim_number)->first();

                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $order->portingdetails->mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    //'simcard_id' => $simcard->id,
                                    //'sim_card_code' => $simcard->sim_card_code,
                                ]);

                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{

                            $trace_log = new OctaneTraceLog();
                            $trace_log->order_id = $order_id;
                            $trace_log->octane_order_id = 0;
                            //$trace_log->sim_card_code = $sim_number;
                            $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                            $trace_log->response = $orderCreateResponse['message'];
                            $trace_log->save();
                            $res= [
                                'success'=>false,
                                'body' => $orderCreateResponse['message']
                            ];

                            return $res;
                        }
                    }else{

                        /// do the reset without admin
                        if($octane_order_id != 0  ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $order->portingdetails->mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                //'sim_card_code' => $sim_number,
                            ]);

                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }


                    }

            }else{

                    //reserve mobible number when simcard status success

                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number,$new_email);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                //$simcard = SimCard::where('sim_card_code', $sim_number)->first();
                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $new_mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    //'simcard_id' => $simcard->id,
                                    //'sim_card_code' => $simcard->sim_card_code,
                                ]);


                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{
                                    $trace_log = new OctaneTraceLog();
                                    $trace_log->order_id = $order_id;
                                    $trace_log->octane_order_id = 0;
                                    //$trace_log->sim_card_code = $sim_number;
                                    $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                    $trace_log->response = $orderCreateResponse['message'];
                                    $trace_log->save();
                                    $res= [
                                        'success'=>false,
                                        'body' => $orderCreateResponse['message']
                                    ];

                                    return $res;
                                    // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                        }
                    }else{

                        //do the rest for reseller
                        if($octane_order_id != 0 ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $new_mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                //'sim_card_code' => $sim_number,
                            ]);
                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }

                    }
            }

        }else{

            if(isset($order->portingdetails) && $order->portingdetails != null){

                $statusResponse = $this->octaneSimcardStatus($sim_number);
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    if (!Str::startsWith($order->portingdetails->mobile_number, '0')) {
                        $porting_mobile_number = '0' . $order->portingdetails->mobile_number;
                    }

                    if($dob != null){
                        $order->portingdetails->date_of_birth = $dob;
                        $order->portingdetails->save();
                    }

                    if($loosing_carrier_account != null){
                        $order->portingdetails->loosing_carrier_account = $loosing_carrier_account;
                        $order->portingdetails->save();
                    }
                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobilePortOrderCreate($porting_mobile_number,$order,$sim_number,null);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                $simcard = SimCard::where('sim_card_code', $sim_number)->first();

                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $order->portingdetails->mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    'simcard_id' => $simcard->id,
                                    'sim_card_code' => $simcard->sim_card_code,
                                ]);

                                if($tenant_id == "admin2"){
                                    SimCard::where('sim_card_code', $sim_number)
                                    ->update([
                                        'mobile_number' =>$order->portingdetails->mobile_number,
                                        'status' => 'Allocated',
                                        'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                    ]);
                                }



                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{

                            $trace_log = new OctaneTraceLog();
                            $trace_log->order_id = $order_id;
                            $trace_log->octane_order_id = 0;
                            $trace_log->sim_card_code = $sim_number;
                            $trace_log->action_type = "PORT MOBILE SERVICE ORDER CREATE";
                            $trace_log->response = $orderCreateResponse['message'];
                            $trace_log->save();
                            $res= [
                                'success'=>false,
                                'body' => $orderCreateResponse['message']
                            ];

                            return $res;
                        }
                    }else{

                        /// do the reset without admin
                        if($octane_order_id != 0  ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $order->portingdetails->mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                'sim_card_code' => $sim_number,
                            ]);

                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }


                    }




                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        //'body' => $orderCreateResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }else{
                $statusResponse = $this->octaneSimcardStatus($sim_number);
                    //reserve mobible number when simcard status success
                if($statusResponse['errorCode'] == 0 || $statusResponse['errorCode'] == 1){
                    if($tenant_id == "admin2"){
                        $orderCreateResponse = $this->octaneMobileOrderCreate($new_mobile_number,$order,$sim_number,null);
                        if($orderCreateResponse['errorCode']==0){
                            if($order)
                            {

                                $octaneOrderID = $orderCreateResponse['value'];
                                $simcard = SimCard::where('sim_card_code', $sim_number)->first();
                                // dd($octaneOrderID);
                                Order::where('order_id', $order_id) ->update([
                                    'order_status' => 'order-lodged',
                                    'mobile_number' => $new_mobile_number,
                                    'octane_order_id' => $octaneOrderID,
                                    'simcard_id' => $simcard->id,
                                    'sim_card_code' => $simcard->sim_card_code,
                                ]);

                                SimCard::where('sim_card_code', $sim_number)
                                    ->update([
                                        'mobile_number' =>$new_mobile_number,
                                        'status' => 'Allocated',
                                        'activation_date_time' => Carbon::now()->format('Y-m-d H:i:m')
                                    ]);
                                    $res= [
                                        'success'=>true,
                                        'id' => 'Successfull'
                                    ];

                                    return $res;
                                // return response()->json(['success' => true, 'id' => 'Successfull']);
                            }
                        }else{
                                    $trace_log = new OctaneTraceLog();
                                    $trace_log->order_id = $order_id;
                                    $trace_log->octane_order_id = 0;
                                    $trace_log->sim_card_code = $sim_number;
                                    $trace_log->action_type = "MOBILE SERVICE ORDER CREATE";
                                    $trace_log->response = $orderCreateResponse['message'];
                                    $trace_log->save();
                                    $res= [
                                        'success'=>false,
                                        'body' => $orderCreateResponse['message']
                                    ];

                                    return $res;
                                    // return response()->json(['success' => false, 'body' => $orderCreateResponse['message']]);
                        }
                    }else{

                        //do the rest for reseller
                        if($octane_order_id != 0 ){
                            Order::where('order_id', $order_id) ->update([
                                'order_status' => 'order-lodged',
                                'mobile_number' => $new_mobile_number,
                                'octane_order_id' => $octane_order_id,
                                'simcard_id' => 0,
                                'sim_card_code' => $sim_number,
                            ]);
                            $res= [
                                'success'=>true,
                                'id' => 'Successfull'
                            ];

                            return $res;
                        }else{
                            $res= [
                                'success'=>false,
                                'id' => 'UnSuccessfull'
                            ];

                            return $res;
                        }

                    }


                }else{
                    $trace_log = new OctaneTraceLog();
                    $trace_log->order_id = $order_id;
                    $trace_log->octane_order_id = 0;
                    $trace_log->sim_card_code = $sim_number;
                    $trace_log->action_type = "CHECK SIM STATUS";
                    $trace_log->response = $statusResponse['message'];
                    $trace_log->save();
                    $res= [
                        'success'=>false,
                        'body' => $statusResponse['message']
                    ];

                    return $res;
                    // return response()->json(['success' => false, 'body' => $statusResponse['message']]);
                }
            }
        }
    }

    public function octaneSimcardStatus($sim_number){

        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:queryResources>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <queryPooledResourcesRequest>
                     <queryValue>'.$sim_number.'</queryValue>
                  </queryPooledResourcesRequest>
               </pr:queryResources>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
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
        // dd($response);
        curl_close($curl);
        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            if((string) $element->errorCode === "0"){
                if($element->success && $element->errorCode==0 && $element->queryPooledResources->internalStatus === "AVAILABLE" && $element->queryPooledResources->providerStatus === "r"){
                    $res = [
                        'errorCode'=> 0,
                        'message'=>'status sucess',
                    ];
                    return $res;
                }else{
                    $res = [
                        'errorCode'=> 1,
                        'message'=>$element->errorMessage
                    ];
                    return $res;
                }
            }
        }


        } catch (\Throwable $th) {
            return $th;
        }
    }

    public function octaneMobileOrderCreate($mobile_number,$order,$sim_number,$new_email){
        if($order->street_name == null){
            $street_name = $this->setOctaneStreetName($order->end_user_address_line_one,$order->end_user_address_line_two);
        }else{
            $street_name = $order->street_name;
        }

        if($order->street_no == null){
            $street_no = "";
        }else{
            $street_no = $order->street_no;
        }

        if($order->street_type == null){
            $street_type = "";
        }else{
            $street_type = $order->street_type;
        }


        if($order->unit_type == null){
            $unit_type = "";
        }else{
            $unit_type = $order->unit_type;
        }

        if($order->unit_no == null){
            $unit_no = "";
        }else{
            $unit_no = $order->unit_no;
        }

        $option = WholesalePackageOption::find($order->wholesale_package_option_id);
        $vendor_product = VendorProduct::find($option->vendor_inventory_id);

        try {
            $curl = curl_init();
            if($order->sim_type != 'eSIM')
            {
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                            <soapenv:Header />
                            <soapenv:Body>
                            <ord:orderCreate>
                                <login>
                                    <password>'.env('OCTANE_PASSWORD').'</password>
                                    <userName>'.env('OCTANE_USERNAME').'</userName>
                                </login>
                                <createRequest>
                                    <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                    <orderType>SRVC_ORD</orderType>
                                    <orderAction>ADD_WME_NEW</orderAction>
                                    <orderItems>
                                        <wmeNewReqItem>
                                        <lineType>R</lineType>
                                        <lineName>'.$order->order_id.'</lineName>
                                        <department>'.$order->order_id.'</department>
                                        <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                        <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                        <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                        <orderItemAddress>
                                            <locality>'.$order->city.'</locality>
                                            <postcode>'.$order->postal_code.'</postcode>
                                            <streetName>'.$street_name.'</streetName>
                                                <streetNumber>'.$street_no.'</streetNumber>
                                                <streetType>'.$street_type.'</streetType>
                                                <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                <subAddressType>'.$unit_type.'</subAddressType>
                                        </orderItemAddress>
                                        <msn>'.$mobile_number.'</msn>
                                        <simNo>'.$sim_number.'</simNo>
                                        <cycleNo>1</cycleNo>
                                        <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                        <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                        </wmeNewReqItem>
                                    </orderItems>
                                </createRequest>
                            </ord:orderCreate>
                            </soapenv:Body>
                        </soapenv:Envelope>';
            }
            else
            {
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                            <soapenv:Header />
                            <soapenv:Body>
                            <ord:orderCreate>
                                <login>
                                    <password>'.env('OCTANE_PASSWORD').'</password>
                                    <userName>'.env('OCTANE_USERNAME').'</userName>
                                </login>
                                <createRequest>
                                    <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                    <orderType>SRVC_ORD</orderType>
                                    <orderAction>ADD_WME_NEW</orderAction>
                                    <orderItems>
                                        <wmeNewReqItem>
                                        <lineType>R</lineType>
                                        <lineName>'.$order->order_id.'</lineName>
                                        <department>'.$order->order_id.'</department>
                                        <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                        <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                        <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                        <orderItemAddress>
                                            <locality>'.$order->city.'</locality>
                                            <postcode>'.$order->postal_code.'</postcode>
                                            <streetName>'.$street_name.'</streetName>
                                                <streetNumber>'.$street_no.'</streetNumber>
                                                <streetType>'.$street_type.'</streetType>
                                                <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                <subAddressType>'.$unit_type.'</subAddressType>
                                        </orderItemAddress>
                                        <msn>'.$mobile_number.'</msn>
                                        <isEsim>true</isEsim>
                                        <isQRcode>true</isQRcode>
                                        <cycleNo>1</cycleNo>
                                        <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                        <notificationEmail>'.$new_email.'</notificationEmail>
                                        </wmeNewReqItem>
                                    </orderItems>
                                </createRequest>
                            </ord:orderCreate>
                            </soapenv:Body>
                        </soapenv:Envelope>';
            }
 // dd($postData);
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
        // dd('request'. $postData. " " .'response'.$response);
        curl_close($curl);

        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            if($element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'order create success',
                    'value' => $element->orderId
                ];
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return $res;
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }

    }

    public function octaneMobilePortOrderCreate($mobile_number,$order,$sim_number,$new_email){
        // $street_name = $this->setOctaneStreetName($order->end_user_address_line_one,$order->end_user_address_line_two);

        if($order->street_name == null){
            $street_name = $this->setOctaneStreetName($order->end_user_address_line_one,$order->end_user_address_line_two);
        }else{
            $street_name = $order->street_name;
        }

        if($order->street_no == null){
            $street_no = "";
        }else{
            $street_no = $order->street_no;
        }

        if($order->street_type == null){
            $street_type = "";
        }else{
            $street_type = $order->street_type;
        }

        if($order->unit_type == null){
            $unit_type = "";
        }else{
            $unit_type = $order->unit_type;
        }

        if($order->unit_no == null){
            $unit_no = "";
        }else{
            $unit_no = $order->unit_no;
        }

        $option = WholesalePackageOption::find($order->wholesale_package_option_id);
        $vendor_product = VendorProduct::find($option->vendor_inventory_id);

        if($order->portingdetails != null){
            if($order->portingdetails->loosing_carrier_account != null){
                $lossing_carrier_account = $order->portingdetails->loosing_carrier_account;
            }else{
                $lossing_carrier_account = " ";
            }
        }
        if($order->portingdetails->date_of_birth != null){
            $lossing_carrier_dob = Carbon::parse($order->portingdetails->date_of_birth)->format('d/m/Y');
        }else{
            $lossing_carrier_dob = "01/01/1970";
        }
        try {
            $curl = curl_init();
            if($order->portingdetails != null){
                if($order->portingdetails->port_payment_type == "postpaid"){
                    if($order->sim_type != 'eSIM')
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header />
                                    <soapenv:Body>
                                    <ord:orderCreate>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <createRequest>
                                                <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <orderType>SRVC_ORD</orderType>
                                            <orderAction>ADD_WME_PORT</orderAction>
                                            <orderItems>
                                                <wmePortInReqItem>
                                                <lineType>R</lineType>
                                                <lineName>'.$order->order_id.'</lineName>
                                                <department>'.$order->order_id.'</department>
                                                <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                                <serviceTerm>0</serviceTerm>
                                                <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                                <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                                <orderItemAddress>
                                                        <locality>'.$order->city.'</locality>
                                                        <postcode>'.$order->postal_code.'</postcode>
                                                        <streetName>'.$street_name.'</streetName>
                                                        <streetNumber>'.$street_no.'</streetNumber>
                                                        <streetType>'.$street_type.'</streetType>
                                                        <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                        <subAddressType>'.$unit_type.'</subAddressType>
                                                </orderItemAddress>
                                                <msn>'.$mobile_number.'</msn>
                                                <simNo>'.$sim_number.'</simNo>
                                                <cycleNo>1</cycleNo>
                                                <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                                <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                                <arn>'.$lossing_carrier_account.'</arn>
                                                </wmePortInReqItem>
                                            </orderItems>
                                        </createRequest>
                                    </ord:orderCreate>
                                    </soapenv:Body>
                                </soapenv:Envelope>';
                    }
                    else
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header />
                                    <soapenv:Body>
                                    <ord:orderCreate>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <createRequest>
                                                <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <orderType>SRVC_ORD</orderType>
                                            <orderAction>ADD_WME_PORT</orderAction>
                                            <orderItems>
                                                <wmePortInReqItem>
                                                <lineType>R</lineType>
                                                <lineName>'.$order->order_id.'</lineName>
                                                <department>'.$order->order_id.'</department>
                                                <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                                <serviceTerm>0</serviceTerm>
                                                <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                                <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                                <orderItemAddress>
                                                        <locality>'.$order->city.'</locality>
                                                        <postcode>'.$order->postal_code.'</postcode>
                                                        <streetName>'.$street_name.'</streetName>
                                                        <streetNumber>'.$street_no.'</streetNumber>
                                                        <streetType>'.$street_type.'</streetType>
                                                        <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                        <subAddressType>'.$unit_type.'</subAddressType>
                                                </orderItemAddress>
                                                <msn>'.$mobile_number.'</msn>
                                                <isEsim>true</isEsim>
                                                <isQRcode>true</isQRcode>
                                                <cycleNo>1</cycleNo>
                                                <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                                <notificationEmail>'.$new_email.'</notificationEmail>
                                                <arn>'.$lossing_carrier_account.'</arn>
                                                </wmePortInReqItem>
                                            </orderItems>
                                        </createRequest>
                                    </ord:orderCreate>
                                    </soapenv:Body>
                                </soapenv:Envelope>';
                    }

                }
                else
                {
                    if($order->sim_type != 'eSIM')
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                <soapenv:Header />
                                <soapenv:Body>
                                <ord:orderCreate>
                                    <login>
                                        <password>'.env('OCTANE_PASSWORD').'</password>
                                        <userName>'.env('OCTANE_USERNAME').'</userName>
                                    </login>
                                    <createRequest>
                                            <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                        <orderType>SRVC_ORD</orderType>
                                        <orderAction>ADD_WME_PORT</orderAction>
                                        <orderItems>
                                            <wmePortInReqItem>
                                            <lineType>R</lineType>
                                            <lineName>'.$order->order_id.'</lineName>
                                            <department>'.$order->order_id.'</department>
                                            <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                            <serviceTerm>0</serviceTerm>
                                            <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                            <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                            <orderItemAddress>
                                                    <locality>'.$order->city.'</locality>
                                                    <postcode>'.$order->postal_code.'</postcode>
                                                    <streetName>'.$street_name.'</streetName>
                                                    <streetNumber>'.$street_no.'</streetNumber>
                                                    <streetType>'.$street_type.'</streetType>
                                                    <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                    <subAddressType>'.$unit_type.'</subAddressType>
                                            </orderItemAddress>
                                            <msn>'.$mobile_number.'</msn>
                                            <simNo>'.$sim_number.'</simNo>
                                            <cycleNo>1</cycleNo>
                                            <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                            <notificationEmail>'.$order->end_user_email.'</notificationEmail>
                                            <dob>'.$lossing_carrier_dob.'</dob>
                                            </wmePortInReqItem>
                                        </orderItems>
                                    </createRequest>
                                </ord:orderCreate>
                                </soapenv:Body>
                            </soapenv:Envelope>';
                    }
                    else
                    {
                        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                    <soapenv:Header />
                                    <soapenv:Body>
                                    <ord:orderCreate>
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <createRequest>
                                                <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <orderType>SRVC_ORD</orderType>
                                            <orderAction>ADD_WME_PORT</orderAction>
                                            <orderItems>
                                                <wmePortInReqItem>
                                                <lineType>R</lineType>
                                                <lineName>'.$order->order_id.'</lineName>
                                                <department>'.$order->order_id.'</department>
                                                <department>Dev Team</department>
                                                <planNo>'.$vendor_product->vendor_product_code.'</planNo>
                                                <serviceTerm>0</serviceTerm>
                                                <orderNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</orderNotes>
                                                <serviceNotes>'.htmlspecialchars($order->end_user_name, ENT_XML1, 'UTF-8').'</serviceNotes>
                                                <orderItemAddress>
                                                        <locality>'.$order->city.'</locality>
                                                        <postcode>'.$order->postal_code.'</postcode>
                                                        <streetName>'.$street_name.'</streetName>
                                                        <streetNumber>'.$street_no.'</streetNumber>
                                                        <streetType>'.$street_type.'</streetType>
                                                        <subAddressNumber>'.$unit_no.'</subAddressNumber>
                                                        <subAddressType>'.$unit_type.'</subAddressType>
                                                </orderItemAddress>
                                                <msn>'.$mobile_number.'</msn>
                                                <isEsim>true</isEsim>
                                                <isQRcode>true</isQRcode>
                                                <cycleNo>1</cycleNo>
                                                <spendCode>'.$order->excess_spend_limit.'</spendCode>
                                                <notificationEmail>'.$new_email.'</notificationEmail>
                                                <dob>'.$lossing_carrier_dob.'</dob>
                                                </wmePortInReqItem>
                                            </orderItems>
                                        </createRequest>
                                    </ord:orderCreate>
                                    </soapenv:Body>
                    </soapenv:Envelope>';
                    }

                }
            }

// dd($postData);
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
        //dd('request'. $postData. " " .'response'.$response);
        curl_close($curl);

        $xml = new SimpleXMLElement($response);
        $xpath = $xml->xpath('//return');
        foreach ($xpath as $element) {
            if($element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'order create success',
                    'value' => $element->orderId
                ];
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return $res;
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }

    }

    public function octaneReserveMobileNumbertwo(){


        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:reserveResources>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <reservePooledResourcesRequest>
                     <resourceType>WME_MSN</resourceType>
                     <numResources>1</numResources>
                     <customerRequestedDate>
                        <date>'.Carbon::now()->format('Y-m-d').'</date>
                     </customerRequestedDate>
                  </reservePooledResourcesRequest>
               </pr:reserveResources>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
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
            if($element->success && $element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'reserve sucess',
                    'value' => $element->reservedPooledResources->resourceValue
                ];
                return response()->json(['success' => 'API call successful','res' =>$element]);
                return $res;
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return response()->json(['success' => 'API call successful','res' =>$res]);
                return $res;
            }
            break;
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }
    }

    public function octaneSelectReserveNumbertwo($mobile_number){

        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:pr="http://pr.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
               <pr:selectResource>
                  <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                  </login>
                  <selectPooledResourceRequest>
                     <resource>'.$mobile_number.'</resource>
                     <resourceType>WME_MSN</resourceType>
                  </selectPooledResourceRequest>
               </pr:selectResource>
            </soapenv:Body>
         </soapenv:Envelope>';
// dd($postData);
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbPooledResource?wsdl',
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
            if($element->success && $element->errorCode==0){
                $res = [
                    'errorCode'=> 0,
                    'message'=>'reserve sucess',
                    'value' => $mobile_number
                ];
                return response()->json(['success' => 'API call successful','res' =>$element]);
            }else{
                $res = [
                    'errorCode'=> 1,
                    'message'=>$element->errorMessage,
                    'value' => '0'
                ];
                return response()->json(['success' => 'API call successful','res' =>$element]);
            }
        }

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }



    }

    public function setOctaneStreetName($line_one,$line_two){
        return substr($line_one . $line_two, 0, 40);
    }


    public function render()
    {
        return view('livewire.orders.list-table');
    }

}
