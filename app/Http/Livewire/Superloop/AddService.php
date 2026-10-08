<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use App\Filament\Resources\QntrlCardResource\Pages\CreateQntrlCard;
use App\Http\Controllers\Api\Auth\QntrlControllerTest;
use App\Http\Controllers\Api\Auth\SuperloopQntrlController;
use App\Http\Integrations\Zoho\Requests\QntrlCreateCardRequest;
use Closure;
use Filament\Forms\Components\Fieldset;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use App\Models\NBNConfigs;
use App\Models\ServiceQualification;
use DateTimeImmutable;
use Filament\Resources\Forms\Components;
use App\Models\IMSRealms;
use App\Models\realm;
use App\Models\Reseller;
use App\Models\NbnOrder;
use App\Models\Tenant;
use App\Models\NBNSpeeds;
use App\Models\User;
use App\Services\TenantService;
use App\Models\RadiusIP;
use App\Models\NBNReseller;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Concerns\InteractsWithForms;
use phpDocumentor\Reflection\Types\Integer;
use phpDocumentor\Reflection\Types\Null_;
use Stancl\Tenancy\TenantManager;
use Illuminate\Support\Facades\Blade;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Filament\Notifications\Notification;

class AddService extends Component implements HasForms
{
    use InteractsWithForms;
  	private const ZOHO_BASE_URL = 'https://orchestly.zoho.com/blueprint/api/buroserv/job';
    public $resellers;
	public $realm;
    public $data;
    public $infrastructureNTD;
    public $infrastructureCPI;
    public $infrastructureOptions;
    public $buroflowReference;
    public $customfield_date1;
    public $customfield_dropdown11;
    public $customfield_dropdown14;
    public $customfield_dropdown20;
    public $customfield_dropdown21;
    public $customfield_dropdown23;
    public $customfield_shorttext10;
    public $customfield_shorttext11;
    public $customfield_shorttext12;
    public $customfield_shorttext13;
    public $customfield_shorttext14;
    public $customfield_shorttext15;
    public $customfield_shorttext20;
    public $customfield_shorttext22;
    public $customfield_shorttext23;
    public $customfield_shorttext24;
    public $customfield_shorttext25;
    public $customfield_shorttext28;
    public $customfield_shorttext3;
    public $customfield_shorttext40;
    public $customfield_shorttext50;
    public $customfield_shorttext52;
    public $customfield_shorttext6;
    public $customfield_shorttext7;
    public $customfield_shorttext8;
    public $customfield_shorttext9;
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
    public $resellerName;
    public $resellerId;
    public $ims_user;
    public $radUser = '';
    protected $radPass = '';
    protected $radIP = '';
    protected $radIPid = '';
    public $contact_name;
    public $contact_email;
    public $contact_phone;
    public $newOrders = false;
    public $ordersType = false;
    public $selected_radius_ip;
    public $address_update;
    public $update_address= false;
	public $service_address;
	public $ticketRef;
	protected $listeners = ['autocompleted'];
	public ?array $realm_data = [];

   	public function mount()
    {
    	if (!tenant() || tenant()->id !== 'admin2') {
        	abort(403, 'Unauthorized');
    	}
    
        $resellers = $this->fetchResellers();
		
        $tenant = Tenant::where('id', 'admin2')->first();
        TenantService::switchToTenant($tenant);
        
        $this->resellers = $resellers;
    	// $this->selected_radius_ip = $this->radiusIP('PPPOE');
    	$this->selected_radius_ip = $this->radiusIPList('PPPOE')->pluck('id')->first();
        $this->buroflowReference = date('ymdhis').'B';
        $this->radius_password = Str::random(8);
        $this->user = Auth::user();
        $this->form->fill();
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

    protected function getFormSchema(): array
    {
        return [
              Wizard::make([
                Wizard\Step::make('Add NBN Service')
                    ->icon('')
                    ->columns(2)
                    ->schema([
                                        // Step 1: Customer Details
                Section::make('Customer Details')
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

						    // Get full IP object instead of just ID
						    $this->selected_radius_ip = $this->radiusIPList($state)->first();

						    $radIp = $this->selected_radius_ip?->ip_address;
						    $radIpId = $this->selected_radius_ip?->id;

                            $set('rad_ip', $radIp);
                            $set('radiusIP_id', $radIpId);

                            if (empty($radIp)) {
                                $set('rad_ip_warning', 'IP addresses are exhausted.');

                                \Filament\Notifications\Notification::make()
                                    ->warning()
                                    ->title('IP addresses are exhausted')
                                    ->body('No available IP addresses for the selected service type.')
                                    ->send();
                            } else {
                                $set('rad_ip_warning', null);
                            }

                            if ($get('service_type') === 'IPOE') {
                                $set('show_radius', true);
                                $set('service_provider', 'superloop');
                            }

                        })
                        ->columnSpan(5),

                        Hidden::make('user')
                            ->default($this->user['name'] ?? null),

                        Hidden::make('user_email')
                            ->default($this->user['email'] ?? null),

                        TextInput::make('customfield_shorttext22')
                            ->label('Buroflow Reference')
						    ->default(fn() => $this->buroflowReference ?? date('ymdhis').'B')
                            ->reactive()
                            ->afterStateUpdated(function (Closure $set, $state) {
                                $set('customer_reference', $state); // keep in sync
                            })
                            ->autofocus()
                            ->maxLength(200)
                            ->disabled()
                            ->columnSpan(2),

                        TextInput::make('customfield_shorttext14')
                            ->required()
                            ->label('Location Id')
                            ->columnSpan(2),

                        // Resellers
                        Select::make('reseller')
                            ->label('Reseller')
                            ->required()
                            ->options(fn () => $this->resellers->pluck('reseller_name', 'reseller_id'))
                            ->searchable()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $this->resellerId = $state ?? null;

                                $resellerModel = \App\Models\Reseller::on('tenant')
                                    ->where('reseller_id', $this->resellerId)
                                    ->first();
								
                                if ($resellerModel) {
                                    $cleanedPhone = preg_replace('/\\s+/', '', $resellerModel->reseller_tel_no ?? '');
									
                                	$associated_realm = $resellerModel->associated_realm ?? '';
									$vars = explode('|', $associated_realm);
									$realm_data = realm::on('mysql')->whereIn('realm_id', $vars)->pluck('realm_name', 'realm_name');
									$this->realm_data = $realm_data->toArray();
                                	$set('realm_options', $this->realm_data);
                                
                                	$set('realm', '@nbn.buroserv.com.au');
                                    $set('resellerId', $this->resellerId);
                                    $set('reseller', $resellerModel->reseller_name ?? null);
                                    $set('customfield_shorttext7', $cleanedPhone);
                                    $set('customfield_shorttext25', $resellerModel->reseller_email_address ?? null);
                                    $set('contact_name', $resellerModel->reseller_name ?? null);
                                    $set('contact_phone', $cleanedPhone);
                                    $set('contact_email', $resellerModel->reseller_email_address ?? null);
                                }
                            })
                            ->columnSpan(6),
						Hidden::make('realm_options')
    						->default([]),
                        Hidden::make('resellerId')
                            ->default(2),

                        Hidden::make('reseller'),

                        // Reseller Phone number
                        TextInput::make('customfield_shorttext7')
                            ->label('Reseller Phone')
                    		->required()
                            ->helperText('Landline area code (02, 03 etc) or mobile (04). No spaces.')
                            ->dehydrateStateUsing(fn ($state) => str_replace(' ', '', $state ?? ''))
                            ->telRegex('((0|[+]61)[2,3,4,7,8]\d{8})|((1300|1800)\d{6})|((13)\d{4})')
                            ->maxLength(12)
                    		->reactive()
                            ->rules(['required', 'regex:/^\S*$/'])
                            ->columnSpan(3),

                        // Reseller Email address (required)
                        TextInput::make('customfield_shorttext25')
                            ->email()
                            ->required()
                    		->reactive()
                            ->label('Reseller Email')
                            ->maxLength(50)
                            ->afterStateUpdated(function ($state, callable $set) {
                                $set('contact_email', $state);
                            })
                            ->columnSpan(3),

                        // Reseller Customer Details placeholder
                        Placeholder::make('customer_details')
                            ->label(new HtmlString('<h1>Reseller Customer Details</h1>'))
                            ->columnSpan(12),

                        // Reseller's Customer Name
                        TextInput::make('customer_name')
                            ->label('Customer Name')
                            ->helperText('No apostrophes or single quotes allowed.')
                            ->tel()
                            ->telRegex('/^[^\'\"]*$/')
                            ->maxLength(40)
                            ->columnSpan(3),

                        TextInput::make('customer_reference')
                            ->label('Customer Reference')
                            ->default($this->buroflowReference)
                            ->reactive()
                            ->alphaDash()
                            ->maxLength(40)
                            ->columnSpan(2),

                        // Retail Account Number
                        TextInput::make('retail_account')
                            ->alphaDash()
                            ->label('Retail Account Number')
                            ->maxLength(40)
                            ->columnSpan(2),

                        // MRC
                        TextInput::make('mrc')
                            ->label('MRC (Ex GST)')
                            ->placeholder('0.00')
                            ->maxLength(40)
                            ->helperText('Retail Monthly Recurring Charge')
                            ->columnSpan(1),

                        // Install Fee
                        TextInput::make('install_fee')
                            ->label('Install Fee $')
                            ->placeholder('0.00')
                            ->maxLength(40)
                            ->helperText('Retail Installation Fee')
                            ->columnSpan(1),

                        // Site Name
                        TextInput::make('site_name')
                            ->label('Site Name')
                            ->maxLength(40)
                            ->columnSpan(3),
                    ])
                    ->columns(12),

                // Step 2: Order Details
                Section::make('Order Details')
                    ->icon('heroicon-o-clipboard')
                    ->schema([                   
                                      
                        // Choose between NBN Transfers or New Orders
                        Select::make('ordersType')
                            ->label('Order Type')
                            ->reactive()
                            ->options([
                                'new' => 'New Order',
                                'transfer' => 'Transfer Order',
                            ])
                            ->default('new')
                            ->afterStateUpdated(function ($state, callable $set, $get) {
                                // Ensure selected radius ip exists if not set
                                if ($this->selected_radius_ip == null) {
                                    // $this->selected_radius_ip = $this->radiusIP($get('service_type'));
                                    $this->selected_radius_ip = $this->radiusIPList($get('service_type'))->pluck('id')->first();
                                }

                                // Use the form value for ordersType
                                $ordersType = $get('ordersType');

                                $set('rad_ip', $ordersType ? $this->selected_radius_ip->ip_address ?? null : null);
                                $set('radiusIP_id', $ordersType ? $this->selected_radius_ip->id ?? null : null);
                            })
                            ->columnSpan(3),
                    
                    	TextInput::make('orderId')
                            ->label('Order ID')
                            ->required()
                            ->columnSpan(3),
                    	
                        TextInput::make('serviceId')
                            ->label('Service ID')
                            ->required()
                            ->columnSpan(3),
                    	
						TextInput::make('avc_id')
                            ->label('AVC ID')
                            ->required()
                            ->columnSpan(2)
                    		->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $this->avc_id = $state ?? null;

                                // Check if this AVC ID is already assigned to an activated service
                                $exists = NbnOrder::on('mysql')
                                    ->where('avc_id', $this->avc_id)
                                    ->where('service_status', 'Activated')
                                    ->exists();

                                if ($exists) {
                                    $set('avc_id_warning', 'This AVC ID is already allocated to an active service.');
                                } else {
                                    $set('avc_id_warning', null);
                                }
                            })
                            ->rule('regex:/^AVC\d{12}$/')
                            ->helperText(fn ($get) => $get('avc_id_warning') ? new HtmlString('<span class="text-red-600">' . e($get('avc_id_warning')) . '</span>') :  'Must start with "AVC" followed by 12 digits, e.g., AVC123456789012'),
                        
                    	TextInput::make('ticketRef')
                            ->label('Ticket Reference')
                            ->columnSpan(3),
                    
                        TextInput::make('svlan')
                            ->label('SVLAN')
                            ->columnSpan(3)
                    		->required(fn (\Closure $get) => $get('service_type') === 'IPOE')
                            ->hidden(fn (\Closure $get) => $get('service_type') !== 'IPOE'),
                    
                    	TextInput::make('cvlan')
                            ->label('CVLAN')
                            ->columnSpan(3)
                    		->required(fn (\Closure $get) => $get('service_type') === 'IPOE')
                            ->hidden(fn (\Closure $get) => $get('service_type') !== 'IPOE'),

                        // Qntrl Customer Authority date
                        Hidden::make('creation_date')
                            ->default(fn () => now()->format('Y-m-d\\TH:i:sO'))
                            ->label('customer_auth_date'),
                        Toggle::make('address_update')
                            ->label("Search Address")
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
                        TextInput::make('service_address')
                            ->columnSpan(7)
                            ->hint('Start typing the address here to auto-complete.')
                            ->placeholder('Start typing here...')
                            ->label('Service Address')
                            ->hidden(fn (Closure $get): bool => $get('update_address') == false)
                            ->autofocus(),

                        Grid::make(12)
                            ->schema([

                                TextInput::make('customfield_shorttext20')
                                    ->label('Unit Number')
                                    ->columnSpan(3),

                                TextInput::make('customfield_shorttext23')
                                    ->label('Street Number')
                                    ->columnSpan(3),

                                TextInput::make('customfield_shorttext9')
                                    ->label('Street')
                                    ->columnSpan(3),

                                TextInput::make('customfield_shorttext8')
                                    ->label('Suburb')
                                    ->columnSpan(3),

                                TextInput::make('customfield_shorttext13')
                                    ->label('State')
                                    ->columnSpan(3),

                                TextInput::make('customfield_shorttext11')
                                    ->label('Post Code')
                                    ->columnSpan(3),

                            ])
                            ->columnSpanFull(), 

                        // Technology Type
                        Select::make('technologyType')
                            ->required()
                    		->reactive()
                    		->options([
                                'FTTC' => 'FTTC',
                                'FTTB' => 'FTTB',
                                'FTTN' => 'FTTN',
                                'NFAS' => 'NFAS',
                                'FTTP' => 'FTTP',
                                'HFC'  => 'HFC',
                            	'FW'   => 'FW',	
                            ])
                    		->afterStateUpdated(function ($state, Closure $set) {
						        if ($state === 'HFC') {
            						$set('portId', '1'); 
        						}
    						})
                            ->label('Technology Type')
                            ->columnSpan(3),

                        // Infrastructure
                        TextInput::make('infrastructureId')
                            ->label(fn (\Closure $get) =>
                                in_array($get('technologyType'), ['FTTC', 'FTTN', 'FTTB'])
                                    ? 'CPI ID'
                                    : ($get('technologyType') === 'FTTP'
                                        ? 'NTD ID'
                                        : 'Infrastructure ID')
                            )
                            ->placeholder(fn (\Closure $get) =>
                                $get('technologyType') === 'FTTP' ? 'Insert NTD ID' : 'Insert CPI ID'
                            )
                            ->visible(fn (\Closure $get): bool =>
                                in_array($get('technologyType'), ['FTTC', 'FTTN', 'FTTB', 'FTTP'])
                            )
                            ->columnSpan(4),

                        Select::make('portId')
                            ->required()
                    		->options([
                                '1' => 'Port 1',
                                '2' => 'Port 2',
                                '3' => 'Port 3',
                                '4' => 'Port 4',
                            ])
                            ->label('Port ID')
                    		->reactive()
    						->options(fn (Closure $get) => $get('technologyType') === 'HFC'
        						? ['1' => 'Port 1'] // Only Port 1 for HFC
                                : [
                                    '1' => 'Port 1',
                                    '2' => 'Port 2',
                                    '3' => 'Port 3',
                                    '4' => 'Port 4',
                                ]
                            )
                    		->hidden(fn (\Closure $get): bool =>  $get('technologyType') === 'FTTC' || $get('technologyType') === 'FTTN' || $get('technologyType') === 'FTTB' || empty($get('technologyType')))
                            ->columnSpan(3),

                        // Add Toggle
                        Toggle::make('show_radius')
                            ->label('Add Radius Details')
                            ->default(true)
                            ->reactive()
                    		->disabled(fn (\Closure $get): bool =>  $get('service_type') === 'IPOE')
                            ->columnSpan(12),

                        // Radius Username: required when show_radius is true AND not IPOE
                        TextInput::make('rad_user')
                            ->label('Radius Username')
                            ->default(fn() => $this->buroflowReference ?? null)
                            ->required(fn (\Closure $get) => $get('show_radius') && $get('service_type') !== 'IPOE')
                            ->hidden(fn (\Closure $get): bool =>  $get('service_type') === 'IPOE')
                            ->columnSpan(3),

                        // Realm: same conditional requirement as rad_user
                        Select::make('realm')
                            ->label('Realm')
                            ->default('@nbn.buroserv.com.au')
                            ->required(fn (\Closure $get) => $get('show_radius') && $get('service_type') !== 'IPOE')
                            ->options(fn (\Closure $get) => $get('realm_options') ?? [])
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
                            ->hidden(fn (\Closure $get): bool => $get('service_type') === 'IPOE'),

                        Hidden::make('realmId')
                            ->default(57),
						
                        // Radius Password
                        TextInput::make('rad_pass')
                            ->label('Radius Password')
                            ->required(fn (\Closure $get) => $get('show_radius') && $get('service_type') !== 'IPOE')
                            ->default(fn() => $this->radius_password ?? null)
                            ->hidden(fn (\Closure $get): bool => $get('service_type') === 'IPOE')
                            ->columnSpan(2),

                        // Radius IP Address
                        Select::make('rad_ip')
                            ->label('Radius IP')
                            ->required(fn (\Closure $get) => $get('show_radius'))
                            ->hidden(fn (\Closure $get): bool => $get('service_type') === 'PPPOE' && $get('show_radius') !== true)
                            ->options(fn () => 
                                $this->radiusIPList($this->service_type)
                                    ->pluck('ip_address', 'id')
                                    ->toArray()
                            )
                            ->default(fn () =>
                                $this->radiusIPList($this->service_type)
                                    ->pluck('id')
                                    ->first() 
                            )
                            ->columnSpan(2),

                        // Radius IP table id
                        Hidden::make('radiusIP_id')
                            ->dehydrated(true),
                    ])
                    ->columns(12),

                // Step 3: Delivery Details
                Section::make('Delivery Details')
                    ->icon('heroicon-o-truck')
                    ->schema([
                    	
                        Select::make('service_provider')
						    ->label('Service Provider')
							->required()
                            ->reactive()
                            ->default(fn (callable $get) => $get('service_type') === 'IPOE' ? 'superloop' : null)
                            ->options(fn (callable $get) => 
                                $get('service_type') === 'IPOE' 
                                    ? ['superloop' => 'Superloop'] 
                                    : ['superloop' => 'Superloop', 'aapt' => 'AAPT']
                            )
                            ->afterStateUpdated(function ($state, callable $set, $get) {
                                // Force Superloop if service_type is IPOE
                                if ($get('service_type') === 'IPOE') {
                                    $set('service_provider', 'superloop');
                                }
                            }),

                        // NBN Speeds
                        Select::make('customfield_dropdown6')
                            ->required()
                            ->label('NBN Speeds')
                            ->options(function (callable $get) {
                                return $this->getPlanOptions($get('service_type'));
                            })
                            ->reactive()
                            ->visible(fn (callable $get) => filled($get('service_type')))
                            ->columnSpan(2),

                        Hidden::make('service_restoration_sla')
                            ->default('Standard'),
                    
                    	TextInput::make('access_id')
                            ->label('Access ID')
                            ->columnSpan(2)
                            ->required(fn (\Closure $get) => $get('service_provider') === 'aapt')
                            ->hidden(fn (\Closure $get) => $get('service_provider') !== 'aapt')
                            ->maxLength(40),                	

                        TextInput::make('contact_name')
                            ->label('Site Name')
                            ->columnSpan(2)
                            ->required(fn (\Closure $get) => $get('service_provider') === 'superloop')
                            ->hidden(fn (\Closure $get) => $get('service_provider') !== 'superloop')
                            ->maxLength(40)
                            ->rule('max:40')
                            ->validationAttribute('Site Name')
                            ->helperText('Site Name must be 0–40 characters only.'),

                        // Only show for SUPERLOOP
                        TextInput::make('contact_email')
                            ->label('Site Email')
                            ->columnSpan(2)
                            ->required(fn (\Closure $get) => $get('service_provider') === 'superloop')
                            ->hidden(fn (\Closure $get) => $get('service_provider') !== 'superloop'),

                        // Only show for SUPERLOOP
                        TextInput::make('contact_phone')
                            ->label('Site Phone')
                            ->columnSpan(2)
                            ->rules(['required', 'regex:/^\\S*$/', 'not_regex:/^1300\\d{6}$/', 'regex:/^\\d{10}$/', 'not_regex:/^61/'])
                            ->required(fn (\Closure $get) => $get('service_provider') === 'superloop')
                            ->hidden(fn (\Closure $get) => $get('service_provider') !== 'superloop'),

                        // Only show for AAPT
                        Select::make('customfield_dropdown14')
                            ->label('Contract Term')
                            ->options([
                                '0' => '0 Months',
                                '12' => '12 Months',
                                '24' => '24 Months',
                                '36' => '36 Months',
                                '48' => '48 Months',
                            ])
                            ->default('0')
                            ->columnSpan(2),

                        // Only show for AAPT
                        DateTimePicker::make('duedate')
                            ->format('Y-m-d\\TH:i:sO')
                            ->label('Activated Date')
                            // ->minDate(now())
                            ->default(now())
                            ->columnSpan(3),
                    ])
                    ->columns(12),
                    ])
                    
                    ])
                    ->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                        <x-filament::button
                            type="submit"
                            size="sm"
                            wire:loading.attr="disabled"
                            wire:target="submit"
                        >
                            <span wire:loading.remove wire:target="submit">
                                Submit
                            </span>
                            <span wire:loading wire:target="submit">
                                Submitting...
                            </span>
                        </x-filament::button>
                    BLADE
                    )))
        ];

    }

    public function submit()
    {
        $data = $this->form->getState();
    	// dd($data);
        if ($data['service_type'] === 'PPPOE') {
            if (!empty($data['rad_user']) || !empty($data['realm'])) {
                $username = ($data['rad_user'] ?? '') . ($data['realm'] ?? '');

                $usernameExists = NbnOrder::on('mysql')
                    ->where('username', $username)
                    ->where('service_status', 'Activated')
                    ->exists();


                if ($usernameExists) {
                    return Notification::make()
                        ->title('Username is already allocated to an active service.')
                        ->danger() 
                        ->persistent()
                        ->send();
                }
            }
        }
        $GatewayIP1 = null;
        $GatewayIP2 = null;
        $layoutId   = '';
        $serviceTypeDropdown = null;
        $username = '';


        if (($data['service_type'] ?? null) === 'IPOE') {
            $GatewayIP1 = '103.232.196.1';
            $GatewayIP2 = '103.232.196.2';
        }

        try{
            if (($data['service_provider'] ?? null) === 'superloop') {

                if (($data['ordersType'] ?? null) === 'new') {
                    $layoutId = ($data['service_type'] === 'IPOE') ? '31914000008967923' : '31914000009020091';
                } elseif (($data['ordersType'] ?? null) === 'transfer') {
                    $layoutId = ($data['service_type'] === 'IPOE') ? '31914000009019507' : '31914000009009787';
                }

                $aggregationMethodId = [];

                switch($layoutId) {
                    case '31914000008967923': // IPOE New
                        $aggregationMethodId = '31914000014247662';
                        break;

                    case '31914000009019507': // IPOE Transfer
                        $aggregationMethodId = '31914000014247604';
                        break;

                    case '31914000009020091': // PPPOE New
                        $aggregationMethodId = '31914000014247548';
                        break;

                    case '31914000009009787': // PPPOE Transfer
                        $aggregationMethodId = '31914000009002007';
                        break;
                }

                $orderSubmittedStatusId =[];
                switch($layoutId) {
                    case '31914000008967923': // IPOE New
                        $orderSubmittedStatusId = '31914000014247636';
                        break;

                    case '31914000009019507': // IPOE Transfer
                        $orderSubmittedStatusId = '31914000014247578';
                        break;

                    case '31914000009020091': // PPPOE New
                        $orderSubmittedStatusId = '31914000014247524';
                        break;

                    case '31914000009009787': // PPPOE Transfer
                        $orderSubmittedStatusId = '31914000000046147';
                        break;
                }

                $slaDropdownId = '';

                switch ($layoutId) {
                    case '31914000008967923': // IPOE New
                        $slaDropdownId = '31914000014247654';
                        break;

                    case '31914000009019507': // IPOE Transfer
                        $slaDropdownId = '31914000014247596';
                        break;

                    case '31914000009020091': // PPPOE New
                        $slaDropdownId = '31914000014247538';
                        break;

                    case '31914000009009787': // PPPOE Transfer
                        $slaDropdownId = '31914000001903310';
                        break;
                }

                $contractTerm = null;

                if (!empty($data['customfield_dropdown14'])) {

                    $term = $data['customfield_dropdown14']; // 0, 12, 24, 36, 48

                    if ($layoutId == '31914000008967923') { 
                        // IPOE New
                        if ($term == 0)  $contractTerm = '31914000014247650';
                        elseif ($term == 12) $contractTerm = '31914000014247648';
                        elseif ($term == 24) $contractTerm = '31914000014247646';
                        elseif ($term == 36) $contractTerm = '31914000014247644';
                        elseif ($term == 48) $contractTerm = '31914000014247642';

                    } elseif ($layoutId == '31914000009019507') { 
                        // IPOE Transfer
                        if ($term == 0)  $contractTerm = '31914000014247592';
                        elseif ($term == 12) $contractTerm = '31914000014247590';
                        elseif ($term == 24) $contractTerm = '31914000014247588';
                        elseif ($term == 36) $contractTerm = '31914000014247586';
                        elseif ($term == 48) $contractTerm = '31914000014247584';

                    } elseif ($layoutId == '31914000009020091') { 
                        // PPPOE New
                        if ($term == 0)  $contractTerm = '31914000014247534';
                        elseif ($term == 12) $contractTerm = '31914000014247532';
                        elseif ($term == 24) $contractTerm = '31914000014247530';
                        elseif ($term == 36) $contractTerm = '31914000014247528';
                        elseif ($term == 48) $contractTerm = '31914000014247526';

                    } elseif ($layoutId == '31914000009009787') { 
                        // PPPOE Transfer
                        if ($term == 0)  $contractTerm = '31914000001197934';
                        elseif ($term == 12) $contractTerm = '31914000001197935';
                        elseif ($term == 24) $contractTerm = '31914000001197936';
                        elseif ($term == 36) $contractTerm = '31914000001197937';
                        elseif ($term == 48) $contractTerm = '31914000001197938';
                    }
                }

                if($data['service_type'] == 'IPOE'){
                    $username = '';
                }elseif($data['service_type'] == 'PPPOE'){
                    if (!empty($data['rad_user']) || !empty($data['realm'])) {
                        $username = ($data['rad_user'] ?? '') . ($data['realm'] ?? '');
                    } 
                }

                $plan = $this->resolvePlan($data['customfield_dropdown6']);
                if(!empty($data['rad_ip'])){
                    $radIp = RadiusIP::on('mysql')->where('id', $data['rad_ip'])->first();
                }else{
                    $radIp = null;
                }

                $planSpeed = $plan['speed_mbps'];
                list($downloadSpeed, $uploadSpeed) = explode('/', $planSpeed);

                $download = (int) filter_var($downloadSpeed, FILTER_SANITIZE_NUMBER_INT);
                $upload   = (int) filter_var($uploadSpeed, FILTER_SANITIZE_NUMBER_INT);
            
                $postData = [
                    'title' => ($data['customfield_shorttext22'] ?? '') . ' - ' . ($data['customfield_shorttext14'] ?? ''), //title
                    'customfield_date3'  => $data['creation_date'] ?? Carbon::now()->format('Y-m-d\TH:i:sO'), //
                    'customfield_date25' => !empty($data['duedate'])
                        ? Carbon::parse($data['duedate'])->format('Y-m-d\TH:i:sO')
                        : null,
                    'customfield_shorttext24'  => $data['reseller'] ?? '',
                    'customfield_shorttext101' => $data['service_type'] ?? '',
                    'customfield_shorttext102' => 'Yes',
                    'customfield_shorttext46'  => $data['resellerId'] ?? '',
                    'customfield_dropdown4' => $orderSubmittedStatusId,
                    'customfield_shorttext7'  => $data['customfield_shorttext7'] ?? '',
                    'customfield_shorttext22' => $data['customfield_shorttext22'] ?? '',
                    'customfield_shorttext25' => $data['customfield_shorttext25'] ?? '',
                    'customfield_shorttext21' => $data['customer_name'] ?? '',
                    'customfield_shorttext34' => $data['site_name'] ?? '',
                    'customfield_shorttext20' => $data['customfield_shorttext20'] ?? '',
                    'customfield_shorttext23' => $data['customfield_shorttext23'] ?? '',
                    'customfield_shorttext9'  => $data['customfield_shorttext9'] ?? '',
                    'customfield_shorttext13' => $data['customfield_shorttext13'] ?? '',
                    'customfield_shorttext11' => $data['customfield_shorttext11'] ?? '',
                    'customfield_shorttext18' => $data['customer_reference'] ?? '',
                    'customfield_shorttext14' => $data['customfield_shorttext14'] ?? '',
                    'customfield_shorttext8'  => $data['customfield_shorttext8'], // Suburb
                    'customfield_shorttext105' => 'false',
                    'customfield_integer3' => 1,
                    'customfield_shorttext107' => 'tc4',
                    'customfield_dropdown21' => $slaDropdownId,
                    'customfield_shorttext113' => $data['infrastructureId'] ?? '',
                    'customfield_shorttext115' => $data['portId'] ?? '',
                    'customfield_dropdown31' => $aggregationMethodId,
                    'customfield_shorttext47' => $username,
                    'customfield_shorttext49' => $data['rad_pass'] ?? '',
                    'customfield_shorttext28' => $radIp->ip_address ?? '',
                    'customfield_shorttext27' => $data['realmId'] ?? '',
                    'customfield_shorttext16' => $data['retail_account'] ?? '',
                    'customfield_shorttext55' => $data['mrc'] ?? '',
                    'customfield_shorttext56' => $data['install_fee'] ?? '',
                    'customfield_shorttext52' => $data['contact_name'] ?? '',
                    'customfield_shorttext10' => $data['contact_email'] ?? '',
                    'customfield_shorttext15' => $data['contact_phone'] ?? '',
                    'customfield_dropdown14' => $contractTerm ?? '',
                    'customfield_shorttext116' => 'Access Only',
                    'layout_id' => $layoutId,
                    'customfield_shorttext139' => $GatewayIP1,
                    'customfield_shorttext153' => $GatewayIP2,
                    'customfield_shorttext175'=> 'Yes',
                    'customfield_shorttext117' => $data['technologyType'] ?? '',
                    'customfield_shorttext104' => $planSpeed,
                    'customfield_shorttext114' => $data['cvlan'] ?? '',
                    'customfield_shorttext106' => $data['svlan'] ?? '',
                    'customfield_shorttext125' => 'Activated',
                    'customfield_shorttext35'  => $data['serviceId'] ?? '',
                    'customfield_shorttext122' => $data['orderId'] ?? '',
                    'customfield_shorttext100' => $data['avc_id'] ?? '',            	
                    'customfield_shorttext128' => $download ?? '',
                    'customfield_shorttext124' => $upload ?? '',
                    'customfield_date22'   => !empty($data['duedate'])
                        ? Carbon::parse($data['duedate'])->format('Y-m-d\TH:i:sO')
                        : null,
                    'customfield_shorttext176' => $data['ticketRef'],
                    
                ];

                if($data['show_radius'] == false){
                    if($data['service_type'] == 'PPPOE'){
                        $postData['customfield_shorttext30'] = 'yes';
                    }          
                }
                if($data['show_radius'] == true){
                    if($data['service_type'] == 'PPPOE'){
                        $postData['customfield_shorttext30'] = ''; //customfield_shorttext30
                    }       
                    if($data['service_type'] == 'IPOE'){
                        $postData['customfield_shorttext30'] = ''; //customfield_shorttext30
                        $postData['customfield_shorttext154'] = ''; //customfield_shorttext154
                    }  
                }
                // dd($data['rad_ip']);
                // Update RadiusIP database table.
                if ($data['show_radius'] != false && $data['rad_ip'] != null) {
                    $radiusIP = RadiusIP::on('mysql')->where('id',$data['rad_ip'])->first();
                    // dd($radiusIP);
                    $user_id  = Auth::id();
                    
                    $radiusIP->buroflow_reference = $data['customfield_shorttext22'];
                    $radiusIP->user_id = $user_id;
                    $radiusIP->save();
                }

                $token = ZohoOauth::on('mysql')->latest()->first();

                if (!$token || empty($token->access_token)) {
                    throw new \Exception('Zoho OAuth token missing.');
                }

                $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
                $response = Http::asForm()
                    ->withHeaders([
                        'Authorization' => $accessToken,
                    ])
                    ->post(self::ZOHO_BASE_URL, $postData);
                // dd($response);
                $responseBody = $response->json();                         
                
                $layout = $responseBody['layout_id'];

                if ($layout == '31914000008967923') { 
                    // IPOE New
                    $statusMap = [
                        '31914000014247636' => 'Submitted',
                        '31914000014247624' => 'Service Delivered',
                        '31914000014247634' => 'Awaiting Order Submission',
                        '31914000014247626' => 'Closed',
                        '31914000014247618' => 'Terminated',
                        '31914000014247630' => 'Cancelled',
                        '31914000014247628' => 'Error',
                        '31914000014247638' => 'Awaiting Transfer',
                        '31914000014247640' => 'Transfer Completed',
                        '31914000014247622' => 'Appointment Booked',
                        '31914000014247620' => 'Awaiting Appointment',
                        '31914000014247632' => 'Order Submitted',
                    ];

                } elseif ($layout == '31914000009019507') { 
                    // IPOE Transfer
                    $statusMap = [
                        '31914000014247578' => 'Submitted',
                        '31914000014247568' => 'Service Delivered',
                        '31914000014247580' => 'Awaiting Order Submission',
                        '31914000014247570' => 'Closed',
                        '31914000014247560' => 'Terminated',
                        '31914000014247574' => 'Cancelled',
                        '31914000014247572' => 'Error',
                        '31914000014247576' => 'Awaiting Transfer',
                        '31914000014247562' => 'Transfer Completed',
                        '31914000014247566' => 'Appointment Booked',
                        '31914000014247564' => 'Awaiting Appointment',
                        '31914000014247582' => 'Order Submitted',
                    ];

                } elseif ($layout == '31914000009020091') { 
                    // PPPOE New
                    $statusMap = [
                        '31914000014247524' => 'Submitted',
                        '31914000014247508' => 'Service Delivered',
                        '31914000014247520' => 'Awaiting Order Submission',
                        '31914000014247510' => 'Closed',
                        '31914000014247502' => 'Terminated',
                        '31914000014247514' => 'Cancelled',
                        '31914000014247512' => 'Error',
                        '31914000014247522' => 'Awaiting Transfer',
                        '31914000014247518' => 'Transfer Completed',
                        '31914000014247506' => 'Appointment Booked',
                        '31914000014247504' => 'Awaiting Appointment',
                        '31914000014247516' => 'Order Submitted',
                    ];

                } elseif ($layout == '31914000009009787') { 
                    // PPPOE Transfer
                    $statusMap = [
                        '31914000000046147' => 'Submitted',
                        '31914000001903501' => 'Service Delivered',
                        '31914000010021054' => 'Awaiting Order Submission',
                        '31914000000046152' => 'Closed',
                        '31914000009803403' => 'Terminated',
                        '31914000000046150' => 'Cancelled',
                        '31914000000046151' => 'Error',
                        '31914000000046148' => 'Awaiting Transfer',
                        '31914000000046149' => 'Transfer Completed',
                        '31914000008967953' => 'Appointment Booked',
                        '31914000008967954' => 'Awaiting Appointment',
                        '31914000010021065' => 'Order Submitted',
                    ];
                }

                if (in_array($layout, [
                    '31914000008967923', 
                    '31914000009020091', 
                ])) {
                    $orderType = 'new';
                } elseif (in_array($layout, [
                    '31914000009019507', 
                    '31914000009009787', 
                ])) {
                    $orderType = 'transfer';
                } else {
                    $orderType = 'unknown';
                } 

                $rawScheduledTime = $responseBody['fields']['customfield_date25_utc'] ?? null;
                $scheduled_time = null;
                $orderStatus = $statusMap[$responseBody['fields']['customfield_dropdown4']] ?? '';
                $createdDate = isset($responseBody['fields']['customfield_date3'])
                    ? Carbon::createFromTimestampMs((int) $responseBody['fields']['customfield_date3'])->format('Y-m-d H:i:s')
                    : null;

                if ($rawScheduledTime) {
                    try {
                        $scheduled_time = Carbon::parse($rawScheduledTime)->toDateTimeString();
                    } catch (\Exception $e) {
                        try {
                            $scheduled_time = Carbon::createFromFormat('d/m/Y H:i', $rawScheduledTime)->toDateTimeString();
                        } catch (\Exception $ex) {
                            $scheduled_time = null;
                        }
                    }
                }
                NbnOrder::on('mysql')->create([
                    'reference' 		=> isset($responseBody['fields']['customfield_shorttext22']) ? $responseBody['fields']['customfield_shorttext22'] : null,
                    'card_id'           => isset($responseBody['id']) ? $responseBody['id'] : null,
                    'order_type'		=> $orderType,
                    'service_id	'		=> isset($responseBody['fields']['customfield_shorttext35']) ? $responseBody['fields']['customfield_shorttext35'] : null,
                    'reseller_id'       => isset($responseBody['fields']['customfield_shorttext46']) ? $responseBody['fields']['customfield_shorttext46'] : null,
                    'reseller'          => isset($responseBody['fields']['customfield_shorttext24']) ? $responseBody['fields']['customfield_shorttext24'] : null,
                    'card_stage'		=> isset($responseBody['stage_name']) ? $responseBody['stage_name'] : null,
                    'order_status'      => $orderStatus,
                    'loc_id'        	=> isset($responseBody['fields']['customfield_shorttext14']) ? $responseBody['fields']['customfield_shorttext14'] : null,
                    'address' 			=> 
                        (isset($responseBody['fields']['customfield_shorttext20']) ? $responseBody['fields']['customfield_shorttext20'] . ' ' : '') .
                        (isset($responseBody['fields']['customfield_shorttext23']) ? $responseBody['fields']['customfield_shorttext23'] . ' ' : '') .
                        (isset($responseBody['fields']['customfield_shorttext9']) ? $responseBody['fields']['customfield_shorttext9'] . ' ' : '') .
                        (isset($responseBody['fields']['customfield_shorttext8']) ? $responseBody['fields']['customfield_shorttext8'] . ' ' : '') .
                        (isset($responseBody['fields']['customfield_shorttext13']) ? $responseBody['fields']['customfield_shorttext13'] . ' ' : '') .
                        (isset($responseBody['fields']['customfield_shorttext11']) ? $responseBody['fields']['customfield_shorttext11'] : ''),
                    'created_date'		=> $createdDate,
                    'schedule_date'    => $scheduled_time,
                    'service_type'      => isset($responseBody['fields']['customfield_shorttext101']) ? $responseBody['fields']['customfield_shorttext101'] : 'PPPOE',
                    'end_user'          => isset($responseBody['fields']['customfield_shorttext21']) ? $responseBody['fields']['customfield_shorttext21'] : null,
                    'carrier'			=> 'Superloop',
                    'radius_user'       => isset($responseBody['fields']['customfield_shorttext47']) ? $responseBody['fields']['customfield_shorttext47'] : null,
                    'radius_password'   => isset($responseBody['fields']['customfield_shorttext49']) ? $responseBody['fields']['customfield_shorttext49'] : null,
                    'contact_name'		=> isset($responseBody['fields']['customfield_shorttext52']) ? $responseBody['fields']['customfield_shorttext52'] : null,
                    'contact_email'     => isset($responseBody['fields']['customfield_shorttext10']) ? $responseBody['fields']['customfield_shorttext10'] : null,
                    'contact_phone'     => isset($responseBody['fields']['customfield_shorttext15']) ? $responseBody['fields']['customfield_shorttext15'] : null,
                    'ipAddress'         => isset($responseBody['fields']['customfield_shorttext28']) ? $responseBody['fields']['customfield_shorttext28'] : null,            	
                ]);

                Notification::make()
                    ->title('Qntrl Card Created.')
                    ->success()
                    ->persistent()
                    ->send();

                // return redirect()->route('superloop.nbn-services');
                return redirect()->route('superloop.show-nbn-service', $responseBody['id']);


            } elseif (($data['service_provider'] ?? null) === 'aapt') {
            

                $speed = NBNSpeeds::on('mysql')->find($data['customfield_dropdown6']);
                if(!empty($data['rad_ip'])){
                    $radIp = RadiusIP::on('mysql')->where('id', $data['rad_ip'])->first();
                }else{
                    $radIp = null;
                }

                if (($data['ordersType'] ?? null) === 'new') {
                    $layout_id = "31914000001903207";
                } elseif(($data['ordersType'] ?? null) === 'transfer') {
                    $layout_id = "31914000000046029"; 
                }

                $contractTerm = null;

                if (!empty($data['customfield_dropdown14'])) {

                    $term = $data['customfield_dropdown14']; // 0, 12, 24, 36, 48

                    if ($layout_id == '31914000001903207') { 
                        // NBN New
                        if ($term == 0)  $contractTerm = '31914000014247692';
                        elseif ($term == 12) $contractTerm = '31914000014247690';
                        elseif ($term == 24) $contractTerm = '31914000014247688';
                        elseif ($term == 36) $contractTerm = '31914000014247686';
                        elseif ($term == 48) $contractTerm = '31914000014247684';

                    } elseif ($layout_id == '31914000000046029') { 
                        // NBN Transfer
                        if ($term == 0)  $contractTerm = '31914000014247832';
                        elseif ($term == 12) $contractTerm = '31914000014247830';
                        elseif ($term == 24) $contractTerm = '31914000014247828';
                        elseif ($term == 36) $contractTerm = '31914000014247826';
                        elseif ($term == 48) $contractTerm = '31914000014247824';

                    } 
                }

                if ($layout_id == '31914000001903207') {
                    // New Order
                    $speedMap = [
                        '12Mbps/1Mbps'            => '31914000000046201',
                        '25Mbps/5Mbps'            => '31914000000046202',
                        '25Mbps/10Mbps'           => '31914000000046203',
                        '25Mbps/10Mbps'           => '31914000000046205',
                        '50Mbps/20Mbps'           => '31914000000046204',
                        '50Mbps/20Mbps'           => '31914000000046206',
                        '100Mbps/20Mbps'          => '31914000000046207',
                        '100Mbps/40Mbps'          => '31914000009361996',
                        '100Mbps/40Mbps'          => '31914000000046208',
                        '100Mbps/40Mbps'          => '31914000000046209',
                        '250Mbps/25Mbps'          => '31914000000046210',
                        '250Mbps/100Mbps'         => '31914000000046212',
                        '500Mbps/200Mbps'         => '31914000000046211',
                        '1000Mbps/50Mbps'         => '31914000000046214',
                        '1000Mbps/400Mbps'        => '31914000000046213',
                        'Fixed Wireless Plus'     => '31914000000046216',
                        '500Mbps/50Mbps'          => '31914000011832277',
                        '750Mbps/50Mbps'          => '31914000011832278',
                        '1000Mbps/100Mbps'        => '31914000011832279',
                        '250Mbps/20Mbps'          => '31914000011832280',
                        '400Mbps/40Mbps'          => '31914000011832281',
                        '2000Mbps/100Mbps'        => '31914000011832282',
                    ];

                    $orderStatusId = '31914000014247710'; // Submitted

                } elseif ($layout_id == '31914000000046029') {
                    // Transfer Order
                    $speedMap = [
                        '12Mbps/1Mbps'            => '31914000014247810',
                        '25Mbps/5Mbps'            => '31914000014247808',
                        '25Mbps/10Mbps'           => '31914000014247804',
                        '25Mbps/10Mbps'           => '31914000014247796',
                        '50Mbps/20Mbps'           => '31914000014247800',
                        '50Mbps/20Mbps'           => '31914000014247792',
                        '100Mbps/20Mbps'          => '31914000014247788',
                        '100Mbps/40Mbps'          => '31914000014247768',
                        '100Mbps/40Mbps'          => '31914000014247786',
                        '100Mbps/40Mbps'          => '31914000014247782',
                        '250Mbps/25Mbps'          => '31914000014247780',
                        '250Mbps/100Mbps'         => '31914000014247778',
                        '500Mbps/200Mbps'         => '31914000014247776',
                        '1000Mbps/50Mbps'         => '31914000014247774',
                        '1000Mbps/400Mbps'        => '31914000014247772',
                        'Fixed Wireless Plus'     => '31914000014247770',
                        '500Mbps/50Mbps'          => '31914000014247806',
                        '750Mbps/50Mbps'          => '31914000014247802',
                        '1000Mbps/100Mbps'        => '31914000014247798',
                        '250Mbps/20Mbps'          => '31914000014247794',
                        '400Mbps/40Mbps'          => '31914000014247790',
                        '2000Mbps/100Mbps'        => '31914000014247784',
                    ];

                    $orderStatusId = '31914000014247748'; // Submitted
                }


                $NBNSpeed = $speedMap[$speed->speed] ?? null;
                $postData = [
                    'title'                   => $data['customfield_shorttext22'].' - '.$data['customfield_shorttext14'], // Buroflow Reference + LOC ID
                    'layout_id'               => $layout_id, // Qntrl Layout ID
                    'customfield_shorttext53' => $data['user'], // Buroflow User Name (Like Assignee)
                    'customfield_shorttext54' => $data['user_email'], // Buroflow User Email (Like Assignee)
                    'duedate'                 => !empty($data['duedate'])
                        ? Carbon::parse($data['duedate'])->format('Y-m-d\TH:i:sO')
                        : null, // Qntrl Default field - Preferred Transfer Date
                    'customfield_date6'       => !empty($data['duedate'])
                        ? Carbon::parse($data['duedate'])->format('Y-m-d\TH:i:sO')
                        : null, 
                    'customfield_date5'       => $data['creation_date'] ?? Carbon::now()->format('Y-m-d\TH:i:sO'), // Customer Authority Date
                    'customfield_date3'       => $data['creation_date'] ?? Carbon::now()->format('Y-m-d\TH:i:sO'), // Card Creation Date
                    'customfield_dropdown4'   => $orderStatusId, // Order Status
                    // 'customfield_dropdown5'   => $data['customfield_dropdown5'], // Access Type
                    'customfield_dropdown6'   => $NBNSpeed, // NBN Speed
                    // 'customfield_dropdown9'   => $data['customfield_dropdown9'], // Access Method - Type of NBN service
                    'customfield_dropdown14'  => $contractTerm, // Contract term
                    
                    'customfield_shorttext11' => $data['customfield_shorttext11'], // Post Code
                    'customfield_shorttext13' => $data['customfield_shorttext13'], // State
                    'customfield_shorttext14' => $data['customfield_shorttext14'], // Location ID
                    // 'customfield_shorttext17' => $data['serviceProviderName'], // Current ISP

                    'customfield_shorttext20' => $data['customfield_shorttext20'], // Unit Number
                    'customfield_shorttext22' => $data['customfield_shorttext22'], // Buroflow Reference
                    'customfield_shorttext23' => $data['customfield_shorttext23'], // Street Number
                    'customfield_shorttext24' => $data['reseller'], // Reseller Name
                    'customfield_shorttext25' => $data['customfield_shorttext25'], // Reseller Email
                    'customfield_shorttext46' => $data['resellerId'], // Reseller ID

                    'customfield_shorttext55' => $data['mrc'], // Copper pair ID (copper services)  
                    'customfield_shorttext56' => $data['install_fee'], // Reseller ID

                    'customfield_shorttext7'  => $data['customfield_shorttext7'], // Reseller Mobile Contact
                    'customfield_shorttext8'  => $data['customfield_shorttext8'], // Suburb
                    'customfield_shorttext9'  => $data['customfield_shorttext9'], // Street Name

                    //New Reseller Customer Details
                    'customfield_shorttext16' => $data['retail_account'], // Retail Account Number
                    'customfield_shorttext18' => $data['customer_reference'], // Customer Reference
                    'customfield_shorttext21' => $data['customer_name'], // Customer Name
                    'customfield_shorttext34' => $data['site_name'], // Site Name
                    'customfield_shorttext47' => $data['rad_user'].$data['realm'], // Radius Username
                    'customfield_shorttext49' => $data['rad_pass'], // Radius Password
                    'customfield_shorttext28' => $radIp->ip_address ?? '', // Radius IP 
                    'customfield_shorttext27' => $data['realmId'], // IMS Realm ID
                    'customfield_shorttext39' =>  $data['portId'] ?? '',
                    'customfield_shorttext35'  => $data['serviceId'] ?? '',
                    'customfield_shorttext122' => $data['orderId'] ?? '',
                    'customfield_shorttext100' => $data['avc_id'] ?? '',
                    'customfield_shorttext175'=> 'Yes',
                    'customfield_shorttext45' => $data['access_id'] ?? '',
                    'customfield_date6'   => !empty($data['duedate'])
                        ? Carbon::parse($data['duedate'])->format('Y-m-d\TH:i:sO')
                        : null,
                    'customfield_shorttext176' => $data['ticketRef'],
                ];

                if (isset($data['infrastructureId'])) {
                    if (str_starts_with($data['infrastructureId'], 'NTD')) {
                        $postData['customfield_shorttext37'] = $data['infrastructureId']; // NTD ID
                    } elseif (str_starts_with($data['infrastructureId'], 'CPI')) {
                        $postData['customfield_shorttext42'] = $data['infrastructureId']; // Copper pair ID
                    }
                }
                
                if($data['show_radius'] == false){
                    if($data['service_type'] == 'PPPOE'){
                        $postData['customfield_shorttext30'] = 'yes';
                        $postData['customfield_dropdown3'] = '31914000000046145';
                    }          
                }
                if($data['show_radius'] !== false){
                    if($data['service_type'] == 'PPPOE'){
                        $postData['customfield_shorttext30'] = '';
                        $postData['customfield_dropdown3'] = '31914000000046146';
                    }          
                }
                // Update RadiusIP database table.
                if ($data['show_radius'] != false) {
                    $radiusIP = RadiusIP::on('mysql')->where('id',$data['rad_ip'])->first();
                    $user_id  = Auth::id();
                    
                    $radiusIP->buroflow_reference = $data['customfield_shorttext22'];
                    $radiusIP->user_id = $user_id;
                    // Save to the database table.
                    $radiusIP->save();
                }
                // dd($postData);
                // Create Qntrl Card for NBN Transfer
                $token = ZohoOauth::on('mysql')->latest()->first();

                $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
                // dd($postData);
                $response = Http::asForm()->withHeaders([
                    'Authorization' => $accessToken
                    ])->post(
                        'https://orchestly.zoho.com/blueprint/api/buroserv/job', $postData);
                // dd($response);
                // Get Tenant from the host
                $get_http_host = request()->getHost();
                $tenant = strstr($get_http_host, '.', true);

                //Initialize the current tenant
                tenancy()->initialize($tenant);

                if ($response->successful()) {                           
                    
                    $responseBody = $response->json();

                    $layout = $responseBody['layout_id'];

                if ($layout == '31914000001903207') { 
                    // NBN New
                    $statusMap = [
                        '31914000014247710' => 'Submitted',
                        '31914000014247708' => 'Service Delivered',
                        '31914000014247706' => 'Awaiting Order Submission',
                        '31914000014247704' => 'Closed',
                        '31914000014247702' => 'Terminated',
                        '31914000014247700' => 'Cancelled',
                        '31914000014247698' => 'Error',
                        '31914000014247712' => 'Awaiting Transfer',
                        '31914000014247714' => 'Transfer Completed',
                        '31914000014247716' => 'Appointment Booked',
                        '31914000014247718' => 'Awaiting Appointment',
                        '31914000014247720' => 'Order Submitted',
                    ];

                } elseif ($layout == '31914000000046029') { 
                    // NBN Transfer
                    $statusMap = [
                        '31914000014247748' => 'Submitted',
                        '31914000014247750' => 'Service Delivered',
                        '31914000014247756' => 'Awaiting Order Submission',
                        '31914000014247736' => 'Closed',
                        '31914000014247742' => 'Terminated',
                        '31914000014247746' => 'Cancelled',
                        '31914000014247740' => 'Error',
                        '31914000014247738' => 'Awaiting Transfer',
                        '31914000014247744' => 'Transfer Completed',
                        '31914000014247752' => 'Appointment Booked',
                        '31914000014247754' => 'Awaiting Appointment',
                        '31914000014247758' => 'Order Submitted',
                    ];
                }

                    $orderStatus = $statusMap[$responseBody['fields']['customfield_dropdown4']] ?? '';

                    if (in_array($layout, [
                        '31914000001903207',
                    ])) {
                        $orderType = 'new';
                    } elseif (in_array($layout, [
                        '31914000000046029',
                    ])) {
                        $orderType = 'transfer';
                    } else {
                        $orderType = 'unknown';
                    } 
                    NbnOrder::on('mysql')->create([
                        'reference' 		=> isset($responseBody['fields']['customfield_shorttext22']) ? $responseBody['fields']['customfield_shorttext22'] : null,
                        'card_id'           => isset($responseBody['id']) ? $responseBody['id'] : null,
                        'order_type'		=> $orderType,
                        'service_id	'		=> isset($responseBody['fields']['customfield_shorttext35']) ? $responseBody['fields']['customfield_shorttext35'] : null,
                        'reseller_id'       => isset($responseBody['fields']['customfield_shorttext46']) ? $responseBody['fields']['customfield_shorttext46'] : null,
                        'reseller'          => isset($responseBody['fields']['customfield_shorttext24']) ? $responseBody['fields']['customfield_shorttext24'] : null,
                        'card_stage'		=> isset($responseBody['stage_name']) ? $responseBody['stage_name'] : null,
                        'order_status'      => $orderStatus,
                        'loc_id'        	=> isset($responseBody['fields']['customfield_shorttext14']) ? $responseBody['fields']['customfield_shorttext14'] : null,
                        'address' 			=> 
                            (isset($responseBody['fields']['customfield_shorttext23']) ? $responseBody['fields']['customfield_shorttext23'] . ' ' : '') .
                            (isset($responseBody['fields']['customfield_shorttext9']) ? $responseBody['fields']['customfield_shorttext9'] . ' ' : '') .
                            (isset($responseBody['fields']['customfield_shorttext8']) ? $responseBody['fields']['customfield_shorttext8'] . ' ' : '') .
                            (isset($responseBody['fields']['customfield_shorttext13']) ? $responseBody['fields']['customfield_shorttext13'] . ' ' : '') .
                            (isset($responseBody['fields']['customfield_shorttext11']) ? $responseBody['fields']['customfield_shorttext11'] : ''),
                        'created_date'		=> new Carbon(data_get($response->json(), 'customfield_date3_utc')),
                        'schedule_date'    	=> new Carbon($postData['duedate']),
                        'service_type'      => isset($responseBody['fields']['customfield_shorttext101']) ? $responseBody['fields']['customfield_shorttext101'] : 'PPPOE',
                        'end_user'          => isset($responseBody['fields']['customfield_shorttext21']) ? $responseBody['fields']['customfield_shorttext21'] : null,
                        'carrier'			=> 'AAPT',
                        'radius_user'       => isset($responseBody['fields']['customfield_shorttext47']) ? $responseBody['fields']['customfield_shorttext47'] : null,
                        'radius_password'   => isset($responseBody['fields']['customfield_shorttext49']) ? $responseBody['fields']['customfield_shorttext49'] : null,
                        'contact_name'		=> isset($responseBody['fields']['customfield_shorttext52']) ? $responseBody['fields']['customfield_shorttext52'] : null,
                        'contact_email'     => isset($responseBody['fields']['customfield_shorttext10']) ? $responseBody['fields']['customfield_shorttext10'] : null,
                        'contact_phone'     => isset($responseBody['fields']['customfield_shorttext15']) ? $responseBody['fields']['customfield_shorttext15'] : null,
                        'ipAddress'         => isset($responseBody['fields']['customfield_shorttext28']) ? $responseBody['fields']['customfield_shorttext28'] : null,            	
                    ]);
                }
                Notification::make()
                    ->title('Qntrl Card Created.')
                    ->success()
                    ->persistent()
                    ->send();

                // return redirect()->route('superloop.nbn-services');
                return redirect()->route('superloop.show-nbn-service', $responseBody['id']);
            }
        }catch (\Exception $e) {
            Notification::make()
                ->title('Error: ' . $e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
            
    }

    private function resolvePlan(string $nbnSpeedId): ?array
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

        }
    
        return [
            'plan_name' => $planName,
            'speed_mbps' => $formattedSpeed,
        ];
    } 
    public function radiusIPList($service_type) 
    {
        $query = RadiusIP::on('mysql')
            ->where('buroflow_reference', '')
            ->whereNull('status');

        if ($service_type === 'IPOE') {
            $query->where('ipoe', true);
        } elseif ($service_type === 'PPPOE') {
            $query->where('pppoe', true);
        }

        return $query->get(); 
    }


    public function getPlanOptions($serviceType)
    {
        

        return NBNSpeeds::on('mysql')
            ->orderByRaw("CAST(SUBSTRING_INDEX(speed, 'Mbps', 1) AS UNSIGNED) ASC")  
            ->orderByRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(speed, '/', -1), 'Mbps', 1) AS UNSIGNED) ASC")
            ->pluck('speed', 'id')
            ->toArray();

    }

    public function autocompleted($address): void
    {
    // dd($address);
        $this->customfield_shorttext20      = $address['unit_identifier'];
        $this->customfield_shorttext9       = $address['street'];
        $this->customfield_shorttext23      = $address['street_number_1'];

        $this->customfield_shorttext8       = $address['locality_name'];
        $this->customfield_shorttext13      = $address['state_territory'];
        $this->customfield_shorttext11      = $address['postcode'];

    }

    public function render()
    {
        return view('livewire.superloop.add-service', [
            'header' => 'Add NBN Service',
        ]);
    }
}
