<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Closure;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use App\Models\realm;
use App\Models\Reseller;
use App\Models\Tenant;
use App\Models\NBNSpeeds;
use App\Services\TenantService;
use App\Models\RadiusIP;
use App\Models\NBNTraceLog;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Filament\Notifications\Notification;
use App\Models\ServiceDetail;
use App\Services\CreateRadiusService;
use App\Models\OrderDetails;
use Illuminate\Support\Facades\Mail;
use App\Models\EmailDetail;


class AddServices extends Component implements HasForms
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
    public $customer_term;
    public $post_code;
    public $state;
    public $loc_id;
    public $unit_number;
    public $reference;
    public $street_number;
    public $reseller_email_address;
    public $reseller_phone;
    public $suburb;
    public $street_name;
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
	public $realmId;
	public $orderId;
	public $serviceId;
	// public $text_ip_address;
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
        $currentTenant = tenant();

        // Admin tenant - show all resellers
        if ($currentTenant && $currentTenant->id === 'admin2') {

            $collection = collect();

            foreach (Tenant::all() as $ten) {

                if ($ten->id === 'admin2') {
                    continue;
                }

                Config::set('database.connections.tenant.database', 'tenant' . $ten->id);
                DB::purge('tenant');
                DB::reconnect('tenant');

                $res = Reseller::on('tenant')->find(1);

                if ($res) {
                    $collection->push((object) [
                        'reseller_id'   => $res->reseller_id,
                        'reseller_name' => $res->reseller_name,
                    ]);
                }
            }

            return $collection
                ->unique('reseller_name')
                ->sortBy('reseller_name')
                ->values();
        }

        $reseller = Reseller::find(1);

        return collect(
            $reseller ? [
                (object) [
                    'reseller_id'   => $reseller->reseller_id,
                    'reseller_name' => $reseller->reseller_name,
                ]
            ] : []
        );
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

                        TextInput::make('reference')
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

                        TextInput::make('loc_id')
                            ->required()
                            ->label('Location Id')
                            ->rule('regex:/^LOC\d{12}$/')
                            ->helperText('Must start with "LOC" followed by 12 digits, e.g., LOC123456789012')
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
                                    $set('reseller_phone', $cleanedPhone);
                                    $set('reseller_email_address', $resellerModel->reseller_email_address ?? null);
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
                        TextInput::make('reseller_phone')
                            ->label('Reseller Phone')
                    		->required()
                            ->helperText('Landline area code (02, 03 etc) or mobile (04). No spaces.')
                            ->dehydrateStateUsing(fn ($state) => str_replace(' ', '', $state ?? ''))
                            ->telRegex('((0|[+]61)[2,3,4,7,8]\d{8})|((1300|1800)\d{6})|((13)\d{4})')
                            ->maxLength(12)
                    		->reactive()
                            ->rules(['required', 'regex:/^\\S*$/', 'regex:/^\\d{10}$/', 'not_regex:/^61/'])
                            ->columnSpan(3),

                        // Reseller Email address (required)
                        TextInput::make('reseller_email_address')
                            ->email()
                            ->required()
                            ->reactive()
                            ->label('Reseller Email')
                            ->maxLength(50)
                            ->helperText('Enter a valid email address (e.g. example@domain.com)')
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
                            
                            	$this->selected_radius_ip = $this->radiusIPList($get('service_type'))->first();

						    	$radIp = $this->selected_radius_ip?->ip_address;
						    	$radIpId = $this->selected_radius_ip?->id;

                            	$set('rad_ip', $radIp);
                            	$set('radiusIP_id', $radIpId);
//                                 // Ensure selected radius ip exists if not set
//                                 if ($this->selected_radius_ip == null) {
//                                     // $this->selected_radius_ip = $this->radiusIP($get('service_type'));
//                                     $this->selected_radius_ip = $this->radiusIPList($get('service_type'))->pluck('id')->first();
//                                 }

//                                 // Use the form value for ordersType
//                                 $ordersType = $get('ordersType');

//                                 $set('rad_ip', $ordersType ? $this->selected_radius_ip->ip_address ?? null : null);
//                                 $set('radiusIP_id', $ordersType ? $this->selected_radius_ip->id ?? null : null);
                            })
                            ->columnSpan(3),
                    
                    	TextInput::make('orderId')
                            ->label('Order ID')
                            ->required()
                    		->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $this->orderId = $state ?? null;

                                // Check if this Order ID is already assigned to an activated service
                                $exists = ServiceDetail::on('mysql')
                                    ->where('order_id', $this->orderId)
                                    ->where('service_status', 'Activated')
                                    ->exists();

                                if ($exists) {
                                    $set('order_id_warning', 'This Order ID is already allocated to an active service.');
                                } else {
                                    $set('order_id_warning', null);
                                }
                            })
                            ->helperText(fn ($get) => $get('order_id_warning') ? new HtmlString('<span class="text-red-600">' . e($get('order_id_warning')) . '</span>') : '')
                            ->columnSpan(3),
                    	
                        TextInput::make('serviceId')
                            ->label('Service ID')
                            ->required()
                    		->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $this->serviceId = $state ?? null;

                                // Check if this Service ID is already assigned to an activated service
                                $exists = ServiceDetail::on('mysql')
                                    ->where('service_id', $this->serviceId)
                                    ->where('service_status', 'Activated')
                                    ->exists();

                                if ($exists) {
                                    $set('service_id_warning', 'This Service ID is already allocated to an active service.');
                                } else {
                                    $set('service_id_warning', null);
                                }
                            })
                            ->helperText(fn ($get) => $get('service_id_warning') ? new HtmlString('<span class="text-red-600">' . e($get('service_id_warning')) . '</span>') : '')
                            ->columnSpan(3),
                    	
						TextInput::make('avc_id')
                            ->label('AVC ID')
                            ->required()
                            ->columnSpan(2)
                    		->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $this->avc_id = $state ?? null;

                                // Check if this AVC ID is already assigned to an activated service
                                $exists = ServiceDetail::on('mysql')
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
                    		->required(fn (Closure $get) => $get('service_type') === 'IPOE')
                            ->hidden(fn (Closure $get) => $get('service_type') !== 'IPOE'),
                    
                    	TextInput::make('cvlan')
                            ->label('CVLAN')
                            ->columnSpan(3)
                    		->required(fn (Closure $get) => $get('service_type') === 'IPOE')
                            ->hidden(fn (Closure $get) => $get('service_type') !== 'IPOE'),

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

                                TextInput::make('unit_number')
                                    ->label('Unit Number')
                                    ->columnSpan(3),

                                TextInput::make('street_number')
                                    ->label('Street Number')
                                    ->columnSpan(3),

                                TextInput::make('street_name')
                                    ->label('Street')
                                    ->columnSpan(3),

                                TextInput::make('suburb')
                                    ->label('Suburb')
                                    ->columnSpan(3),

                                TextInput::make('state')
                                    ->label('State')
                                    ->columnSpan(3),

                                TextInput::make('post_code')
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
                            ->label(fn (Closure $get) =>
                                in_array($get('technologyType'), ['FTTC', 'FTTN', 'FTTB'])
                                    ? 'CPI ID'
                                    : ($get('technologyType') === 'FTTP'
                                        ? 'NTD ID'
                                        : 'Infrastructure ID')
                            )
                            ->placeholder(fn (Closure $get) =>
                                $get('technologyType') === 'FTTP' ? 'Insert NTD ID' : 'Insert CPI ID'
                            )
                            ->visible(fn (Closure $get): bool =>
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
                    		->hidden(fn (Closure $get): bool =>  $get('technologyType') === 'FTTC' || $get('technologyType') === 'FTTN' || $get('technologyType') === 'FTTB' || empty($get('technologyType')))
                            ->columnSpan(3),

                        // Add Toggle
                        Toggle::make('show_radius')
                            ->label('Add Radius Details')
                            ->default(true)
                            ->reactive()
                    		->disabled(function (Closure $get): bool {
        							$allowedUsers = [75, 138, 79, 288];

							        return $get('service_type') === 'IPOE' || !in_array(Auth::id(), $allowedUsers);
						    })
                            ->columnSpan(12),

                        // Radius Username: required when show_radius is true AND not IPOE
                        TextInput::make('rad_user')
                            ->label('Radius Username')
                            ->default(fn() => $this->buroflowReference ?? null)
                            ->required(fn (Closure $get) => $get('show_radius') && $get('service_type') !== 'IPOE')
                            ->hidden(fn (Closure $get): bool =>  $get('service_type') === 'IPOE')
                            ->columnSpan(3),

                        // Realm: same conditional requirement as rad_user
                        Select::make('realm')
                            ->label('Realm')
                            ->default('@nbn.buroserv.com.au')
                            ->required(fn (Closure $get) => $get('show_radius') && $get('service_type') !== 'IPOE')
                            ->options(fn (Closure $get) => $get('realm_options') ?? [])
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
                            ->hidden(fn (Closure $get): bool => $get('service_type') === 'IPOE'),

                        Hidden::make('realmId')
                            ->default(57),
						
                        // Radius Password
                        TextInput::make('rad_pass')
                            ->label('Radius Password')
                            ->required(fn (Closure $get) => $get('show_radius') && $get('service_type') !== 'IPOE')
                            ->default(fn() => $this->radius_password ?? null)
                            ->hidden(fn (Closure $get): bool => $get('service_type') === 'IPOE')
                            ->columnSpan(2),

                        // Radius IP Address
                        Select::make('rad_ip')
                            ->label('Radius IP')
                            ->searchable()
                            ->required(fn (Closure $get) => $get('show_radius'))
                            // ->hidden(fn (Closure $get): bool => ($get('service_type') === 'PPPOE' || $get('service_type') === 'IPOE') && $get('show_radius') !== true)
                            ->options(fn () => 
                                $this->radiusIPList($this->service_type)
                                    ->pluck('ip_address', 'ip_address')
                                    ->toArray()
                            )
                            ->default(fn () =>
                                $this->radiusIPList($this->service_type)
                                    ->pluck('ip_address', 'ip_address')
                                    ->first() 
                            )
                            ->rules([
                                function () {
                                    return function ($attribute, $value, $fail) {

                                        if (empty($value)) {
                                            return;
                                        }

                                        $query = ServiceDetail::on('mysql')->where('ip_address', $value)
                                            ->where('service_status', 'Activated');


                                        if ($query->exists()) {
                                            $fail(
                                                "The Radius IP {$value} is already assigned to another Activated service. Please select another IP."
                                            );
                                        }
                                    };
                                },
                            ])
//                     		->afterStateUpdated(function ($state, callable $set) {

//         						$radius = $this->radiusIPList($this->service_type)
//             						->firstWhere('ip_address', $state);

//         						$set('radiusIP_id', $radius?->id);
//     						})
                            ->columnSpan(2),

                        // Manual IP Address
//                         TextInput::make('text_ip_address')
//                             ->label('Add IP Manually')
//                             // ->required(fn (Closure $get) => $get('show_radius'))
//                             ->hidden(fn (Closure $get): bool => ($get('service_type') === 'PPPOE' || $get('service_type') === 'IPOE') && $get('show_radius') === true)
//                     		->reactive()
//                             ->afterStateUpdated(function ($state, callable $set) {
//                                 $this->text_ip_address = $state ?? null;

//                                 // Check if this IP Address is already assigned to an activated service
//                                 $exists = ServiceDetail::on('mysql')
//                                     ->where('ip_address', $this->text_ip_address)
//                                     ->where('service_status', 'Activated')
//                                     ->exists();

//                                 if ($exists) {
//                                     $set('ip_address_warning', 'This IP Address is already allocated to an active service.');
//                                 } else {
//                                     $set('ip_address_warning', null);
//                                 }
//                             })
//                             ->helperText(fn ($get) => $get('ip_address_warning') ? new HtmlString('<span class="text-red-600">' . e($get('ip_address_warning')) . '</span>') : '')
//                             ->columnSpan(2),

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
                        Select::make('nbn_speed')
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
                            ->required(fn (Closure $get) => $get('service_provider') === 'aapt')
                            ->hidden(fn (Closure $get) => $get('service_provider') !== 'aapt')
                            ->maxLength(40),                	

                        TextInput::make('contact_name')
                            ->label('Site Name')
                            ->columnSpan(2)
                            ->required(fn (Closure $get) => $get('service_provider') === 'superloop')
                            ->hidden(fn (Closure $get) => $get('service_provider') !== 'superloop')
                            ->maxLength(40)
                            ->rule('max:40')
                            ->validationAttribute('Site Name')
                            ->helperText('Site Name must be 0–40 characters only.'),

                        // Only show for SUPERLOOP
                        TextInput::make('contact_email')
                            ->label('Site Email')
                            ->email()
                            ->maxLength(50)
                            ->helperText('Enter a valid email address (e.g. example@domain.com)')                            
                            ->columnSpan(2)
                            ->required(fn (Closure $get) => $get('service_provider') === 'superloop')
                            ->hidden(fn (Closure $get) => $get('service_provider') !== 'superloop'),

                        // Only show for SUPERLOOP
                        TextInput::make('contact_phone')
                            ->label('Site Phone')
                            ->columnSpan(2)
                            ->rules(['required', 'regex:/^\\S*$/', 'not_regex:/^1300\\d{6}$/', 'regex:/^\\d{10}$/', 'not_regex:/^61/'])
                            ->required(fn (Closure $get) => $get('service_provider') === 'superloop')
                            ->hidden(fn (Closure $get) => $get('service_provider') !== 'superloop'),

                        // Only show for AAPT
                        Select::make('customer_term')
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
                            ->maxDate(now()->endOfDay())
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

    public function submit(CreateRadiusService $radiusService)
    {
        $data = $this->form->getState();

        // Username validation
        if (($data['service_type'] ?? null) === 'PPPOE') {
            if (!empty($data['rad_user']) || !empty($data['realm'])) {

                $usernameCheck = ($data['rad_user'] ?? '') . ($data['realm'] ?? '');

                $exists = ServiceDetail::on('mysql')
                    ->where('username', $usernameCheck)
                    ->where('service_status', 'Activated')
                    ->exists();

                if ($exists) {
                    return Notification::make()
                        ->title('Username is already allocated to an active service.')
                        ->danger()
                        ->persistent()
                        ->send();
                }
            }
        }

        // Username and radius flags
        $username = null;
        $radius1_created = 0;
        $radius2_created = 0;

        if (($data['service_type'] ?? null) === 'PPPOE') {
            if ($data['show_radius']== true) {
                $username = ($data['rad_user'] ?? '') . ($data['realm'] ?? '');
            } elseif($data['show_radius']== false) {
                $username = ($data['rad_user'] ?? '') . ($data['realm'] ?? '');
                $radius1_created = 1;
            }
        }
    	if (($data['service_type'] ?? null) === 'IPOE') {
            if ($data['show_radius']== false) {
                $radius1_created = 1;
            	$radius2_created = 1;
            }
        }

        // Aggregation
        $aggregation_method = match ($data['service_type'] ?? null) {
            'IPOE'  => 'ETHERNET',
            'PPPOE' => 'L2TP',
            default => null,
        };

        // Plan
        $plan = $this->resolvePlan($data['nbn_speed']);
        $planSpeed = $plan['speed_mbps'] ?? null;

        // Address
        $address = trim(
            ($data['unit_number'] ?? '') . ' ' .
            ($data['street_number'] ?? '') . ' ' .
            ($data['street_name'] ?? '') . ' ' .
            ($data['suburb'] ?? '') . ' ' .
            ($data['state'] ?? '') . ' ' .
            ($data['post_code'] ?? '')
        );

        // Get Radius IP
        $radius_ip = RadiusIP::on('mysql')->where('ip_address', $data['rad_ip'])->first();
        $ip_address = $radius_ip->ip_address ?? null;
    
        try {

            // Create Order
            $orderdata = [
                'order_id' => $data['orderId'] ?? null,
                'product_order_id' => null,
                'traffic_class' => 'tc4',
                'loc_id' => $data['loc_id'] ?? null,
                'service_restoration_sla' => $data['service_restoration_sla'] ?? null,

                'contact_name' => $data['contact_name'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? null,
                'contact_email' => $data['contact_email'] ?? null,

                'infrastructure_id' => $data['infrastructureId'] ?? null,
                'port_id' => !empty($data['portId']) ? $data['portId'] : null,

                'customer_reference' => $data['customer_reference'] ?? null,
                'aggregation_method' => $aggregation_method,

                'customer_term' => $data['customer_term'] ?? null,
                'reseller' => $data['reseller'] ?? null,
                'reseller_id' => $data['resellerId'] ?? null,
                'reseller_mobile_contact' => $data['reseller_phone'] ?? null,
                'reseller_email' => $data['reseller_email_address'] ?? null,

                'end_user' => $data['customer_name'] ?? null,
                'site_name' => $data['site_name'] ?? null,

                'unit_number' => $data['unit_number'] ?? null,
                'street_number' => $data['street_number'] ?? null,
                'street_name' => $data['street_name'] ?? null,
                'suburb' => $data['suburb'] ?? null,
                'state' => $data['state'] ?? null,
                'post_code' => $data['post_code'] ?? null,

                'created_date' => now(),
                'service_type' => $data['service_type'] ?? null,
                'order_status' => 'Completed',
                'product_type' => 'Access Only',

                'address' => $address,
                'schedule_date' => $data['duedate'] ?? null,
                'carrier' => $data['service_provider'] ?? null,
                'reference' => $data['reference'] ?? null,

                'order_type' => match ($data['ordersType'] ?? null) {
                    'new' => 'New Order',
                    'transfer' => 'Transfer Order',
                    default => null,
                },

                'service_id' => $data['serviceId'] ?? null,
                'avc_id' => $data['avc_id'] ?? null,

                'radius1_created' => $radius1_created,
                'radius2_created' => $radius2_created,

                'service_speed' => $planSpeed,

                'superloop_status' => ($data['service_provider'] ?? null) === 'Superloop'
                    ? 'Completed'
                    : null,

                'order_stage' => 'Completed',
                'technology_type' => $data['technologyType'] ?? null,

                'access_id' => $data['access_id'] ?? null,
                'username' => $username,
                'password' => $data['rad_pass'] ?? null,
                'ip_address' => $ip_address,
                'realm_id' => $data['realmId'] ?? null,

                'user_name' => $data['user'] ?? null,
                'user_email' => $data['user_email'] ?? null,

                'dhcp1_created' => 0,
                'dhcp2_created' => 0,

                'retail_account' => $data['retail_account'] ?? null,
                'mrc' => $data['mrc'] ?? null,
                'install_fee' => $data['install_fee'] ?? null,

                'radius_update_required' => $data['show_radius'] ?? null,
            ];

            OrderDetails::on('mysql')->create($orderdata);

            // Create Service
            $servicedata = [
                'order_id' => $data['orderId'] ?? null,
                'service_id' => $data['serviceId'] ?? null,
                'technology_type' => $data['technologyType'] ?? null,

                'avc_id' => $data['avc_id'] ?? null,
                'cvlan' => $data['cvlan'] ?? null,
                'svlan' => $data['svlan'] ?? null,

                'manually_added_service' => 'Yes',
                'ticket_reference' => $data['ticketRef'] ?? null,
                'plan_speed' => $planSpeed,
                'reference' => $data['reference'] ?? null,

                'service_status' => 'Activated',
                'loc_id' => $data['loc_id'] ?? null,

                'username' => $username,
                'password' => $data['rad_pass'] ?? null,
                'ip_address' => $ip_address,

                'order_type' => match ($data['ordersType'] ?? null) {
                    'new' => 'New Order',
                    'transfer' => 'Transfer Order',
                    default => null,
                },

                'address' => $address,
                'service_type' => $data['service_type'] ?? null,
                'carrier' => $data['service_provider'] ?? null,

                'reseller' => $data['reseller'] ?? null,
                'reseller_id' => $data['resellerId'] ?? null,
                'end_user' => $data['customer_name'] ?? null,

                'access_id' => $data['access_id'] ?? null,
                'service_restoration_sla' => $data['service_restoration_sla'] ?? null,

                'service_activation_date' => $data['duedate'] ?? null,
            ];

            ServiceDetail::on('mysql')->create($servicedata);

            // Update Radius IP
            if ($radius_ip) {
                $radius_ip->buroflow_reference = $data['reference'];
                $radius_ip->save();

                
            }

            // Get created order
            $createdOrder = OrderDetails::on('mysql')->where('reference', $data['reference'])->first();
        	$createdService = ServiceDetail::on('mysql')->where('reference', $data['reference'])->first();

            // Create Radius
            if (isset($data['show_radius']) && $data['show_radius'] == true) {
                $radiusService->create($createdOrder);
            }

            // DHCP (IPOE only)
            if (($data['service_type'] ?? null) === 'IPOE' && $ip_address) {
            	$dhcpResults = $this->createDHCP($data['svlan'], $data['cvlan'], $ip_address, $createdOrder);
                    // Check if any errors exist
                    $hasErrors = collect($dhcpResults)->contains(function($serverResult) {
                        return !empty($serverResult['errors']);
                    });

                    if ($hasErrors) {

                        $maildata = [
                            "email" => ['thulshibitzify@gmail.com','devendran.pineni@buroserv.com.au','ritu.agarwal@buroserv.com.au'],
                            "title" => 'DHCP Creation Failed '.$createdOrder->reference.' - '. $createdOrder->end_user
                        ];

                        $body = "
                            DHCP Creation Failed<br><br>

                            Dear Customer,<br><br>

                            DHCP creation has failed due to an API error.<br><br>

                            <strong>Service Details:</strong><br>
                            SLAN: {$createdService->svlan}<br>
                            CLAN: {$createdService->cvlan}<br>
                            IP Address: {$createdService->ip_address}<br>
                            AVC ID: {$createdService->avc_id}<br><br>

                            Best Regards,<br>
                            Buroserv Provisioning Team
                        ";

						Mail::send([], [], function ($message) use ($maildata, $body) {
						    $message->to($maildata["email"])
        						->subject($maildata["title"])
        						->html($body);
						});

                        EmailDetail::on('mysql')->create([
                            'reference' => $createdOrder->reference,
                            'email_sub' => 'DHCP Creation Failed '.$createdOrder->reference.' - '. $createdOrder->end_user,
                            'email_address' => implode(',', $maildata["email"])
                        ]);
                    }
                
            }

        	Notification::make()
                ->title('Success: Service added successfully.')
                ->success()
                ->persistent()
                ->send();
        
			return redirect()->route('show.nbn-service', $createdService->id);
        } catch (\Exception $e) {
            Notification::make()
                ->title('Error: ' . $e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public function createDHCP(string $slan, string $clan, string $ipAddress, OrderDetails $order): array
    {
        $result = [];

        if ($slan === '0' || $clan === '0') {
            return ['errors' => ['SLAN or CLAN cannot be 0']];
        }

        $servers = [
            'eqxmktipoe.buroserv.com.au',
            'gsmktipoe.buroserv.com.au'
        ];

        foreach ($servers as $server) {
            $radiusIP = RadiusIP::on('mysql')->where('ip_address', $ipAddress)->first();

            $gatewayIp = null;

            if ($radiusIP) {
                $gatewayIp = $server === 'eqxmktipoe.buroserv.com.au'
                    ? ($radiusIP->gateway_ip2 ?? null)
                    : ($radiusIP->gateway_ip1 ?? null);
            }

            $gatewayIp = $gatewayIp ?: (
                $server === 'eqxmktipoe.buroserv.com.au'
                    ? '103.232.196.2'
                    : '103.232.196.1'
            );

            $serverResult = [
                'server' => $server,
                'vlan' => null,
                'ip' => null,
                'dhcp' => null,
                'filter' => null,
                'errors' => []
            ];

            $baseUrl = "https://$server/rest/";
            $headers = ['Content-Type' => 'application/json'];

            // Create VLAN
            $vlanData = [
                "arp" => "proxy-arp",
                "disabled" => "false",
                "interface" => "Vlan$slan",
                "mtu" => "1500",
                "name" => "Vlan$slan.$clan",
                "use-service-tag" => "false",
                "vlan-id" => $clan
            ];

            $vlanResp = $this->sendRequest($baseUrl . "interface/vlan", $vlanData, $headers, $server);

            NBNTraceLog::create([
                'buroflow_reference' => $order->reference,
                'action' => 'VLAN Creation',
                'response' => json_encode($vlanResp)
            ]);

            if ($vlanResp['error']) {
                $serverResult['vlan'] = 'No';
                $serverResult['errors'][] = "VLAN creation failed: " . $vlanResp['message'];
                $result[] = $serverResult;
                continue;
            }
            $serverResult['vlan'] = 'Yes';

            // Create IP 
            $ipData = [
                "address" => "$gatewayIp/32",
                "disabled" => "false",
                "interface" => "Vlan$slan.$clan",
                "network" => $ipAddress
            ];

            $ipResp = $this->sendRequest($baseUrl . "ip/address", $ipData, $headers, $server);

            NBNTraceLog::create([
                'buroflow_reference' => $order->reference,
                'action' => 'IP Creation',
                'response' => json_encode($ipResp)
            ]);

            if ($ipResp['error']) {
                $serverResult['ip'] = 'No';
                $serverResult['errors'][] = "IP creation failed: " . $ipResp['message'];
                $result[] = $serverResult;
                continue;
            }
            $serverResult['ip'] = 'Yes';

            // Create DHCP
            $dhcpData = [
                "interface" => "Vlan$slan.$clan",
                "disabled" => "false",
                "name" => "Vlan$slan.$clan",
                "use-radius" => "yes",
                "add-arp" => "yes",
                "lease-script" => "IPOERoute"
            ];

            $dhcpResp = $this->sendRequest($baseUrl . "ip/dhcp-server", $dhcpData, $headers, $server);

            NBNTraceLog::create([
                'buroflow_reference' => $order->reference,
                'action' => 'DHCP Creation',
                'response' => json_encode($dhcpResp)
            ]);

            if ($dhcpResp['error']) {
                $serverResult['dhcp'] = 'No';
                $serverResult['errors'][] = "DHCP server creation failed: " . $dhcpResp['message'];
                $result[] = $serverResult;
                continue;
            }
            $serverResult['dhcp'] = 'Yes';

            //Update Order
            if ($server === 'gsmktipoe.buroserv.com.au') {
                $order->dhcp1_created = 1;
            } else {
                $order->dhcp2_created = 1;
            }
            $order->save();

            // Filter 
            $filterData = [
                "chain" => "BURONET-IPV4-IBGP-STATICS",
                "disabled" => "false",
                "rule" => "if (dst in $ipAddress/32 && dst-len==32) {reject}",
                "comment" => $ipAddress,
                "place-before" => "0"
            ];

            $filterResp = $this->sendRequest($baseUrl . "routing/filter/rule", $filterData, $headers, $server);

            NBNTraceLog::create([
                'buroflow_reference' => $order->reference,
                'action' => 'Filter Creation',
                'response' => json_encode($filterResp)
            ]);

            if ($filterResp['error']) {
                $serverResult['filter'] = 'No';
                $serverResult['errors'][] = "Filter creation failed: " . $filterResp['message'];
                $result[] = $serverResult;
                continue;
            }
            $serverResult['filter'] = 'Yes';

            $result[] = $serverResult;
        }

        return $result;
    }

    protected function sendRequest(string $url, array $data, array $headers, string $router): array
    {
        try {

        $username = 'buroflow';
        $password = $router === 'gsmktipoe.buroserv.com.au'
            ? 'fhu37hfjyu7erh*tU'
            : 'qehf73j2*fdsh712jhkasdu7GHyt62jH';

            $response = Http::withBasicAuth($username, $password)
                ->withHeaders($headers)
                ->timeout(30)
                ->put($url, $data);
            if ($response->successful()) {
                return [
                    'error' => false,
                    'data'  => $response->json()
                ];
            }

            return [
                'error' => true,
                'message' => $response->body(),
                'status' => $response->status()
            ];

        } catch (\Exception $e) {

            return [
                'error' => true,
                'message' => $e->getMessage()
            ];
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
        $this->unit_number      = $address['unit_identifier'];
        $this->street_name       = $address['street'];
        $this->street_number      = $address['street_number_1'];

        $this->suburb       = $address['locality_name'];
        $this->state      = $address['state_territory'];
        $this->post_code      = $address['postcode'];

    }

    public function render()
    {
        return view('livewire.superloop.add-services', [
            'header' => 'Add NBN Service',
        ]);
    }
}
