<?php

namespace App\Http\Livewire\Superloop\Orders;

use App\Http\Controllers\Api\Auth\QntrlController;
use Closure;
use Filament\Forms\Components\Fieldset;
use Livewire\Component;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use App\Models\ServiceQualification;
use App\Models\realm;
use App\Models\Reseller;
use App\Models\Tenant;
use App\Models\NBNSpeeds;
use App\Services\TenantService;
use App\Models\RadiusIP;
use App\Models\NBNReseller;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Services\AuthTokenService;
use App\Services\CreateRadiusService;
use Illuminate\Support\Facades\Http;
use App\Models\NbnRetailPackage;
use App\Models\NbnRetailPackageOption;
use App\Models\NbnWholesalePackage;
use App\Models\NbnWholesalePackageOption;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use GuzzleHttp\Client;
use App\Models\NbnSelcommTraceLog;
use Filament\Forms\Components\Card;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;


class AdminCreate extends Component implements HasForms
{
    use InteractsWithForms;

    public $locId;
    public ServiceQualification $sq;
    public $data;
    public $infrastructureNTD;
    public $infrastructureCPI;
    public $infrastructureOptions;
    public $buroflowReference;
    public $resellers;
    public $contract_term;
    public $postcode;
    public $state;
    public $locationId;
    public $unitNumber;
    public $buroflow_reference;
    public $streetNumber;
    public $reseller_email_address;
    public $authority_date;
    public $reseller_phone;
    public $suburb;
    public $street;
    public $service_provider;
    public $superloop_plan_name;
    public $service_restoration_sla;
    public $hide_field = false;
    public $show_field;
    public $radiusIP_data;
    public $radiusIP_id;
    public $radius_password;
    public $ip_address;
    public $service_type;
    public $avc_id;
	public $installationType;
    public $installationTypeOptions;

    public $ntdType = null;
    public $duedate;
    public $layout_id;
    public $record_owner;
    public $user;

    public $realm = '';
    public $realmId = null;

    public $resellerName;
    public $resellerId;

    public $ims_user;
    public $radUser = '';
    protected $radPass = '';
    protected $radIP = '';
    protected $radIPid = '';
    protected $contact_name;
    protected $contact_email;
    protected $contact_phone;

    public $newOrders = false;
    public $ordersType = false;
    public $selected_radius_ip;

	public $technicianFee;
	public $ntdSameAddressDelivery;
	public $ntdDeliveryInstructions;
	public $ntdAuthorityToLeave;
	public $ntdState;
	public $ntdPostcode;
	public $ntdSuburb;
	public $ntdAddressLine2;
	public $ntdAddressLine1;
	public $ntdBusinessName;
	public $ntdPhoneNumber;
	public $ntdName;
    public $additionalCpiFee;

    // Billing and Retail Billing related properties
    public $retail_billing_required = false;
    public $show_retail_area = false;
    public $is_account_detail_show = false;
    public $existing_or_new_customer = 'existing';
    public $show_new_customer = false;
    public $customer_id = null;
    public $retail_account_name = null;
    public $show_retail_account_name = false;
    public $retail_account_address_details = null;
	public $reseller_bu_code;

    public $customer_type = 'Individual';
    public $show_abn = false;
    public $abn = null;
    public $business_name = null;
    public $business_trading_name = null;
    public $business_email = null;

    public $credit_control_plan_id = null;
    public $select_reseller_to_costcentre = null;
    public $show_create_costcentre_area = false;

    public $title = null;
    public $first_name = null;
    public $initials = null;
    public $last_name = null;
    public $trading_name = null;
    public $gender = null;
    public $email = null;
    public $home_phone_number = null;
    public $current_mobile_number = null;
    public $work_mobile_number = null;
    public $date_of_birth = null;

    public $unit_type = null;
    public $unit_no = null;
    public $street_no = null;
    public $street_name = null;
    public $street_type = null;
    public $city = null;
    public $address_state = null;
    public $postal_code = null;
    public $country = 'AUSTRALIA';

    public $is_billing = true;
    public $is_hide_billing = true;
    public $billing_address_line_one = null;
    public $billing_address_line_two = null;
    public $billing_address_city = null;
    public $billing_address_state = null;
    public $billing_address_postal_code = null;
    public $billing_address_country = 'AUSTRALIA';

    public $wholesale_package_id = null;
    public $wholesale_plan = null;
    public $wholesale_price = null;
    public $wholesale_package_option_id = null;

    public $retail_package_id = null;
    public $retail_plan = null;
    public $retail_price = null;
    public $retail_package_option_id = null;
    public $skip_billing =false;

    public function mount(Request $request, $locId): void
    {
        $resellers = $this->fetchResellers();

        $tenant = Tenant::where('id', 'admin2')->first();
        TenantService::switchToTenant($tenant);

        $sq = ServiceQualification::on('tenant')->whereLocId($this->locId)->latest()->first();
		$this->selected_radius_ip = $this->radiusIP('PPPOE');
        $this->sq = $sq;
        $this->resellers = $resellers;
        $this->buroflowReference = date('ymdhis').'B';
        $this->radius_password = Str::random(8);
        $this->user = Auth::user();
        $this->form->fill();

        // $this->selected_radius_ip = null;
    }

    protected function fetchResellers()
    {
        $collection = new Collection();

        foreach(Tenant::all() as $ten){
            if($ten->id != 'admin2'){
                DB::setDefaultConnection('tenant');
                Config::set('database.connections.tenant.database', 'tenant'.$ten->id);
                DB::reconnect('tenant');
                $res = Reseller::find(1);

              	if( $res != null)
                {
                    $collection->push((object)['reseller_id' => $res->reseller_id,
                    'reseller_name'=>$res->reseller_name]);
                }

            }

        }

        return $collection;
    }

    protected function getFormSchema(): array
    {
        return [
            Wizard::make([
                Wizard\Step::make('Customer Details')
                    ->icon('heroicon-o-user')
                    ->schema([
						Select::make('service_type')
                                ->required()
                                ->label('Service Type')
                                ->options([
                                    'IPOE' => 'DHCP : (IPOE) No username or password is required',
                                    'PPPOE' => 'PPPOE : Authentication - Username and password required',
                                ])
                    			->default('PPPOE')
                                ->reactive()
                    			->afterStateUpdated(function ($state, callable $set, $get) {
								    $set('nbn_speed', null);

								    // Always refresh radius IP when service_type changes
								    $this->selected_radius_ip = $this->radiusIP($state);
                                    $radIp = $this->selected_radius_ip->ip_address ?? null;
                                        $set('rad_ip', $this->selected_radius_ip->ip_address ?? null);
                                        $set('radiusIP_id', $this->selected_radius_ip->id ?? null);
                                        
                                        // Show warning if IP address is empty
                                        if (empty($radIp)) {
                                            $set('rad_ip_warning', 'IP addresses are exhausted.');

                                            \Filament\Notifications\Notification::make()
                                                ->warning()
                                                ->title('IP addresses are exhausted')
                                                ->body('No available IP addresses for the selected service type.')
                                                ->send();
                                        } else {
                                            // Clear warning if IP is available
                                            $set('rad_ip_warning', null);
                                        }
                                        if ($state === 'PPPOE') {
                                            // Set these only for PPPOE
                                            $set('rad_user', $this->buroflowReference);
                                            $set('rad_pass', $this->radius_password);
                                            $set('ims_user', $this->ims_user);
                                        } else {
                                            // Clear them for IPOE
                                            $set('rad_user', null);
                                            $set('rad_pass', null);
                                            $set('ims_user', null);
                                        	$set('show_radius', true);
                                        }
                                    })
						   		->columnSpan(5),
                        Hidden::make('user')
                            ->default($this->user['name']),
                        Hidden::make('user_email')
                            ->default($this->user['email']),
                        TextInput::make('buroflow_reference')
                            ->label('Buroflow Reference')
                            ->default($this->buroflowReference)
                            ->reactive()
                            ->afterStateUpdated(function (Closure $set, $state) {
                                $set('customer_reference', $state); // keep in sync
                            })
                            ->autofocus()
                            ->maxLength(200)
                            ->disabled()
                            ->columnSpan(2),                 
                        TextInput::make('authority_date')
                            ->label('Authority Date')
                            ->default( Date('Y-m-d\TH:i:sP') )
                            ->disabled()
                            ->maxLength(50)
                            ->columnSpan(3),
                        TextInput::make('locationId')->required()
                            ->default(
                                data_get($this->sq->raw, 'locationId')
                            )
                            ->label('Location Id')
                            ->disabled()
                            ->columnSpan(2),

                        // Resellers
                        Select::make('reseller')
                            ->label('Reseller')
                            ->required()
                            // ->default('Buroserv Australia')
                            ->options($this->resellers->pluck('reseller_name', 'reseller_id'))
                            ->searchable()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $this->resellerId = $state ?? null;
                                $resellerModel = Reseller::on('tenant')->where('reseller_id', $this->resellerId)->first();

                                $cleanedPhone = preg_replace('/\s+/', '', $resellerModel->reseller_tel_no);

                            	$set('resellerId', $this->resellerId);
                                $set('reseller', $resellerModel->reseller_name);
                                $set('reseller_phone', $cleanedPhone);
                                $set('reseller_email_address', $resellerModel->reseller_email_address);
                                $set('contact_name', $resellerModel->reseller_name);
                                $set('contact_phone', $cleanedPhone);
                                $set('contact_email', $resellerModel->reseller_email_address);
                                $set('retail_billing', $resellerModel->retail_billing);
                                $set('customer_id', '');
                                $set('retail_account_name', '');
                                $set('retail_account_address_details', '');
                                if( $resellerModel->retail_billing == 'yes'){
                                    $this->retail_billing_required = true;
                                    $this->is_account_detail_show = true;
                                    $this->show_retail_area = true;
                                    $this->reseller_bu_code = $resellerModel->business_unit_code;
                                }else{
                                    $this->retail_billing_required = false;
                                    $this->is_account_detail_show = false;
                                    $this->show_retail_area = false;
                                }
                            })
                            ->columnSpan(6),
                        Hidden::make('resellerId')
                            ->default(2), 
                        Hidden::make('reseller')
                            ->disabled(),

                        TextInput::make('reseller_phone') // Reseller Phone number
                            // ->default('1300 726 210')
                            ->telRegex('((0|[+]61)[2,3,4,7,8]\d{8})|((1300|1800)\d{6})|((13)\d{4})|((\+)\d*)')
			    			->maxLength(12)
                    		->rules(['required','regex:/^\S*$/','regex:/^\d{10}$/'])
                            ->label('Reseller Phone')
                            ->helperText('Landline area code (02, 03 etc) or mobile (04). No spaces.')
                            ->columnSpan(3)
                    		->dehydrateStateUsing(fn ($state) => str_replace(' ', '', $state)),
                        TextInput::make('reseller_email_address')->email() // Reseller Email address (required)
                            ->required()
                            // ->default('provisioning@buroserv.com.au')
                            ->label('Reseller Email')
                            ->maxLength(50)
                    	    ->afterStateUpdated(function ($state, callable $set) {
					        // Update Site Email when Reseller Email is manually changed
						        $set('contact_email', $state);
							})
                            ->columnSpan(3),

                        // Reseller Customer Details
                        Placeholder::make('customer_details')
                            ->label(new HtmlString('<h1>Reseller Customer Details</h1>'))

                            ->columnSpan(12),
                        TextInput::make('customer_name') // Reseller's Customer Name
                            ->label('Customer Name')
                            ->helperText('No apostrophes or single quotes allowed.')
                            ->tel()
                            ->telRegex('/^[^\'\"]*$/')
                            ->maxLength(40)
                            ->columnSpan(3),
                        TextInput::make('customer_reference')
                            ->label('Customer Reference')
                            ->default(fn () => $this->buroflowReference)
                            ->reactive()
                            ->alphaDash()
                            ->maxLength(40)
                            ->columnSpan(2),
                        TextInput::make('site_name') // Site Name
                            ->label('Site Name')
                            ->maxLength(40)
                            ->columnSpan(3),
                    ])
                    ->columns(12),
                Wizard\Step::make('account_details')
                    ->label('Account Details')
                    ->icon('polaris-minor-customers-filled')
                    ->hidden(fn (): bool => !$this->show_retail_area)
                    ->columns(1)
                    ->schema([
                        Grid::make()
                            ->hidden(fn (Closure $get): bool => !$this->show_retail_area)
                            ->schema([
                                Forms\Components\Radio::make('existing_or_new_customer')
                                ->label('Search Existing Retail Account or New Retail Account ?')
                                ->options([
                                    'existing' => 'Existing Account',
                                    'new' => 'New Account'
                                ])
                                ->default('existing')
                                ->reactive()
                                ->afterStateUpdated(fn ($state) => $this->onExistingOrNewCustomer($state))
                                ->inline(),
                                Grid::make(2)
                                    ->hidden(fn (Closure $get): bool => $this->show_new_customer)
                                    ->schema([
                                        Grid::make()
                                        ->schema([
                                            Forms\Components\Select::make('customer_id')
                                                ->label("Retail Account")
                                                ->required()
                                                ->hintColor('primary')
                                                ->disablePlaceholderSelection()
                                                ->reactive()
                                                ->afterStateUpdated(fn ($state, callable $set) => $this->onRetailCustomerSelectChange($state, $set))
                                                ->searchable()
                                                ->getSearchResultsUsing(fn (string $search) => $this->loadSellcommUsers($search ?: 'buroserv'))
                                         ]),
                                    Grid::make()
                                        ->schema([
                                            Forms\Components\TextInput::make('retail_account_name')
                                                ->label('Account Name')
                                                ->disabled()
                                                ->extraAttributes([
                                                    'class' => 'bg-gray-200 text-gray-500',
                                                ])
                                                ->hidden(fn (Closure $get): bool => !$this->show_retail_account_name),

                                            Forms\Components\TextInput::make('retail_account_address_details')
                                                ->label('Account Address')
                                                ->disabled()
                                                ->extraAttributes([
                                                    'class' => 'bg-gray-200 text-gray-500',
                                                ])
                                                ->hidden(fn (Closure $get): bool => !$this->show_retail_account_name),
                                        ]),
                                    ])->columns(2),

                                Grid::make(2)
                                    ->hidden(fn (Closure $get): bool => !$this->show_new_customer)
                                    ->schema([
                                        Grid::make()
                                        ->columns(4)
                                        ->schema([
                                            Forms\Components\Select::make('customer_type')
                                                ->label("Type")
                                                ->default('Individual')
                                                ->columns(4)
                                                ->reactive()
                                                ->required()
                                                ->afterStateUpdated(fn ($state) => $this->onCustomerTypeChange($state))
                                                ->options([
                                                    'Corporation' => 'Business',
                                                    'Individual' => 'Residential',
                                            ]),
                                        ]),

                                        Fieldset::make('Corporate Details')
                                            ->columns(4)
                                            ->hidden(fn (Closure $get): bool => !$this->show_abn)
                                            ->schema([

                                            Forms\Components\TextInput::make('abn')
                                            ->label("ABN")
                                            ->required(fn (Closure $get): bool => $this->show_abn)
                                            ->autofocus()
                                            ->hidden(fn (Closure $get): bool => !$this->show_abn)
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('business_name')
                                            ->label("Name")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('business_trading_name')
                                            ->label("Trading Name")
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('business_email')
                                            ->label('Email')
                                            ->email()
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\Select::make('credit_control_plan_id')
                                            ->label("Credit Control Plan")
                                            ->searchable()
                                            ->afterStateUpdated(fn ($state) => $this->onCreditControlPlanSelectChange($state))
                                            ->options(function () {
                                                return  $this->listCreditControlPlans($this->select_reseller_to_costcentre);
                                            }),
                                        Forms\Components\TextInput::make('select_reseller_to_costcentre')
                                            ->label("Credit Control Plan Name")
                                            ->required(fn (Closure $get): bool => $get('show_create_costcentre_area') == true)
                                            ->autofocus()
                                            ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                            ->columnSpan(1),
                                        ]),
                                        Fieldset::make('Customer Details')
                                            ->label('Customer Details')
                                            ->hidden(fn (Closure $get): bool => $this->show_abn)
                                            ->columns(4)
                                            ->schema([
                                                Forms\Components\Select::make('title')
                                                    ->label("Title")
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
                                                    ->default('male')
                                                    ->options([
                                                        'Female' => 'Female',
                                                        'Male' => 'Male',
                                                        'Other' =>'Other',
                                                    ]),
                                                Forms\Components\TextInput::make('email')
                                                    ->label('Email')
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
                                                ->required()
                                                ->autofocus()
                                                ->columnSpan(1),
                                                Forms\Components\DatePicker::make('date_of_birth')
                                                    ->label('Date of Birth')
                                                    ->displayFormat('d-m-Y')
                                                    ->required(),
                                                Forms\Components\Select::make('credit_control_plan_id')
                                                    ->label("Credit Control Plan")
                                                    ->default('default')
                                                    ->searchable()
                                                    ->afterStateUpdated(fn ($state) => $this->onCreditControlPlanSelectChange($state))
                                                    ->options(function () {
                                                        return  $this->listCreditControlPlans($this->select_reseller_to_costcentre);
                                                    }),
                                                Forms\Components\TextInput::make('credit_control_plan_name')
                                                    ->label("Credit Control Plan Name")
                                                    ->required()
                                                    ->autofocus()
                                                    ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                                    ->columnSpan(1),

                                            ]),

                                        Fieldset::make('Contact Details')
                                            ->label('Contact Details')
                                            ->hidden(fn (Closure $get): bool => !$this->show_abn)
                                            ->columns(4)
                                            ->schema([
                                                Forms\Components\Select::make('title')
                                                    ->label("Title")
                                                    // ->required()
                                                    // ->default('basic')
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
                                                // ->required()
                                                ->autofocus()
                                                ->columnSpan(1),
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
                                                    ->default('male')
                                                    ->options([
                                                        'Female' => 'Female',
                                                        'Male' => 'Male',
                                                        'Other' =>'Other',
                                                    ]),
                                                Forms\Components\TextInput::make('email')
                                                    ->label('Email')
                                                    ->email()
                                                    ->required()
                                                    // ->regex('/^.+@.+$/i')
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
                                                ->columnSpan(1),
                                                Forms\Components\DatePicker::make('date_of_birth')
                                                    ->label('Date of Birth')
                                                    ->displayFormat('d-m-Y')
                                                    ->required(),
                                            ]),
                                        Fieldset::make('Street Address')
                                            ->label('Street Address')
                                            ->schema([
                                                Forms\Components\Select::make('unit_type')
                                                ->label("Unit Type")
                                                ->options([
                                                    'APT' => 'APARTMENT',
                                                    'ATC' => 'ATCO PORTABLE DWELLING',
                                                    'BS' => 'BARRACKS',
                                                    'B' => 'BASEMENT',
                                                    'BAY' => 'BAY',
                                                    'BT' => 'BERTH',
                                                    'BLK' => 'BLOCK',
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
                                                ])
                                                ->searchable(),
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
                                                ->required(),

                                                Forms\Components\TextInput::make('city')
                                                    ->label("Suburb")
                                                    ->required()
                                                    ->autofocus()
                                                    ->columnSpan(1),
                                                Forms\Components\Select::make('address_state')
                                                    ->label("State")
                                                    ->autofocus()
                                                    ->columnSpan(1)
                                                    ->options([
                                                        'ACT' => 'Australian Capital Territory',
                                                        'NSW' => 'New South Wales',
                                                        'NT' => 'Northern Territory',
                                                        'QLD' => 'Queensland',
                                                        'SA' => 'South Australia',
                                                        'TAS' => 'Tasmania',
                                                        'VIC' => 'Victoria',
                                                        'WA' => 'Western Australia',

                                                    ])
                                                    ->searchable()
                                                    ->required(),
                                                Forms\Components\TextInput::make('postal_code')
                                                    ->label("Post Code")
                                                    ->required()
                                                    ->autofocus()
                                                    ->columnSpan(1)
                                                    ->maxLength(4)
                                                    ->minLength(4)
                                                    ->rules(['regex:/^\d{4}$/'])
                                                    ->inputMode('numeric')
                                                    ->placeholder('Enter 4-digit Post Code'),
                                                Forms\Components\TextInput::make('country')
                                                    ->label("Country")
                                                    ->required()
                                                    ->disabled()
                                                    ->default('AUSTRALIA')
                                                    ->autofocus()
                                                    ->columnSpan(1),
                                                Forms\Components\Toggle::make('is_billing')
                                                    ->label("Set As Billing Address")
                                                    ->default(true)
                                                    ->reactive()
                                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                                        $this->isBilling($state);

                                                        if ($state) {
                                                            $set('billing_address_line_one', $get('street_no'));
                                                            $set('billing_address_line_two', $get('street_name'));
                                                            $set('billing_address_postal_code', $get('postal_code'));
                                                            $set('billing_address_city', $get('city'));
                                                            $set('billing_address_state', $get('address_state'));
                                                            $set('billing_address_country', $get('country'));
                                                        } else {
                                                            $set('billing_address_line_one', '');
                                                            $set('billing_address_line_two', '');
                                                            $set('billing_address_postal_code', '');
                                                            $set('billing_address_city', '');
                                                            $set('billing_address_state', '');
                                                            $set('billing_address_country', $get('country'));
                                                        }
                                                    })
                                                    ->inline(false),
                                                ])
                                            ->columns(4),
                                    Fieldset::make('Billing Address')
                                        ->hidden(fn (): bool => $this->is_hide_billing)
                                        ->schema([
                                            Grid::make()
                                                ->columns(4)
                                                ->schema([
                                                    Forms\Components\TextInput::make('billing_address_line_one')
                                                        ->label('Address Line One')
                                                        ->required()
                                                        ->columnSpan(1),

                                                    Forms\Components\TextInput::make('billing_address_line_two')
                                                        ->label('Address Line Two')
                                                        ->columnSpan(1),

                                                    Forms\Components\TextInput::make('billing_address_city')
                                                        ->label('Suburb')
                                                        ->required()
                                                        ->columnSpan(1),

                                                    Forms\Components\Select::make('billing_address_state')
                                                        ->label('State')
                                                        ->options([
                                                            'ACT' => 'Australian Capital Territory',
                                                            'NSW' => 'New South Wales',
                                                            'NT'  => 'Northern Territory',
                                                            'QLD' => 'Queensland',
                                                            'SA'  => 'South Australia',
                                                            'TAS' => 'Tasmania',
                                                            'VIC' => 'Victoria',
                                                            'WA'  => 'Western Australia',
                                                        ])
                                                        ->searchable()
                                                        ->required()
                                                        ->columnSpan(1),

                                                    Forms\Components\TextInput::make('billing_address_postal_code')
                                                        ->label('Post Code')
                                                        ->required()
                                                        ->maxLength(4)
                                                        ->minLength(4)
                                                        ->rules(['regex:/^\d{4}$/'])
                                                        ->inputMode('numeric')
                                                        ->placeholder('Enter 4-digit Post Code')
                                                        ->columnSpan(1),

                                                    Forms\Components\TextInput::make('billing_address_country')
                                                        ->label('Country')
                                                        ->default('AUSTRALIA')
                                                        ->disabled()
                                                        ->required()
                                                        ->columnSpan(1),
                                                ]),
                                        ]),
                                    ])->columns(2),
                                ])
                        ]),

                // Order Details -- second page of the form
                Wizard\Step::make('Order Details')
                    ->icon('heroicon-o-clipboard')
                    ->schema([
                        // Placeholder::make('nbnTransfer')
                        //     ->label(new HtmlString('&nbsp;'))
                        //     ->content(new HtmlString('<h1 class="text-3xl font-semibold leading-tight" style="color:red">NBN Transfers</h1>'))
                        //     ->columnSpan(2),
                        // Choose between NBN Transfers or New Orders
                        Select::make('ordersType')
     						->label(new HtmlString('<strong>Order Type</strong>'))
    						->options([
        						'1' => 'New Order',
        						'0' => 'Transfer Order',
    						])
    						->default('0')
    						->required()
    						->reactive()
							->inlineLabel()
							->extraAttributes([
        						'style' => 'font-size: 14px;'
    						])
							// Cast  when sending data to backend
    					->dehydrateStateUsing(fn ($state) => (bool) $state)
                        ->afterStateUpdated(function ($state, callable $set, $get) {
                            // Check if selected_radius_ip is null and set it if needed ny reserving that ip
                            if($this->selected_radius_ip == null)
                            {
                                $this->selected_radius_ip = $this->radiusIP($get('service_type'));
                            }

                            $this->ordersType = $state ==='1';
                            // Reset the 'infrastructureId' and 'portId' when toggle state changes
                            $set('infrastructureId', null);
                            $set('portId', null);

                            // Show or hide radius details based on ordersType state
                            $set('show_radius',true); // Assuming you want to hide this toggle when ordersType is true
                            $set('rad_user', true ? $this->buroflowReference : null);
                            $set('rad_pass', true ? $this->radius_password : null);
                            $set('rad_ip', true ? $this->selected_radius_ip->ip_address : null);
                            $set('radiusIP_id', true ? $this->selected_radius_ip->id : null);
                            $set('ims_user', true ? null : $this->ims_user);

                            // Trigger the loading of filtered options for 'infrastructureId'
                            $this->loadFilteredOptions();
                        })
                        ->columnSpan(4),
                        // Placeholder::make('nbnNewOrders')
                        //     ->label(new HtmlString('&nbsp;'))
                        //     ->content(new HtmlString('<h1 class="text-3xl font-semibold leading-tight" style="color:green">New Orders</h1>'))
                        //     ->columnSpan(3),
                        Placeholder::make('typeOrder')
                            ->hidden(fn () => $this->ordersType)
                            ->label('')
                            ->content(new HtmlString('<div style="margin:auto; width:fit-content;" class="text-3xl font-semibold leading-tight"><h1 style="color:red">NBN Service Transfer</h1></div>'))
                            // ->reactive()
                            ->columnSpanFull(),
                        Placeholder::make('typeOrder')
                            ->hidden(fn () => !$this->ordersType)
                            ->label('')
                            ->content(new HtmlString('<div style="margin:auto; width:fit-content;" class="text-3xl font-semibold leading-tight"><h1 style="color:green">NEW ORDER</h1></div>'))
                            // ->reactive()
                            ->columnSpanFull(),

                        // Qntrl Layout ID
                        Hidden::make('layout_id')
                            ->required()
                            ->default($this->ordersType ? '1399000001421041' : '1399000000082001' ) // NBN Transfer Layout ID : NBN New Orders Layout ID
                            ->disabled(),

                        // Qntrl Customer Authority date
                        Hidden::make('creation_date')
                            ->default( Date('Y-m-d\TH:i:sO') )
                            ->label('customer_auth_date')
                            ->disabled(),
                        // Unit Number
                        Hidden::make('unitNumber')
                            ->default(
                                data_get($this->sq->raw, 'addressDetails.unitNumber')
                            )
                            ->label('unitNumber')
                            ->disabled(),
                        // Street Number
                        Hidden::make('streetNumber')
                            ->default(
                                data_get($this->sq->raw, 'addressDetails.streetNumber')
                            )
                            ->label('streetNumber')
                            ->disabled(),
                        // Street Name
                        Hidden::make('street')
                            ->default(
                                data_get($this->sq->raw, 'addressDetails.street')
                            )
                            ->label('street')
                            ->disabled(),
                        // Suburb
                        Hidden::make('suburb')
                            ->default(
                                data_get($this->sq->raw, 'addressDetails.suburb')
                            )
                            ->label('suburb')
                            ->disabled(),
                        // State
                        Hidden::make('state')
                            ->default(
                                // data_get($this->sq->raw, 'addressDetails.state')
                                $this->filterStateAU()
                            )
                            ->label('state')
                            ->disabled(),
                        // Post Code
                        Hidden::make('postcode')
                            ->default(
                                data_get($this->sq->raw, 'addressDetails.postcode')
                            )
                            ->label('postcode')
                            ->disabled(),

                        // Location ID, Infrastructure and Port Select, and Technology Type.
                        // Location ID
                        TextInput::make('locationId')->required()
                            ->default(
                                data_get($this->sq->raw, 'locationId')
                            )
                            ->label('locationId')
                            ->disabled()
                            ->columnSpan(3),
                        // Technology Type
                        TextInput::make('technologyType')->required()
                            ->default(
                                $this->technologyType()
                            )
                            ->label('technologyType')
                            ->disabled()
                            ->columnSpan(3),
                        Hidden::make('access_type')
                            ->default( $this->accessType() )
                            ->disabled(),

                        // Infrastructure
                        Select::make('infrastructureId') // NBN Transfers
                            ->hidden(fn () => $this->ordersType)
                            ->required(fn () => !$this->ordersType)
                            ->label('Infrastructure Id')
                            ->options(
                                $this->getFilteredCPI()
                            )
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set, $get) {
								$this->populateInstallationOptions($state, $set);
								$infrastructures = data_get($this->sq->raw, 'infrastructures', []);
								$selectedInfra = $infrastructures[$state] ?? null;
								if ($selectedInfra) {
									if(Str::startsWith($selectedInfra['infrastructureId'], 'CPI')) {
										$portProvider = data_get($selectedInfra, 'referencedData.serviceProviderName', null);
										$set('port_provider', $portProvider ? strtolower($portProvider) : null);
                                    	$set('portId', '000');
									}
								}
							})
                            ->placeholder("Select infrastructure")
                            ->columnSpan(4),
	  
                        Select::make('infrastructureId') // NBN New Orders
                            ->hidden(fn () => !$this->ordersType)
                            ->label('Infrastructure Id')
                            ->options(
                                $this->getNewCPI()
                            )
                    		->required(fn () => count($this->getNewCPI()) > 0)
                            ->reactive()
                            ->AfterStateUpdated(function ($state, callable $set) {
								$this->populateInstallationOptions($state, $set);
                                $test = data_get($this->sq->raw, 'infrastructures.*.infrastructureId');
                                $first = $test[0] ?? null;
                                if ($first != Str::startsWith($first, 'NTD'))
                                {
                                    $set('portId', '000');
                                }
                            })
                    		->helperText(fn ($get) => 
						        $get('infrastructureId') === 'order_additional_cpi' && !empty($this->additionalCpiFee)
						        ?  new HtmlString("<span class='text-red-600'>Additional NTD/CPI Fee : $" . $this->additionalCpiFee . "</span>")
						        : null
						    )
                            ->placeholder("Select infrastructure")
                            ->columnSpan(4),

                        Select::make('ntdType')
                            ->label('NTD Type')
                            ->required()
                            ->options(function () {
                                $ntds = data_get($this->sq->raw, 'generationTwoNtds', []);
                                $options = [];
                        
                                foreach ($ntds as $ntd) {
                                    $name = $ntd['name']; // e.g., "1_PORT" or "4_PORT_RESIDENTIAL"
                                    $type = $ntd['ntdType']; // "1_PORT" or "4_PORT"
                                    $planTypes = $ntd['ntdPlanTypes'] ?? [];
                                    $installationFee = 0;
                        
                                    // Get installation fee if exists
                                    if (isset($ntd['fees']['tc4'][0]['oneTimeCharge']['amount'])) {
                                        $installationFee = $ntd['fees']['tc4'][0]['oneTimeCharge']['amount'];
                                    }
                        
                                    // Format the display label like your screenshot
                                    $label = $type; // base type
                                    if (!empty($planTypes)) {
                                        $label .= ' - ' . implode(', ', $planTypes);
                                    }
                        
                                    if ($installationFee > 0) {
                                        $label .= ' + $' . number_format($installationFee, 2);
                                    }
                        
                                    $options[$name] = $label;
                                }
                        
                                return $options;
                            })
                            ->reactive()
                            ->visible(function ($get) {
                                $infraId = $get('infrastructureId');
                        
                                // Only show if infraId matches AND there are NTDs
                                $ntds = data_get($this->sq->raw, 'generationTwoNtds', []);
                                return in_array($infraId, ['order_additional_cpi', 'order_new_NTD'])
                                    && !empty($ntds);
                            })
                            ->placeholder('Select NTD Type')
                            ->columnSpan(4), 

                         // Installation Type
						Select::make('installationType')
							->label('NTD Installation Type')
							->options(fn (Closure $get) => $get('installationTypeOptions') ?? [])
							->required(fn (Closure $get) => !empty($get('installationTypeOptions')) || $this->ordersType === true)
							->searchable()
							->reactive()
                    		->helperText(fn (Closure $get) => 
							    $get('installationType') === 'nbn-tech' && $get('technicianFee')
							        ? new HtmlString("<span class='text-red-600'>Technician Fee: $" . $get('technicianFee') . "</span>")
							        : null
							)
                    		->afterStateUpdated(function ($state, Closure $set, Closure $get) {
								if ($state === 'nbn-tech') {
									$infraId = $get('infrastructureId');
									$infrastructureId = data_get($this->sq->raw, "infrastructures.{$infraId}.infrastructureId");
								
									$infrastructure = collect(data_get($this->sq->raw, 'infrastructures'))
										->firstWhere('infrastructureId', $infrastructureId);
								
									if ($infrastructure) {
									    $nbnTech = collect($infrastructure['installationOptions'] ?? [])
									        ->firstWhere('option', 'nbn-tech');

									    if ($nbnTech && !empty($nbnTech['fees']['tc4'])) {
									        // Look for the fee with name "NBN_TECHNICIAN_FOR_INSTALL"
									        $techFee = collect($nbnTech['fees']['tc4'])
									            ->firstWhere('name', 'NBN_TECHNICIAN_FOR_INSTALL');

									        if ($techFee) {
									            $fee = data_get($techFee, 'oneTimeCharge.amount');
									            if ($fee) {
									                $set('technicianFee', $fee); // e.g. "150.00"
									            }
									        }
									    }
									}
								} else {
									$set('technicianFee', null);
								}
							})
							->hidden(fn (Closure $get) => empty($get('installationTypeOptions')) || $this->ordersType === false)
							->columnSpan(4),

							// Hidden field to store options
						Hidden::make('installationTypeOptions'),
						Hidden::make('additionalCpiFee')
						    ->default(fn ($get) => $get('infrastructureId') === 'order_additional_cpi' ? $this->additionalCpiFee : null)
						    ->reactive()
						    ->dehydrated()
						    ->afterStateUpdated(function ($state) {
							        $this->additionalCpiFee = $state; // keep in sync
    						  }),
						Hidden::make('technicianFee')
                    		->visible(fn (Closure $get) => $get('installationType') === 'nbn-tech' && $get('technicianFee') > 0),
                    	
						// // Technician Fee
						// TextInput::make('technicianFee')
						//     ->label('Technician Fee')
						//     ->disabled()
						//     ->visible(fn (Closure $get) => $get('installationType') === 'nbn-tech' && $get('technicianFee') > 0)
						//     ->columnSpan(2),
                        ViewField::make('portId')
                    		->required(fn () => !$this->ordersType) // NBN Transfers
                            ->label('portId')
                            ->view('superloop.orders.components.port-select')
                            ->hidden(fn () => $this->ordersType)
                    		->afterStateUpdated(function ($state, callable $set, $get) {
                                $infrastructureId = $get('infrastructureId');
                                $selectedPortId = $state;

                                $ports = data_get($this->sq->raw, "infrastructures.{$infrastructureId}.ntdPorts", []);

                                $providerName = collect($ports)
                                    ->firstWhere('portId', $selectedPortId)['referencedData']['serviceProviderName'] ?? null;

                                $set('port_provider', $providerName ? strtolower($providerName) : null);
                            })
                            ->columnSpan(12),
                        ViewField::make('portId') // NBN New Orders
                    		->required(function ($get){
                                if (!$this->ordersType) {
                                    return false;
                                }
								$index = $get('infrastructureId');
				        		$label = data_get($this->sq->raw, "infrastructures.{$index}.infrastructureId");
					 			return Str::startsWith($label, 'NTD');
					 		})
                            ->label('portId')
                            ->view('superloop.orders.components.new-port-select')
                            ->hidden(fn () => !$this->ordersType)
                            ->columnSpan(12),

                        // Add Toggle
                        Toggle::make('show_radius')
                            ->label('Add Radius Details')
                            ->disabled(fn (callable $get) => $get('service_type') === 'IPOE')
                    		->default(true)   
                            ->reactive()
                            ->requiredWith(['rad_user', 'ims_user', 'rad_pass', 'rad_ip', 'radiusIP_id'])
                            ->afterStateUpdated(function ($state, callable $set, $get) {
                                // Check if selected_radius_ip is null and set it if needed ny reserving that ip
                                if ($this->selected_radius_ip == null) {
                                
                                    $this->selected_radius_ip = $this->radiusIP($get('service_type'));
                                }
						
                                // Set values based on state
                                $set('rad_user', $state ? $this->buroflowReference : null);
                                $set('ims_user', $state ? null : $this->ims_user);
                                $set('rad_pass', $state ? $this->radius_password : null);
                                $set('rad_ip', $state ? $this->selected_radius_ip->ip_address : null);
                                $set('radiusIP_id', $state ? $this->selected_radius_ip->id : null);
                            })
                            ->columnSpan(12),

                        // IMS Username: only required when radius is OFF (original logic) — adjust if needed
                        TextInput::make('ims_user')
                            ->label('IMS Username')
                            ->required(fn (Closure $get) => ! $get('show_radius') && $get('service_type') !== 'IPOE')
                            ->hidden(fn (Closure $get): bool => $get('service_type') === 'IPOE' || $get('show_radius') === true)
                            ->columnSpan(4),

                        // Radius Username: required when show_radius is true AND not IPOE
                        TextInput::make('rad_user')
                            ->label('Radius Username')
                    		->default(fn() => $this->buroflowReference)
                            ->required(fn (Closure $get) => $get('show_radius') && $get('service_type') !== 'IPOE')
                            ->hidden(fn (Closure $get): bool => $get('show_radius') === false || $get('service_type') === 'IPOE')
                            ->columnSpan(3),

                        // Realm: same conditional requirement as rad_user
                        Select::make('realm')
                            ->label('Realm')
                            ->default('@nbn.buroserv.com.au')
                            ->required(fn (Closure $get) => $get('show_radius') && $get('service_type') !== 'IPOE')
                            ->options(function () {
                                if (!$this->resellerId) {
                                    return [];
                                }
								// dd($this->resellerId);
                                $resellerModel = Reseller::on('tenant')
                                    ->where('reseller_id', $this->resellerId)
                                    ->first();
								// dd($resellerModel->associated_realm);
                                if (!$resellerModel || empty($resellerModel->associated_realm)) {
                                    return [];
                                }

                                $associatedRealms = explode('|', $resellerModel->associated_realm);

                                return realm::on('mysql')
                                    ->whereIn('realm_id', $associatedRealms)
                                    ->pluck('realm_name', 'realm_name');
                            })
                            ->searchable()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $this->realm = $state ?? null;

                                if ($this->realm) {
                                    $realmModel = realm::on('mysql')->where('realm_name', $this->realm)->first();
                                    $this->realmId = $realmModel ? $realmModel->realm_id : null;
                                } else {
                                    $this->realmId = null;
                                }

                                $set('realmId', $this->realmId);
                            })
                            ->columnSpan(3)
                            ->hidden(fn (Closure $get): bool => $get('show_radius') === false || $get('service_type') === 'IPOE'),

                        Hidden::make('realmId')
                            ->default(57),

                        // Radius Password
                        TextInput::make('rad_pass')
                            ->label('Radius Password')
                            ->required(fn (Closure $get) => $get('show_radius') && $get('service_type') !== 'IPOE')
		  					->default(fn() => $this->radius_password)
                            ->hidden(fn (Closure $get): bool => $get('show_radius') === false || $get('service_type') === 'IPOE')
		
                            ->columnSpan(2),

                        // Radius IP Address
                        TextInput::make('rad_ip')
                            ->label('Radius IP')
                            ->required(fn (Closure $get) => $get('show_radius'))
		  					->default(fn() => $this->selected_radius_ip?->ip_address)
                            ->hidden(fn (Closure $get): bool => $get('show_radius') === false)
							->disabled()		  
                            ->columnSpan(2),
                        // Radius IP table id
                        Hidden::make('radiusIP_id')
                            ->dehydrated(true),
                    	 Fieldset::make('NTD Delivery Details')
								->reactive()
								->schema([
									TextInput::make('ntdName')
										->label('Recipients Name')
                                		->required()
										->columnSpan(2),

									TextInput::make('ntdPhoneNumber')
										->label('Recipients Phone Number')
                                		->required()
                                		->rules(['required','regex:/^\S*$/','not_regex:/^1300\d{6}$/','regex:/^\d{10}$/'])
										->columnSpan(2),

									TextInput::make('ntdBusinessName')
										->label('Business Name')
										->columnSpan(2),

									TextInput::make('ntdAddressLine1')
										->label('Address Line 1')
                                		->required(fn ($get) => !$get('ntdSameAddressDelivery'))
										->columnSpan(3)
										->visible(fn ($get) => !$get('ntdSameAddressDelivery')),

									TextInput::make('ntdAddressLine2')
										->label('Address Line 2')
                                		->required(fn ($get) => !$get('ntdSameAddressDelivery'))
										->columnSpan(3)
										->visible(fn ($get) => !$get('ntdSameAddressDelivery')),

									TextInput::make('ntdSuburb')
										->label('Suburb')
                                		->required(fn ($get) => !$get('ntdSameAddressDelivery'))
										->columnSpan(2)
										->visible(fn ($get) => !$get('ntdSameAddressDelivery')),

									TextInput::make('ntdPostcode')
										->label('Postcode')
                                		->required(fn ($get) => !$get('ntdSameAddressDelivery'))
										->columnSpan(2)
										->visible(fn ($get) => !$get('ntdSameAddressDelivery')),

									Select::make('ntdState')
										->label('State')
                                		->required(fn ($get) => !$get('ntdSameAddressDelivery'))
										->options([
											'QLD' => 'QLD',
											'NSW' => 'NSW',
											'VIC' => 'VIC',
											'WA'  => 'WA',
											'SA'  => 'SA',
											'TAS' => 'TAS',
											'NT'  => 'NT',
											'ACT' => 'ACT',
										])
										->columnSpan(2)
										->visible(fn ($get) => !$get('ntdSameAddressDelivery')),

									Checkbox::make('ntdAuthorityToLeave')
										->label('Authority to Leave')
										->columnSpan(2),

									Textarea::make('ntdDeliveryInstructions')
										->label('Delivery Instructions')
										->columnSpan(4),

									Toggle::make('ntdSameAddressDelivery')
										->label('Same Address as Order')
										->default(true)
										->columnSpan(2),
								])
								->columns(12)
								->visible(fn ($get) => $get('installationType') === 'nbn-dispatch'),
                    ])->columns(12),
                Wizard\Step::make('Delivery Details')
                    ->icon('heroicon-o-truck')
                    ->schema([ 
                        // Select NBN Speed and Contract Term
                        // NBN SPEED
                        Select::make('nbn_speed')
                        ->required()
                        ->label('NBN Speeds')
                        ->options(function (callable $get) {
                            return $this->getPlanOptions($get('service_type'), $get('port_provider'), $this->ordersType, $get('infrastructureId'), $get('ntdType'));
                        })
                        ->afterStateUpdated(function (callable $set, $state, $get) {

                            // Clear previous contract and package details
                            $set('contract_term', null);
                            $set('wholesale_package_id', null);
                            $set('wholesale_plan', null);
                            $set('wholesale_price', null);
                            $set('wholesale_package_option_id', null);
                            $set('retail_package_id', null);
                            $set('retail_plan', null);
                            $set('retail_price', null);
                            $set('retail_package_option_id', null);

                            if ($state === null) {
                                $set('service_provider', null);
                                return;
                            }

                            // Get service details
                            $serviceType = $get('service_type');
                            $serviceClass = $this->sq->raw['serviceClass'] ?? null;
                            $SuperloopserviceClass = [1, 2, 5, 11, 12, 21, 22, 23, 31, 32, 33];


                            if ($serviceType === 'PPPOE' && in_array((int) $serviceClass, $SuperloopserviceClass)) {
                                $set('service_provider', 'superloop');
                                return;
                            }
                            // Handle default speed case
                            if ($get('service_type') === 'PPPOE' && $state === '12Mbps/1Mbps') {
                                $set('service_provider', 'aapt');
                                return;
                            }

                            if ($get('service_type') === 'PPPOE' && $this->ordersType == true) {
                            
                                if (in_array((int) $serviceClass, [24,34])) {
                                    $set('service_provider', 'superloop');
                                    return;
                                }
                                $nbnReseller = NbnReseller::on('mysql')->where('reseller_id', $this->resellerId)->first();

                                if ($nbnReseller && !$nbnReseller->default && $nbnReseller->reseller_conf) {
                                    $aaptSpeeds = $nbnReseller->aapt_speeds ?? [];
                                    $superloopSpeeds = $nbnReseller->superloop_speeds ?? [];

                                    if (in_array($state, $aaptSpeeds)) {
                                        $set('service_provider', 'aapt');
                                    } elseif (in_array($state, $superloopSpeeds)) {
                                        $set('service_provider', 'superloop');
                                    } else {
                                        $set('service_provider', null);
                                    }
                                } else {
                                    $speed = NBNSpeeds::on('mysql')->find($state);

                                    if ($speed) {
                                        if ($speed->aapt) {
                                            $set('service_provider', 'aapt');
                                        } elseif ($speed->superloop) {
                                            $set('service_provider', 'superloop');
                                        } else {
                                            $set('service_provider', null);
                                        }
                                    } else {
                                        $set('service_provider', null);
                                    }
                                }
                            } elseif ($get('service_type') === 'PPPOE' && $this->ordersType == false) {
                                if ($get('port_provider') === 'superloop (australia) pty ltd') {
                                    $set('service_provider', 'aapt');
                                } elseif ($get('port_provider') === 'aapt limited') {
                                    $set('service_provider', 'superloop');
                                } else {
                                    $nbnReseller = NbnReseller::on('mysql')->where('reseller_id', $this->resellerId)->first();

                                    if ($nbnReseller && !$nbnReseller->default && $nbnReseller->reseller_conf) {
                                        $aaptSpeeds = $nbnReseller->aapt_speeds ?? [];
                                        $superloopSpeeds = $nbnReseller->superloop_speeds ?? [];

                                        if (in_array($state, $aaptSpeeds)) {
                                            $set('service_provider', 'aapt');
                                        } elseif (in_array($state, $superloopSpeeds)) {
                                            $set('service_provider', 'superloop');
                                        } else {
                                            $set('service_provider', null);
                                        }
                                    } else {
                                        $speed = NBNSpeeds::on('mysql')->find($state);

                                        if ($speed) {
                                            if ($speed->aapt) {
                                                $set('service_provider', 'aapt');
                                            } elseif ($speed->superloop) {
                                                $set('service_provider', 'superloop');
                                            } else {
                                                $set('service_provider', null);
                                            }
                                        } else {
                                            $set('service_provider', null);
                                        }
                                    }
                                }
                            } elseif ($get('service_type') === 'IPOE') {
                                $set('service_provider', 'superloop');
                            }

                            // Resolve selected SQ speed
                            $availableProducts = $this->sq->raw['availableProducts']['tc4']['options'] ?? [];

                            $plan = $this->resolvePlan(
                                $state,
                                $availableProducts
                            );

                            $planName = $plan['plan_name'] ?? null;
                            $speedMbps = $plan['speed_mbps'] ?? null;

                            $set('plan_name', $planName);
                            $set('speed_mbps', $speedMbps);

                            if (!$planName) {
                                return;
                            }

                            // Get reseller ID
                            $resellerId = $get('resellerId') ?? $this->resellerId;

                            if (!$resellerId) {
                                return;
                            }

                            // Get available contract terms
                            $contractTerms = $this->getContractTermOptions(
                                $state,
                                $resellerId
                            );

                            // Select 0 months by default when available
                            if (array_key_exists(0, $contractTerms)) {

                                $contractTerm = 0;

                                $set('contract_term', $contractTerm);

                                $this->loadPackageDetails(
                                    $set,
                                    $state,
                                    $resellerId,
                                    $contractTerm
                                );

                            } elseif (count($contractTerms) === 1) {

                                // Select the only available contract term
                                $contractTerm = array_key_first($contractTerms);

                                $set('contract_term', $contractTerm);

                                $this->loadPackageDetails(
                                    $set,
                                    $state,
                                    $resellerId,
                                    $contractTerm
                                );
                            }
                        })
                        ->reactive()
                        ->visible(fn (callable $get) => filled($get('service_type')))
                        ->columnSpan(2),
                        Hidden::make('service_provider')
                            ->required()
                            ->dehydrated(),                                
                        Hidden::make('service_restoration_sla')
                            ->default('Standard'),
                        TextInput::make('contact_name')
                            ->label('Site Contact Name')
                            ->columnSpan(2)
                            ->required(fn ($get) => $get('service_provider') === 'superloop')
                            ->hidden(fn ($get) => $get('service_provider') !== 'superloop')
                            ->maxLength(40)
                            ->rule('max:40')
                            ->validationAttribute('Site Name')
                            ->helperText('Site Name must be 0–40 characters only.'),
                                
                        // Only show for SUPERLOOP
                        TextInput::make('contact_email')
                            ->label('Site Email')
                            ->columnSpan(2)
                            ->required(fn ($get) => $get('service_provider') === 'superloop')
                            ->hidden(fn ($get) => $get('service_provider') !== 'superloop'),

                        // Only show for SUPERLOOP
                        TextInput::make('contact_phone')
                            ->label('Site Phone')
                            ->columnSpan(2)
                            ->rules(['required','regex:/^\S*$/','not_regex:/^1300\d{6}$/','regex:/^\d{10}$/','not_regex:/^61/'])
                            ->required(fn ($get) => $get('service_provider') === 'superloop')
                            ->hidden(fn ($get) => $get('service_provider') !== 'superloop'),

                        // Contract Term
                        Select::make('contract_term')
                            ->label('Contract Term')
                            ->options(function (callable $get) {

                                $speed = $get('nbn_speed');
                                $resellerId = $get('resellerId') ?? $this->resellerId;

                                return $this->getContractTermOptions(
                                    $speed,
                                    $resellerId
                                );
                            })
                            ->reactive()
                            ->afterStateUpdated(function (callable $set, callable $get, $state) {

                                // Get selected speed and reseller
                                $speed = $get('nbn_speed');
                                $resellerId = $get('resellerId') ?? $this->resellerId;

                                // Load package details for selected contract term
                                $this->loadPackageDetails(
                                    $set,
                                    $speed,
                                    $resellerId,
                                    $state
                                );
                            })
                            ->visible(fn (callable $get) =>filled($get('nbn_speed')))
                            ->columnSpan(2),

                        Hidden::make('retail_billing')
                            ->required(fn (callable $get) =>
        						$get('retail_billing') === 'yes'
    						)
                            ->dehydrated(),

                        Hidden::make('wholesale_package_option_id')
                            ->required()
                            ->dehydrated(),

                        Hidden::make('retail_package_option_id')
                            ->required(fn (callable $get) =>
        						$get('retail_billing') === 'yes'
    						)
                            ->dehydrated(),

                        Hidden::make('wholesale_package_id')
                            ->required()
                            ->dehydrated(),

                        Hidden::make('retail_package_id')
                            ->required(fn (callable $get) =>
        						$get('retail_billing') === 'yes'
    						)
                            ->dehydrated(),

                        Hidden::make('retail_install_fee')
                            // ->required()
                            ->dehydrated(),
                            
                        Hidden::make('wholesale_install_fee')
                            // ->required()
                            ->dehydrated(),

                        Card::make()
                            ->schema([
                                TextInput::make('wholesale_plan')
                                    ->label('Wholesale Plan')
                                    ->disabled()
                                    ->dehydrated()
                                    ->visible(fn (callable $get) =>
                                        filled($get('nbn_speed')) &&
                                        filled($get('contract_term'))
                                    )
                            		->required()
                                    ->columnSpan(2),

                                TextInput::make('wholesale_price')
                                    ->label('Wholesale Price (Excl. GST)')
                                    ->disabled()
                                    ->dehydrated()
                                    ->visible(fn (callable $get) =>
                                        filled($get('nbn_speed')) &&
                                        filled($get('contract_term'))
                                    )
                            		->required()
                                    ->columnSpan(2),
                            ])
                    		->visible(fn (callable $get) =>
                                        filled($get('nbn_speed')) &&
                                        filled($get('contract_term'))
                                    )
                            ->columns(4)
                            ->columnSpanFull(),

                        Card::make()
                            ->schema([
                                TextInput::make('retail_plan')
                                    ->label('Retail Plan')
                                    ->disabled()
                                    ->dehydrated()
                                    ->visible(fn (callable $get) =>
                                        filled($get('nbn_speed')) &&
                                        $get('retail_billing') === 'yes' &&
                                        filled($get('contract_term'))
                                    )
                            		->required(fn (callable $get) =>
        								$get('retail_billing') === 'yes'
    								)
                                    ->columnSpan(3),

                                TextInput::make('retail_price')
                                    ->label('Retail Price (Excl. GST)')
                                    ->disabled()
                                    ->dehydrated()
                                    ->visible(fn (callable $get) =>
                                        filled($get('nbn_speed')) &&
                                        $get('retail_billing') === 'yes' &&
                                        filled($get('contract_term'))
                                    )
                            		->required(fn (callable $get) =>
        								$get('retail_billing') === 'yes'
    								)
                                    ->columnSpan(3),

                                TextInput::make('mrc')
                                    ->label('MRC (Excl. GST)')
                                    ->placeholder('0.00')
                                    ->maxLength(40)
                                    ->reactive()
                                    ->helperText('Retail Override MRC')
                                    ->visible(fn (callable $get) =>
                                        filled($get('nbn_speed')) &&
                                        $get('retail_billing') === 'yes' &&
                                        filled($get('contract_term'))
                                    )
                                    ->columnSpan(3),

                                TextInput::make('install_fee')
                                    ->label('Install Fee (Excl. GST)')
                                    ->placeholder('0.00')
                                    ->maxLength(40)
                                    ->reactive()
                                    ->helperText('Retail Override Installation Fee')
                                    ->visible(fn (callable $get) =>
                                        filled($get('nbn_speed')) &&
                                        $get('retail_billing') === 'yes' &&
                                        filled($get('contract_term')) &&
                                        $get('retail_install_fee') != 0
                                    )
                                    ->columnSpan(3),
                            ])
                    		->visible(fn (callable $get) =>
                                        filled($get('nbn_speed')) &&
                                        $get('retail_billing') === 'yes' &&
                                        filled($get('contract_term'))
                                    )
                            ->columns(12)
                            ->columnSpanFull(),

                       Checkbox::make('skip_billing')
                            ->label('Skip Billing')
                            ->visible(fn (callable $get) =>
                                filled($get('nbn_speed')) &&
                                filled($get('contract_term'))
                            )
                            ->columnSpan(2),

                        // Only show for AAPT
                        DateTimePicker::make('duedate')
                            ->format('Y-m-d\TH:i:sO')
                            ->label('Connection Date')
                            ->minDate(today())
                            ->maxDate(now()->addMonth(1))
                            ->default(now())
                            ->columnSpan(3),                            

                        Hidden::make('aggregationMethod')
                            ->default('L2TP'),
                        hidden::make('port_provider'), 

                        TextInput::make('avc_id')
                            ->label('AVC ID')
                            ->columnSpan(3)
                            ->required(fn () => !$this->ordersType)
                            ->hidden(fn () => $this->ordersType)
                            ->rule('regex:/^AVC\d{12}$/')
                            ->reactive()
                            // Reset previous validation when user changes AVC ID
                            ->afterStateUpdated(function ($state, callable $set) {
                                $set('avc_validation_message', null);
                            })
                            ->helperText(
                                fn ($get) => new HtmlString(
                                    '<span style="color: ' .
                                    (
                                        !$get('avc_validation_message')
                                            ? '#6b7280' // Ash/gray - default message
                                            : (
                                                $get('avc_validation_message') === 'AVC ID Matched'
                                                    ? '#16a34a' // Green
                                                    : '#dc2626' // Red
                                            )
                                    ) .
                                    '; font-weight: 500;">' .
                                    e(
                                        $get('avc_validation_message')
                                            ?: 'Must start with "AVC" followed by 12 digits, e.g., AVC123456789012'
                                    ) .
                                    '</span>'
                                )
                            ),
                        Placeholder::make('validate_avc_button')
                            ->label('')
                            ->content(
                                fn () => new HtmlString('
                                    <button
                                        type="button"
                                        wire:click="validateAvcFromButton"
                                        wire:loading.attr="disabled"
                                        wire:target="validateAvcFromButton"
                                        style="
                                            margin-top: 28px;
                                            display: inline-flex;
                                            align-items: center;
                                            justify-content: center;
                                            gap: 6px;
                                            height: 42px;
                                            padding: 0 16px;
                                            border-radius: 6px;
                                            border: 1px solid #2563eb;
                                            background-color: #2563eb;
                                            color: #ffffff;
                                            font-size: 14px;
                                            font-weight: 500;
                                            cursor: pointer;
                                            white-space: nowrap;
                                        "
                                    >
                                        <span
                                            wire:loading.remove
                                            wire:target="validateAvcFromButton"
                                        >
                                            Validate AVC
                                        </span>

                                        <span
                                            wire:loading
                                            wire:target="validateAvcFromButton"
                                        >
                                            Validating...
                                        </span>
                                    </button>
                                ')
                            )
                            ->hidden(fn () => $this->ordersType)
                            ->columnSpan(1),

                        Hidden::make('avc_validation_message')
                            ->default(null),                           
                    ])
                    ->columns(12)
            ])->submitAction(new HtmlString($this->loadingButton()))
        ];
    }

    protected function getFormStatePath(): string
    {
        return 'data';
    }

    public function render()
    {
        return view('livewire.superloop.orders.create');
    }

    private function loadingButton($label = "Submit", $loadingLabel = "Loading", $colour = "indigo")
    {
		return "
        <div>
        <button id='submitButton' class='inline-flex btn {$colour}' wire:loading.attr=\"disabled\" type=\"submit\" onclick=\"disableElement()\" id=\"btnClick\">
        <span wire:loading.remove>{$label}</span>
        <span wire:loading>{$loadingLabel}
        <x-loader class='inline-flex h-4 ml-3 align-middle'></x-loader>
        </span>
        </button>
        <div class='mt-2 text-red-500'>Please click the submit button once.</div>
        </div>";
    }

    public function submit()
    {
    	$formState = $this->form->getState();
    
        if (!$this->ordersType) {
            $state = $this->form->getState();

            if (($state['avc_validation_message'] ?? null) !== 'AVC ID Matched') {

                $this->validateAvcFromButton();

                // Get the updated form state after validation
                $state = $this->form->getState();

                if (($state['avc_validation_message'] ?? null) !== 'AVC ID Matched') {
                    Notification::make()
                        ->title('Invalid AVC ID')
                        ->body('Please validate the AVC ID before submitting the form.')
                        ->danger()
                        ->send();

                    return; // Stop submission
                }
            }
        }
    	
		try {           

            // Selcomm customer create
            if (isset($formState['existing_or_new_customer'])) {
                if ($formState['existing_or_new_customer'] === 'new') {

                    // Prepare full street address
                    if (empty($this->unit_type) && empty($this->unit_no)) {
                        $address_line_1 = $formState['street_no'] . ' '
                            . $formState['street_name'] . ' '
                            . $formState['street_type'];
                    } else {
                        $address_line_1 = $this->unit_type . ' '
                            . $this->unit_no . ', '
                            . $formState['street_no'] . ' '
                            . $formState['street_name'] . ' '
                            . $formState['street_type'];
                    }

                    $formState['retail_account_address_details'] =
                        $address_line_1 . ', '
                        . $formState['city'] . ', '
                        . $formState['address_state'] . ' '
                        . $formState['postal_code'];

                    $formState['retail_account_name'] = trim(
                        ($formState['title'] ?? '') . ' '
                        . ($formState['first_name'] ?? '') . ' '
                        . ($formState['last_name'] ?? '')
                    );

                    $customer_id = 0;
                
                    // Log failure and continue processing
                    $logAccountCreationError = function ($response) use ($formState) {
                        $traceLog = new NbnSelcommTraceLog();
                        $traceLog->is_bu = true;
                        $traceLog->contact_code = '';
                        $traceLog->order_id = $formState['buroflow_reference'] ?? null;
                        $traceLog->action_type = 'nbn_bu_account create_error';
                        $traceLog->response = json_encode($response);
                        $traceLog->save();
                    };

                    $refresh_token_response = $this->selcommBURefreshToken();

                    if (($refresh_token_response['success'] ?? 0) == 1) {

                        $access_token_response = $this->selcommBUAccessToken(
                            $refresh_token_response['body']
                        );

                        if (($access_token_response['success'] ?? 0) == 1) {

                            $selcomResponse = $this->selcommAccountCreate(
                                $access_token_response['body'],
                                $formState
                            );

                            if (!empty($selcomResponse['customer_id'])) {
                                $customer_id = $selcomResponse['customer_id'];
                            } else {
                                $logAccountCreationError($selcomResponse);
                            }

                        } else {
                            $logAccountCreationError($access_token_response);
                        }

                    } else {
                        $logAccountCreationError($refresh_token_response);
                    }

                } else {
                    $customer_id = $formState['customer_id'] ?? 0;
                }
            } else {
                $customer_id = 0;
            }

            $formState['customer_id'] = $customer_id;

            // Remove hidden Unicode characters from phone-related fields
            $unicodePattern = '/[\x{202A}-\x{202E}\x{2066}-\x{2069}\x{200E}\x{200F}]/u';
            $fieldsToClean = ['reseller_phone', 'ntdPhoneNumber', 'contact_phone'];

            foreach ($fieldsToClean as $field) {
                if (!empty($formState[$field])) {
                    
                    $formState[$field] = preg_replace($unicodePattern, '', $formState[$field]);
                    $formState[$field] = trim($formState[$field]);
                }
            }
            if($formState['infrastructureId'] == "order_additional_cpi"){
                $formState['additionalCpiFee'] = $this->additionalCpiFee;
            }

            if (in_array($formState['service_provider'], ['superloop', 'aapt'])) {

                $this->dispatchBrowserEvent('disable-button');

                $index = $formState['infrastructureId'];
                $label = data_get($this->sq->raw, "infrastructures.{$index}.infrastructureId");
                $formState['infrastructureId'] = $label;

                // Current ISP
                $isp = data_get($this->sq->raw, "infrastructures.{$index}");
                $serviceProviderIndex = $formState['portId'] - 1;

                $formState['ntdId'] = null;
                $formState['cpiId'] = null;
                $providerName = '';

                if (Str::startsWith($formState['infrastructureId'], "NTD")) {
                    $formState['ntdId'] = $formState['infrastructureId'];
                    $providerName = data_get($isp, "ntdPorts.{$serviceProviderIndex}.referencedData.serviceProviderName");
                } 
                elseif (Str::startsWith($formState['infrastructureId'], "CPI")) {
                    $formState['cpiId'] = $formState['infrastructureId'];
                    $providerName = data_get($isp, "referencedData.serviceProviderName");
                }

                $formState['serviceProviderName'] = $providerName ?? '';

                $radiusService = app(CreateRadiusService::class);

                // Only one controller
                $request = new QntrlController();
                $data = $request->store($formState, $this->sq, $radiusService);
            }
    	} catch (\Throwable $e) {

            // Log unexpected errors
            Log::error('NBN Order Submission Failed', [
                'buroflow_reference' => $formState['buroflow_reference'] ?? null,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            Notification::make()
                ->title('Order Submission Failed')
                ->body('An unexpected error occurred while processing the order. Please try again or contact support.')
                ->danger()
                ->persistent()
                ->send();

            return;
        }

    }

    protected function getProductOptions()
    {
        $plans = isset($this->sq) ? data_get($this->sq->raw, 'availableProducts.*.options') : [];
        $options = [];
        foreach (Arr::flatten($plans) as $key => $plan) {
            $options[$plan] = $plan;
        }
        return $options ?? [];
    }

    protected function getPlanOptions($serviceType, $portProvider, $ordersType, $infrastructureId, $ntdType)
    {   
        $raw = $this->sq->raw;
        $apiOptions = [];
    
        /**
         * Build API options depending on infrastructureId
         */
        if (is_null($infrastructureId) || $infrastructureId === 'order_additional_cpi' || $infrastructureId === 'order_new_NTD') {
        	if(!empty($raw['firstOrAdditionalNtdPlans'])){
            	$plans = collect($raw['firstOrAdditionalNtdPlans'] ?? []);

            	// Filter plans by NTD type if provided
            	if ($ntdType !== null) {
                	$plans = $plans->filter(function ($plan) use ($ntdType) {
                    	return in_array($ntdType, $plan['ntdOptions'] ?? []);
                	});
            	}
        
            	$apiOptions = $plans->pluck('name')->unique()->toArray();
            }else{
                     $apiOptions = collect($raw['availableProducts']['tc4']['options'] ?? [])
                    ->unique()
                    ->toArray();
            }
        } else {
            // Case 2: Use generationOneNtdPlans (fallback to generationTwoNtdPlans)
            $apiOptions = collect($raw['generationOneNtdPlans'] ?? [])
                ->pluck('name')
                ->unique()
                ->toArray();
    
            if (empty($apiOptions)) {
                $apiOptions = collect($raw['generationTwoNtdPlans'] ?? [])
                    ->pluck('name')
                    ->unique()
                    ->toArray();
            }
    
            // Final fallback to availableProducts options
            if (empty($apiOptions)) {
                $apiOptions = collect($raw['availableProducts']['tc4']['options'] ?? [])
                    ->unique()
                    ->toArray();
            }
        }
    
        // Normalize formats like "25/5" into "25Mbps/5Mbps"
        $apiOptions = collect($apiOptions)
            ->map(function ($label) {
                if (preg_match('/(\d+)\s*\/\s*(\d+)/', $label, $m)) {
                    return "{$m[1]}Mbps/{$m[2]}Mbps";
                }
                return $label;
            })
            ->unique()
            ->toArray();

        // Add default "12Mbps/1Mbps" for PPPOE only (except for AAPT)
        if (
            $serviceType === 'PPPOE' &&
            strtolower(trim($portProvider)) !== 'aapt limited' &&
            !in_array('12Mbps/1Mbps', $apiOptions) && 
        	($this->resellerId == 292 || $this->resellerId == 249)
        ) {
            $apiOptions[] = '12Mbps/1Mbps';
        }

        // If port provider is AAPT, remove "12Mbps/1Mbps"
        if (strtolower(trim($portProvider)) === 'aapt limited') {
            $apiOptions = array_filter($apiOptions, fn($speed) => $speed !== '12Mbps/1Mbps');
        }

        $nbnReseller = NbnReseller::on('mysql')->where('reseller_id', $this->resellerId)->first();
        $serviceClass = $this->sq->raw['serviceClass'] ?? null;
        $SuperloopserviceClass = [1, 2, 5, 11, 12, 21, 22, 23, 24, 31, 32, 33, 34];

        // New installation case: restrict to superloop only
        if ($serviceType === 'PPPOE' && in_array((int) $serviceClass, $SuperloopserviceClass)) {

            return NBNSpeeds::on('mysql')
                // ->where('superloop', true)
                ->where('speed', '!=', '12Mbps/1Mbps')
                ->whereIn('speed', $apiOptions)
                ->orderByRaw("CAST(SUBSTRING_INDEX(speed, 'Mbps', 1) AS UNSIGNED) ASC")  
   			 	->orderByRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(speed, '/', -1), 'Mbps', 1) AS UNSIGNED) ASC")
                ->pluck('speed', 'id')
                ->toArray();
        }

        if ($ordersType == false && $serviceType === 'PPPOE') {
            if ($portProvider == 'superloop (australia) pty ltd') {
                if ($nbnReseller) {
                    return NBNSpeeds::on('mysql')
                        ->whereIn('speed', $apiOptions)
                		->orderByRaw("CAST(SUBSTRING_INDEX(speed, 'Mbps', 1) AS UNSIGNED) ASC")  
   			 			->orderByRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(speed, '/', -1), 'Mbps', 1) AS UNSIGNED) ASC")
                        ->pluck('speed', 'id')
                        ->toArray();
                }
            } elseif ($portProvider == 'aapt limited') {
                if ($nbnReseller) {
                    return NBNSpeeds::on('mysql')
                        ->whereIn('speed', $apiOptions)
                		->orderByRaw("CAST(SUBSTRING_INDEX(speed, 'Mbps', 1) AS UNSIGNED) ASC")  
   			 			->orderByRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(speed, '/', -1), 'Mbps', 1) AS UNSIGNED) ASC")
                        ->pluck('speed', 'id')
                        ->toArray();
                }
            }
        }

        // Default case: return all speeds matching API options
        return NBNSpeeds::on('mysql')
            ->whereIn('speed', $apiOptions)
            ->orderByRaw("CAST(SUBSTRING_INDEX(speed, 'Mbps', 1) AS UNSIGNED) ASC")  
   			->orderByRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(speed, '/', -1), 'Mbps', 1) AS UNSIGNED) ASC")
            ->pluck('speed', 'id')
            ->toArray();
    }



    protected function technologyType()
    {
        $type = isset($this->sq) ? data_get($this->sq->raw, 'technologyType') : [];
        switch($type)
        {
            case 'FTTP':
                return 'NFAS';
                break;
            case 'FTTN':
                return 'NCAS';
                break;
            case 'FTTC':
                return 'NCAS';
                break;
            case 'FTTB':
                return 'NCAS';
                break;
            case 'HFC':
                return 'NHAS';
                break;
            case 'FW':
                return 'NWAS';
                break;
        }
    }

    protected function accessType()
    {
        $type = isset($this->sq) ? data_get($this->sq->raw, 'technologyType') : [];
    }


    protected function radiusIP($service_type)
    {
		   
        $query = RadiusIP::on('mysql')
            ->where('buroflow_reference', '')
            ->whereNull('status');
    
        if ($service_type === 'IPOE') {
            $query->where('ipoe', true);
        } elseif ($service_type === 'PPPOE') {
            $query->where('pppoe', true);
        }
    
        $this->radiusIP_data = $query->first();
    

        if ($this->radiusIP_data) {
            $this->radiusIP_data->status = 'Reserved';
            $this->radiusIP_data->save();
        }
    
        if(!empty($this->radiusIP_data)){
        	return $this->radiusIP_data;
        }else{
            \Filament\Notifications\Notification::make()
            	->warning()
                ->title('IP addresses are exhausted')
                ->body('No available IP addresses for the selected service type.')
                ->send();
        }
    }

    protected function getPorts()
    {
        $ports = isset($this->sq) ? data_get($this->sq->raw, 'infrastructures.*.ntdPorts') : [];

        $options = [];
        foreach (Arr::flatten($ports) as $key => $port) {
            $options[$port] = $port;
        }

        return $options ?? [];
        // return $ports;
    }

    protected function getFilteredCPI()
    {
        $infrastructures = data_get($this->sq->raw, 'infrastructures');

        $filterCriteria = function ($item) {
            // Check if "infrastructureId" starts with "CPI"
            if (str_starts_with($item['infrastructureId'], 'CPI')) {
                // Check if "serviceStatus" is NULL or "referencedData.serviceProviderName" is "AAPT Limited"
                if ($item['serviceStatus'] === NULL || $item['serviceStatus'] === "Line Not In Use" ) {
                    return false;
                }
            }

            // Return true for non-"CPI" arrays or "CPI" arrays that passed the filtering criteria
            return true;
        };

        $filteredArray = Arr::where($infrastructures, $filterCriteria);

        $options = [];
        foreach ($filteredArray as $key => $item) {
             $infrastructureId = $item['infrastructureId'];
        	$status = data_get($item, 'serviceStatus') ?? '';

        	// Concatenate ID and status
        	$options[$key] = $infrastructureId . ' - ' . $status;
        }

        return $options;
    }

    protected function getNewCPI()
    {
        $infrastructures = data_get($this->sq->raw, 'infrastructures');
		$infraInstallOptions = data_get($this->sq->raw, 'infrastructureInstallationOptions', []);
        $filterCriteria = function ($item) {
        	// Always include if recommended = true
        	if (!empty($item['recommended']) && $item['recommended'] === true) {
            	return true;
        	}
            // Check if "infrastructureId" starts with "CPI"
            if (str_starts_with($item['infrastructureId'], 'CPI')) {
                // Check if "serviceStatus" is NULL or "referencedData.serviceProviderName" is "AAPT Limited"
                if ($item['serviceStatus'] === "Line In Use" ) {
                    return false;
                }
            }

            // Return true for non-"CPI" arrays or "CPI" arrays that passed the filtering criteria
            return true;
        };

        $filteredArray = Arr::where($infrastructures, $filterCriteria);

         $options = [];
        foreach ($filteredArray as $key => $item) {
            $infrastructureId = $item['infrastructureId'];
            $status = data_get($item, 'serviceStatus') ?? '';
			// Show "(Recommended)" only if true
        	$recommendedText = !empty($item['recommended']) && $item['recommended'] === true
            	? ' (Recommended)'
            	: '';

        	$options[$key] = "{$infrastructureId} - {$status}{$recommendedText}";

        }
		if (!empty($infrastructures) && !empty($infraInstallOptions)) {
    	    $fee = data_get($infraInstallOptions, '0.fees.tc4.0.oneTimeCharge.amount');
        	$options['order_additional_cpi'] = 'Order Additional NTD/CPI';
        	$this->additionalCpiFee = $fee;
    	}
    	if (empty($infrastructures) && !empty($infraInstallOptions)) {
    	$options['order_new_NTD'] = 'Order New NTD/CPI';
    	}
        return $options;
    }

    public function loadFilteredOptions()
    {
        if ($this->ordersType) {
            $this->infrastructureOptions = $this->getNewCPI();
        } else {
            $this->infrastructureOptions = $this->getFilteredCPI();
        }
    }

    protected function filterStateAU()
    {
        $auState = isset($this->sq) ? data_get($this->sq->raw, 'addressDetails.state') : [];
        switch($auState)
        {
            case 'Australian Capital Territory':
                return 'ACT';
                break;

            case 'New South Wales':
                return 'NSW';
                break;

            case 'Northern Territory':
                return 'NT';
                break;

            case 'Queensland':
                return 'QLD';
                break;

            case 'South Australia':
                return 'SA';
                break;

            case 'Tasmania':
                return 'TAS';
                break;

            case 'Victoria':
                return 'VIC';
                break;

            case 'Western Australia':
                return 'WA';
                break;
        }
    }

    public function populateInstallationOptions($infrastructureIndex, callable $set)
    {
        // 1. Get the infrastructure ID at the given index
        $infrastructureId = data_get($this->sq->raw, "infrastructures.{$infrastructureIndex}.infrastructureId");

        if (!$infrastructureId) {
            $set('installationTypeOptions', []);
            $set('installationType', null);
            return [];
        }

        // 2. Find the full infrastructure object by ID
        $infrastructure = collect(data_get($this->sq->raw, 'infrastructures'))
                            ->firstWhere('infrastructureId', $infrastructureId);

        if (!$infrastructure) {
            $set('installationTypeOptions', []);
            $set('installationType', null);
            return [];
        }

        // 3. Define human-friendly labels for each option
        $labels = [
            'nbn-no-action' => 'No Action Required - NTD on Premises',
            'nbn-tech'      => 'nbn Technician Required',
            'nbn-dispatch'  => 'nbn Self Installation',
        ];

        // 4. Map only available options in this infrastructure
        $optionNames = collect($infrastructure['installationOptions'] ?? [])
            ->pluck('option')
            ->mapWithKeys(fn ($opt) => [$opt => $labels[$opt] ?? ucfirst(str_replace('-', ' ', $opt))])
            ->toArray();

        // 5. Update form state
        $set('installationTypeOptions', $optionNames);
        $set('installationType', null);
    // dd($optionNames);
        return $optionNames;
    }
    public function validateAvcFromButton()
    {
        $data = $this->form->getState();

        $avcId = $data['avc_id'] ?? null;

        // Clear previous validation message
        $data['avc_validation_message'] = null;

        // Validate AVC format
        if (!preg_match('/^AVC\d{12}$/', $avcId ?? '')) {

            $data['avc_validation_message'] =
                'Please enter a valid AVC ID. Example: AVC123456789012';

            $this->form->fill($data);

            return;
        }

        try {

            $message = $this->validateAVC();

            $data['avc_validation_message'] = $message;

        } catch (\Exception $e) {

            $data['avc_validation_message'] =
                $e->getMessage();
        }

        // Update form state
        $this->form->fill($data);
    }

    private function resolvePlan(string $nbnSpeedId, array $availableProducts): ?array
    {
        $speed = NBNSpeeds::on('mysql')->find($nbnSpeedId);
    
        if (!$speed || !$speed->speed) {
            return null;
        }
    
        $planName = $speed->speed;
        $formattedSpeed = null;
    
        // Extract speeds like "25/10"
        if (preg_match('/(\d+)\s*Mbps\s*\/\s*(\d+)\s*Mbps/i', $planName, $matches)) {
            $formattedSpeed = "{$matches[1]}mbps/{$matches[2]}mbps";
    
            // Optional: match the plan name from available products
            if (!empty($availableProducts)) {
                foreach ($availableProducts as $option) {
                    if (strpos($option, "{$matches[1]}/{$matches[2]}") !== false) {
                        $planName = $option; // use matched product name
                        break;
                    }
                }
            }
        }
    
        return [
            'plan_name' => $planName,
            'speed_mbps' => $formattedSpeed,
        ];
    } 
    public function getContractTermOptions($speed, $resellerId = null)
    {
        if ($speed === null) {
            return [];
        }

        $resellerId = $resellerId ?? $this->resellerId;

        if ($resellerId === null) {
            return [];
        }

        // Resolve selected NBN speed
        $availableProducts = $this->sq->raw['availableProducts']['tc4']['options'] ?? [];

        $plan = $this->resolvePlan(
            $speed,
            $availableProducts
        );

        $planName = $plan['plan_name'] ?? null;
        $speedMbps = $plan['speed_mbps'] ?? null;

        $this->plan_name = $planName;
        $this->speed_mbps = $speedMbps;

        if (!$planName) {
            return [];
        }

        // Get available contract terms
        $wholesalePackageOptions = NbnWholesalePackageOption::on('mysql')
            ->where('sq_speed', $planName)
            ->where('reseller_id', $resellerId)
            ->whereNotNull('contract_term')
            ->orderBy('contract_term')
            ->get();

        $contractTerms = [];

        foreach ($wholesalePackageOptions as $packageOption) {

            // Get contract term from database
            $contractTerm = (int) $packageOption->contract_term;

            // Format contract term label
            $contractTerms[$contractTerm] = $contractTerm === 0
                ? '0 Months'
                : $contractTerm . ' Months';
        }

        return $contractTerms;
    }

    protected function loadPackageDetails( callable $set, $speed, $resellerId, $contractTerm) {
        // Clear existing package details
        $set('wholesale_package_id', null);
        $set('wholesale_plan', null);
        $set('wholesale_price', null);
        $set('wholesale_package_option_id', null);

        $set('retail_package_id', null);
        $set('retail_plan', null);
        $set('retail_price', null);
        $set('retail_package_option_id', null);
	    $set('install_fee', null);
        $set('mrc', null);

        if ($speed === null || $resellerId === null || $contractTerm === null ) {
            return;
        }

        // Resolve selected SQ speed
        $availableProducts = $this->sq->raw['availableProducts']['tc4']['options'] ?? [];

        $plan = $this->resolvePlan(
            $speed,
            $availableProducts
        );

        $planName = $plan['plan_name'] ?? null;
        $speedMbps = $plan['speed_mbps'] ?? null;

        $set('plan_name', $planName);
        $set('speed_mbps', $speedMbps);

        if (!$planName) {
            return;
        }

        // Get exact wholesale package option
        $wholesalePackageOption = NbnWholesalePackageOption::on('mysql')
            ->where('sq_speed', $planName)
            ->where('reseller_id', $resellerId)
            ->where('contract_term', (int) $contractTerm)
            ->where('status','active')
            ->first();

        if ($wholesalePackageOption) {

            // Get wholesale package
            $wholesalePackage = NbnWholesalePackage::on('mysql')
                ->where('id', $wholesalePackageOption->wholesale_package_id)
                ->where('status','active')
                ->first();

            $set(
                'wholesale_plan',
                $wholesalePackageOption->wholesale_package_option_name
            );

            $set(
                'wholesale_package_option_id',
                $wholesalePackageOption->id
            );

            $set(
                'wholesale_package_id',
                $wholesalePackage?->id
            );

            $set(
                'wholesale_price',
                $wholesalePackageOption->price
            );

            $set(
                'wholesale_install_fee',
                $wholesalePackageOption?->installation_fee
            );
        }

        // Get retail package option
        $retailPackageOption = NbnRetailPackageOption::on('mysql')
            ->where('sq_speed', $planName)
            ->where('reseller_id', $resellerId)
            ->where('contract_term', (int) $contractTerm)
            ->where('status','active')
            ->first();

        if ($retailPackageOption) {

            // Get retail package
            $retailPackage = NbnRetailPackage::on('mysql')
                ->where('id', $retailPackageOption->retail_package_id)
                ->where('status','active')
                ->first();

            $set(
                'retail_plan',
                $retailPackageOption->retail_package_option_name
            );

            $set(
                'retail_package_option_id',
                $retailPackageOption->id
            );

            $set(
                'retail_package_id',
                $retailPackage?->id
            );

            $set(
                'retail_price',
                $retailPackageOption->price
            );

            $set(
                'retail_install_fee',
                $retailPackageOption?->installation_fee
            );
        }
    }

    public function validateAVC()
    {
        $authService = new AuthTokenService();

        $state = $this->form->getState();

        $avcId = $state['avc_id'] ?? null;
        $portId = $state['portId'] ?? null;
        $locationId = $state['locationId'] ?? null;

        $index = $state['infrastructureId'] ?? null;

        $infrastructureId = data_get(
            $this->sq->raw,
            "infrastructures.{$index}.infrastructureId"
        );
        $avcPattern = '/^AVC\d{12}$/';

        if (!preg_match($avcPattern, $avcId ?? '')) {
            return 'Invalid AVC ID format. It must start with "AVC" followed by 12 digits.';
        }

        if (empty($infrastructureId)) {
            return 'Infrastructure ID is required.';
        }

        if (empty($portId)) {
            return 'Port ID is required.';
        }

        if (empty($locationId)) {
            return 'Location ID is required.';
        }

        $requestData = [
            'sourceType' => 'nbn',
            'technologyType' => 'TC4',
            'avcId' => $avcId,
            'locationId' => $locationId,
        ];

        try {

            $requestID = $this->qualificationRequest(
                $requestData,
                $authService
            );

            if (empty($requestID)) {

                Notification::make()
                    ->title('Error - Connection Timeout')
                    ->danger()
                    ->persistent()
                    ->send();

                return 'Error - Connection Timeout';
            }

            $attempt = 0;
            $maxAttempts = 20;
            $qualifyLocation = null;

            do {

                try {

                    $token = $authService->getToken();

                    if (empty($token['access_token'])) {
                        return 'Unable to obtain API access token.';
                    }

                    $qualifyLocation = Http::timeout(60)
                        ->withHeaders([
                            'Authorization' => 'Bearer ' . $token['access_token'],
                            'X-API-VERSION' => '7',
                            'Content-Type' => 'application/json;charset=UTF-8',
                        ])
                        ->get(
                            'https://360-api.superloop.com/api/connect/qualifications/requests/'
                            . $requestID
                        );

                    if ($qualifyLocation->status() == 200) {

                        $responseData = $qualifyLocation->json();

                        $selectedPort = null;

                        foreach ( $responseData['infrastructures'] ?? [] as $infrastructure ) {

                            if ((string) ($infrastructure['infrastructureId'] ?? '') !== (string) $infrastructureId ) {
                                continue;
                            }
					        // CPI infrastructure: avcIdMatch is at infrastructure level
        					if (str_starts_with((string) $infrastructureId, 'CPI')) {
            					return ($infrastructure['avcIdMatch'] ?? false) === true
                					? "AVC ID Matched"
                					: "AVC ID Not Matched";
        					}
                        
                            foreach ($infrastructure['ntdPorts'] ?? [] as $port ) {
                                if ( (string) ($port['portId'] ?? '') === (string) $portId ) {
                                    $selectedPort = $port;
                                    break;
                                }
                            }

                            break;
                        }

                        if (!$selectedPort) {

                            return "Infrastructure {$infrastructureId}, Port {$portId} was not found.";
                        }

                        if (($selectedPort['avcIdMatch'] ?? false) === true) {

                            return "AVC ID Matched";
                        }

                        return "AVC ID Not Matched";
                    }

                } catch (\Illuminate\Http\Client\RequestException $e) {

                    return 'API Request Failed or Timed Out.';
                }

                $attempt++;

                sleep(2);

            } while (
                $qualifyLocation &&
                $qualifyLocation->status() == 202 &&
                $attempt < $maxAttempts
            );

            if ($attempt >= $maxAttempts) {

                return 'Search Timeout. Please try again.';
            }

        } catch (\Exception $e) {

            return $e->getMessage();
        }

        return 'Unable to validate AVC.';
    }

    public function qualificationRequest($data, $authService)
    {
        $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $authService->getToken()['access_token'],
                'X-API-VERSION' => '6',
                'Content-Type'  => 'application/json;charset=UTF-8',
                'Content-Length' => '90'
            ])
            ->post('https://360-api.superloop.com/api/connect/qualifications/request',$data);

            $location = $response->header('Location');
            $requestID = $location ? basename($location) : null;
            return $requestID;
    }
    // NBN Billing Modifications 
    public function onExistingOrNewCustomer($state)
    {
        if($state != null){
            if($state == "new"){
                $this->show_new_customer = true;
                $this->existing_or_new_customer = "new";
            }else{
                $this->show_new_customer = false;
                $this->existing_or_new_customer = "existing";
            }
        }else{
            $this->is_single_add = false;
        }
    }

    public function onRetailCustomerSelectChange($state, callable $set){
        $refresh_token_response = $this->selcommBURefreshToken();
        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                $account_response = $this->getCustomerFromSelcomm($access_token_response['body'],$state);
                $customer = $account_response['body'];
                $this->select_retail_customer = $customer;
                $this->show_retail_account_name = true;
                if($this->select_retail_customer != null){
                    $this->retail_account_name = $this->select_retail_customer['FirstName']." ".$this->select_retail_customer['Name'];
                    $set('retail_account_name', $this->retail_account_name);
                    $address_line_one = isset($this->select_retail_customer['StreetAddress']['Address1'])? $this->select_retail_customer['StreetAddress']['Address1']: "";
                    $address_line_two = isset($this->select_retail_customer['StreetAddress']['Address2'])? $this->select_retail_customer['StreetAddress']['Address2']: "";
                    $suburb= isset($this->select_retail_customer['StreetAddress']['Suburb'])? $this->select_retail_customer['StreetAddress']['Suburb']: "";
                    $city = isset($this->select_retail_customer['StreetAddress']['City'])? $this->select_retail_customer['StreetAddress']['City']: "";
                    $state = isset($this->select_retail_customer['StreetAddress']['State'])? $this->select_retail_customer['StreetAddress']['State']: "";
                    $post_code = isset($this->select_retail_customer['StreetAddress']['Postcode'])? $this->select_retail_customer['StreetAddress']['Postcode']: "";
                    $this->retail_account_address_details = $address_line_one." ".$address_line_two." ".$suburb." ".$state." ".$post_code;
                    $set('retail_account_address_details', $this->retail_account_address_details);
                
                	//Set billing address
                    $billing_address_line_one = isset($this->select_retail_customer['BillingAddress']['Address1'])? $this->select_retail_customer['BillingAddress']['Address1']: "";
                    $billing_address_line_two = isset($this->select_retail_customer['BillingAddress']['Address2'])? $this->select_retail_customer['BillingAddress']['Address2']: "";
                    $billing_suburb= isset($this->select_retail_customer['BillingAddress']['Suburb'])? $this->select_retail_customer['BillingAddress']['Suburb']: "";
                    $billing_state = isset($this->select_retail_customer['BillingAddress']['State'])? $this->select_retail_customer['BillingAddress']['State']: "";
                    $billing_post_code = isset($this->select_retail_customer['BillingAddress']['Postcode'])? $this->select_retail_customer['BillingAddress']['Postcode']: "";
                    $this->retail_account_billing_address = $billing_address_line_one." ".$billing_address_line_two." ".$billing_suburb." ".$billing_state." ".$billing_post_code;
                	
                    $this->dispatchBrowserEvent('serviceAddressRendered');
                }
                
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
                    return [];
                }
            }
        }

    }

    public function onCustomerTypeChange($state){
        if($state != null){
            if($state == "Corporation"){

                $this->date_of_birth =  "1970-01-01";
                $this->show_abn = true;
                $this->enduser_title_label= "Title";
                $this->enduser_firstname_label= "First Name";
                $this->enduser_lastname_label= "Last Name";
                $this->show_dob = false;
            }else{
                $this->show_abn = false;
                $this->enduser_title_label= "Title";
                $this->enduser_firstname_label= "First Name";
                $this->enduser_lastname_label= "Last Name";
                $this->show_dob = true;
            }
        }
    }

    public function onCreditControlPlanSelectChange($selectedValue) {
        // Find the name associated with the selected value
        $selectedName = $this->credit_control_plan_select_option->get($selectedValue);
        $this->credit_control_plan_name = $selectedName;
    }

    public function listCreditControlPlans($reseller_id){

        $refresh_token_response = $this->selcommBURefreshToken();
        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                $res = $this->selcommBUCredtControlPlanList($access_token_response['body']);
                $data = [];
                foreach($res['body'] as  $item)
                {
                    $a = [];
                    $reseller = Reseller::where('reseller_id', $this->resellerId)->first();

                    if($reseller != null)
                    {
                        if($reseller->tenant_id != 'admin2'){
                            if($reseller->business_unit_code == $item['Id']){
                                $a["Id"] =  $item['Id'];
                                $a['Name'] = $item['Name'];
                                array_push($data,$a);
                            }
                        }else{
                            if($item['Id'] == 'PC' || $item['Id'] == 'PS'  ||  $item['Id'] == 'PT'){
                                $a["Id"] =  $item['Id'];
                                $a['Name'] = $item['Name'];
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

                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/AutoComplete?SearchString='.$search_keyword.'&BusinessUnitCode='.$this->reseller_bu_code.'&SkipRecords=0&TakeRecords=100&api-version=1.0');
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
                'body'=>'refresh token error'
            ];
            return $res;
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
    public function onIsBillingChange($state){
        if($state == true){
            $this->billing_address_line_one = $this->street_no;
            $this->billing_address_line_two = $this->street_name;
            $this->billing_address_postal_code = $this->postal_code;
            $this->billing_address_city = $this->city;
            $this->billing_address_state = $this->address_state;
            $this->billing_address_country = $this->country;
        }else{
            $this->billing_address_line_one = "";
            $this->billing_address_line_two = "";
            $this->billing_address_postal_code = "";
            $this->billing_address_city = "";
            $this->billing_address_state ="";
            $this->billing_address_country = $this->country;
        }

    }

    public function isBilling($state): void
    {
        $this->is_hide_billing = (bool) $state;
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

                $r = $client->request('POST', 'https://api.selcomm.com/authentication/BuroservWH/SelcommUser/'.env('BW_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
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

    public function selcommAccountCreate($access_token,$data){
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
            $state =  $data["address_state"];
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

    	$this->retail_account_billing_address = $billing_address_line_1." ".$billing_address_line_2." ".$city." ".$state." ".$postal_code;

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '. $access_token

        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );

        if($data['customer_type'] == "Individual"){
            $selcommCustomerType = "Person";
        }else{
            $selcommCustomerType = "Corperate";
        }
    
        $reseller = Reseller::where('reseller_id', $this->resellerId)->first();

        $name = $data['last_name'];
        try {
            $body = '{
                "BusinessUnitCode": "'.$reseller->business_unit_code.'",
                "SubTypeId": "IN",
                "StatusId": "ACT",
                "Type": "'.$selcommCustomerType.'",
                "Name": "'.$name.'",
                "FirstName": "'.$data['first_name'].'",
                "Title": "'.$data["title"].'",
                "DateOfBirth": "'.$data["date_of_birth"].'",
                "Gender": "'.$data["gender"].'",
                "TradingName": "'.$data["first_name"].'",
                "BusinessNumber": "69131636836",
                "Email": "'.$data["email"].'",
                "HomePhone": "'.$data["home_phone_number"].'",
                "WorkPhone": "'.$data["current_mobile_number"].'",
                "MobilePhone": "'.$data["work_mobile_number"].'",
                "BillingAddress": {
                    "Address1": "'. $billing_address_line_1.'",
                    "Address2": "'.$billing_address_line_2.'",
                    "Suburb": "'.$city.'",
                    "State": "'.$state.'",
                    "Postcode": "'.$postal_code.'",
                    "CountryCode": "AU"
                },
                "StreetAddress": {
                    "Address1": "'.$address_line_1.'",
                    "Address2": "'.$address_line_2.'",
                    "Suburb": "'.$data["city"].'",
                    "State": "'.$data["state"].'",
                    "Postcode": "'.$data["postal_code"].'",
                    "CountryCode": "AU"
                },
                "IPNDAddress": {
                    "Address1": "' . $address_line_1 . '",
                    "Address2": "' . $address_line_2 . '",
                    "Suburb": "' . $data["city"] . '",
                    "State": "' . $data["state"] . '",
                    "Postcode": "' . $data["postal_code"] . '",
                    "CountryCode": "AU"
                  },
                "PaperBill": false,
                "EmailBill": true,
                "ExcelBill": false,
                "BillingCycleCode": "'.$reseller->bu_billing_cycle.'",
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

                    $cusData = [
                        'customer_id' => $array['Id'],
                        'error' => ''
                    ];
                    return $cusData;

        }catch (\Exception $e) {

            $error_message = 'API call failed';
            if ($e->hasResponse()) {
                $response = json_decode($e->getResponse()->getBody()->getContents(), true);
                $error_message = $response['message'] ?? $error_message;

            }
            $cusData = [
                'customer_id' => 0,
                'error' => $error_message
            ];
            return $cusData;

        }
    }
}
