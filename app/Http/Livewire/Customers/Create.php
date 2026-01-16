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
use App\Models\User;
use Redirect;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use App\Http\Controllers\CustomerController;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Blade;
use Carbon\Carbon;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerContactInfo;
use Illuminate\Support\Str;
use Auth;
use Illuminate\Support\Facades\Http;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Requests\StoreCustomerRequest;
use GuzzleHttp\Client;
use App\Models\Reseller;
use Filament\Notifications\NotificationManager;
use Filament\Forms\Components\Card;
use Closure;
use Filament\Forms\Components\Fieldset;


class Create extends Component implements HasForms
{
    use InteractsWithForms;


    public $email;
    public $first_name;
    public $mid_name;
    public $last_name;
    public $website;
    public $gender = 'male';
    public $title;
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
    public $reseller_id;
    public $city;
    public $state;
    public $country = "Australia";
    public $postal_code;
    public $is_billing = true;
    public $small_balance_allow;
    public $date_of_birth;
    public $home_phone;
    public $paper_bill = false;
    public $email_bill = false;
    public $show_abn = false;
    public $customer_type = 'Individual';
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
    public $reseller_bu_code_id;

    public $unit_type;
    public $unit_no;
    public $street_no;
    public $street_name;
    public $street_type;

    public $current_mobile_number;
    public $home_phone_number;
    public $work_mobile_number;
    public $initials;
    public $credit_control_plan_id;
    public $reseller_bu_code;
    public $is_hide_billing =true;
    // public $billing_unit_type;
    // public $billing_unit_no;
   // public $billing_PO_box;
    public $billing_address_line_one;
    public $billing_address_line_two;
    // public $billing_street_type;
    public $billing_address_city;
    public $billing_address_state;
    public $billing_address_postal_code;
    public $billing_address_country = "Australia";



    public function mount(): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }else{
            $this->tenant_id = "admin2";
        }
    
		if($this->tenant_id == 'admin2'){
            $this->select_reseller_to_costcentre = env('BW_ACCOUNT_ID');
        }else{
            $this->reseller = Reseller::where('reseller_status','active')->first();
            $this->reseller_id = $this->reseller->id;
            $this->onResellerSelectChange($this->reseller->id);
        }
    
        $this->user =User::find(auth()->user()->id);
        $reseller = Reseller::where('tenant_id',$this->tenant_id)->first();
        $this->reseller_id = $reseller->id;
        $this->onResellerSelectChange($reseller->id);

        $this->reseller_bu_code = $reseller->business_unit_code;
    }
    public function isBilling($state){
        if($state==true){
            $this->is_hide_billing = true;
        }
        else{
            $this->is_hide_billing = false;
        }
    }

     public function onResellerSelectChange($state)
    {
        // dd($state);
        if($state != null){
            $this->reseller_id = $state;
           
            $reseller = Reseller::where('id',$this->reseller_id)->first();
            $this->select_reseller_to_costcentre = $reseller->reseller_billing_account_no;
            $this->reseller_bu_code_id = $reseller->business_unit_code;
            $this->reseller_tenant_id = $reseller->tenant_id;
            if($reseller !== null && $reseller->retail_billing == "yes"){
                $this->retail_billing_required = true;
                $this->is_account_detail_show = true;
                $this->is_skippable = true;
                // $this->show_retail_area = true;
            }else{
                $this->retail_billing_required = false;
                $this->is_account_detail_show = false;
                $this->is_skippable = false;

            }
            $this->show_reseller_packages = true;

            $this->cost_centre = "";
            $this->wholesale_package_id = "";
            $this->wholesale_package_option_id = "";
            $this->wholesale_mrc = "";
            $this->mobile_plan_id = "";
            $this->mobile_plan_name = "";
            $this->data_pool_id = "";
            $this->retail_package_id = "";
            $this->retail_package_option_id = "";
            $this->retail_mrc = "";
            $this->retail_discount = "";
            // $this->retail_discount_type = "";
            $this->reseller_referance_number = "";


        }else{
            $this->retail_billing_required = false;
            $this->is_account_detail_show = true;
            $this->is_skippable = false;
            $this->cost_centre = "";
            $this->wholesale_package_id = "";
            $this->wholesale_package_option_id = "";
            $this->wholesale_mrc = "";
            $this->mobile_plan_id = "";
            $this->mobile_plan_name = "";
            $this->data_pool_id = "";
            $this->retail_package_id = "";
            $this->retail_package_option_id = "";
            $this->retail_mrc = "";
            $this->retail_discount = "";
            $this->retail_discount_type = "dollar";
            $this->reseller_referance_number = "";
            $this->show_vendor_plan_text_input=false;
            // $this->
            // $this->show_retail_area = false;
            // $this->reseller_id = ;
            // $this->show_reseller_packages = false;
        }
        // $this->listCostCentre($this->reseller_id);
        $this->show_retail_area = false;
    }

    public function onIsBillingChange($state){
        if($state == true){
            // $this->billing_unit_type = $this->unit_type;
            // $this->billing_unit_no = $this->unit_no;
            // $this->billing_street_type = $this->street_type;
            $this->billing_address_line_one = $this->street_no;
            $this->billing_address_line_two = $this->street_name;
            $this->billing_address_postal_code = $this->postal_code;
            $this->billing_address_city = $this->city;
            $this->billing_address_state = $this->state;
            $this->billing_address_country = $this->country;
        }else{
            // $this->billing_unit_type = "";
            // $this->billing_unit_no = "";
            // $this->billing_street_type = "";
            $this->billing_address_line_one = "";
            $this->billing_address_line_two = "";
            $this->billing_address_postal_code = "";
            $this->billing_address_city = "";
            $this->billing_address_state ="";
            $this->billing_address_country = "";
        }

    }

	public function onCreditControlPlanSelectChange($selectedValue) {
        // Find the name associated with the selected value
        $selectedName = $this->credit_control_plan_select_option->get($selectedValue);
        // $selectedPlanId = $this->credit_control_plan_select_plan_ids->get($selectedValue);

        $this->credit_control_plan_name = $selectedName;
        // $this->credit_control_plan_with_plan_id = $selectedPlanId;
    }

    public function onCustomerTypeChange($state)
    {
        if ($state != null) {
            if ($state == "Corporation") {
                $this->date_of_birth = "1970-01-01";
                $this->show_abn = true;
            } else {
                $this->show_abn = false;
            }
        }
    }


    protected function getFormSchema(): array
    {
        return [
            Wizard::make([
                Wizard\Step::make('Retail Customer Details')
                    ->icon('polaris-minor-customers-filled')
                    ->columns(4)
                    ->schema([
                        Forms\Components\Select::make('customer_type')
                            ->label("Type")
                            // ->default('default')
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(fn($state) => $this->onCustomerTypeChange($state))
                            ->options([
                                'Corporation' => 'Corporation',
                                'Individual' => 'Residential',
                            ]),
                    	Forms\Components\Select::make('reseller_id')
                            ->label("Reseller")
                            ->required()
                            ->searchable()
                            ->reactive()
                            ->options(function () {
                                return  Reseller::all()->whereNotNull('reseller_short_name')->pluck('reseller_short_name','id');
                            })
                    		->disabled(function () {
        						return $this->tenant_id != "admin2";
    						}),
                        Card::make()
                            ->hidden(fn(Closure $get): bool => $get('show_abn') == false)
                            ->columns(4)
                            ->schema([

                                Forms\Components\TextInput::make('abn')
                                    ->label("ABN")
                                    ->required()
                                    ->autofocus()
                                    ->hidden(fn(Closure $get): bool => $get('show_abn') == false)
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('business_name')
                                    ->label("Name")
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('business_trading_name')
                                    ->label("Trading Name")
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('business_email')
                                    ->label('Email')
                                    ->email()
                                    // ->required()
                                    ->autofocus()
                                    ->columnSpan(1),
                                //     Forms\Components\Select::make('business_quiz')
                                //         ->label("Question")
                                //         ->hintColor('primary')
                                //         ->disablePlaceholderSelection()

                                //         ->options([
                                //             'mother_maiden_name' => "Mother's maiden name",
                                //             'pet_name' => "First pet's name",
                                //             'city_were_born' => "City you were born in",
                                //         ]),
                                // Forms\Components\TextInput::make('business_quiz_answer')
                                //     ->label("Answer")
                                //     ->autofocus()
                                //     ->columnSpan(1),
                            ]),
                        Card::make()
                            ->label('Create New Cost Centre')
                            ->columns(4)
                            ->schema([


                                Forms\Components\Select::make('title')
                                    ->label("Title")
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
                                Forms\Components\TextInput::make('first_name')
                                    ->label("First Name")
                                    ->required()
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('initials')
                                    ->label("Initials")
                                    ->autofocus()
                                    ->columnSpan(1),
                                // Forms\Components\TextInput::make('mid_name')
                                //     ->label("Mid Name")
                                //     // ->required()
                                //     ->autofocus()
                                //     ->columnSpan(1),
                                Forms\Components\TextInput::make('last_name')
                                    ->label("Last Name")
                                    ->required()
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('trading_name')
                                    ->label("Trading Name")
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\Select::make('gender')
                                    ->label("Gender")
                                    // ->required()
                                    ->options([
                                        'Female' => 'Female',
                                        'Male' => 'Male',
                                        'Other' => 'Other',
                                    ]),

                                // Forms\Components\TextInput::make('website')
                                //     ->label("Website")
                                //     // ->required()
                                //     ->autofocus()
                                //     ->columnSpan(1),
                                // Forms\Components\Select::make('company_id')
                                //     ->label("Company")
                                //     // ->required()
                                //     ->default('basic')
                                //     ->options([
                                //         '0' => 'Bitzify Sri Lanka',
                                //         '1' => 'Buroserv Australia',
                                //         '2' => 'Bitzify Australia',
                                //     ]),
                                // Forms\Components\TextInput::make('primary_contact_name')
                                //     ->label("Primary Contact Name")
                                //     ->autofocus()
                                //     ->columnSpan(1),
                                // Forms\Components\TextInput::make('job_title')
                                //     ->label("Job Title")
                                //     ->autofocus()
                                //     ->columnSpan(1),
                                Forms\Components\TextInput::make('email')
                                    ->label('Email Address')
                                    ->email()
                                    ->required()
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('home_phone_number')
                                    ->label("Home Phone")
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('current_mobile_number')
                                    ->label("Mobile Phone")
                                    ->autofocus()
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('work_mobile_number')
                                    ->label("Work Phone")
                                    ->autofocus()
                                    ->required()
                                    ->columnSpan(1),
                                Forms\Components\DatePicker::make('date_of_birth')
                                    ->label('Date of Birth')
                                    ->displayFormat('d-m-Y')
                                    ->required()
                                    ->default(now()),
                                Forms\Components\Select::make('credit_control_plan_id')
                                    ->label("Credit Control Plan")
                                    ->default('default')
                                    ->searchable()
                                    ->afterStateUpdated(fn ($state) => $this->onCreditControlPlanSelectChange($state))
                                    // ->options($this->costcentre_select_option),
                                    // ->getSearchResultsUsing(fn (string $search) => $this->listCostCentre($search ?: 'buroserv'))
                                    ->options(function () {
                                        // return  CostCentre::where('reseller_id',$this->reseller_id)->pluck('name','id');;
                                        return  $this->listCreditControlPlans();
                                    }),
                                //     Forms\Components\TextInput::make('salutation')
                                //     ->label("Salutation")
                                //     ->autofocus()
                                //     ->columnSpan(1),
                                // Forms\Components\TextInput::make('employee_no')
                                //     ->label("Employee No")
                                //     ->autofocus()
                                //     ->columnSpan(1),
                                // Forms\Components\Select::make('quiz')
                                //         ->label("Question")
                                //         ->hintColor('primary')
                                //         ->disablePlaceholderSelection()

                                //         ->options([
                                //             'mother_maiden_name' => "Mother's maiden name",
                                //             'pet_name' => "First pet's name",
                                //             'city_were_born' => "City you were born in",
                                //         ]),
                                // Forms\Components\TextInput::make('quiz_answer')
                                //     ->label("Answer")
                                //     ->autofocus()
                                //     ->columnSpan(1),



                            ]),


                    ]),
                Wizard\Step::make('Address Details')
                    ->icon('entypo-address')
                    ->columns(4)
                    ->schema([
                        // Forms\Components\TextInput::make('line_one')
                        //     ->label("Address Line One")
                        //     ->required()
                        //     ->autofocus()
                        //     ->columnSpan(1),
                        // Forms\Components\TextInput::make('line_two')
                        //     ->label("Address Line Two")
                        //     // ->required()
                        //     ->autofocus()
                        //     ->columnSpan(1),
                        // Forms\Components\TextInput::make('line_three')
                        //     ->label("Address Line Three")
                        //     // ->required()
                        //     ->autofocus()
                        //     ->columnSpan(1),
                        Forms\Components\Select::make('unit_type')
                            ->label("Unit Type")
                            ->options([
                                'APT' => 'APARTMENT',
                                'ATC' => 'ATCO PORTABLE DWELLING',
                                'BS' => 'BARRACKS',
                                'BMT' => 'BASEMENT',
                                'BAY' => 'BAY',
                                'BT' => 'BERTH',
                                'BLK' => 'BLOCK',
                                'BLG' => 'BUILDING',
                                'BG' => 'BUILDING',
                                'CRV' => 'CARAVAN',
                                'CPO' => 'CARE PO',
                                'CB' => 'CHAMBERS',
                                'CMA' => 'Community Mail Agent',
                                'CMB' => 'Community Mail Bag',
                                'CX' => 'COMPLEX',
                                'CTG' => 'COTTAGE',
                                'CN' => 'COUNTER',
                                'DUP' => 'DUPLEX',
                                'ENT' => 'ENTRANCE',
                                'FY' => 'FACTORY',
                                'FAR' => 'FARM',
                                'FLT' => 'FLAT',
                                'FLR' => 'FLOOR',
                                'GTE' => 'GATE',
                                'GPO' => 'GPO BOX',
                                'G' => 'GROUND/GROUND FLOOR',
                                'HG' => 'HANGAR',
                                'HSE' => 'HOUSE',
                                'IG' => 'IGLOO',
                                'JT' => 'JETTY',
                                'KSK' => 'KIOSK',
                                'LN' => 'LANE',
                                'LVL' => 'LEVEL',
                                'LB' => 'LOCKED BAG',
                                'LOT' => 'LOT',
                                'LG' => 'LOWER GROUND FLOOR',
                                'MS' => 'Mail Service',
                                'MST' => 'MAISONETTE',
                                'M' => 'MEZZANINE',
                                'OFC' => 'OFFICE',
                                'PHS' => 'PENTHOUSE',
                                'PR' => 'PIER',
                                'POB' => 'PO BOX',
                                'RM' => 'ROOM',
                                'SHD' => 'SHED',
                                'SHP' => 'SHOP',
                                'SIT' => 'SITE',
                                'STL' => 'STALL',
                                'STU' => 'STUDIO',
                                'STE' => 'SUITE',
                                'TR' => 'TIER',
                                'TWR' => 'TOWER',
                                'THS' => 'TOWNHOUSE',
                                'UNT' => 'UNIT',
                                'UG' => 'UPPER GROUND FLOOR',
                                'VIL' => 'VILLA',
                                'WRD' => 'WARD',
                                'WE' => 'WAREHOUSE',
                                'WF' => 'WHARF',
                            ])
                            ->searchable()
                            ->default('APT'),
                        Forms\Components\TextInput::make('unit_no')
                            ->label("Unit No")
                            ->autofocus()
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('street_no')
                            ->label("Street No")
                            ->required()
                            ->autofocus()
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('street_name')
                            ->label("Street Name")
                            ->required()
                            ->autofocus()
                            ->columnSpan(1),
                        Forms\Components\Select::make('street_type')
                            ->label("Street Type")
                            ->options([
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
                            ])
                            ->searchable()
                            ->default('ALLY') // Replace with the desired default option value
                            ->required(),
                        Forms\Components\TextInput::make('city')
                            ->label("City")
                            ->required()
                            ->autofocus()
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('state')
                            ->label("State")
                            ->required()
                            ->autofocus()
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('postal_code')
                            ->label("Postal Code")
                            ->required()
                            ->autofocus()
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('country')
                            ->label("Country")
                            ->required()
                            ->default('AUSTRALIA')
                            ->autofocus()
                            ->columnSpan(1),
                        Forms\Components\Toggle::make('is_billing')
                            ->label("Set As Billing Address")
                            ->reactive()
                            ->afterStateUpdated(function ($state) {
                                if($state){
                                $this->isBilling($state);
                                $this->onIsBillingChange($state);
                            }
                            else{
                                    $this->isBilling($state);
                                    $this->onIsBillingChange($state);
                            }
                            })
                            ->inline(false),
                        Fieldset::make('Billing Address')
                            ->reactive()
                            ->hidden(fn (Closure $get): bool => $get('is_hide_billing'))
                            ->schema([
                                Grid::make()
                                    ->reactive()
                                    ->hidden(fn (Closure $get): bool => $get('is_hide_billing'))
                                    ->columns(4)
                                    ->schema([
                                        // Forms\Components\Select::make('billing_unit_type')
                                        //     ->label("Unit Type")
                                        //     ->options([
                                        //         'APT' => 'APARTMENT',
                                        //         'ATC' => 'ATCO PORTABLE DWELLING',
                                        //         'BS' => 'BARRACKS',
                                        //         'BMT' => 'BASEMENT',
                                        //         'BAY' => 'BAY',
                                        //         'BT' => 'BERTH',
                                        //         'BLK' => 'BLOCK',
                                        //         'BLG' => 'BUILDING',
                                        //         'BG' => 'BUILDING',
                                        //         'CRV' => 'CARAVAN',
                                        //         'CPO' => 'CARE PO',
                                        //         'CB' => 'CHAMBERS',
                                        //         'CMA' => 'Community Mail Agent',
                                        //         'CMB' => 'Community Mail Bag',
                                        //         'CX' => 'COMPLEX',
                                        //         'CTG' => 'COTTAGE',
                                        //         'CN' => 'COUNTER',
                                        //         'DUP' => 'DUPLEX',
                                        //         'ENT' => 'ENTRANCE',
                                        //         'FY' => 'FACTORY',
                                        //         'FAR' => 'FARM',
                                        //         'FLT' => 'FLAT',
                                        //         'FLR' => 'FLOOR',
                                        //         'GTE' => 'GATE',
                                        //         'GPO' => 'GPO BOX',
                                        //         'G' => 'GROUND/GROUND FLOOR',
                                        //         'HG' => 'HANGAR',
                                        //         'HSE' => 'HOUSE',
                                        //         'IG' => 'IGLOO',
                                        //         'JT' => 'JETTY',
                                        //         'KSK' => 'KIOSK',
                                        //         'LN' => 'LANE',
                                        //         'LVL' => 'LEVEL',
                                        //         'LB' => 'LOCKED BAG',
                                        //         'LOT' => 'LOT',
                                        //         'LG' => 'LOWER GROUND FLOOR',
                                        //         'MS' => 'Mail Service',
                                        //         'MST' => 'MAISONETTE',
                                        //         'M' => 'MEZZANINE',
                                        //         'OFC' => 'OFFICE',
                                        //         'PHS' => 'PENTHOUSE',
                                        //         'PR' => 'PIER',
                                        //         'POB' => 'PO BOX',
                                        //         'RM' => 'ROOM',
                                        //         'SHD' => 'SHED',
                                        //         'SHP' => 'SHOP',
                                        //         'SIT' => 'SITE',
                                        //         'STL' => 'STALL',
                                        //         'STU' => 'STUDIO',
                                        //         'STE' => 'SUITE',
                                        //         'TR' => 'TIER',
                                        //         'TWR' => 'TOWER',
                                        //         'THS' => 'TOWNHOUSE',
                                        //         'UNT' => 'UNIT',
                                        //         'UG' => 'UPPER GROUND FLOOR',
                                        //         'VIL' => 'VILLA',
                                        //         'WRD' => 'WARD',
                                        //         'WE' => 'WAREHOUSE',
                                        //         'WF' => 'WHARF',
                                        //     ])
                                        //     ->searchable()
                                        //     ->default('APT'),
                                        // Forms\Components\TextInput::make('billing_unit_no')
                                        //     ->label("Unit No")
                                        //     ->autofocus()
                                        //     ->columnSpan(1),
                                        // Forms\Components\TextInput::make('billing_PO_box')
                                        //     ->label("PO Box")
                                        //     ->autofocus()
                                        //     ->columnSpan(1),
                                        Forms\Components\TextInput::make('billing_address_line_one')
                                            ->label("Billing Address Line One")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('billing_address_line_two')
                                            ->label("Billing Address Line Two")
                                            //->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        // Forms\Components\Select::make('billing_street_type')
                                        //     ->label("Street Type")
                                        //     ->options([
                                        //         'ACCS' => 'ACCESS',
                                        //         'ALLY' => 'ALLEY',
                                        //         'ALWY' => 'ALLEYWAY',
                                        //         'AMBL' => 'AMBLE',
                                        //         'ANCG' => 'ANCHORAGE',
                                        //         'APP' => 'APPROACH',
                                        //         'ARC' => 'ARCADE',
                                        //         'ARTL' => 'ARTERIAL',
                                        //         'ART' => 'ARTERY',
                                        //         'AVE' => 'AVENUE',
                                        //         'BA' => 'BANAN',
                                        //         'BNK' => 'BANK',
                                        //         'BRCKS' => 'BARRACKS',
                                        //         'BASN' => 'BASIN',
                                        //         'BY' => 'BAY',
                                        //         'BCH' => 'BEACH',
                                        //         'BEND' => 'BEND',
                                        //         'BLK' => 'BLOCK',
                                        //         'BWLK' => 'BOARDWALK',
                                        //         'BVD' => 'BOULEVARD',
                                        //         'BNDRY' => 'BOUNDARY',
                                        //         'BWL' => 'BOWL',
                                        //         'BRCE' => 'BRACE',
                                        //         'BRAE' => 'BRAE',
                                        //         'BRCH' => 'BRANCH',
                                        //         'BRK' => 'BREAK',
                                        //         'BDGE' => 'BRIDGE',
                                        //         'BDWY' => 'BROADWAY',
                                        //         'BROW' => 'BROW',
                                        //         'BLDG' => 'BUILDING',
                                        //         'BYPA' => 'BYPASS',
                                        //         'BYWY' => 'BYWAY',
                                        //         'CAUS' => 'CAUSEWAY',
                                        //         'CNWY' => 'CENREWAY',
                                        //         'CTR' => 'CENTRE',
                                        //         'CHMBRS' => 'CHAMBERS',
                                        //         'CH' => 'CHASE',
                                        //         'CIR' => 'CIRCLE',
                                        //         'CLT' => 'CIRCLET',
                                        //         'CCT' => 'CIRCUIT',
                                        //         'CRT' => 'CIRCUIT',
                                        //         'CRCS' => 'CIRCUS',
                                        //         'CL' => 'CLOSE',
                                        //         'CLDE' => 'COLONNADE',
                                        //         'CMMN' => 'COMMON',
                                        //         'COMM' => 'COMMUNITY',
                                        //         'CMPLX' => 'COMPLEX',
                                        //         'CON' => 'CONCOURSE',
                                        //         'CNNCTN' => 'CONNECTION',
                                        //         'CPS' => 'COPSE',
                                        //         'CNR' => 'CORNER',
                                        //         'CSO' => 'CORSO',
                                        //         'CORS' => 'COURSE',
                                        //         'CT' => 'COURT',
                                        //         'CTYD' => 'COURTYARD',
                                        //         'COVE' => 'COVE',
                                        //         'CK' => 'CREEK',
                                        //         'CRES' => 'CRESCENT',
                                        //         'CRST' => 'CREST',
                                        //         'CRF' => 'CRIEF',
                                        //         'CRSS' => 'CROSS',
                                        //         'CRSG' => 'CROSSING',
                                        //         'CRD' => 'CROSSROAD',
                                        //         'COWY' => 'CROSSWAY',
                                        //         'CUWY' => 'CRUISEWAY',
                                        //         'CDS' => 'CUL-DE-SAC',
                                        //         'CTTG' => 'CUTTING',
                                        //         'DALE' => 'DALE',
                                        //         'DELL' => 'DELL',
                                        //         'DEVN' => 'DEVIATION',
                                        //         'DIP' => 'DIP',
                                        //         'DSTR' => 'DISTRIBUTOR',
                                        //         'DWNS' => 'DOWNS',
                                        //         'DR' => 'DRIVE',
                                        //         'DRWY' => 'DRIVEWAY',
                                        //         'EASMNT' => 'EASEMENT',
                                        //         'EDGE' => 'EDGE',
                                        //         'ELB' => 'ELBOW',
                                        //         'END' => 'END',
                                        //         'ENT' => 'ENTRANCE',
                                        //         'ESP' => 'ESPLANADE',
                                        //         'ESTB' => 'ESTABLISHMENT',
                                        //         'EST' => 'ESTATE',
                                        //         'EXP' => 'EXPRESSWAY',
                                        //         'FAIR' => 'FAIR',
                                        //         'FAWY' => 'FAIRWAY',
                                        //         'FTRK' => 'FIRETRACK',
                                        //         'FITR' => 'FIRETRAIL',
                                        //         'FLAT' => 'FLAT',
                                        //         'FOLW' => 'FOLLOW',
                                        //         'FTWY' => 'FOOTWAY',
                                        //         'FSHR' => 'FORESHORE',
                                        //         'FORM' => 'FORMATION',
                                        //         'FWY' => 'FREEWAY',
                                        //         'FRNT' => 'FRONT',
                                        //         'FRNG' => 'FRONTAGE',
                                        //         'GAP' => 'GAP',
                                        //         'GDN(S)' => 'GARDEN',
                                        //         'GDNS' => 'GARDENS',
                                        //         'GTE(S)' => 'GATE',
                                        //         'GTES' => 'GATES',
                                        //         'GTWY' => 'GATEWAY',
                                        //         'GLD' => 'GLADE',
                                        //         'GLEN' => 'GLEN',
                                        //         'GRA' => 'GRANGE',
                                        //         'GRN' => 'GREEN',
                                        //         'GRND' => 'GROUND',
                                        //         'GR' => 'GROVE',
                                        //         'GLY' => 'GULLY',
                                        //         'HTH' => 'HEATH',
                                        //         'HTS' => 'HEIGHTS',
                                        //         'HRD' => 'HIGHROAD',
                                        //         'HWY' => 'HIGHWAY',
                                        //         'HILL' => 'HILL',
                                        //         'HLSD' => 'HILLSIDE',
                                        //         'HM' => 'HOME',
                                        //         'HMS' => 'HOMES',
                                        //         'HSE' => 'HOUSE',
                                        //         'INTG' => 'INTERCHANGE',
                                        //         'INTN' => 'INTERSECTION',
                                        //         'IS' => 'ISLAND',
                                        //         'JNC' => 'JUNCTION',
                                        //         'KEY' => 'KEY',
                                        //         'KNOLL' => 'KNOLL',
                                        //         'LDG' => 'LANDING',
                                        //         'LANE' => 'LANE',
                                        //         'LNWY' => 'LANEWAY',
                                        //         'LEES' => 'LEES',
                                        //         'LVL' => 'LEVEL',
                                        //         'LINE' => 'LINE',
                                        //         'LINK' => 'LINK',
                                        //         'LT' => 'LITTLE',
                                        //         'LCN' => 'LOCATION',
                                        //         'LKT' => 'LOOKOUT',
                                        //         'LOOP' => 'LOOP',
                                        //         'MALL' => 'MALL',
                                        //         'MRKT' => 'MARKET',
                                        //         'MRKTLND' => 'MARKETLAND',
                                        //         'MRKTWN' => 'MARKETTOWN',
                                        //         'MNDR' => 'MEANDER',
                                        //         'MEW' => 'MEW',
                                        //         'MEWS' => 'MEWS',
                                        //         'MWY' => 'MOTORWAY',
                                        //         'MT' => 'MOUNT',
                                        //         'MTN' => 'MOUNTAIN',
                                        //         'NW' => 'NEW',
                                        //         'NOOK' => 'NOOK',
                                        //         'NR' => 'NOT REQUIRED',
                                        //         'OTLK' => 'OUTLOOK',
                                        //         'OVAL' => 'OVAL',
                                        //         'PDE' => 'PARADE',
                                        //         'PDSE' => 'PARADISE',
                                        //         'PARK' => 'PARK',
                                        //         'PKLD' => 'PARKLANDS',
                                        //         'PKWY' => 'PARKWAY',
                                        //         'PART' => 'PART',
                                        //         'PASS' => 'PASS',
                                        //         'PSGE' => 'PASSAGE',
                                        //         'PATH' => 'PATH',
                                        //         'PHWY' => 'PATHWAY',
                                        //         'PNSLA' => 'PENINSULA',
                                        //         'PIAZ' => 'PIAZZA',
                                        //         'PR' => 'PIER',
                                        //         'PL' => 'PLACE',
                                        //         'PLAT' => 'PLATEAU',
                                        //         'PLZA' => 'PLAZA',
                                        //         'PKT' => 'POCKET',
                                        //         'PNT' => 'POINT',
                                        //         'PORT' => 'PORT',
                                        //         'PROM' => 'PROMENADE',
                                        //         'PUR' => 'PURSUIT',
                                        //         'QUAD' => 'QUAD',
                                        //         'QDGL' => 'QUADRANGLE',
                                        //         'QDRT' => 'QUADRANT',
                                        //         'QY(S)' => 'QUAY',
                                        //         'QYS' => 'QUAYS',
                                        //         'RACECRSE' => 'RACECOURSE',
                                        //         'RLYSDNG' => 'RAILWAY SIDING',
                                        //         'RMBL' => 'RAMBLE',
                                        //         'RAMP' => 'RAMP',
                                        //         'RNGE' => 'RANGE',
                                        //         'RCH' => 'REACH',
                                        //         'RES' => 'RESERVE',
                                        //         'REST' => 'REST',
                                        //         'RTT' => 'RETREAT',
                                        //         'RTRN' => 'RETURN',
                                        //         'RIDE' => 'RIDE',
                                        //         'RDGE' => 'RIDGE',
                                        //         'RGWY' => 'RIDGEWAY',
                                        //         'ROWY' => 'RIGHT OF WAY',
                                        //         'RING' => 'RING',
                                        //         'RISE' => 'RISE',
                                        //         'RVR' => 'RIVER',
                                        //         'RVWY' => 'RIVERWAY',
                                        //         'RVRA' => 'RIVIERA',
                                        //         'RD' => 'ROAD',
                                        //         'RDS' => 'ROADS',
                                        //         'RDSD' => 'ROADSIDE',
                                        //         'RDWY' => 'ROADWAY',
                                        //         'RNDE' => 'RONDE',
                                        //         'RSBL' => 'ROSEBOWL',
                                        //         'RTY' => 'ROTARY',
                                        //         'RND' => 'ROUND',
                                        //         'RTE' => 'ROUTE',
                                        //         'ROW' => 'ROW',
                                        //         'RWE' => 'ROWE',
                                        //         'RUE' => 'RUE',
                                        //         'RUN' => 'RUN',
                                        //         'SECTN' => 'SECTION',
                                        //         'SWY' => 'SERVICE WAY',
                                        //         'SVWY' => 'SERVICEWAY',
                                        //         'SHUN' => 'SHUNT',
                                        //         'SDNG' => 'SIDING',
                                        //         'SLPE' => 'SLOPE',
                                        //         'SND' => 'SOUND',
                                        //         'SPUR' => 'SPUR',
                                        //         'SQ' => 'SQUARE',
                                        //         'STRS' => 'STAIRS',
                                        //         'SHWY' => 'STATE HIGHWAY',
                                        //         'STN' => 'STATION',
                                        //         'STPS' => 'STEPS',
                                        //         'STRGHT' => 'STRAIGHT',
                                        //         'STRA' => 'STRAND',
                                        //         'ST' => 'STREET',
                                        //         'STRP' => 'STRIP',
                                        //         'SBWY' => 'SUBWAY',
                                        //         'TARN' => 'TARN',
                                        //         'TCE' => 'TERRACE',
                                        //         'THOR' => 'THOROUGHFARE',
                                        //         'TLWY' => 'TOLLWAY',
                                        //         'TOP' => 'TOP',
                                        //         'TOR' => 'TOR',
                                        //         'TWR' => 'TOWER',
                                        //         'TWRS' => 'TOWERS',
                                        //         'TRK' => 'TRACK',
                                        //         'TRL' => 'TRAIL',
                                        //         'TRLR' => 'TRAILER',
                                        //         'TRI' => 'TRIANGLE',
                                        //         'TKWY' => 'TRUNKWAY',
                                        //         'TURN' => 'TURN',
                                        //         'UPAS' => 'UNDERPASS',
                                        //         'VALE' => 'VALE',
                                        //         'VLY' => 'VALLEY',
                                        //         'VDCT' => 'VIADUCT',
                                        //         'VIEW' => 'VIEW',
                                        //         'VLGE' => 'VILLAGE',
                                        //         'VLLS' => 'VILLAS',
                                        //         'VSTA' => 'VISTA',
                                        //         'WADE' => 'WADE',
                                        //         'WALK' => 'WALK',
                                        //         'WKWY' => 'WALKWAY',
                                        //         'WTRS' => 'WATERS',
                                        //         'WAY' => 'WAY',
                                        //         'WHRF' => 'WHARF',
                                        //         'WOOD' => 'WOOD',
                                        //         'WYND' => 'WYND',
                                        //         'YARD' => 'YARD',
                                        //     ])
                                        //     ->searchable()
                                        //     ->default('ALLY')
                                        //     ->required(),
                                        Forms\Components\TextInput::make('billing_address_city')
                                            ->label("Suburb")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('billing_address_state')
                                            ->label("State")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('billing_address_postal_code')
                                            ->label("Post Code")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('billing_address_country')
                                            ->label("Country")
                                            ->required()
                                            ->default('AUSTRALIA')
                                            ->autofocus()
                                            ->columnSpan(1),
                                    ]),
                            ])->columns(2),
                                ]),
                // Wizard\Step::make('Reseller Details')
                //     ->icon('entypo-man')
                //     ->columns(4)
                //     ->schema([
                //         Forms\Components\Select::make('reseller_id')
                //             ->label("Reseller")
                //             ->required()
                //             ->searchable()
                //             ->reactive()
                //             ->options(function () {
                //                 return Reseller::all()->pluck('reseller_name', 'id');
                //                 ;
                //             }),
                //     ]),
                // Wizard\Step::make('Account Settings')
                //     ->icon('feathericon-settings')
                //     ->columns(6)
                //     ->schema([
                //         Forms\Components\Toggle::make('allow_override_rate')->inline(false)->default(false),
                //         Forms\Components\Toggle::make('payments_allowed')->inline(false),
                //         Forms\Components\Toggle::make('auto_apply_payments')->inline(false),
                //         Forms\Components\Toggle::make('print_statements')->inline(false),
                //         Forms\Components\Toggle::make('send_statement_by_email')->inline(false),
                //         Forms\Components\Toggle::make('shared_credit_policy')->inline(false),
                //         Forms\Components\Toggle::make('consolidate_statements')->inline(false),
                //         Forms\Components\Toggle::make('fin_change_apply')->inline(false),
                //         Forms\Components\Toggle::make('small_balance_allow')->inline(false),
                //         Forms\Components\Toggle::make('paper_bill')->inline(false),
                //         Forms\Components\Toggle::make('email_bill')->inline(false),
                //     ])
            ])
                ->submitAction(new HtmlString(Blade::render(<<<BLADE
            <x-filament::button
                type="submit"
                size="sm"
                wire:loading.attr="disabled"
            >
                Submit
                <span wire:loading>Processing...</span>
            </x-filament::button>
        BLADE)))


        ];
    }


    public function listCreditControlPlans(){
        $refresh_token_response = $this->selcommBURefreshToken();
        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                $res = $this->selcommBUCredtControlPlanList($access_token_response['body']);
                    $data = [];
                    foreach($res['body'] as  $item){
                        $a = [];
                        $reseller = Reseller::where('id',$this->reseller_id)->first();
                    

                        if($reseller != null){

                            if($reseller->tenant_id != 'admin2'){
                                if($reseller->business_unit_code == $item['Id']){
                                    $a["Id"] =  $item['Id'];
                                    $a['Name'] = $item['Name'];
                                    // $a['PlanId'] = $item['PlanId'];
                                    array_push($data,$a);
                                }
                            }else{
                                if($item['Id'] == 'PC' || $item['Id'] == 'PS'  ||  $item['Id'] == 'PT'){
                                    $a["Id"] =  $item['Id'];
                                    $a['Name'] = $item['Name'];
                                    // $a['PlanId'] = $item['PlanId'];
                                    array_push($data,$a);
                                }
                            }
    

                        }

                    }
                    $this->credit_control_plan_select_option =  collect($data)->pluck('Name', 'Id');
                    $this->credit_control_plan_select_plan_ids =  collect($data)->pluck('Id', 'Id');
                    return collect($data)->pluck('Name', 'Id');
            }
        }

    }

    public function selcommBUCredtControlPlanList($access_token){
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



                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/LateCollectionPlans?api-version=1.0', [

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


    public function submit()
    {
        $data = $this->form->getState();
        // $data['allow_override_rate'] = $this->checkToggleData($data['allow_override_rate']);
        // $data['payments_allowed'] = $this->checkToggleData($data['payments_allowed']);
        // $data['auto_apply_payments'] = $this->checkToggleData($data['auto_apply_payments']);
        // $data['print_statements'] = $this->checkToggleData($data['print_statements']);
        // $data['send_statement_by_email'] = $this->checkToggleData($data['send_statement_by_email']);
        // $data['shared_credit_policy'] = $this->checkToggleData($data['shared_credit_policy']);
        // $data['consolidate_statements'] = $this->checkToggleData($data['consolidate_statements']);
        // $data['fin_change_apply'] = $this->checkToggleData($data['fin_change_apply']);
        // $data['small_balance_allow'] = $this->checkToggleData($data['small_balance_allow']);
        // $data['is_billing'] = $this->checkToggleData($data['is_billing']);
        // $data['paper_bill'] = $this->checkToggleData($data['paper_bill']);
        // $data['email_bill'] = $this->checkToggleData($data['email_bill']);
        $birth_date = Carbon::parse($data["date_of_birth"]);

        // if($data["is_billing"] == true){
        //    // $po_box = "";
        //     $street_no =  $data["street_no"];
        //     $street_name = $data["street_name"] ;
        //     $city = $data["city"];
        //     $state =  $data["state"];
        //     $postal_code = $data["postal_code"];
        // }
        // else{
        //   //  $po_box = $data["billing_PO_box"];
        //     $street_no =  $data["billing_address_line_one"];
        //     $street_name = $data["billing_address_line_two"] ;
        //     $city = $data["billing_address_city"];
        //     $state =  $data["billing_address_state"];
        //     $postal_code = $data["billing_address_postal_code"];
        // }

        //Set Address Line 1 and Line 2
        $this->unit_type = isset($data["unit_type"]) ? $data["unit_type"] : "";
        $this->unit_no = isset($data["unit_no"]) ? $data["unit_no"] : "";

        if($this->unit_type == "" and $this->unit_no == "")
        {
            $address_line_1 = $data["street_no"]." ".$data["street_name"]." ".$data["street_type"];
            $address_line_2 = "";
        }
        else
        {
            $address_line_1 = $this->unit_type." ".$this->unit_no;
            $address_line_2 = $data["street_no"]." ".$data["street_name"]." ".$data["street_type"];
        }

        //Set Billing Address
        if($data["is_billing"] == true){
            //$po_box = "";
            $billing_address_line_1 =  $address_line_1;
            $billing_address_line_2 = $address_line_2 ;
            $city = $data["city"];
            $state =  $data["state"];
            $postal_code = $data["postal_code"];
        }
        else{
          //  $po_box = $data["billing_PO_box"];
            $billing_address_line_1  =  $data["billing_address_line_one"];
            $billing_address_line_2  = $data["billing_address_line_two"] ;
            $city = $data["billing_address_city"];
            $state =  $data["billing_address_state"];
            $postal_code = $data["billing_address_postal_code"];
        }

        $refresh_token_response = $this->selcommBURefreshToken();
        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                $headers = [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $access_token_response['body']
                ];
                $client = new Client(
                    [
                        'headers' => $headers
                    ]
                );

                if ($data['customer_type'] == "Individual") {
                    $selcommCustomerType = "Person";
                } else {
                    $selcommCustomerType = "Corperate";
                }


                $reseller = Reseller::where('id', $data['reseller_id'])->first();
                // $name = $data["title"]." ".$data['first_name']." ".$data['last_name'];
                // $name = $data["title"]." ".$data['first_name']." ".$data['last_name'];
                $name = $data['last_name'];
                try {
                    // $body = '{
                    //       "BusinessUnitCode": "' . $reseller->business_unit_code . '",
                    //       "StatusId": "ACT",
                    //       "Type": "' . $selcommCustomerType . '",
                    //       "Name": "' . $name . '",
                    //       "FirstName": "' . $data['first_name'] . '",
                    //       "DateOfBirth": "' . $birth_date->format('Y-m-d\TH:i:s') . '",
                    //       "Gender": "' . $data["gender"] . '",
                    //       "Title": "' . $data["title"] . '",
                    //       "TradingName": "' . $data["first_name"] . '",
                    //       "BusinessNumber": "69131636836",
                    //       "Email": "' . $data["email"] . '",
                    //       "HomePhone": "' . $data["home_phone_number"] . '",
                    //       "WorkPhone": "' . $data["work_mobile_number"] . '",
                    //       "MobilePhone": "' . $data["current_mobile_number"] . '",
                    //       "BillingAddress": {
                    //         "Address1": "'.$street_no.'",
                    //         "Address2": "'.$street_name.'",
                    //         "Suburb": "'.$city.'",
                    //         "State": "'.$state.'",
                    //         "Postcode": "'.$postal_code.'",
                    //         "CountryCode": "AU"
                    //     },
                    //       "StreetAddress": {
                    //           "Address1": "' . $data["street_no"] . '",
                    //           "Address2": "' . $data["street_name"] . '",
                    //           "Suburb": "' . $data["city"] . '",
                    //           "State": "' . $data["state"] . '",
                    //           "Postcode": "' . $data["postal_code"] . '",
                    //           "CountryCode": "AU"
                    //       },
                    //       "IPNDAddress": {
                    //         "Address1": "' . $data["street_no"] . '",
                    //         "Address2": "' . $data["street_name"] . '",
                    //         "Suburb": "' . $data["city"] . '",
                    //         "State": "' . $data["state"] . '",
                    //         "Postcode": "' . $data["postal_code"] . '",
                    //         "CountryCode": "AU"
                    //       },
                    //       "PaperBill": false,
                    //       "EmailBill": true,
                    //       "ExcelBill": false,
                    //       "BillingCycleCode": "' . $reseller->bu_billing_cycle . '",
                    //       "DealerId": null,
                    //       "TaxId": 1,
                    //       "TimeZoneId": null,
                    //       "CreditLimit": 0,
                    //       "ParentId": "",
                    //       "ExternalPayId": "600000999999"
                    //     }';

                    $body = '{
                        "BusinessUnitCode": "' . $reseller->business_unit_code . '",
                        "StatusId": "ACT",
                        "Type": "' . $selcommCustomerType . '",
                        "Name": "' . $name . '",
                        "FirstName": "' . $data['first_name'] . '",
                        "DateOfBirth": "' . $birth_date->format('Y-m-d\TH:i:s') . '",
                        "Gender": "' . $data["gender"] . '",
                        "Title": "' . $data["title"] . '",
                        "TradingName": "' . $data["first_name"] . '",
                        "BusinessNumber": "69131636836",
                        "Email": "' . $data["email"] . '",
                        "HomePhone": "' . $data["home_phone_number"] . '",
                        "WorkPhone": "' . $data["work_mobile_number"] . '",
                        "MobilePhone": "' . $data["current_mobile_number"] . '",
                        "BillingAddress": {
                          "Address1": "'.$billing_address_line_1.'",
                          "Address2": "'.$billing_address_line_2.'",
                          "Suburb": "'.$city.'",
                          "State": "'.$state.'",
                          "Postcode": "'.$postal_code.'",
                          "CountryCode": "AU"
                      },
                        "StreetAddress": {
                            "Address1": "' . $address_line_1 . '",
                            "Address2": "' . $address_line_2 . '",
                            "Suburb": "' . $data["city"] . '",
                            "State": "' . $data["state"] . '",
                            "Postcode": "' . $data["postal_code"] . '",
                            "CountryCode": "AU"
                        },
                        "IPNDAddress": {
                          "Address1": "' . $address_line_1 . '",
                          "Address2": "' .  $address_line_2 . '",
                          "Suburb": "' . $data["city"] . '",
                          "State": "' . $data["state"] . '",
                          "Postcode": "' . $data["postal_code"] . '",
                          "CountryCode": "AU"
                        },
                        "PaperBill": false,
                        "EmailBill": true,
                        "ExcelBill": false,
                        "BillingCycleCode": "' . $reseller->bu_billing_cycle . '",
                        "DealerId": null,
                        "TaxId": 1,
                        "TimeZoneId": null,
                        "CreditLimit": 0,
                        "ParentId": "",
                        "ExternalPayId": "600000999999"
                      }';

                    $r = $client->request('POST', 'https://api.selcomm.com/Accounts/Basic/Person?api-version=1.0', [
                        'body' => $body
                    ]);
                    $response = $r->getBody()->getContents();
   
                    $array = json_decode($response, true); // The second parameter 'true' converts the JSON object to an associative array

                    if ($array['Id'] > 0) {
                        // $customer = new Customer();
                        // $customer->company_id = 1;
                        // $customer->customer_code = $array['Id'];
                        // $customer->primary_contact_name = isset($data['primary_contact_name']) ? $data['primary_contact_name'] : "";
                        // $customer->job_title = isset($data['job_title']) ? $data['job_title'] : "";
                        // $customer->email = $data["email"];
                        // $customer->customer_type = $data["customer_type"];
                        // $customer->current_phone_number = isset($data['current_mobile_number']) ? $data['current_mobile_number'] : "";
                        // $customer->allow_override_rate = $data["allow_override_rate"];
                        // $customer->payments_allowed = $data["payments_allowed"];
                        // $customer->auto_apply_payments = $data["auto_apply_payments"];
                        // $customer->print_statements = $data["print_statements"];
                        // $customer->send_statement_by_email = $data["send_statement_by_email"];
                        // $customer->shared_credit_policy = $data["shared_credit_policy"];
                        // $customer->consolidate_statements = $data["consolidate_statements"];
                        // $customer->fin_change_apply = $data["fin_change_apply"];
                        // $customer->small_balance_allow = $data["small_balance_allow"];
                        // $customer->reseller_id =  $data["reseller_id"];
                        // $customer->save();



                        // //get last customer address id
                        // $customer_id = Customer::latest()->first()->id;


                        // //create customer address record
                        // $customer_address = new CustomerAddress();
                        // $customer_address->customer_id = $customer_id;
                        // $customer_address->company_id = 1;
                        // $customer_address->line_one = $data["line_one"];
                        // $customer_address->line_two = $data["line_two"];
                        // $customer_address->line_three = $data["line_two"];
                        // $customer_address->city = $data["city"];
                        // $customer_address->state = $data["state"];
                        // $customer_address->country = $data["country"];
                        // $customer_address->postal_code = $data["postal_code"];
                        // $customer_address->is_billing  = $data["is_billing"];
                        // $customer_address->save();

                        // $customer_contact_info = new CustomerContactInfo();
                        // $customer_contact_info->customer_id = $customer_id;
                        // $customer_contact_info->display_name = $data["first_name"]." ".$data['last_name'];
                        // $customer_contact_info->first_name = $data["first_name"];
                        // $customer_contact_info->date_of_birth = $data["date_of_birth"];
                        // $customer_contact_info->last_name = $data["last_name"];
                        // // $customer_contact_info->mid_name = $data["mid_name"];
                        // // $customer_contact_info->website = $data["website"];
                        // $customer_contact_info->phone_one = isset($data['current_mobile_number']) ? $data['current_mobile_number'] : "";
                        // $customer_contact_info->gender = $data["gender"];
                        // $customer_contact_info->save();

                        Notification::make()
                            ->title('Success')
                            ->duration(20000)

                            ->body('Customer account successfully created in Burobill')

                            ->status('success') // This sets the notification to be an error notification
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Error')
                            ->duration(20000)
                            ->body('Error: Customer account creation failed')
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                    }
                    return to_route('customers.search');

                } catch (\Exception $e) {
                    $error_message = 'API call failed';
                    if ($e->hasResponse()) {
                        $response = json_decode($e->getResponse()->getBody()->getContents(), true);
                        $error_message = $response['message'] ?? $error_message;

                    }
                    Notification::make()
                        ->title('Error')
                        ->duration(20000)
                        ->body($error_message)
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                    //   return view('customers.create')->with('error', $error_message);

                }

            }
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


    private function checkToggleData($value)
    {
        if ($value == true) {
            return true;
        }
        return false;
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('User Updated')
            ->body('User has been successfully updated.');
    }

    public function render()
    {
        return view('livewire.customers.create');
    }
}
