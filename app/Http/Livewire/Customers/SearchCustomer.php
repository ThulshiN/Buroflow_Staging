<?php

namespace App\Http\Livewire\Customers;

use Livewire\Component;
use Filament\Forms\Components;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Http\Integrations\APIHub\Requests\SuperloopLocationQualificationRequest;
use App\Models\Tenant;
use App\Models\Customer;
use Redirect;
use App\Models\User;
use App\Models\Reseller;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use App\Http\Controllers\CustomerController;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Blade;
use App\Models\CustomerAddress;
use App\Models\CustomerContactInfo;
use Illuminate\Support\Str;
use Auth;
use Illuminate\Support\Facades\Http;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Requests\StoreCustomerRequest;
use GuzzleHttp\Client;
use Carbon\Carbon;
use Closure;
use Filament\Forms\Components\Fieldset;
use Filament\Notifications\Notification;

class SearchCustomer extends Component implements HasForms
{
    use InteractsWithForms;

    public $email;
    public $first_name;
    public $mid_name;
    public $last_name;
    public $website;
    public $gender;
    public $current_phone_number;
    public $company_id;
    public $primary_contact_name;
    public $job_title;
    public $allow_override_rate;
    public $payments_allowed;
    public $auto_apply_payments;
    public $print_statements;
    public $send_statement_by_email;
    public $shared_credit_policy;
    public $consolidate_statements;
    public $fin_change_apply;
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
    public $customer_id;

    public $select_retail_customer;
    public $show_retail_account_name=false;

    public $mobile_plan_name= "";
    public $end_user_title;
    public $end_user_name;
    public $end_user_date_of_birth;
    public $end_user_email;
    public $end_user_address_line_one;
    public $end_user_address_line_two;
    public $end_user_city;
    public $end_user_state;
    public $end_user_country="Australia";
    public $end_user_postal_code;
    public $simcard_id;
    public $new_pool_mobile_number;
    public $wholesale_mrc;
    public $retail_mrc;

    public $loosing_carrier_address;
    public $loosing_carrier;
    public $loosing_carrier_retail_account;
    public $loosing_carrier_date_of_birth;
    public $mobile_number_to_port;
    public $reseller_referance_number;

    public $sessionData;
    public $return_from;
    public $is_delivery =1;
    public $show_delivery_area=false;
    public $initials;

    public $billing_address_line_one;
    public $billing_address_line_two;
    public $billing_address_postal_code;
    public $billing_address_city;
    public $billing_address_state;
    public $billing_address_country="Australia";

    public $d_line_one;
    public $d_line_two;
    public $d_postal_code;
    public $d_city;
    public $d_state;
    public $d_country="Australia";
    public $currentStep = 'plan_details';

    public $retail_billing_required = false;
    public $show_retail_area = false;
    public $show_create_costcentre_area=false;
    public $cost_centre_create_btn;
    public $cost_centre_close_btn;
    public $show_abn=false;
    public $customer_type='Individual';
    public $show_dob = true;

    public $enduser_title_label = "Title";
    public $enduser_firstname_label = "First Name";
    public $enduser_lastname_label = "Last Name";

    public $retail_mrc_dollar_css_class = "bg-white text-black";
    public $retail_mrc_precentage_css_class = "bg-white text-black";
    public $show_retail_mrc_dollar=true;
    public $show_retail_mrc_precentage=true;
    public $show_retail_gray_mrc_dollar=false;
    public $show_retail_gray_mrc_precentage=false;
    public $retail_discount_type = 'dollar';
    public $abn;
    public $business_name;
    public $business_trading_name;
    public $business_email;
    public $business_quiz;
    public $business_quiz_answer;
    public $trading_name;
    public $salutation;
    public $employee_no;
    public $quiz;
    public $quiz_answer;
    public $end_user_first_name;
    public $end_user_last_name;
    public $end_user_type;
    public $pool_mobile_numbers;
    public $retail_account_address_details;

    public function mount()
    {
        $this->user =User::find(auth()->user()->id);
        // $this->listCreditControlPlans("60000008");
        if(tenant()->id == 'admin2'){
            $this->reseller_id = env('BU_ACCOUNT_ID');
            $reseller = Reseller::where('reseller_billing_account_no',env('BU_ACCOUNT_ID'))->first();
            if($reseller != null)
            {
                $this->reseller_bu_code = $reseller->business_unit_code;
            }
        }else{
            $reseller = Reseller::where('reseller_status','active')->first();
            if($reseller != null)
            {
                $this->reseller_bu_code = $reseller->business_unit_code;
            }

        }
    }


        public function loadSellcommUsers($search_keyword){
        $customers = [];

        $refresh_token_response = $this->selcommBURefreshToken();
        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                $completeResponse = $this->selcommAutoComplete($access_token_response['body'],$search_keyword);
                if($completeResponse['body'] != null && $completeResponse['success'] == 1){
                    $accounts = $completeResponse['body'];
                    for($i=0;$i< count($accounts); $i++){
                        // dd($accounts[$i]);
                        //Return Customers only in Active status
                        if($accounts[$i]['Status'] === 'Active')
                        {
                            $customers[$accounts[$i]['ContactCode']] = $accounts[$i]['ContactCode']."-".$accounts[$i]['Name'];
                        }

                    }
                    return $customers;
                }else{
                    return $customers;
                }


                // THIS IS FOR LATER USE TRYING TO INCREASE PERFORMACE WITH USING BU TOKEN ALREADY GENERATED.
                // BECAUSE IN HERE USING REFRESH TOKEN TO GENERATE NEW ACCESS TOKEN

                // $refresh_token = $this->selcommBURefreshToken();
                // if($refresh_token['body'] != null){
                //     $access_token = $this->selcommBUAccessToken($refresh_token['body']);
                //     if($access_token['body'] != null){
                //         $completeResponse = $this->selcommAutoComplete($access_token['body'],$search_keyword);
                //         $accounts = $completeResponse['body'];
                //         $account_codes = [];
                //         for($i=0;$i< count($accounts); $i++){
                //             // dd($accounts[$i]);
                //             $account_codes[$accounts[$i]['ContactCode']] = $accounts[$i]['ContactCode']."-".$accounts[$i]['Name'];
                //         }
                //         return $account_codes;
                //     }else{
                //         return [];
                //     }

                // }else{
                //     return [];
                // }



                // return Customer::where('disable_account',0)->with('customercontactinfos')->pluck('customer_code', 'id');
                // ->mapWithKeys(function ($customer) {
                //     if($customer->customercontactinfos !== null && $customer->customercontactinfos->first_name !== null){
                //         return [$customer->id => $customer->customer_code . ' - ' . $customer->customercontactinfos->first_name.' '.$customer->customercontactinfos->last_name];

                //     }else {
                //         return [$customer->id => $customer->customer_code ];
                //     }
                // })
            }
        }

    }

    public function selcommAutoComplete($access_token,$search_keyword){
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
            $body = '"'.env('BU_ACCOUNT_PASSWORD').'"';

            if(tenant()->id == 'admin2'){
                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/AutoComplete?SearchString='.$search_keyword.'&SkipRecords=0&TakeRecords=100&api-version=1.0');
            }else{
            				
                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/AutoComplete?SearchString='.$search_keyword.'&BusinessUnitCode='.$this->reseller_bu_code.'&SkipRecords=0&TakeRecords=100&api-version=1.0');
            }
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array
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



    public function getCustomerFromSelcomm($access_token,$account_id){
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


                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/Basic/AccountCode/'.$account_id.'?api-version=1.0');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array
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

     public function selcommBURefreshToken(){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Basic '.env('BU_BASIC_AUTH')
         ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $body = '"'.env('BU_ACCOUNT_PASSWORD').'"';


                $r = $client->request('POST', 'https://api.selcomm.com/authentication/Buroserv/SelcommUser/'.env('BU_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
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

    public function selcommBUAccessToken($refresh_token){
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


    protected function getFormSchema(): array
    {
        return [

            Grid::make()
            ->schema([
                Forms\Components\Select::make('customer_id')
                    ->label("Retail Account")
                    ->required()
                    ->hintColor('primary')
                    ->disablePlaceholderSelection()
                    ->reactive()
                    ->afterStateUpdated(fn ($state) => $this->onRetailCustomerSelectChange($state))
                    // ->hintIcon('heroicon-s-plus-circle')
                    // ->hint(new HtmlString('<a href="#" wire:click="show_reseller_packagesCustomerCreateInputs"><b>create customer</b></a>'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => $this->loadSellcommUsers($search ?: 'buroserv'))
                    // ->options(function () {

                    //     // return  Customer::where('reseller_id',auth()->user()->id)->where('disable_account',0)->with('customercontactinfos')->get()->pluck('customercontactinfos.display_name','id');
                    //     return  $this->loadSellcommUsers('tom');
                    // })
                ]),
                // Grid::make()
                // ->schema([
                //     Forms\Components\TextInput::make('retail_account_name')
                //         ->label("Account Name")
                //         ->disabled()
                //         ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                //         ->hidden(fn (Closure $get): bool => $get('show_retail_account_name') == false),
                //     Forms\Components\TextInput::make('retail_account_address_details')
                //         ->label("Account Address")
                //         ->disabled()
                //         ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                //         ->hidden(fn (Closure $get): bool => $get('show_retail_account_name') == false),
                // ])

                Grid::make(2)
                ->hidden(fn (Closure $get): bool => $get('show_retail_account_name') == false)
                    ->schema([
                        Fieldset::make('Customer Details')

                            ->schema([
                                Forms\Components\Select::make('end_user_type')
                                    ->label("Type")
                                    ->columns(4)
                                    // ->default('default')

                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                    ->reactive()
                                    // ->required()
                                    // ->afterStateUpdated(fn ($state) => $this->onCustomerTypeChange($state))
                                    ->options([
                                        'Corporation' => 'Business',
                                        'Individual' => 'Residential',
                                ]),
                                Forms\Components\Select::make('end_user_title')
                                    ->label($this->enduser_title_label)
                                    // ->required()
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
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
                                ->label("$this->enduser_firstname_label")
                                ->disabled()
                                ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                ->autofocus()
                                ->columnSpan(1),
                                Forms\Components\TextInput::make('end_user_last_name')
                                ->label("$this->enduser_lastname_label")
                                ->disabled()
                                ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                ->autofocus()
                                ->columnSpan(1),
                                Forms\Components\TextInput::make('end_user_email')
                                    ->label("Email")
                                    ->email()
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\DatePicker::make('end_user_date_of_birth')
                                    ->label('Date of Birth')
                                    ->displayFormat('d-m-Y')
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                    ->hidden(fn (Closure $get): bool => $get('show_dob') == false)
                                    //->required()
                                    // ->minDate(now()->subYears(50))
                                    // ->maxDate(now()->subYears(18))
                                    // ->default(now()->subYears(18))
                                ])
                            ->columns(4),
                            Fieldset::make('Street Address')
                            ->schema([
                                Forms\Components\TextInput::make('end_user_address_line_one')
                                    ->label("Address Line One")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('end_user_address_line_two')
                                    ->label("Address Line Two")
                                    ->autofocus()
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('end_user_city')
                                    ->label("City")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('end_user_state')
                                    ->label("State")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                    ->autofocus()
                                    ->columnSpan(1),

                                Forms\Components\TextInput::make('end_user_postal_code')
                                    ->label("Post Code")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('end_user_country')
                                    ->label("Country")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                    ->default('AUSTRALIA')
                                    ->autofocus()
                                    ->columnSpan(1),
                                ])
                            ->columns(4),
                    ])->columns(2),
            // Wizard::make([
            //     Wizard\Step::make('Customer Details')
            //         ->columns(1)
            //         ->schema([

            //         ]),

            // ])
        //     ->submitAction(new HtmlString(Blade::render(<<<BLADE
        //     <x-filament::button
        //         type="submit"
        //         size="sm"
        //         wire:loading.attr="disabled"
        //     >
        //         Submit
        //         <span wire:loading>Processing...</span>
        //     </x-filament::button>
        // BLADE)))


        ];
    }


	public function onRetailCustomerSelectChange($state){
        // $customer = Customer::where('id',$state)->with('customercontactinfos')->with('addresses')->first();
        $refresh_token_response = $this->selcommBURefreshToken();
        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                $account_response = $this->getCustomerFromSelcomm($access_token_response['body'],$state);
                // dd($account_response);
                $customer = $account_response['body'];
                // dd($customer);
                $this->select_retail_customer = $customer;
                // dd($this->select_retail_customer['StreetAddress']['Address1']);
                $this->show_retail_account_name = true;
                // if($this->select_retail_customer != null){
                //     $this->retail_account_name = $this->select_retail_customer['FirstName']." ".$this->select_retail_customer['Name'];
                //     $address_line_one = isset($this->select_retail_customer['StreetAddress']['Address1'])? $this->select_retail_customer['StreetAddress']['Address1']: "";
                //     $address_line_two = isset($this->select_retail_customer['StreetAddress']['Address2'])? $this->select_retail_customer['StreetAddress']['Address2']: "";
                //     $suburb= isset($this->select_retail_customer['StreetAddress']['Suburb'])? $this->select_retail_customer['StreetAddress']['Suburb']: "";
                //     $city = isset($this->select_retail_customer['StreetAddress']['City'])? $this->select_retail_customer['StreetAddress']['City']: "";
                //     $state = isset($this->select_retail_customer['StreetAddress']['State'])? $this->select_retail_customer['StreetAddress']['State']: "";
                //     $post_code = isset($this->select_retail_customer['StreetAddress']['Postcode'])? $this->select_retail_customer['StreetAddress']['Postcode']: "";
                //     $this->retail_account_address_details = $address_line_one." ".$address_line_two." ".$suburb." ".$state." ".$post_code;
                //     // dd($this->retail_account_address_details);
                // }

                if($this->select_retail_customer != null){
                    if(isset($this->select_retail_customer['Type'])){
                        if($this->select_retail_customer['Type'] == "Person"){
                            $customer_type = "Individual";
                            $this->retail_account_name = $this->select_retail_customer['FirstName']." ".$this->select_retail_customer['Name'];

                            $this->end_user_name = $this->select_retail_customer['FirstName']." ".$this->select_retail_customer['Name'];
                            $this->end_user_first_name = $this->select_retail_customer['FirstName'];
                            $this->end_user_last_name = $this->select_retail_customer['Name'];
                            $this->end_user_title = isset($this->select_retail_customer['Title'])? $this->select_retail_customer['Title']: "";
                            $this->end_user_date_of_birth = isset($this->select_retail_customer['DateOfBirth'])? $this->select_retail_customer['DateOfBirth']: "1970-01-01";
                        }else{
                            $customer_type = "Corporation";
                            $this->retail_account_name = $this->select_retail_customer['Name'];

                            $this->end_user_name = $this->select_retail_customer['PrimaryContactFirstName']." ".$this->select_retail_customer['PrimaryContactName'];
                            $this->end_user_first_name = $this->select_retail_customer['PrimaryContactFirstName'];
                            $this->end_user_last_name = $this->select_retail_customer['PrimaryContactName'];
                            $this->end_user_title = isset($this->select_retail_customer['PrimaryContactTitle'])? $this->select_retail_customer['PrimaryContactTitle']: "";
                            $this->end_user_date_of_birth = isset($this->select_retail_customer['PrimaryContactDateOfBirth'])? $this->select_retail_customer['PrimaryContactDateOfBirth']: "1970-01-01";
                        }
                    }else{
                        $customer_type = "Individual";
                    }
                    $this->end_user_type = $customer_type;
                    $this->retail_account_address_details = $this->retail_account_address_details;

                    $this->end_user_email = $this->select_retail_customer['Email'];

                    $this->end_user_address_line_one = isset($this->select_retail_customer['StreetAddress']['Address1'])? $this->select_retail_customer['StreetAddress']['Address1']: "";
                    $this->end_user_address_line_two = isset($this->select_retail_customer['StreetAddress']['Address2'])? $this->select_retail_customer['StreetAddress']['Address2']: "";
                    $this->end_user_city = isset($this->select_retail_customer['StreetAddress']['Suburb'])? $this->select_retail_customer['StreetAddress']['Suburb']: "";
                    $this->end_user_country = isset($this->select_retail_customer['StreetAddress']['CountryCode'])? $this->select_retail_customer['StreetAddress']['CountryCode']: "";
                    $this->end_user_state = isset($this->select_retail_customer['StreetAddress']['State'])? $this->select_retail_customer['StreetAddress']['State']: "";
                    $this->end_user_postal_code = isset($this->select_retail_customer['StreetAddress']['Postcode'])? $this->select_retail_customer['StreetAddress']['Postcode']: "";
                    $this->loosing_carrier_date_of_birth = isset($this->select_retail_customer['DateOfBirth'])? $this->select_retail_customer['DateOfBirth']: "1970-01-01";
                    // $this->loosing_carrier_address = $this->retail_account_address_details;
                }
            }
        }

    }


    public function render()
    {
        return view('livewire.customers.search');
    }
}
