<?php

namespace App\Http\Livewire\Orders\Complete;

use Livewire\Component;
use App\Models\VendorProduct;
use App\Models\WholesalePackageOption;
use Filament\Forms\Components;
use Filament\Forms;
use SimpleXMLElement;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Http\Integrations\APIHub\Requests\SuperloopLocationQualificationRequest;
use App\Models\Tenant;
use App\Models\Order;
use App\Models\Customer;
use App\Models\Reseller;
use App\Models\MobileService;
use Redirect;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use App\Http\Controllers\CustomerController;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use App\Models\User;
use Filament\Tables;
use Filament\Tables\Actions\LinkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use DB;
use Closure;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Table;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Actions\ViewAction;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Forms\Components\Textarea;

class ViewOrderDetails extends Component implements HasForms
{
    use InteractsWithForms;
    public $order;
    public $service;
	public $tenant_id;

    public function mount(Order $order)
    {
    	if (tenant()) {
            $this->tenant_id = tenant()->id;
        }
        $this->order = $order;
        $this->service = $this->order->getService($this->order->order_id);

        //$vendor_product = $order->getVendorProduct($this->service);

        //Get vendor product directly from services table
        $vendor_product = VendorProduct::find($this->service->vendor_product_id);
    
        $user_details = $order->user($order->created_by_id);
        if( $user_details != null){
            $order_by = $user_details->name;
        }else{
            $order_by ="";
        }

        // $cost_centre = $this->service->getCostCentre($this->order->order_id);
        $ws_plan = $order->getWholesalePlanWithService($this->service->wholesale_package_id);
        $ws_plan_option = $order->getWholesaleOptionWithService($this->service->wholesale_package_option_id);
        $retail_plan = $order->getRetailPlanWithService($this->service->retail_package_id);
        $retail_plan_option = $order->getRetailOptionWithService($this->service->retail_package_option_id);


        // NEED TO REFACTOR
        $option = WholesalePackageOption::find($this->service->wholesale_package_option_id);
        //$vendor_product = VendorProduct::find($option->vendor_inventory_id);

		if($this->service->datapool_id == null)
        {
            $balanceResponse = $this->getDataBalance($this->service->lineSeqNo);
            if($balanceResponse != null){
                if(isset($balanceResponse['data_used'])){
                    $this->service->data_used = $balanceResponse['data_used'];
                    $this->service->data_quota = $balanceResponse['data_quota'];
                    $this->service->data_remaining = $balanceResponse['data_remaining'];
                    $this->service->data_expire_date = $balanceResponse['data_expire_date'];
                    $this->service->save();

                }

            }
        }
        else
        {
            $vendor_product = VendorProduct::find($this->service->vendor_product_id);

            if($vendor_product != null)
            {
                $data_quota = $vendor_product->included_data*1024*1024*1024;
            }
            else
            {
                $data_quota = 0;
            }

            $balanceResponse = $this->getDataBalanceOfPoolService($this->service->lineSeqNo);
            if($balanceResponse != null){
                if(isset($balanceResponse['data_used'])){
                    $this->service->data_used = $balanceResponse['data_used'];
                    $this->service->data_quota = $data_quota;
                    $this->service->data_remaining = $this->service->data_quota - $this->service->data_used;

                    if ($this->service->data_remaining < 0) {
                        $this->service->data_remaining = 0;
                    }

                    $this->service->data_expire_date = $balanceResponse['data_expire_date'];
                    $this->service->save();

                }

            }
        }




        $this->form->fill([
            'order_id' => $this->order->order_id,
            'order_status' => $this->service->service_status,
            'ordered_by' => ucfirst($order->order_by_user),
            'order_contact' => $order->reseller->reseller_email_address,
            'order_date' => $this->order->created_at,
            'cost_centre' => isset($order->cost_centre_name) ? $order->cost_centre_name : "",
            'credit_control_plan_name' => isset($order->credit_control_plan_name) ? $order->credit_control_plan_name : "",
            'end_user_name' => $this->service->end_user_name,
            'port' => isset($order->portingdetails) ? "YES" : "NO",
            'end_user_email' => $this->service->end_user_email,
            'end_user_birthday' => $this->service->user_date_of_birth,
            'end_user_address' => $this->service->service_address_line_1." ".$this->service->service_address_line_2." ".$this->service->city." ".$this->service->state." ".$this->service->postal_code,
            'vendor_plan' => isset($vendor_product) ? $vendor_product->vendor_product_name : "not seleted",
            'wholesale_package' => isset($ws_plan) ? $ws_plan : "not seleted",
            'wholesale_package_option' => isset($ws_plan_option) ? $ws_plan_option : "not seleted",
            'retail_package' => isset($retail_plan) ? $retail_plan : "not seleted",
            'retail_package_option' => isset($retail_plan_option) ? $retail_plan_option : "not seleted",
        	'retails_discount_mrc_dollar' => $this->order->retails_discount_mrc_dollar,
        	'retails_discount_mrc_precentage' => $this->order->retails_discount_mrc_precentage,

        ]);
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make('Order Details')
                // ->color("primary")
                ->icon('gmdi-info')
                // ->description('upload your SIM cards csv sheet here')
                // ->columns(2)

                ->schema([


                    Grid::make(2)
                    ->schema([
                        Forms\Components\TextInput::make('order_status')
                            ->label("Status")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-green-500 font-bold '])
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('order_id')
                            ->label("Order ID")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),

                    ]),
                    Grid::make(1)
                    ->schema([
                        Forms\Components\TextInput::make('ordered_by')
                            ->label("Ordered By")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold text-2xl'])
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('order_contact')
                            ->label("Order Contact")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),
                        Forms\Components\DatePicker::make('order_date')
                            ->label("Date Ordered")
                            ->disabled()
                            ->displayFormat('d-m-Y')
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('cost_centre')
                            ->label("Cost Centre")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('credit_control_plan_name')
                            ->label("Credit Control Plan")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('port')
                            ->label("Port")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),
                    ])
                    ]),

                        Section::make('Plan Details')
                        // ->color("primary")
                        ->icon('heroicon-s-phone')
                        // ->description('upload your SIM cards csv sheet here')
                        // ->columns(2)

                        ->schema([

                            Grid::make(1)
                            ->schema([

                                Forms\Components\TextInput::make('vendor_plan')
                                    ->label("Vendor Plan")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1)
                                    ->hidden(tenant()->id != 'admin2'),
                                Forms\Components\TextInput::make('wholesale_package')
                                    ->label("Wholesale Package")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('wholesale_package_option')
                                    ->label("Wholesale Package Option")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('retail_package')
                                    ->label("Retail Package")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1)
                            		->hidden(function () {
                                    	tenancy()->initialize($this->tenant_id);
                            			$reseller = Reseller::select('retail_billing')
                                    		->where('id', $this->order->reseller_id)
                                    		->first();
                             			return $reseller->retail_billing === 'no';
                         			}),
                                Forms\Components\TextInput::make('retail_package_option')
                                    ->label("Retail Package Option")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1)
                            		->hidden(function () {
                                    	tenancy()->initialize($this->tenant_id);
                            			$reseller = Reseller::select('retail_billing')
                                    		->where('id', $this->order->reseller_id)
                                    		->first();
                             			return $reseller->retail_billing === 'no';
                         			}),
                        		Forms\Components\TextInput::make('retails_discount_mrc_dollar')
                                    ->label("Retail Override Price $")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1)
                            		->hidden(function () {
                            			$order = Order::select('retails_discount_mrc_dollar')
                                    		->where('order_id', $this->order->order_id)
                                    		->first();
                             			return $order->retails_discount_mrc_dollar <= 0;
                         			}),
                        		Forms\Components\TextInput::make('retails_discount_mrc_precentage')
                                    ->label("Retail Override Price %")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1)
                            		->hidden(function () {
                            			$order = Order::select('retails_discount_mrc_precentage')
                                    		->where('order_id', $this->order->order_id)
                                    		->first();
                             			return $order->retails_discount_mrc_precentage <= 0;
                         			}),
                                ])
                            ]),
       				Section::make('End User Details')
                    // ->color("primary")
                    ->icon('ri-user-3-fill')
                    // ->description('upload your SIM cards csv sheet here')
                    // ->columns(2)

                    ->schema([

                        Grid::make(1)
                        ->schema([

                            Forms\Components\TextInput::make('end_user_name')
                                ->label("Name")
                        		->disabled(function () {
                    			    return $this->service->service_status !== 'Active';
                    			})
                                // ->disabled()
                                ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                ->columnSpan(1),
                            Forms\Components\TextInput::make('end_user_email')
                                ->label("Email")
                        		->disabled(function () {
                    			    return $this->service->service_status !== 'Active';
                    			})
                                // ->disabled()
                                ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                ->columnSpan(1),
                            Forms\Components\DatePicker::make('end_user_birthday')
                                ->label("DOB")
                        		->disabled(function () {
                    			    return $this->service->service_status !== 'Active';
                    			})
                                // ->disabled()
                                ->displayFormat('d-m-Y')
                                ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                ->columnSpan(1),
                            Forms\Components\Textarea::make('end_user_address')
                                ->label("Address")
                                ->disabled()
                                ->rows(3)
                                ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                ->columnSpan(1),
                            ])
                        ]),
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
                    
                    	if ($unit == "Data" && ($subType == "CORE" || $subType == "POOL"))
                        {                 
                        	break;
                        }
                    	else
                        {
                        	continue;
                        }
                    

                    }

					if ($type == "DATA" && ($subType == "CORE" || $subType == "POOL"))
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
        }


    }

	public function getDataBalanceOfPoolService($lineSeqNo){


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

	public function submit()
    {
        $data = $this->form->getState();
        $fullName = $data['end_user_name'];
        $parts = explode(' ', $fullName, 2);
        $firstName = $parts[0];
        $lastName = $parts[1] ?? '';
        $reseller = Reseller::where('id',$this->order->reseller_id)->first();
        if($reseller->tenant_id != 'admin2'){

            tenancy()->initialize('admin2');
        	$adminorder = Order::where('order_id',$this->order_id)->first();
        	$adminservice = MobileService::where('order_id',$this->order_id)->first();
        
            $adminorder->end_user_name = $data['end_user_name'];
            $adminorder->end_user_email = $data['end_user_email'];
            $adminorder->end_user_date_of_birth = $data['end_user_birthday'];
            $adminorder->end_user_first_name = $firstName;
            $adminorder->end_user_last_name = $lastName;
            $adminorder->save();

            $adminservice->end_user_name = $data['end_user_name'];
            $adminservice->end_user_email = $data['end_user_email'];
            $adminservice->user_date_of_birth = $data['end_user_birthday'];
            $adminservice->save();
        
        	tenancy()->initialize($reseller->tenant_id);
        	$tenantorder = Order::where('order_id',$this->order_id)->first();
        	$tenantservice = MobileService::where('order_id',$this->order_id)->first();
        
            $tenantorder->end_user_name = $data['end_user_name'];
            $tenantorder->end_user_email = $data['end_user_email'];
            $tenantorder->end_user_date_of_birth = $data['end_user_birthday'];
            $tenantorder->end_user_first_name = $firstName;
            $tenantorder->end_user_last_name = $lastName;
            $tenantorder->save();
        
            $tenantservice->end_user_name = $data['end_user_name'];
            $tenantservice->end_user_email = $data['end_user_email'];
            $tenantservice->user_date_of_birth = $data['end_user_birthday'];
            $tenantservice->save();
        
        	Notification::make()
        	->title('End User Details Updated Successfully.')
        	->success()
        	->persistent()
        	->send();
        }
        else{
            tenancy()->initialize('admin2');
            $this->order->end_user_name = $data['end_user_name'];
            $this->order->end_user_email = $data['end_user_email'];
            $this->order->end_user_date_of_birth = $data['end_user_birthday'];
            $this->order->end_user_first_name = $firstName;
            $this->order->end_user_last_name = $lastName;
            $this->order->save();

            $this->service->end_user_name = $data['end_user_name'];
            $this->service->end_user_email = $data['end_user_email'];
            $this->service->user_date_of_birth = $data['end_user_birthday'];
            $this->service->save();
        
        	Notification::make()
        	->title('End User Details Updated Successfully.')
        	->success()
        	->persistent()
        	->send();
        }
    }


    public function render()
    {
        return view('livewire.orders.complete.view-order-details',[
            'order' => $this->order
        ]);
    }



}
