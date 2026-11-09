<?php

namespace App\Http\Livewire\Orders;

use Livewire\Component;
use Filament\Forms\Components;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Http\Integrations\APIHub\Requests\SuperloopLocationQualificationRequest;
use App\Models\Tenant;
use App\Models\VendorProduct;
use App\Models\Customer;
use App\Models\SimCard;
use App\Models\OrdersLog;
use App\Models\CustomerContactInfo;
use App\Models\Reseller;
use App\Models\User;
use App\Models\ResellerWholesalePackage;
use App\Models\RetailPackage;
use App\Models\WholesalePackage;
use App\Models\RetailPackageOption;
use App\Models\WholesalePackageOption;
use App\Models\CustomerAddress;
use App\Models\MobileNumberPool;
use App\Models\DataPool;
use Redirect;
use Filament\Forms\Components\Card;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use App\Http\Controllers\MobileplanController;
use App\Http\Controllers\OrderController;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;
use Filament\Forms\Set;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Button;
use Closure;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Components\Actions;
use Illuminate\Support\Facades\Blade;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Placeholder;
use GuzzleHttp\Client;
use App\Models\CostCentre;
use Illuminate\Http\Request;
use App\Models\Order;
						  
use Illuminate\Support\Str;
use Auth;
						   
								  
									  
use App\Models\PortingDetails;
use CodeDredd\Soap\Facades\Soap;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Http\Requests\PortBindingServiceRequest;
use App\Jobs\OrderProcessInBackground;
use App\Http\Controllers\Api\Auth\SimcardQntrlController;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\OrderCreateRequest;
use App\Http\Requests\OctaneReserveMobileNumberRequest;
use App\Http\Requests\OctaneSelectReserveNumberRequest;
use App\Http\Requests\OctaneSimCardStatusRequest;
						 
use SimpleXMLElement;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;

class EditOrder extends Component implements HasForms
{
    use InteractsWithForms;

    public $account_name;
    public $cost_centre;
    public $retail_package_id;
    public $retail_package_option_id;
    public $company_id;
    public $plan_name;
    public $job_title;
    public $customer_id;
    public $carrier;
    public $customer_name;
    public $customer_link;
    public $mobile_number;
    public $wholesale_or_retail;
    public $vendor_id;
    public $mobile_plan_id;
    public $shipvia_id;
    public $line_one;
    public $line_two;
    public $line_three;
    public $city;
    public $state;
    public $country;
    public $postal_code;
    public $is_billing =true;
    public $small_balance_allow;
    public $date_of_birth;
    public $email;
    public $first_name;
    public $mid_name;
    public $last_name;
    public $website;
    public $gender='male';
    public $title='mr';
    public $current_phone_number;
    public $primary_contact_name;
    public $retail_customer;
    public $content;
    public $reseller_id;
    public $wholesale_package_id;
    public $wholesale_package_option_id;
    public $retails_discount_mrc_dollar='';
    public $retails_discount_mrc_precentage='';
	public $retail_mrc_dollar_css_class = "bg-white text-black";


    public $show_reseller_packages = false;
    public $show_reseler_dropdown=false;
    public $show_reseller_retail_packages=false;
    public $show_reseller_wholesale_options_packages = false;
    public $show_vendor_plan_text_input = false;
    public $show_data_pool_id=false;
    public $show_loosing_carrier_account;
    public $port_payment_type;

    public $show_reseller_retail_options_packages = false;
    public $select_wholesale_package_id;
    public $select_retail_package_id;

    public $is_retails_discount_mrc_dollar_disabled = false;
    public $is_retails_discount_mrc_dollar_grayout = false;
    public $is_retails_discount_mrc_precentage_disabled = false;
    public $is_retails_discount_mrc_precentage_grayout = false;

    public $user;

    public $show_port_details=false;
    public $show_new_number_message=false;

    public $show_new_customer=false;
    public $select_reseller_to_costcentre;
    public $port_or_new_number='port';
    public $existing_or_new_customer='existing';

    public $mobile_plan_name= "";

    public $end_user_title;
    public $end_user_type;
    public $end_user_first_name;
    public $end_user_last_name;
    public $end_user_date_of_birth;
    public $end_user_email;
    public $end_user_address_line_one;
    public $end_user_address_line_two;
    public $end_user_city;
    public $end_user_state;
    public $end_user_country;
    public $end_user_postal_code;
    public $current_end_user_address_line_one;
    public $current_end_user_address_line_two;
    public $current_end_user_city;
    public $current_end_user_state;
    public $current_end_user_country;
    public $current_end_user_postal_code;
    public $simcard_id;
    public $new_pool_mobile_number;
    public $wholesale_mrc;
    public $retail_mrc;
    public $address_update;
    public $update_address= false;

    public $loosing_carrier_address;
    public $loosing_carrier;
    public $loosing_carrier_retail_account;
    public $loosing_carrier_date_of_birth;
    public $mobile_number_to_port;

    public $sessionData;
    public $order;
    public $porting_tab_header;
    public $tenant_id;
	public $unit_type;
	public $unit_no;
	public $street_no;
	public $street_name;
	public $street_type;

    protected $listeners = ['autocompleted'];
		

    public function mount($order)
    {

        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        $this->order_table_id = $order->id;
        $this->user =User::find(auth()->user()->id);
													 
        if($this->user->tenant_role === 'admin2'){
			$reseller = Reseller::where('reseller_status','active')->first();					 
            $this->select_reseller_to_costcentre = $reseller->reseller_billing_account_no;
        }else{
            $reseller = Reseller::where('reseller_status','active')->first();
            $this->select_reseller_to_costcentre = $reseller->reseller_billing_account_no;
												  
															
        }
        $this->form->fill([
            'retails_discount_mrc_dollar' => $this->retails_discount_mrc_dollar,
            'retails_discount_mrc_precentage' => $this->retails_discount_mrc_precentage,
        ]);
												 
					  
        $this->order = $order;

        $this->select_wholesale_package_id = $this->order->wholesale_package_id;
        $this->select_retail_package_id = $this->order->retail_package_id;
        $this->reseller_id= $this->order->reseller_id;
        $porting_details = PortingDetails::where('order_id',$this->order->id)->first();
								
        if($this->order->portingdetails !== null){
            $this->show_port_details=true;
												
            $this->porting_tab_header = "Porting Details";
			$this->port_payment_type = 	$porting_details->port_payment_type;			  
																				   
				  
        }else{
            $this->porting_tab_header = "Port or New Number";
        }
		
        $this->form->fill([
            'reseller_id' => $this->order->reseller_id,
            'mobile_plan_id'=> $this->order->mobile_plan_id,
            'cost_centre' =>$this->order->cost_centre_name,
																	  
            'retail_package_id' => $this->order->retail_package_id,
            'retail_package_option_id' => $this->order->retail_package_option_id,
            'customer_id' => $this->order->customer_id,
            'wholesale_or_retail' => $this->order->wholesale_or_retail,
            'mobile_number' => $this->order->mobile_number,
            'wholesale_package_id' => $this->order->wholesale_package_id,
            'wholesale_package_option_id' => $this->order->wholesale_package_option_id,
            'mobile_plan_name' => $this->order->mobile_plan_name,
            'mobile_plan_id' => $this->order->mobile_plan_id,
            'wholesale_mrc' => $this->order->wholesalepackageoption->price,
            'retails_discount_mrc_dollar'=> $this->order->retails_discount_mrc_dollar,
            'retail_mrc' => $this->order->retails_discount_mrc_precentage,
            'data_pool_id' => $this->order->data_pool_id,
            'existing_or_new_customer' => $this->order->existing_or_new_customer,
            'retail_account_name' => $this->order->retail_account_name,
            'end_user_type' => $this->order->end_user_type,
            'end_user_title' => $this->order->end_user_title,
            'end_user_first_name' => $this->order->end_user_first_name,
            'end_user_last_name' => $this->order->end_user_last_name,
            'end_user_email' => $this->order->end_user_email,
            'end_user_date_of_birth' => $this->order->end_user_date_of_birth,
            'current_end_user_address_line_one' => $this->order->end_user_address_line_one,
            'current_end_user_address_line_two' => $this->order->end_user_address_line_two,
            'current_end_user_city' => $this->order->city,
            'current_end_user_state' => $this->order->state,
            'current_end_user_country' => $this->order->country,
            'current_end_user_postal_code' => $this->order->postal_code,
            'end_user_address_line_one' => $this->order->end_user_address_line_one,
            'end_user_address_line_two' => $this->order->end_user_address_line_two,
            'end_user_city' => $this->order->city,
            'end_user_state' => $this->order->state,
            'end_user_country' => $this->order->country,
            'end_user_postal_code' => $this->order->postal_code,
            'mobile_number_to_port' => isset($porting_details) && isset($porting_details->mobile_number) ? (substr($porting_details->mobile_number, 0, 1) !== '0' ? '0' . $porting_details->mobile_number : $porting_details->mobile_number) : "",
																										
																		
																	   
            'loosing_carrier' =>isset($porting_details) ? $porting_details->loosing_carrier : "",
            'loosing_carrier_date_of_birth' => isset($porting_details) ? $porting_details->date_of_birth : "",
            'loosing_carrier_retail_account' => isset($porting_details) ? $porting_details->loosing_carrier_account : "",
            'port_payment_type' => isset($porting_details) ? $porting_details->port_payment_type : "",
        ]);
									 

        $this->onResellerWholesaleSelectChange($this->order->wholesale_package_id);
        $this->onResellerWholesaleOptionSelectChange($this->order->wholesale_package_option_id);
        $this->onResellerRetailsSelectChange($this->order->retail_package_id);

    }

    public function updateAddress($state){
        if($state==true){
            $this->update_address = true;
        }
        else{
            $this->update_address = false;
        }
    }

    public function updated($propertyName)
    {
        if ($propertyName == 'address_update') {
            $this->dispatchBrowserEvent('serviceAddressRendered');
        }
    }

    public function onResellerRetailsSelectChange($state)
    {
        if($state != null){
            $this->select_retail_package_id = $state;
            $retail_package = RetailPackage::find($state);
            $this->retail_mrc = $retail_package->retail_mrc;
            $this->show_reseller_retail_options_packages = ! $this->show_reseller_retail_options_packages;
        }else{
            $this->selectretail_package_id = 0;
            $this->retail_mrc = 0;
            $this->show_reseller_retail_options_packages = false;
        }
    }

    public function onResellerSelectChange($state)
    {
        if($state != null){
            $this->reseller_id = $state;
            $this->show_reseller_packages = ! $this->show_reseller_packages;
        }else{
            $this->reseller_id = 0;
            $this->show_reseller_packages = false;
        }
    }

    public function onResellerWholesaleSelectChange($state){
        if($state != null){
            $this->select_wholesale_package_id = $state;
																   
																		
            if(auth()->user()->tenant_role == "admin2"){
                $this->show_reseller_retail_packages = ! $this->show_reseller_retail_packages;
            }
            $this->show_reseller_wholesale_options_packages = ! $this->show_reseller_wholesale_options_packages;
        }else{
            $this->select_wholesale_package_id = 0;
										
            $this->show_reseller_retail_packages = false;
            $this->show_reseller_wholesale_options_packages = false;
        }
    }

    public function onPortPaymentTypeChange($state){
        if($state != null && $state == "postpaid"){
            $this->show_loosing_carrier_account = ! $this->show_loosing_carrier_account;
        }else{
            $this->show_loosing_carrier_account = false;
        }
    }


    public function onResellerWholesaleOptionSelectChange($state)
{
    if ($state != null) {
        $wholesale_package_option = WholesalePackageOption::find($state);

        if (!$wholesale_package_option) {
            $this->mobile_plan_name = null;
            $this->mobile_plan_id = null;
            $this->wholesale_mrc = null;
            $this->show_data_pool_id = false;
            $this->show_vendor_plan_text_input = false;
            return;
        }

        $vendor_product = VendorProduct::find(
            $wholesale_package_option->vendor_inventory_id
        );

        if ($vendor_product) {
            $this->mobile_plan_name = $vendor_product->vendor_product_name;
            $this->mobile_plan_id = $vendor_product->id;
            $this->wholesale_mrc = $wholesale_package_option->price;

            $this->show_data_pool_id = (bool) $vendor_product->datapool;
        } else {
            // Handle missing vendor product
            $this->mobile_plan_name = null;
            $this->mobile_plan_id = null;
            $this->wholesale_mrc = $wholesale_package_option->price;
            $this->show_data_pool_id = false;
        }

        if (auth()->user()->tenant_role == "admin") {
            $this->show_vendor_plan_text_input = true;
        } else {
            $this->show_vendor_plan_text_input = false;
        }

        $this->show_vendor_plan_text_input = !$this->show_vendor_plan_text_input;

    } else {
        $this->mobile_plan_name = null;
        $this->mobile_plan_id = null;
        $this->wholesale_mrc = null;
        $this->show_vendor_plan_text_input = false;
        $this->show_data_pool_id = false;
    }
}

    public function selcommBWRefreshToken(){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Basic '.env('BW_BASIC_AUTH')
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $body = '"'.env('BW_ACCOUNT_PASSWORD').'"';


                $r = $client->request('POST', 'https://api.selcomm.com/authentication/buroservwh/SelcommUser/'.env('BW_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
            return $res;
        }

    }

    public function selcommBWAccessToken($refresh_token){
        // dd($refresh_token);
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$refresh_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {


                $r = $client->request('POST', 'https://api.selcomm.com/authentication/SelcommUser/Token/Access?api-version=3.1');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'access token error'
            ];
            return $res;
        }
    }

    public function selcommBWCostCentreList($access_token,$reseller_id){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {



                $r = $client->request('GET', 'https://api.selcomm.com/CostCenters/Contacts/'.$reseller_id.'?api-version=1.2&SkipRecords=0&TakeRecords=100&CountRecords=Y', [

                ]);
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {

            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }
    }

    public function listCostCentre($reseller_id){
        if($reseller_id != null){
            $refresh_token_response = $this->selcommBWRefreshToken();
            if($refresh_token_response['success'] == 1){
                $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);

                if($access_token_response['success'] == 1){
                    $res = $this->selcommBWCostCentreList($access_token_response['body'],$reseller_id);
                    if($res['body']){
                    	$data = [];
                    	foreach($res['body']['Items'] as  $item){
                        	$a = [];
                        	$a["Id"] =  $item['Id'];
                        	$a['Name'] = $item['Name'];
                        	array_push($data,$a);
                    	}
                    	// dd($data);
                    	$this->costcentre_select_option =  collect($data)->pluck('Name', 'Id');
                    	return collect($data)->pluck('Name', 'Id');
                	}
                }
            }
        }

    }

    public function onCostCentreSelectChange($selectedValue) {
														   
        $selectedName = $this->costcentre_select_option->get($selectedValue);

        $this->cost_centre_name = $selectedName;
    }


    protected function getFormSchema(): array
    {
        return [
            Wizard::make([
                 Wizard\Step::make('Plan Details')
                    ->icon('gmdi-account-tree-r')
            		->beforeValidation(function ($state, $livewire, $component) {

                    })
                    ->columns(3)
                        ->schema([
                            Forms\Components\Select::make('reseller_id')
                            ->label("Reseller")
                            ->required()
                            ->searchable()
                            ->reactive()
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                            ->hidden(fn (Closure $get): bool => $get('show_reseler_dropdown') == false)
                            ->afterStateUpdated(fn ($state) => $this->onResellerSelectChange($state))
                            ->options(function () {
                                return  Reseller::all()->pluck('reseller_name','id');
                            }),

                            // Forms\Components\Select::make('mobile_plan_id')
                            // ->label("Vendor Package")
                            // ->required()
                            // ->searchable()
                            // ->disablePlaceholderSelection()
                            // ->options(function () {
                            //     return  VendorProduct::all()->pluck('vendor_product_name','id');;
                            // }),
                            // Forms\Components\Select::make('shipvia_id')
                            //     ->label("Carrier")
                            //     // ->required()
                            //     ->default('1')
                            //     // ->hint('[Forgotten your password?](forgotten-password)')
                            //     // ->helperText('Your full name here, including any middle names.')
                            //     ->options([
                            //         '1' => 'Telstra',
                            //         '2' => 'Symbio',
                            // ]),
                                Forms\Components\Select::make('cost_centre')
                                    ->label("Cost Centre")
                                        ->afterStateUpdated(fn ($state) => $this->onCostCentreSelectChange($state))
                                    // ->options($this->costcentre_select_option),
                                    // ->getSearchResultsUsing(fn (string $search) => $this->listCostCentre($search ?: 'buroserv'))
                                    ->options(function () {
                                        // return  CostCentre::where('reseller_id',$this->reseller_id)->pluck('name','id');;
                                        return  $this->listCostCentre($this->select_reseller_to_costcentre);
                                    })
                                    ->searchable()
                                    ->default('default'),
                                    // ->disabled(),
                                    // ->hint(view('components.hint-with-icon'))
                                        // ->hintIcon('heroicon-s-plus-circle')
                                        //     ->hint(new HtmlString('<a href="#" wire:click="showCreateCostCentre"><b>create new</b></a>'))
                                    // ->searchable(),
                                    // ->options(function () {
                                    //     return  CostCentre::where('reseller_id',$this->reseller_id)->pluck('name','id');;
                                // }),
                                Card::make()
                                ->hidden(fn (Closure $get): bool => $get('show_reseller_packages') == true)
                                ->columns(3)
                                ->schema([
                                    Forms\Components\Select::make('wholesale_package_id')
                                        ->label("Wholesale Package")
                                        ->searchable()
                                        ->required()
                                        ->disabled()
                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                        ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleSelectChange($state))
                                        ->options(function () {
                                            return  WholesalePackage::where('reseller_id',$this->reseller_id)->pluck('wholesale_package_name','id');;
                                        })->hidden(fn (Closure $get): bool => $get('show_reseller_packages') == true),
                                        Forms\Components\Select::make('wholesale_package_option_id')
                                        ->label("Wholesale Package Option")
                                        ->searchable()
                                        ->disabled()
                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                        // ->disablePlaceholderSelection()
                                        ->reactive()
                                        ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleOptionSelectChange($state))
                                        ->options(function () {
                                            return  WholesalePackageOption::where('wholesale_package_id',$this->select_wholesale_package_id)->pluck('wholesale_package_option_name','id');;
                                        })->hidden(fn (Closure $get): bool => $get('show_reseller_wholesale_options_packages') == false),
                                        Forms\Components\Hidden::make('mobile_plan_id'),
                                        Forms\Components\TextInput::make('mobile_plan_name')
                                        ->label("Vendor Plan")
                                        ->disabled()
                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                        // ->default('dkdkdk')
                                        // ->placeholder('John Doe')
                                        ->hidden(fn (Closure $get): bool => $get('show_vendor_plan_text_input') == false || tenant()->id != 'admin2'),
                                        Forms\Components\TextInput::make('wholesale_mrc')
                                        ->label("Wholesale MRC $")
                                        ->disabled()
                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                        ->hidden(fn (Closure $get): bool => $get('show_reseller_wholesale_options_packages') == false),
                                        Forms\Components\TextInput::make('data_pool_id')
                                            ->label("Data Pool ID")
                                            ->disabled()
                                            ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                            ->hidden(fn (Closure $get): bool => $get('show_data_pool_id') == false)
                            ]),

                            Card::make()
                                ->hidden(fn (Closure $get): bool => $get('show_reseller_retail_packages') == false)
                                ->columns(3)
                                ->schema([
                                    Forms\Components\Select::make('retail_package_id')
                                        ->label("Retail Package")
                                        ->searchable()
                                        ->reactive()
                                        ->disabled()
                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                        ->afterStateUpdated(fn ($state) => $this->onResellerRetailsSelectChange($state))
                                        ->options(function () {
                                            return  RetailPackage::where('reseller_id',$this->reseller_id)->pluck('retail_package_name','id');;
                                        })->hidden(fn (Closure $get): bool => $get('show_reseller_retail_packages') == false),
                                    Forms\Components\Select::make('retail_package_option_id')
                                        ->label("Retail Package Option")
                                        ->searchable()
                                        ->disabled()
                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                        ->disablePlaceholderSelection()
                                        ->options(function () {
                                            return  RetailPackageOption::where('retail_package_id',$this->select_retail_package_id)->pluck('retail_package_option_name','id');;
                                        })->hidden(fn (Closure $get): bool => $get('show_reseller_retail_options_packages') == false),
                                        Forms\Components\TextInput::make('retail_mrc')
                                        ->label("Retail MRC $")
                                        ->disabled()
                                        ->disabled()
                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                        ->hidden(fn (Closure $get): bool => $get('show_reseller_retail_options_packages') == true),
                                    Forms\Components\TextInput::make('retails_discount_mrc_dollar')
                                        ->label("Retail MRC Discount $")
                                        // ->disabled(fn () => !empty($this->is_retails_discount_mrc_precentage_disabled) )
                                        ->reactive()
                                        ->disabled()
                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                        // ->rule('integer')
                                        // ->numeric()
                                        ->extraAttributes([
                                            'class' => $this->is_retails_discount_mrc_precentage_grayout ? 'bg-gray-200 text-gray-500' : 'bg-white text-black',
                                        ])
                                        ->afterStateUpdated(fn ($state) => $this->updatedRetailDiscountMRCDollarDollar($state))
                                        ->hidden(fn (Closure $get): bool => $get('show_reseller_retail_packages') == false),
                                    Forms\Components\TextInput::make('retails_discount_mrc_precentage')
                                        ->label("Retail MRC Discount %")
                                        // ->disabled(fn () => !empty($this->is_retails_discount_mrc_dollar_disabled))
                                        ->reactive()
                                        ->disabled()
                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                        // ->rule('integer')
                                        // ->numeric()
                                        ->extraAttributes([
                                            'class' => $this->is_retails_discount_mrc_dollar_grayout ? 'bg-gray-200 text-gray-500' : 'bg-white text-black',
                                        ])
                                        ->afterStateUpdated(fn ($state) => $this->updatedRetailDiscountMRCDollarPrecentate($state))
                                        ->hidden(fn (Closure $get): bool => $get('show_reseller_retail_packages') == false),
                                ])


                            ]),
             				Wizard\Step::make('Address Details')
                                ->icon('polaris-minor-customers-filled')
                                ->columns(1)
                                    ->schema([
                                        Grid::make(2)
                                        ->schema([
                                            Forms\Components\Toggle::make('address_update')
                                                    ->label("Update Address")
                                                    ->reactive()
                                                    ->afterStateUpdated(function ($state) {
                                                        if($state){
                                                            $this->updateAddress($state);
                                                        }
                                                        else{
                                                            $this->updateAddress($state);
                                                        }
                                                    })
                                                    ->inline(false),
                                            Forms\Components\TextInput::make('service_address')
                                                ->columnSpan(4)
                                                ->hint('Start typing the address here to auto-complete.')
                                                ->placeholder('Start typing here...')
                                                ->label('Service Address')
                                                ->hidden(fn (Closure $get): bool => $get('update_address') == false)
                                                ->autofocus(),
                                                Fieldset::make('Current Address')
                                                ->schema([
                                                    Forms\Components\TextInput::make('current_end_user_address_line_one')
                                                        ->label("Address Line One")
                                                        ->required()
                                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                        ->autofocus()
                                                        ->disabled()
                                                        ->columnSpan(1),
                                                    Forms\Components\TextInput::make('current_end_user_address_line_two')
                                                        ->label("Address Line Two")
                                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                        ->autofocus()
                                                        ->disabled()
                                                        ->columnSpan(1),
                                                    Forms\Components\TextInput::make('current_end_user_city')
                                                        ->label("City")
                                                        ->required()
                                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                        ->autofocus()
														->disabled()
                                                        ->columnSpan(1),
                                                    Forms\Components\TextInput::make('current_end_user_state')
                                                        ->label("State")
                                                        ->disabled()
                                                        ->autofocus()
                                                        ->columnSpan(1)
                                                        //->searchable()
                                                        ->default('ACT')
                                                        ->required(),
                                                    Forms\Components\TextInput::make('current_end_user_country')
                                                        ->label("Country")
                                                        ->required()
                                                        ->disabled()
                                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                        ->autofocus()
                                                        ->columnSpan(1),
                                                    Forms\Components\TextInput::make('current_end_user_postal_code')
                                                        ->label("Post Code")
                                                        ->required()
                                                        ->disabled()
                                                        ->autofocus()
                                                        ->columnSpan(1)
                                                        ->maxLength(4)
                                                        ->minLength(4)
                                                        ->rules(['regex:/^\d{4}$/'])
                                                        ->inputMode('numeric')
                                                        ->placeholder('Enter 4-digit mobile number'),
                                                    ])
                                                ->hidden(fn (Closure $get): bool => $get('update_address') == True)
                                                ->columns(4),
                                        ])->columns(1),
                                    ]),
           				 Wizard\Step::make('End User Details')
                                ->icon('polaris-minor-customers-filled')
                                ->columns(1)
                                    ->schema([
                                        Grid::make(2)
                                        ->schema([
                                            Fieldset::make('Customer Details')
                                                ->schema([
                                                    Forms\Components\Select::make('end_user_type')
                                                        ->label("Type")
                                                        ->columns(4)
                                                // ->default('default')


                                                        ->reactive()
                                                        ->required()
                                                        //->afterStateUpdated(fn ($state) => $this->onCustomerTypeChange($state))
                                                        ->options([
                                                            'Corporation' => 'Business',
                                                            'Individual' => 'Residential',
                                                        ]),
                                                    Forms\Components\Select::make('end_user_title')
                                                        ->label('Title')
                                                        // ->required()
                                                        ->default('basic')
                                                        ->options([
                                                        'Mr' => 'Mr',
                                                            'Mrs' => 'Mrs',
															'Miss' => 'Miss',
                                                            'Ms' => 'Ms',
                                                            'Dr' => 'Dr',
                                                            'Mr/s' => 'Mr/s',
                                                        ]),
                                                    Forms\Components\TextInput::make('end_user_first_name')
                                                    ->label("First Name")
                                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                    ->autofocus()
                                                    ->columnSpan(1),
                                                    Forms\Components\TextInput::make('end_user_last_name')
                                                    ->label("Last Name")
                                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                    ->autofocus()
                                                    ->columnSpan(1),
                                                    Forms\Components\TextInput::make('end_user_email')
                                                        ->label("Email")
                                                        ->email()
                                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                        ->autofocus()
                                                        ->columnSpan(1),
                                                    Forms\Components\DatePicker::make('end_user_date_of_birth')
                                                        ->label('DOB')
                                                        ->required()
                                                        ->displayFormat('d-m-Y')
                                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500']),
                                                    ])
                                                ->columns(4),
                                                Fieldset::make('Address Details')
                                                ->schema([
                                                    Forms\Components\TextInput::make('end_user_address_line_one')
                                                        ->label("Address Line One")
                                                        ->required()
                                                        ->disabled()
                                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                        ->autofocus()
                                                        ->columnSpan(1),
                                                    Forms\Components\TextInput::make('end_user_address_line_two')
                                                        ->label("Address Line Two")

                                                        ->disabled()
                                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                        ->autofocus()
                                                        ->columnSpan(1),
                                                    Forms\Components\TextInput::make('end_user_city')
                                                        ->label("City")
                                                        ->required()
                                                        ->disabled()
                                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                        ->autofocus()
                                                        ->columnSpan(1),
                                                    Forms\Components\TextInput::make('end_user_state')
                                                        ->label("State")
                                                        ->autofocus()
                                                        ->columnSpan(1)
                                                        ->disabled()
                                                        //->searchable()
                                                        ->default('ACT')
                                                        ->required(),
                                                    Forms\Components\TextInput::make('end_user_country')
                                                        ->label("Country")
                                                        ->required()
                                                        ->disabled()
                                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
														->autofocus()
                                                        ->columnSpan(1),
                                                    Forms\Components\TextInput::make('end_user_postal_code')
                                                        ->label("Post Code")
                                                        ->required()
                                                        ->disabled()
                                                        ->autofocus()
                                                        ->columnSpan(1)
                                                        ->maxLength(4)
                                                        ->minLength(4)
                                                        ->rules(['regex:/^\d{4}$/'])
                                                        ->inputMode('numeric')
                                                        ->placeholder('Enter 4-digit mobile number'),
                                                    ])
                                                ->columns(4),
                                        ])->columns(2),
                                    ]),
                        Wizard\Step::make($this->porting_tab_header)
                            ->label($this->porting_tab_header)
                            ->icon('gmdi-sim-card')
                            ->columns(1)
                                ->schema([
                                    // Forms\Components\Radio::make('port_or_new_number')
                                    //     ->label('Port OR New Number ?')
                                    //     ->options([
                                    //         'port' => 'Port a Number',
                                    //         'new' => 'Need a new Number'
                                    //     ])
                                    //     ->default('port')
                                    //     ->reactive()
                                    //     ->afterStateUpdated(fn ($state) => $this->onPortOrNewNumber($state))
                                    //     ->inline(),

                                    Grid::make(3)
                                        ->hidden(fn (Closure $get): bool => $get('show_port_details') == false)
                                        ->schema([
                                            Forms\Components\Select::make('port_payment_type')
                                                ->label("Payment Type")
                                                ->required()
                                                ->hintColor('primary')
                                                // ->disabled()
                                                ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                ->reactive()
                                                ->afterStateUpdated(fn ($state) => $this->onPortPaymentTypeChange($state))
                                                // ->hintIcon('heroicon-s-plus-circle')
                                                // ->hint(new HtmlString('<a href="#" wire:click="show_reseller_packagesCustomerCreateInputs"><b>create customer</b></a>'))
                                                ->searchable()
                                                ->options([
                                                    'prepaid' => 'Prepaid',
                                                    'postpaid' => 'Postpaid',
                                                ]),
                                            Forms\Components\TextInput::make('mobile_number_to_port')
                                            ->label("Mobile Number to Port")
                                            // ->required()
                                            ->autofocus()
                                            ->disabled()
                                            ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                            ->columnSpan(1),
                                            Forms\Components\TextInput::make('loosing_carrier')
                                                ->label("Losing Carrier")
                                                // ->required()
                                                // ->autofocus()
                                                ->disabled()
                                                ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                ->columnSpan(1),
                                            Forms\Components\DatePicker::make('loosing_carrier_date_of_birth')
                                                ->label("Losing Carrier DOB")
                                                ->displayFormat('d-m-Y')
                                                // ->required()
                                                //->disabled()
                                                ->extraAttributes(['class' => 'bg-gray-200 text-gray-500']),
                                                // ->autofocus(
                                                // ->minDate(now()->subYears(50))
                                                // ->maxDate(now()->subYears(18))
                                                // ->default(now()->subYears(18)),
                                                // ->columnSpan(1),
                                            Forms\Components\TextInput::make('loosing_carrier_retail_account')
                                                ->label("Losing Carrier Retail Account")
                                        		->default(function (Order $record) {
                                                    return $order->portingdetails->loosing_carrier_account;})
                                        		->reactive()
                                                ->hidden($this->port_payment_type == 'prepaid')
                                                ->required()
                                                // ->autofocus()
                                                // ->disabled()
                                                ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                ->columnSpan(1),
                                            // Forms\Components\TextInput::make('loosing_carrier_address')
                                            //     ->label("Losing Carrier Address")
                                            //     ->hidden(fn (Closure $get): bool => $get('show_loosing_carrier_account') == false)
                                            //     // ->required()
                                            //     // ->autofocus()
                                            //     ->disabled()
                                            //     ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                            //     ->columnSpan(1),

                                        ])->columns(3),

                                    Grid::make(2)
                                        ->hidden(fn (Closure $get): bool => $get('show_port_details') == true)
                                        ->schema([
                                            Forms\Components\Select::make('simcard_id')
                                                ->label("SIM Card")
                                                ->searchable()
                                                // ->required()
                                                ->disabled()
                                                ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                ->options(function () {
                                                    return  SimCard::where('status','Available')->where('reseller_id',$this->reseller_id)->limit(10)->get()->pluck('sim_card_code','id');
                                                }),

                                            Forms\Components\Select::make('new_pool_mobile_number')
                                                ->label("New Mobile Number")
                                                ->searchable()
                                                // ->required()
                                                ->disabled()
                                                ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                ->options(function () {
                                                    return  MobileNumberPool::where('status','available')->where('allocated',false)->limit(10)->get()->pluck('mobile_number','id');

                                    //         Placeholder::make('')
                                    //     ->content(new HtmlString('<div style="background-color: #FFD86B; padding: 20px; ">
                                    //     <h1><b>New Number</b></h1>
                                    //     <p>A new sim card and Mobile number will be allocated to this order and you will be notified about the details ASAP.</p>
                                    // </div>'))

                                        }),


                                        ]),


                        ]),
            ])
            ->skippable()
            ->submitAction(new HtmlString(Blade::render(<<<BLADE
				<x-filament::button
				    type="submit"
				    size="sm"
				    wire:loading.attr="disabled"
				>
			    <span wire:loading.remove>Submit</span>
			    <span wire:loading>Updating...</span>
				</x-filament::button>
			BLADE)))
        ];
    }

	public function submit()
    {
        $data = $this->form->getState();
    	$order = Order::find($this->order_table_id);
    	$order_id= $order->order_id;
    	$reseller = Reseller::where('id',$order->reseller_id)->first();
        // $data = $request->update($state,$this->order_table_id);
        // $data = $this->sessionData;

        // $cardResponseData = $this->orderCreateCard($data); // NEED UPDATE CARD API
        // $cardResponseData['order_id'] = "2034578";
		
        if($reseller->tenant_id == "admin2"){
            tenancy()->initialize('admin2');
           	$order = Order::where('order_id', $order_id)->first();
            $order->cost_centre = $data["cost_centre"];
            $order->end_user_name = $data["end_user_first_name"]. " " .$data["end_user_last_name"];
            $order->end_user_first_name = $data["end_user_first_name"];
            $order->end_user_last_name = $data["end_user_last_name"];
            $order->end_user_email = $data["end_user_email"];
            $order->end_user_date_of_birth = $data["end_user_date_of_birth"];
            $order->end_user_address_line_one = $data["end_user_address_line_one"];
            $order->end_user_address_line_two = $data["end_user_address_line_two"];
            $order->city = $data["end_user_city"];
            $order->state = $data["end_user_state"];
            $order->country = $data["end_user_country"];
            $order->postal_code = $data["end_user_postal_code"];
            $order->unit_type = $this->unit_type;
            $order->unit_no = $this->unit_no;
            $order->street_no = $this->street_no;
            $order->street_name = $this->street_name;
            $order->street_type = $this->street_type;
            $order->rejection_reason = null;
            $order->save();
        
            if($order->portingdetails !== null){
                $porting_details = PortingDetails::where('order_id',$order->id)->first();
                $porting_details->loosing_carrier = isset($data['loosing_carrier']) ? $data['loosing_carrier'] : null;
                $porting_details->port_payment_type = isset($data['port_payment_type']) ? $data['port_payment_type'] : null;
                $porting_details->loosing_carrier_account = isset($data['loosing_carrier_retail_account']) ? $data['loosing_carrier_retail_account'] : null;
                $porting_details->date_of_birth = isset($data['loosing_carrier_date_of_birth']) ? $data['loosing_carrier_date_of_birth'] : '1970-01-01';
                $porting_details->save();
            }
        }
        else if($reseller->tenant_id != "admin2"){
            tenancy()->initialize('admin2');
            $order = Order::where('order_id', $order_id)->first();
            $order->cost_centre = $data["cost_centre"];
            $order->end_user_name = $data["end_user_first_name"]. " " .$data["end_user_last_name"];
            $order->end_user_first_name = $data["end_user_first_name"];
            $order->end_user_last_name = $data["end_user_last_name"];
            $order->end_user_email = $data["end_user_email"];
            $order->end_user_date_of_birth = $data["end_user_date_of_birth"];
            $order->end_user_address_line_one = $data["end_user_address_line_one"];
            $order->end_user_address_line_two = $data["end_user_address_line_two"];
            $order->city = $data["end_user_city"];
            $order->state = $data["end_user_state"];
            $order->country = $data["end_user_country"];
            $order->postal_code = $data["end_user_postal_code"];
            $order->unit_type = $this->unit_type;
            $order->unit_no = $this->unit_no;
            $order->street_no = $this->street_no;
            $order->street_name = $this->street_name;
            $order->street_type = $this->street_type;
            $order->rejection_reason = null;
            $order->save();
            
            tenancy()->initialize('admin2');
            if($order->portingdetails !== null){
                $porting_details = PortingDetails::where('order_id',$order->id)->first();
                $porting_details->loosing_carrier = isset($data['loosing_carrier']) ? $data['loosing_carrier'] : null;
                $porting_details->port_payment_type = isset($data['port_payment_type']) ? $data['port_payment_type'] : null;
                $porting_details->loosing_carrier_account = isset($data['loosing_carrier_retail_account']) ? $data['loosing_carrier_retail_account'] : null;
                $porting_details->date_of_birth = isset($data['loosing_carrier_date_of_birth']) ? $data['loosing_carrier_date_of_birth'] : '1970-01-01';
                $porting_details->save();
            }

            tenancy()->initialize($reseller->tenant_id);
            $order = Order::where('order_id', $order_id)->first();
            $order->cost_centre = $data["cost_centre"];
            $order->end_user_name = $data["end_user_first_name"]. " " .$data["end_user_last_name"];
            $order->end_user_first_name = $data["end_user_first_name"];
            $order->end_user_last_name = $data["end_user_last_name"];
            $order->end_user_email = $data["end_user_email"];
            $order->end_user_date_of_birth = $data["end_user_date_of_birth"];
            $order->end_user_address_line_one = $data["end_user_address_line_one"];
            $order->end_user_address_line_two = $data["end_user_address_line_two"];
            $order->city = $data["end_user_city"];
            $order->state = $data["end_user_state"];
            $order->country = $data["end_user_country"];
            $order->postal_code = $data["end_user_postal_code"];
            $order->unit_type = $this->unit_type;
            $order->unit_no = $this->unit_no;
            $order->street_no = $this->street_no;
            $order->street_name = $this->street_name;
            $order->street_type = $this->street_type;
            $order->rejection_reason = null;
            $order->save();
            
        
             tenancy()->initialize($reseller->tenant_id);
            if($order->portingdetails !== null){
               	$porting_details = PortingDetails::where('order_id',$order->id)->first();
                $porting_details->loosing_carrier = isset($data['loosing_carrier']) ? $data['loosing_carrier'] : null;
                $porting_details->port_payment_type = isset($data['port_payment_type']) ? $data['port_payment_type'] : null;
                $porting_details->loosing_carrier_account = isset($data['loosing_carrier_retail_account']) ? $data['loosing_carrier_retail_account'] : null;
                $porting_details->date_of_birth = isset($data['loosing_carrier_date_of_birth']) ? $data['loosing_carrier_date_of_birth'] : '1970-01-01';
                $porting_details->save();
            }
        }
				
        $updateCard = $this->updateqntrlcard($order->order_id,$data);

        Notification::make()
            ->title('Success')
            ->duration(20000)
            ->body('Order has been successfully updated.')
            ->status('success') // This sets the notification to be an error notification
            ->send();
																		   
        return to_route('orders.index',['order_status' => $order->order_status]);
    }


     public function updateqntrlcard($order_id,$updatedata)
     {

        $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $cards = [];
        $index = 0;
        $found_matching_card = false;

        do {
            $response = Http::withHeaders([
                'Authorization' => $accessToken
            ])
            ->get("https://orchestly.zoho.com/blueprint/api/buroserv/job?sort_by=modified_date&sort_order=descending&index={$index}&range=100&layout_id=31914000003282799");

            if ($response->successful()) {
                $return_cards = json_decode($response, true);

                if (empty($return_cards['job_list'])) {
                    // No more cards fetching
                    break;
                }

                foreach ($return_cards['job_list'] as $card) {
                    $cards[] = $card;
                }

                $order_id = $order_id;
                $number = substr($order_id, 0, -1);
                $matching_card = null;

                foreach ($cards as $card) {
                    if (isset($card['id']) && substr($card['id'], -7) === $number) {
                        $matching_card = $card;
                        $found_matching_card = true;
                        break 2; // Break both foreach and do-while
                    }
                }

                // Increment index
                $index += 100;
            } else {
                break;
            }
        } while (!$found_matching_card);

        if ($found_matching_card == true) {
            $jobID = $matching_card['id'];
        }
        else{
            // No matching card found
            $jobID = "123456789178974";
        }

        $data=[];
        $headers = [
            'Authorization' => $accessToken,
        ];
        $account_name = $updatedata['end_user_first_name']." ".$updatedata['end_user_last_name'];
        $account_address = $updatedata['end_user_address_line_one']." ".$updatedata['end_user_address_line_two']." ".$updatedata['end_user_city']." ".$updatedata['end_user_state']." ".$updatedata['end_user_postal_code'];
        $data['customfield_shorttext88'] = isset($updatedata['end_user_first_name']) ? $updatedata['end_user_first_name'] : '';
        $data['customfield_shorttext88'] = isset($updatedata['end_user_first_name']) ? $updatedata['end_user_first_name'] : '';
        $data['customfield_shorttext90'] = isset($updatedata['end_user_last_name']) ? $updatedata['end_user_last_name'] : '';
        $data['customfield_shorttext80'] = isset($updatedata['end_user_address_line_one']) ? $updatedata['end_user_address_line_one'] : '';
        $data['customfield_shorttext78'] = isset($updatedata['end_user_address_line_two']) ? $updatedata['end_user_address_line_two'] : '';
        $data['customfield_shorttext81'] = isset($updatedata['end_user_city']) ? $updatedata['end_user_city'] : '';
        $data['customfield_shorttext89'] = isset($updatedata['end_user_state']) ? $updatedata['end_user_state'] : '';
        $data['customfield_shorttext92'] = isset($updatedata['end_user_country']) ? $updatedata['end_user_country'] : '';
        $data['customfield_shorttext87'] = isset($updatedata['end_user_postal_code']) ? $updatedata['end_user_postal_code'] : '';
        $data['customfield_shorttext72'] = isset($updatedata['end_user_email']) ? $updatedata['end_user_email'] : '';
        $data['customfield_shorttext75'] = isset($updatedata['end_user_date_of_birth']) ? $updatedata['end_user_date_of_birth'] : '';
        $data['customfield_shorttext69'] = isset($updatedata['loosing_carrier']) ? $updatedata['loosing_carrier'] : '';
        $data['customfield_shorttext68'] = isset($updatedata['loosing_carrier_retail_account']) ? $updatedata['loosing_carrier_retail_account'] : '';
        $data['customfield_shorttext71'] = isset($updatedata['port_payment_type']) ? $updatedata['port_payment_type'] : '';
        $data['customfield_shorttext70'] = isset($account_name) ? $account_name : '';
        $data['customfield_longtext5'] = isset($account_address) ? $account_address : '';


        $queryString = http_build_query($data);

        $url = "https://orchestly.zoho.com/blueprint/api/buroserv/job/{$jobID}?{$queryString}";


        $response = Http::withHeaders($headers)->post($url, $data);
        $responseBody = $response->body();

        if ($response->successful()) {

            $cards = [];
            $response = Http::withHeaders([
                'Authorization' => $accessToken
                ])
                ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$jobID);

            if ($response->successful()) {
                $card = json_decode($response, true);
                $card = $card['job_details'];
            }

            return response()->json(['success' => true, 'card' => $card]);
        }

        return response()->json(['error' => 'API call failed', 'message' => $response->body()], $response->status());


    }

	protected static $unitTypes = [
        'APT' => 'APARTMENT',
        'ATC' => 'ATCO PORTABLE DWELLING',
        'BS' => 'BARRACKS',
        'B' => 'BASEMENT',
        'BAY' => 'BAY',
        'BT' => 'BERTH',
        'BLK' => 'BLOCK',
        'BG' => 'BUILDING',
        'BG' => 'BUILDING',
        'CRV' => 'CARAVAN',
        'CPO' => 'CARE PO',
        'CB' => 'CHAMBERS',
        'CMA' => 'Community Mail Agent',
        'CMB' => 'Community Mail Bag',
        'CX' => 'COMPLEX',
        'CTGE' => 'COTTAGE',
        'CN' => 'COUNTER',
        'DUP' => 'DUPLEX',
        'ENT' => 'ENTRANCE',
        'FY' => 'FACTORY',
        'FAR' => 'FARM',
        'F' => 'FLAT',
        'FL' => 'FLOOR',
        'GATE' => 'GATE',
        'GPO' => 'GPO BOX',
        'G' => 'GROUND FLOOR',
        'HR' => 'HANGAR',
        'HSE' => 'HOUSE',
        'IG' => 'IGLOO',
        'JY' => 'JETTY',
        'KSK' => 'KIOSK',
        'LN' => 'LANE',
        'L' => 'LEVEL',
        'LB' => 'LOCKED BAG',
        'LOT' => 'LOT',
        'LG' => 'LOWER GROUND FLOOR',
        'MS' => 'Mail Service',
        'MSNT' => 'MAISONETTE',
        'M' => 'MEZZANINE',
        'MB' => 'MARINE BERTH',
        'OFF' => 'OFFICE',
        'PTHS' => 'PENTHOUSE',
        'PIER' => 'PIER',
        'POB' => 'PO BOX',
        'RM' => 'ROOM',
        'RE' => 'RESIDENCE',
        'SHED' => 'SHED',
        'SHOP' => 'SHOP',
        'SITE' => 'SITE',
        'SL' => 'STALL',
        'STU' => 'STUDIO',
        'SE' => 'SUITE',
        'TR' => 'TIER',
        'TW' => 'TOWER',
        'TNHS' => 'TOWNHOUSE',
        'U' => 'UNIT',
        'UG' => 'UPPER GROUND FLOOR',
        'VLLA' => 'VILLA',
        'WARD' => 'WARD',
        'WE' => 'WAREHOUSE',
        'WF' => 'WHARF',
    ];

    protected static $streetTypes = [
        'ACCS' => 'ACCESS',
        'ALLY' => 'ALLEY',
        'ALWY' => 'ALLEYWAY',
        'AMBL' => 'AMBLE',
        'ANCG' => 'ANCHORAGE',
        'APP' => 'APPROACH',
        'ARC' => 'ARCADE',
        'ARTL' => 'ARTERIAL',
        'ART' => 'ARTERY',
        'AVE' => 'AVENUE',
        'BA' => 'BANAN',
        'BNK' => 'BANK',
        'BRCKS' => 'BARRACKS',
        'BASN' => 'BASIN',
        'BY' => 'BAY',
        'BCH' => 'BEACH',
        'BEND' => 'BEND',
        'BLK' => 'BLOCK',
        'BWLK' => 'BOARDWALK',
        'BVD' => 'BOULEVARD',
        'BNDRY' => 'BOUNDARY',
        'BWL' => 'BOWL',
        'BRCE' => 'BRACE',
        'BRAE' => 'BRAE',
        'BRCH' => 'BRANCH',
        'BRK' => 'BREAK',
        'BDGE' => 'BRIDGE',
        'BDWY' => 'BROADWAY',
        'BROW' => 'BROW',
        'BLDG' => 'BUILDING',
        'BYPA' => 'BYPASS',
        'BYWY' => 'BYWAY',
        'CAUS' => 'CAUSEWAY',
        'CNWY' => 'CENREWAY',
        'CTR' => 'CENTRE',
        'CHMBRS' => 'CHAMBERS',
        'CH' => 'CHASE',
        'CIR' => 'CIRCLE',
        'CLT' => 'CIRCLET',
        'CCT' => 'CIRCUIT',
        'CRT' => 'CIRCUIT',
        'CRCS' => 'CIRCUS',
        'CL' => 'CLOSE',
        'CLDE' => 'COLONNADE',
        'CMMN' => 'COMMON',
        'COMM' => 'COMMUNITY',
        'CMPLX' => 'COMPLEX',
        'CON' => 'CONCOURSE',
        'CNNCTN' => 'CONNECTION',
        'CPS' => 'COPSE',
        'CNR' => 'CORNER',
        'CSO' => 'CORSO',
        'CORS' => 'COURSE',
        'CT' => 'COURT',
        'CTYD' => 'COURTYARD',
        'COVE' => 'COVE',
        'CK' => 'CREEK',
        'CRES' => 'CRESCENT',
        'CRST' => 'CREST',
        'CRF' => 'CRIEF',
        'CRSS' => 'CROSS',
        'CRSG' => 'CROSSING',
        'CRD' => 'CROSSROAD',
        'COWY' => 'CROSSWAY',
        'CUWY' => 'CRUISEWAY',
        'CDS' => 'CUL-DE-SAC',
        'CTTG' => 'CUTTING',
        'DALE' => 'DALE',
        'DELL' => 'DELL',
        'DEVN' => 'DEVIATION',
        'DIP' => 'DIP',
        'DSTR' => 'DISTRIBUTOR',
        'DWNS' => 'DOWNS',
        'DR' => 'DRIVE',
        'DRWY' => 'DRIVEWAY',
        'EASMNT' => 'EASEMENT',
        'EDGE' => 'EDGE',
        'ELB' => 'ELBOW',
        'END' => 'END',
        'ENT' => 'ENTRANCE',
        'ESP' => 'ESPLANADE',
        'ESTB' => 'ESTABLISHMENT',
        'EST' => 'ESTATE',
        'EXP' => 'EXPRESSWAY',
        'FAIR' => 'FAIR',
        'FAWY' => 'FAIRWAY',
        'FTRK' => 'FIRETRACK',
        'FITR' => 'FIRETRAIL',
        'FLAT' => 'FLAT',
        'FOLW' => 'FOLLOW',
        'FTWY' => 'FOOTWAY',
        'FSHR' => 'FORESHORE',
        'FORM' => 'FORMATION',
        'FWY' => 'FREEWAY',
        'FRNT' => 'FRONT',
        'FRNG' => 'FRONTAGE',
        'GAP' => 'GAP',
        'GDN(S)' => 'GARDEN',
        'GDNS' => 'GARDENS',
        'GTE(S)' => 'GATE',
        'GTES' => 'GATES',
        'GTWY' => 'GATEWAY',
        'GLD' => 'GLADE',
        'GLEN' => 'GLEN',
        'GRA' => 'GRANGE',
        'GRN' => 'GREEN',
        'GRND' => 'GROUND',
        'GR' => 'GROVE',
        'GLY' => 'GULLY',
        'HTH' => 'HEATH',
        'HTS' => 'HEIGHTS',
        'HRD' => 'HIGHROAD',
        'HWY' => 'HIGHWAY',
        'HILL' => 'HILL',
        'HLSD' => 'HILLSIDE',
        'HM' => 'HOME',
        'HMS' => 'HOMES',
        'HSE' => 'HOUSE',
        'INTG' => 'INTERCHANGE',
        'INTN' => 'INTERSECTION',
        'IS' => 'ISLAND',
        'JNC' => 'JUNCTION',
        'KEY' => 'KEY',
        'KNOLL' => 'KNOLL',
        'LDG' => 'LANDING',
        'LANE' => 'LANE',
        'LNWY' => 'LANEWAY',
        'LEES' => 'LEES',
        'LVL' => 'LEVEL',
        'LINE' => 'LINE',
        'LINK' => 'LINK',
        'LT' => 'LITTLE',
        'LCN' => 'LOCATION',
        'LKT' => 'LOOKOUT',
        'LOOP' => 'LOOP',
        'MALL' => 'MALL',
        'MRKT' => 'MARKET',
        'MRKTLND' => 'MARKETLAND',
        'MRKTWN' => 'MARKETTOWN',
        'MNDR' => 'MEANDER',
        'MEW' => 'MEW',
        'MEWS' => 'MEWS',
        'MWY' => 'MOTORWAY',
        'MT' => 'MOUNT',
        'MTN' => 'MOUNTAIN',
        'NW' => 'NEW',
        'NOOK' => 'NOOK',
        'NR' => 'NOT REQUIRED',
        'OTLK' => 'OUTLOOK',
        'OVAL' => 'OVAL',
        'PDE' => 'PARADE',
        'PDSE' => 'PARADISE',
        'PARK' => 'PARK',
        'PKLD' => 'PARKLANDS',
        'PKWY' => 'PARKWAY',
        'PART' => 'PART',
        'PASS' => 'PASS',
        'PSGE' => 'PASSAGE',
        'PATH' => 'PATH',
        'PHWY' => 'PATHWAY',
        'PNSLA' => 'PENINSULA',
        'PIAZ' => 'PIAZZA',
        'PR' => 'PIER',
        'PL' => 'PLACE',
        'PLAT' => 'PLATEAU',
        'PLZA' => 'PLAZA',
        'PKT' => 'POCKET',
        'PNT' => 'POINT',
        'PORT' => 'PORT',
        'PROM' => 'PROMENADE',
        'PUR' => 'PURSUIT',
        'QUAD' => 'QUAD',
        'QDGL' => 'QUADRANGLE',
        'QDRT' => 'QUADRANT',
        'QY(S)' => 'QUAY',
        'QYS' => 'QUAYS',
        'RACECRSE' => 'RACECOURSE',
        'RLYSDNG' => 'RAILWAY SIDING',
        'RMBL' => 'RAMBLE',
        'RAMP' => 'RAMP',
        'RNGE' => 'RANGE',
        'RCH' => 'REACH',
        'RES' => 'RESERVE',
        'REST' => 'REST',
        'RTT' => 'RETREAT',
        'RTRN' => 'RETURN',
        'RIDE' => 'RIDE',
        'RDGE' => 'RIDGE',
        'RGWY' => 'RIDGEWAY',
        'ROWY' => 'RIGHT OF WAY',
        'RING' => 'RING',
        'RISE' => 'RISE',
        'RVR' => 'RIVER',
        'RVWY' => 'RIVERWAY',
        'RVRA' => 'RIVIERA',
        'RD' => 'ROAD',
        'RDS' => 'ROADS',
        'RDSD' => 'ROADSIDE',
        'RDWY' => 'ROADWAY',
        'RNDE' => 'RONDE',
        'RSBL' => 'ROSEBOWL',
        'RTY' => 'ROTARY',
        'RND' => 'ROUND',
        'RTE' => 'ROUTE',
        'ROW' => 'ROW',
        'RWE' => 'ROWE',
        'RUE' => 'RUE',
        'RUN' => 'RUN',
        'SECTN' => 'SECTION',
        'SWY' => 'SERVICE WAY',
        'SVWY' => 'SERVICEWAY',
        'SHUN' => 'SHUNT',
        'SDNG' => 'SIDING',
        'SLPE' => 'SLOPE',
        'SND' => 'SOUND',
        'SPUR' => 'SPUR',
        'SQ' => 'SQUARE',
        'STRS' => 'STAIRS',
        'SHWY' => 'STATE HIGHWAY',
        'STN' => 'STATION',
        'STPS' => 'STEPS',
        'STRGHT' => 'STRAIGHT',
        'STRA' => 'STRAND',
        'ST' => 'STREET',
        'STRP' => 'STRIP',
        'SBWY' => 'SUBWAY',
        'TARN' => 'TARN',
        'TCE' => 'TERRACE',
        'THOR' => 'THOROUGHFARE',
        'TLWY' => 'TOLLWAY',
        'TOP' => 'TOP',
        'TOR' => 'TOR',
        'TWR' => 'TOWER',
        'TWRS' => 'TOWERS',
        'TRK' => 'TRACK',
        'TRL' => 'TRAIL',
        'TRLR' => 'TRAILER',
        'TRI' => 'TRIANGLE',
        'TKWY' => 'TRUNKWAY',
        'TURN' => 'TURN',
        'UPAS' => 'UNDERPASS',
        'VALE' => 'VALE',
        'VLY' => 'VALLEY',
        'VDCT' => 'VIADUCT',
        'VIEW' => 'VIEW',
        'VLGE' => 'VILLAGE',
        'VLLS' => 'VILLAS',
        'VSTA' => 'VISTA',
        'WADE' => 'WADE',
        'WALK' => 'WALK',
        'WKWY' => 'WALKWAY',
        'WTRS' => 'WATERS',
        'WAY' => 'WAY',
        'WHRF' => 'WHARF',
        'WOOD' => 'WOOD',
        'WYND' => 'WYND',
        'YARD' => 'YARD',
    ];


    public function autocompleted($address): void
    {
        $this->unit_type   = $this->shortenUnitType($address['unit_type']);;
        $this->unit_no     = $address['unit_identifier'];
        $this->street_type = $this->shortenStreetType($address['street_type']);
        $this->street_name = $address['street_name'];
        $this->street_no   = $address['street_number_1'];

        if (!empty($address['street_number_2'])) {
            $this->street_no .= '-' . $address['street_number_2'];
        }

        $this->end_user_city             = $address['locality_name'];
        $this->end_user_state            = $address['state_territory'];
        $this->end_user_postal_code      = $address['postcode'];
        $this->end_user_country          = 'Australia';

        $this->end_user_address_line_one = $address['address_line_1'];
        $this->end_user_address_line_two = $address['address_line_2'];

        $this->service_address = $address['full_address'];
    }

	/**
     * Shorten the unit type from the full name to the short code.
     */
    private function shortenUnitType($unitTypeFull): string
    {
        $normalizedUnitTypes = array_change_key_case(static::$unitTypes, CASE_UPPER);
        $shortenedUnitTypes = array_flip($normalizedUnitTypes);

        $unitTypeFullNormalized = strtoupper(trim($unitTypeFull));

        return $shortenedUnitTypes[$unitTypeFullNormalized] ?? $unitTypeFull ?? '';
    }
    
    private function shortenStreetType($streetTypeFull): string
    {
        $normalizedStreetTypes = array_change_key_case(static::$streetTypes, CASE_UPPER);
        $shortenedStreetTypes = array_flip($normalizedStreetTypes);

        $streetTypeFullNormalized = strtoupper(trim($streetTypeFull));

        return $shortenedStreetTypes[$streetTypeFullNormalized] ?? $streetTypeFull ?? '';
    }

    private function checkSelectData($value){
        if($value == '0'){
            return 0;
        }
        return 1;
    }

    private function checkToggleData($value){
        if($value == null){
            return 0;
        }
        return 1;
    }

    public function render()
    {
        return view('livewire.orders.edit');
    }
}