<?php

namespace App\Http\Livewire\Superloop;

use App\Http\Livewire\Superloop\ServiceDetail as SuperloopServiceDetail;
use App\Models\NBNTraceLog;
use Livewire\Component;
use Closure;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use App\Models\realm;
use App\Models\Reseller;
use App\Models\NbnOrder;
use App\Models\Tenant;
use App\Models\NBNSpeeds;
use App\Models\RadiusIP;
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
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Facades\Blade;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use App\Models\IPOERadcheck;
use App\Models\IPOERadreply;
use App\Models\IPOERadusergroup;
use App\Models\OrderDetails;
use App\Models\ServiceDetail;
use App\Models\NBNServiceActionLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;

class UpdateServices extends Component implements HasForms
{
    use InteractsWithForms;
    public $resellers;
	public $realm;

    public $buroflowReference;
    public $post_code;
    public $state;
    public $unit_number;
    public $street_number;
    public $suburb;
    public $street_name;
    public $radius_password;
    public $service_type;
    public $avc_id;
    public $layout_id;
    public $user;
    public $resellerId;
    public $selected_radius_ip;
    public $update_address= false;
	public $rad_ip;
	protected $listeners = [
    	'proceedSubmit',
    	'autocompleted',
	];
	public ?array $realm_data = [];
	public $oldData = [];
	public $realmId;
	public $updateDHCP = true;
	public $updateRadius = true;
	public $loadError;
	public $mapped;
	public $service_record;
	public $order_record;
    public $orderId;
	public $serviceId;

	public function proceedSubmit()
	{
    	$this->submitConfirmed();
	}

    public function mount($id)
    {
    	if (!tenant() || tenant()->id !== 'admin2') {
        	abort(403, 'Unauthorized');
    	}
    
        if (!$id) {
            $this->loadError = 'No Service ID provided.';
            return;
        }

        $this->service_record = ServiceDetail::on('mysql')->find($id);

        if (!$this->service_record) {
            abort(404, 'Service not found');
        }

        $this->order_record = OrderDetails::on('mysql')
            ->where('service_id', $this->service_record->service_id)
            ->first();

        $recordDetails = collect($this->service_record->toArray())
            ->merge($this->order_record ? $this->order_record->toArray() : [])
            ->toArray();

        $recordDetails = (object) $recordDetails;
        $this->user = Auth::user();
        $this->resellers = $this->fetchResellers();
        $this->mapCardDetails($recordDetails);
    }


    protected function mapCardDetails($recordDetails)
    {
        $orderType = null ;
    	
		if($recordDetails->order_type == 'New Order'){
        	$orderType = 'new';
        }elseif($recordDetails->order_type == 'Transfer Order'){
        	$orderType = 'transfer';
        }
    
    	$rawUser = $recordDetails->username ?? null;
    	if ($rawUser && str_contains($rawUser, '@')) {
    		[$username] = explode('@', $rawUser, 2);
		} else {
		    $username = $rawUser;
		}
    
		$realm = null;

		if ($rawUser && str_contains($rawUser, '@')) {
    		[$username, $domain] = explode('@', $rawUser, 2);

    		$realmRecord = Realm::on('mysql')->where('realm_name', '@' . $domain)->first();
    		if ($realmRecord) {
        		$realm = $realmRecord->realm_name;
    			$realmId = $realmRecord->realm_id;
    		}
		}
    	
        $service_provider = $recordDetails->carrier;
		$speed = NBNSpeeds::on('mysql')->where('speed',$recordDetails->service_speed)->first();

    	$rad_IP = null;

    	if($recordDetails->service_type === 'IPOE'){
        	$showRadius = true;
        	$rad_IP = RadiusIP::on('mysql')->where('ip_address', $recordDetails->ip_address)->first(); 
        }elseif($recordDetails->service_type === 'PPPOE'){
            if($recordDetails->radius_update_required == true){
            	$showRadius = true;
            	$rad_IP = RadiusIP::on('mysql')->where('ip_address', $recordDetails->ip_address)->first(); 
            }else{
            	$showRadius = false;
            	if(!empty($recordDetails->ip_address)){
                	$rad_IP = RadiusIP::on('mysql')->where('ip_address', $recordDetails->ip_address)->first();
                }
            	
            }
        }
        $contractTerm = $recordDetails->customer_term ?? '0';
        $mapped = [
            'service_type'            => $recordDetails->service_type ?? '',
            'reference'               => $recordDetails->reference ?? null,
            'loc_id'                  => $recordDetails->loc_id ?? null,
            'reseller'                => $recordDetails->reseller ?? null,
        	'resellerId'              => $recordDetails->reseller_id ?? null,
            'reseller_phone'          => $recordDetails->reseller_mobile_contact ?? null,
            'reseller_email'          => $recordDetails->reseller_email ?? null,
            'customer_name'      	  => $recordDetails->end_user ?? null,
            'customer_reference'      => $recordDetails->customer_reference ?? null,
            'retail_account'          => $recordDetails->retail_account ?? null,
            'mrc'                     => $recordDetails->mrc ?? null,
            'install_fee'             => $recordDetails->install_fee ?? null,
            'site_name'               => $recordDetails->site_name ?? null,
            'ordersType'              => $orderType,
            'orderId'                 => $recordDetails->order_id ?? null,
            'serviceId'               => $recordDetails->service_id ?? null,
            'avc_id'     			  => $recordDetails->avc_id ?? null,
            'ticketRef'               => $recordDetails->ticketRef ?? null,
            'svlan'                   => $recordDetails->svlan ?? null,
            'cvlan'                   => $recordDetails->cvlan ?? null,
            'technologyType'          => $recordDetails->technology_type ?? null,
            'infrastructureId'        => $recordDetails->infrastructure_id ?? null,
            'portId'                  => $recordDetails->port_id ?? null,
            'rad_user'                => $username ?? null,
        	'realm'		              => $realm ?? null,
            'rad_pass'                => $recordDetails->password ?? null,
        	'rad_ip' 				  => $rad_IP?->id,
        	'radiusIP_id'			  => $rad_IP?->id,
        	'unit_number'             => $recordDetails->unit_number ?? null,
        	'street_number'           => $recordDetails->street_number ?? null,
        	'street_name'             => $recordDetails->street_name ?? null,
        	'suburb'                  => $recordDetails->suburb ?? null,
        	'state'                   => $recordDetails->state ?? null,
        	'post_code'               => $recordDetails->post_code ?? null,
            'access_id'               => $recordDetails->access_id ?? null,
            'contact_name'            => $recordDetails->contact_name ?? null,
            'contact_email'           => $recordDetails->contact_email ?? null,
            'contact_phone'           => $recordDetails->contact_phone ?? null,
            'customer_term'           => $contractTerm ?? null,
        	'service_provider'        => $service_provider ?? null,
        	'service_speed'           => $speed->id ?? null, 
        	'duedate'   			  => $recordDetails->service_activation_date ?? null,
        	'realmId'				  => $realmId ?? null,
        ];
// dd($mapped);
        $this->mapped  = $mapped; 
        $this->oldData = $mapped;
        $this->form->fill($mapped);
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


    protected function getFormSchema(): array
    {
        return [
              Wizard::make([
                Wizard\Step::make('Update NBN Service')
                    ->icon('gmdi-edit-o')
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
                    		->disabled()
//                     		->afterStateUpdated(function ($state, callable $set, $get) {

// 						    // Get full IP object instead of just ID
// 						    $this->selected_radius_ip = $this->radiusIPList($state)->first();

// 						    $radIp = $this->selected_radius_ip?->ip_address;
// 						    $radIpId = $this->selected_radius_ip?->id;

//                             $set('rad_ip', $radIp);
//                             $set('radiusIP_id', $radIpId);

//                             if (empty($radIp)) {
//                                 $set('rad_ip_warning', 'IP addresses are exhausted.');

//                                 Notification::make()
//                                     ->warning()
//                                     ->title('IP addresses are exhausted')
//                                     ->body('No available IP addresses for the selected service type.')
//                                     ->send();
//                             } else {
//                                 $set('rad_ip_warning', null);
//                             }

//                             if ($get('service_type') === 'IPOE') {
//                                 $set('service_provider', 'superloop');
//                             }

//                         })
                            ->reactive()
                        	->columnSpan(5),

                        Hidden::make('user')
                            ->default($this->user['name'] ?? null),

                        TextInput::make('reference')
                            ->label('Buroflow Reference')
                            ->reactive()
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

                                $resellerModel = Reseller::on('tenant')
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
                                    $set('reseller_email', $resellerModel->reseller_email_address ?? null);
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
                        TextInput::make('reseller_email')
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
//                             ->afterStateUpdated(function ($state, callable $set, $get) {
//                                 // Ensure selected radius ip exists if not set
//                                 if ($this->selected_radius_ip == null) {
//                                     // $this->selected_radius_ip = $this->radiusIP($get('service_type'));
//                                     $this->selected_radius_ip = $this->radiusIPList($get('service_type'))->pluck('id')->first();
//                                 }

//                                 // Use the form value for ordersType
//                                 $ordersType = $get('ordersType');

//                                 $set('rad_ip', $ordersType ? $this->selected_radius_ip->ip_address ?? null : null);
//                                 $set('radiusIP_id', $ordersType ? $this->selected_radius_ip->id ?? null : null);
//                             })
                    		->disabled()
                            ->columnSpan(3),
                    
                    	TextInput::make('orderId')
                            ->label('Order ID')
                            ->required()
                    		->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $this->orderId = $state ?? null;
								if($this->orderId != $this->oldData['orderId']){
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
                                }else {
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
								if($this->serviceId != $this->oldData['serviceId']){
                                    // Check if this Order ID is already assigned to an activated service
                                    $exists = ServiceDetail::on('mysql')
                                        ->where('service_id', $this->serviceId)
                                        ->where('service_status', 'Activated')
                                        ->exists();

                                    if ($exists) {
                                        $set('service_id_warning', 'This Service ID is already allocated to an active service.');
                                    } else {
                                        $set('service_id_warning', null);
                                    }
                                }else {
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
								if($this->avc_id != $this->oldData['avc_id']){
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
                                }else {
                                        $set('avc_id_warning', null);
                                    }
                                
                            })
                            ->rule('regex:/^AVC\d{12}$/')
                            ->helperText(fn ($get) => $get('avc_id_warning') ? new HtmlString('<span class="text-red-600">' . e($get('avc_id_warning')) . '</span>') :  'Must start with "AVC" followed by 12 digits, e.g., AVC123456789012'),
                        
                    	// TextInput::make('ticketRef')
                    	// ->label('Ticket Reference')
                    	// ->columnSpan(3),
                    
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
                    		->columnSpan(12)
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
                            ->hidden(fn (Closure $get): bool => $get('service_provider') !== 'superloop')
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
                    		// Toggle::make('add_ip_manually')
                    		// ->label('Add Radius IP')
                    		// ->default(false)
                    		// ->reactive()
                    		// // ->disabled(fn (Closure $get): bool =>  $get('service_type') === 'IPOE')
                    		// ->columnSpan(12),
                    	Hidden::make('line_break')
                            ->columnSpan(12),
                    
                        // Radius Username: required when not IPOE
                        TextInput::make('rad_user')
                            ->label('Radius Username')
                            ->default(fn() => $this->buroflowReference ?? null)
                            ->required(fn (Closure $get) => $get('service_type') !== 'IPOE')
                            ->hidden(fn (Closure $get): bool =>  $get('service_type') === 'IPOE')
                            ->columnSpan(3),

                        // Realm: same conditional requirement as rad_user
                        Select::make('realm')
                            ->label('Realm')
                            ->required(fn (Closure $get) => $get('service_type') !== 'IPOE')
                            ->options(function (Closure $get) {
                                $options = $get('realm_options');
 
                                if (!empty($options)) {
                                    return $options;
                                }
 
                                if ($this->resellerId) {
                                    $resellerModel = Reseller::on('tenant')
                                        ->where('reseller_id', $this->resellerId)
                                        ->first();
 
                                    if ($resellerModel) {
                                        $vars = explode('|', $resellerModel->associated_realm ?? '');
 
                                        return Realm::on('mysql')
                                            ->whereIn('realm_id', $vars)
                                            ->pluck('realm_name', 'realm_name')
                                            ->toArray();
                                    }
                                }
 
                                return [];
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
                            ->hidden(fn (Closure $get): bool => $get('service_type') === 'IPOE'),
						
                        Hidden::make('realmId')
                            ->default(57),
                    
                        // Radius Password
                        TextInput::make('rad_pass')
                            ->label('Radius Password')
                            ->required(fn (Closure $get) => $get('service_type') !== 'IPOE')
                            ->default(fn() => $this->radius_password ?? null)
                            ->hidden(fn (Closure $get): bool => $get('service_type') === 'IPOE')
                            ->columnSpan(2),

                        // Radius IP Address
                        Select::make('rad_ip')
                            ->label('Radius IP')
                            ->required()
                    		->searchable()
                            // ->hidden(fn (Closure $get): bool => ($get('service_type') === 'PPPOE' || $get('service_type') === 'IPOE') && $get('add_ip_manually') !== false)
                    		->options(function () {
                                $options = $this->radiusIPList($this->service_type)
                                    ->pluck('ip_address', 'id')
                                    ->toArray();
                                    // get existing rad_ip into the list
                                    if ($this->rad_ip && !array_key_exists($this->rad_ip, $options)) {

                                        $ip = RadiusIP::on('mysql')
                                            ->where('id', $this->rad_ip)
                                            ->value('ip_address');

                                        if ($ip) {
                                            $options[$this->rad_ip] = $ip . ' (Current)';
                                        }
                                    }
                                return $options;
                            })
                    		->afterStateUpdated(function ($state, callable $set) {
                            	$this->radiusIP_id = $state;
                            	$set('radiusIP_id', $state);
                            })
                            // Check only when submitting/validating the form
						    ->rules([
                                function () {
                                    return function ($attribute, $value, $fail) {

                                        if (empty($value)) {
                                            return;
                                        }

                                        if ($this->rad_ip == $value) {
							                return;
							            }                                    

                                        // Get the actual IP address from RadiusIP ID
                                        $ipAddress = RadiusIP::on('mysql')
                                            ->where('id', $value)
                                            ->value('ip_address');

                                        if (!$ipAddress) {
                                            return;
                                        }

                                        // Check whether this IP is already assigned
                                        // to another Activated service
                                        $query = ServiceDetail::on('mysql')
                                            ->where('ip_address', $ipAddress)
                                            ->where('service_status', 'Activated');

                                        if ($query->exists()) {
                                            $fail(
                                                "The Radius IP {$ipAddress} is already assigned to another Activated service. Please select another IP."
                                            );
                                        }
                                    };
                                },
                            ])
                            ->columnSpan(2),
                    	// Manual IP Address
//                         TextInput::make('text_ip_address')
//                             ->label('Add IP Manually')
//                             // ->required(fn (Closure $get) => $get('add_ip_manually'))
//                             ->hidden(fn (Closure $get): bool => ($get('service_type') === 'PPPOE' || $get('service_type') === 'IPOE') && $get('add_ip_manually') === false)
//                     		->reactive()
//                             ->afterStateUpdated(function ($state, callable $set) {
//                                 $this->text_ip_address = $state ?? null;

//                                 if (!$this->text_ip_address) {
//                                     $set('ip_address_warning', null);
//                                     return;
//                                 }

//                                 // Check in service_details
//                                 $existsInService = ServiceDetail::on('mysql')
//                                     ->where('ip_address', $this->text_ip_address)
//                                     ->where('service_status', 'Activated')
//                                     ->exists();

//                                 // Check in radius_ips table
//                                 $existsInRadius = RadiusIP::on('mysql')
//                                     ->where('ip_address', $this->text_ip_address)
//                                     ->exists();

//                                 if ($existsInService && $existsInRadius) {
//                                     $set('ip_address_warning', 'This IP Address is already allocated to an active service and exists in Radius.');
//                                 } elseif ($existsInService) {
//                                     $set('ip_address_warning', 'This IP Address is already allocated to an active service.');
//                                 } elseif ($existsInRadius) {
//                                     $set('ip_address_warning', 'This IP Address already exists in Radius.');
//                                 } else {
//                                     $set('ip_address_warning', null);
//                                 }
//                             })
//                             ->helperText(fn ($get) => $get('ip_address_warning') ? new HtmlString('<span class="text-red-600">' . e($get('ip_address_warning')) . '</span>') : '')
//                             ->columnSpan(2),

                        // Radius IP table id
                        Hidden::make('radiusIP_id')
                            ->dehydrated(true),
                    	
						
						Checkbox::make('updateRadius')
							->label('Update Radius')
                    		->default(true)
                    		->disabled(!in_array(Auth::id(), [75, 138, 79]))
                    		->dehydrated(true)
							->columnSpan(12),

						Checkbox::make('updateDHCP')
							->label('Update DHCP')
                    		->default(true)
                    		->disabled(!in_array(Auth::id(), [75, 138, 79]))
                    		->dehydrated(true)   
                            ->visible(fn (callable $get) => $get('service_type') === 'IPOE')                 		
                            ->hidden(fn (\Closure $get): bool =>  $get('service_type') !== 'IPOE')
                    		// ->hidden()
							->columnSpan(12),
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
                    		// ->disabled()
                            // ->default(fn (callable $get) => $get('service_type') === 'IPOE' ? 'superloop' : null)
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
                        Select::make('service_speed')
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
                            ->columnSpan(2)
                            ->required(fn (Closure $get) => $get('service_provider') === 'superloop')
                            ->hidden(fn (Closure $get) => $get('service_provider') !== 'superloop'),

                        // Only show for SUPERLOOP
                        TextInput::make('contact_phone')
                            ->label('Site Phone')
                            ->columnSpan(2)
                            ->rules(['required', 'regex:/^\\S*$/', 'not_regex:/^1300\\d{6}$/', 'regex:/^\\d{10}$/', 'not_regex:/^61/'])
                            ->required(fn (Closure $get) => $get('service_provider') === 'superloop')
                            ->hidden(fn (Closure $get): bool => $get('service_provider') !== 'superloop'),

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

    	if (!empty($data['updateRadius']) && $data['updateRadius'] == 1) {
        	$message = "Are you sure you want to update the radius?";
    	} else {
        	$message = "Are you sure you want to keep the current radius?";
    	}

    	$this->dispatchBrowserEvent('confirm-submit', [
        	'message' => $message,
    	]);
	}

	public function submitConfirmed()
	{

        $newData = $this->form->getState();
        $oldData = $this->oldData;
		$data = $newData;
    
//     	if(!empty($data['text_ip_address']) && empty($data['rad_ip'])){
        
// 			RadiusIP::on('mysql')->create([
//                     'ip_address'         => $data['text_ip_address'],
//                     'buroflow_reference' => '',
//                     'user_id'            => null,
//                     'pppoe'              => ($data['service_type'] === 'PPPOE') ? 1 : 0,
//                     'ipoe'               => ($data['service_type'] === 'IPOE') ? 1 : 0,
//                     'created_at'         => now(),
//                     'updated_at'         => now(),
//                     'status'             => null,
//             ]);
        
//         	//get the created
//         	$manual_radius_ip = RadiusIP::on('mysql')->where('ip_address',$data['text_ip_address'])->first();
//         	$manualRadIp = $manual_radius_ip?->ip_address;
// 			$manualRadIpId = $manual_radius_ip?->id;

//             $data['rad_ip'] = $manualRadIpId;
//             $data['radiusIP_id'] = $manualRadIpId;
//         }

        if (empty($oldData)) {
            Notification::make()
                ->danger()
                ->title('Original data missing')
                ->send();
            return;
        }
    
		if (!empty($data['updateRadius']) && $data['updateRadius'] == 1) {
    		$updated = $this->updateRadius($oldData, $data);

    		if (!$updated) {
        		return;
    		}
		}
    	if (!empty($data['updateDHCP']) && $data['updateDHCP'] == 1) {
    		$deleteExist = $this->terminateDhcpAndInterfaces($oldData['rad_ip'], $oldData['cvlan'], $oldData['svlan']);

            if ($deleteExist === true) {
                $dhcpResults = $this->createDHCP($data['svlan'], $data['cvlan'], $data['rad_ip'], $data);

                // Check if any errors exist
                $hasErrors = collect($dhcpResults)->contains(function($serverResult) {
                    return !empty($serverResult['errors']);
                });

                if ($hasErrors) {
                    // Show warning notification
                    $messages = [];
                    foreach ($dhcpResults as $res) {
                        if (!empty($res['errors'])) {
                            $messages[] = $res['server'] . ": " . implode(", ", $res['errors']);
                        }
                    }
                    Notification::make()
                		->warning()
                		->title("Some operations failed:\n" . implode("\n", $messages))
                		->send();
                } else {
                    Notification::make()
                		->success()
                		->title("All DHCP operations completed successfully!")
                		->send();
                }
            }
		}

        // update existing card
        if (($data['service_provider'])) {

            if($data['service_type'] == 'IPOE'){
                $username = '';
            }elseif($data['service_type'] == 'PPPOE'){
                if (!empty($data['rad_user']) || !empty($data['realm'])) {
                    $username = $this->buildUsername($data);
                } 
            }

            $plan = $this->resolvePlan($data['service_speed']);
            
            if (!$plan || empty($plan['speed_mbps'])) {
                throw new \Exception('Invalid plan or speed not found');
            }

            if(!empty($data['rad_ip'])){
                $radIp = RadiusIP::on('mysql')->where('id', $data['rad_ip'])->first();
            }else{
                $radIp = null;
            }

            $planSpeed = $plan['speed_mbps'];
            if (!str_contains($planSpeed, '/')) {
                throw new \Exception('Invalid speed format');
            }

        	$address = ($data['unit_number'] ?? '') . ' ' .
                        ($data['street_number'] ?? '') . ' ' .
                        ($data['street_name'] ?? '') . ', ' .
                        ($data['suburb'] ?? '') . ' ' .
                        ($data['state'] ?? '') . ' ' .
                        ($data['post_code'] ?? '');
        	
        
        	$service = $this->service_record;
        	$order = $this->order_record;
        
        	//Update Service

            $service->update([
                'order_id'         => $data['orderId'] ?? null,
                'service_id'       => $data['serviceId'] ?? null,
                'technology_type'  => $data['technologyType'] ?? null,
                'avc_id'           => $data['avc_id'] ?? null,
                'svlan'             => $data['svlan'] ?? null,
                'cvlan'             => $data['cvlan'] ?? null,
                'plan_speed'    => $planSpeed ?? null,
                'reference'        => $data['reference'] ?? null,
                'loc_id'           => $data['loc_id'] ?? null,
                'username' => $username ?? null,
                'password' => $data['rad_pass'] ?? null,
                'ip_address'       => $radIp->ip_address ?? null,
                'order_type'     => match ($data['ordersType']) {'new' => 'New Order', 'transfer' => 'Transfer Order', default => null},
                'address'		=> $address ?? null,
                'service_type'     => $data['service_type'] ?? null,
                'carrier' => $data['service_provider'] ?? null,
                'reseller'    => $data['reseller'] ?? null,
                'reseller_id'      => $data['resellerId'] ?? null,
                'end_user'       => $data['customer_name'] ?? null,
                'access_id'       => $data['access_id'] ?? null,
                'service_activation_date'  => !empty($data['duedate'])
                    ? Carbon::parse($data['duedate'])->format('Y-m-d H:i:s')
                    : null,
            	'manually_updated_at'      => now(),
                'manually_updated_by_user' => Auth::user()->name,
                'old_values'               => json_encode($oldData),
                'new_values'               => json_encode($data),
            ]);
        
            //Update Order

            $order->update([
                'order_id'         => $data['orderId'] ?? null,
                'loc_id'           => $data['loc_id'] ?? null,
                'contact_name'    => $data['contact_name'] ?? null,
                'contact_email'   => $data['contact_email'] ?? null,
                'contact_phone'   => $data['contact_phone'] ?? null,
                'infrastructure_id' => $data['infrastructureId'] ?? null,
                'port_id'           => $data['portId'] ?? null,
                'customer_reference'  => $data['customer_reference'] ?? null,
				'aggregation_method' => match ($data['service_type']) {'IPOE' => 'ETHERNET', 'PPPOE' => 'L2TP', default => null},
            	'access_id'       => $data['access_id'] ?? null,
                'username' => $username ?? null,
                'password' => $data['rad_pass'] ?? null,
                'ip_address'       => $radIp->ip_address ?? null,
                'realm_id'        => $data['realmId'] ?? null,
                'customer_term'    => $data['customer_term'] ?? null,
                'reseller'    => $data['reseller'] ?? null,
                'reseller_id'      => $data['resellerId'] ?? null,
                'reseller_mobile_contact'   => $data['reseller_phone'] ?? null,
                'reseller_email'   => $data['reseller_email'] ?? null,
                'end_user'       => $data['customer_name'] ?? null,
                'site_name'           => $data['site_name'] ?? null,
                'unit_number'     => $data['unit_number'] ?? null,
                'street_number'   => $data['street_number'] ?? null,
                'street_name'     => $data['street_name'] ?? null,
                'suburb'          => $data['suburb'] ?? null,
                'state'           => $data['state'] ?? null,
                'post_code'       => $data['post_code'] ?? null,
                'service_type'     => $data['service_type'] ?? null,
                'address'		=> $address ?? null,
                'carrier' => $data['service_provider'] ?? null,
                'reference'        => $data['reference'] ?? null,
                'order_type'     => match ($data['ordersType']) {'new' => 'New Order', 'transfer' => 'Transfer Order', default => null},
                'service_id'       => $data['serviceId'] ?? null,
                'avc_id'           => $data['avc_id'] ?? null,
                'service_speed'    => $planSpeed ?? null,
                'retail_account'      => $data['retail_account'] ?? null,
                'mrc'             => $data['mrc'] ?? null,
                'install_fee'     => $data['install_fee'] ?? null,
                'technology_type'  => $data['technologyType'] ?? null,
            ]);
        
        	if ($oldData['rad_ip'] != $data['rad_ip'] && $data['rad_ip'] != null) {
            	            	
            	$oldIP = RadiusIP::on('mysql')->where('buroflow_reference',$data['reference'])->first(); //Remove Existing and free up the IP
            	if($oldIP){
                	$oldIP->buroflow_reference = '';
                	$oldIP->status = NULL;
                	$oldIP->user_id = NULL;
                	$oldIP->save();
                }
            
                $radiusIP = RadiusIP::on('mysql')->where('id',$data['rad_ip'])->first(); // Allocated the service to new IP
                if (!$radiusIP) {
                    throw new \Exception('Radius IP not found');
                }
                $user_id  = Auth::id();                
                $radiusIP->buroflow_reference = $data['reference'];
                $radiusIP->user_id = $user_id;
                $radiusIP->save();
            }
        
        	NBNServiceActionLog::on('mysql')->create([
        		'service_id'     => $data['serviceId'] ?? null,
        		'username'       => $username ?? null,
        		'password'       => $data['rad_pass'] ?? null,
        		'ipAddress'      => $radIp->ip_address ?? null,
        		'service_type'   => $oldData['service_type'],
        		'action'         => 'Updated',
        		'triggered_user' => Auth::user()->name ?? 'system',
        		'status'		 => 'Completed',
        		'tenant'         => tenant('id') ?? 'unknown',
                'old_values'     => json_encode($oldData),
                'new_values'     => json_encode($data),
    		]);
        
        	Notification::make()
			    ->title('Service Updated')
    			->success()
    			->persistent()
    			->send();
        
			return redirect()->route('show.nbn-service', $service->id);        
        }
    }

    private function buildUsername(array $data): string
    {
        return trim(($data['rad_user'] ?? '') . ($data['realm'] ?? ''));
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

    public function autocompleted($address): void
    {
        $this->unit_number      = $address['unit_identifier'];
        $this->street_name       = $address['street'];
        $this->street_number      = $address['street_number_1'];

        $this->suburb       = $address['locality_name'];
        $this->state      = $address['state_territory'];
        $this->post_code      = $address['postcode'];

    }

    protected function updateRadius(array $oldData, array $newData){
        try{
            DB::transaction(function () use ($oldData, $newData) {

                // Get correct IP from ID
                $oldIp = RadiusIP::on('mysql')
                    ->where('id', $oldData['rad_ip'] ?? null)
                    ->value('ip_address');

                $newIp = RadiusIP::on('mysql')
                    ->where('id', $newData['rad_ip'] ?? null)
                    ->value('ip_address');

                // PPPOE username
                $pppoeOldUsername = ($oldData['rad_user'] ?? '') . ($oldData['realm'] ?? '');
                $pppoeNewUsername = ($newData['rad_user'] ?? '') . ($newData['realm'] ?? '');

                // IPOE username
                $ipoeOldUsername = $oldData['avc_id'] ?? null;
                $ipoeNewUsername = $newData['avc_id'] ?? null;

                $oldUsername = $this->service_type === 'PPPOE'
                    ? $pppoeOldUsername
                    : $ipoeOldUsername;

                $newUsername = $this->service_type === 'PPPOE'
                    ? $pppoeNewUsername
                    : $ipoeNewUsername;

                // If new username is already exist return error
                if ($oldUsername !== $newUsername && $newUsername) {
                    if ($this->radiusUsernameExists($newUsername)) {
                        Notification::make()
                            ->danger()
                            ->title("Radius record already exists for username: {$newUsername}. Please Contact Support")
                            ->send();
                        return false; 
                    }
                }

                // Get old records
                $radCheckId = null;
                $radReplyId = null;
                $radUserGroupId = null;
                $ipoeRadCheckId = null;
                $ipoeRadReplyId = null;
                $ipoeRadUserGroupId = null;

                if ($oldUsername) {

                    // Common tables
                    $radCheckId = Radcheck::where('username', $oldUsername)->first();

                    $radReplyId = Radreply::where('username', $oldUsername)
                        ->where('value', $oldIp)
                        ->first();

                    $radUserGroupId = Radusergroup::where('username', $oldUsername)->first();
                    
					if (!$radCheckId || !$radReplyId || !$radUserGroupId) {
    					throw new \Exception('Old Radius record not found.');
					}
                
                    // IPOE tables
                    if ($this->service_type === 'IPOE') {
                        $ipoeRadCheckId = IPOERadcheck::where('username', $oldUsername)->first();

                        $ipoeRadReplyId = IPOERadreply::where('username', $oldUsername)
                            ->where('value', $oldIp)
                            ->first();

                        $ipoeRadUserGroupId = IPOERadusergroup::where('username', $oldUsername)->first();
                    
                    	if (!$ipoeRadCheckId || !$ipoeRadReplyId || !$ipoeRadUserGroupId) {
    						throw new \Exception('Old Radius record not found.');
						}
                    }
                }

                // Update or Create Username
                if ($oldUsername !== $newUsername && $newUsername) {

                    $radCheckId
                        ? Radcheck::where('id', $radCheckId->id)
                            ->update(['username' => $newUsername])
                        : Radcheck::create([
                            'username'  => $newUsername,
                            'attribute' => $this->service_type === 'PPPOE'
                                ? 'Cleartext-Password'
                                : 'Auth-Type',
                            'op'        => ':=',
                            'value'     => $this->service_type === 'PPPOE'
                                ? ($newData['rad_pass'] ?? '')
                                : 'Accept',
                        ]);

                    $radReplyId
                        ? Radreply::where('id', $radReplyId->id)
                            ->update(['username' => $newUsername])
                        : Radreply::create([
                            'username'  => $newUsername,
                            'attribute' => 'Framed-IP-Address',
                            'op'        => ':=',
                            'value'     => $newIp ?? '',
                        ]);

                    $radUserGroupId
                        ? Radusergroup::where('username', $oldUsername)
                            ->update(['username' => $newUsername])
                        : Radusergroup::create([
                            'username'  => $newUsername,
                            'groupname' => $this->service_type === 'PPPOE'
                                ? 'NBN-UNLIMITED'
                                : 'IPOE',
                            'priority'  => 0,
                        ]);

                    // IPOE Tables
                    if ($this->service_type === 'IPOE') {

                        $ipoeRadCheckId
                            ? IPOERadcheck::where('id', $ipoeRadCheckId->id)
                                ->update(['username' => $newUsername])
                            : IPOERadcheck::create([
                                'username'  => $newUsername,
                                'attribute' => 'Auth-Type',
                                'op'        => ':=',
                                'value'     => 'Accept',
                            ]);

                        $ipoeRadReplyId
                            ? IPOERadreply::where('id', $ipoeRadReplyId->id)
                                ->update(['username' => $newUsername])
                            : IPOERadreply::create([
                                'username'  => $newUsername,
                                'attribute' => 'Framed-IP-Address',
                                'op'        => ':=',
                                'value'     => $newIp ?? '',
                            ]);

                        $ipoeRadUserGroupId
                            ? IPOERadusergroup::where('username', $oldUsername)
                                ->update(['username' => $newUsername])
                            : IPOERadusergroup::create([
                                'username'  => $newUsername,
                                'groupname' => 'IPOE',
                                'priority'  => 0,
                            ]);
                    }
                }

                // Update IP
                if ($oldIp !== $newIp) {

                    if ($radReplyId) {
                        Radreply::where('id', $radReplyId->id)
                            ->update(['value' => $newIp]);
                    }

                    if ($this->service_type === 'IPOE' && $ipoeRadReplyId) {
                        IPOERadreply::where('id', $ipoeRadReplyId->id)
                            ->update(['value' => $newIp]);
                    }
                }

                // Update Password
                if (($oldData['rad_pass'] ?? null) !== ($newData['rad_pass'] ?? null)) {

                    if ($radCheckId) {
                        Radcheck::where('id', $radCheckId->id)
                            ->update(['value' => $newData['rad_pass']]);
                    }

                    if ($this->service_type === 'IPOE' && $ipoeRadCheckId) {
                        IPOERadcheck::where('id', $ipoeRadCheckId->id)
                            ->update(['value' => $newData['rad_pass']]);
                    }
                }
            });
        
        	Notification::make()
                ->success()
                ->title('Radius updated successfully')
                ->send();
            
            return true;
        }catch (\Exception $e) {

            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            return true;
        }
    }

    protected function radiusUsernameExists(string $username): bool
    {
        return Radcheck::where('username', $username)->exists()
            || Radreply::where('username', $username)->exists()
            || Radusergroup::where('username', $username)->exists()
            || IPOERadcheck::where('username', $username)->exists()
            || IPOERadreply::where('username', $username)->exists()
            || IPOERadusergroup::where('username', $username)->exists();
    }


	// Terminate DHCP
    public function terminateDhcpAndInterfaces(string $ipId, string $cvlan, string $svlan): bool
    {
        $ipAddress = RadiusIP::on('mysql')->where('id', $ipId)->value('ip_address');
        $routers = [
            'eqxmktipoe.buroserv.com.au',
            'gsmktipoe.buroserv.com.au',
        ];

        $filterComment = $ipAddress;
        $dhcpName = "Vlan{$svlan}.{$cvlan}";
        $vlanName = "Vlan{$svlan}.{$cvlan}";

        $overallSuccess = true;

        foreach ($routers as $router) {
            try {
                $allDeleted = true;

                $filterId = $this->getMikrotikResourceId($router, 'routing/filter/rule', ['comment' => $filterComment]);
                if ($filterId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'routing/filter/rule', $filterId)->successful();
                }

                $dhcpId = $this->getMikrotikResourceId($router, 'ip/dhcp-server', ['name' => $dhcpName]);
                if ($dhcpId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'ip/dhcp-server', $dhcpId)->successful();
                }

                $ipAddrId = $this->getMikrotikResourceId($router, 'ip/address', ['interface' => $vlanName]);
                if ($ipAddrId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'ip/address', $ipAddrId)->successful();
                }

                $vlanId = $this->getMikrotikResourceId($router, 'interface/vlan', ['name' => $vlanName]);
                if ($vlanId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'interface/vlan', $vlanId)->successful();
                }

                $overallSuccess &= $allDeleted;

            } catch (\Exception $e) {
                Log::error("Router cleanup failed for {$router}", ['error' => $e->getMessage()]);
                $overallSuccess = false;
            }
        }

        return $overallSuccess;
    }

    protected function getMikrotikResourceId($router, $endpoint, array $queryParams)
    {
        $username = '';
        $password = '';

        if ($router === 'gsmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'fhu37hfjyu7erh*tU';
        } elseif ($router === 'eqxmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'qehf73j2*fdsh712jhkasdu7GHyt62jH';
        }

        $response = Http::withBasicAuth($username, $password)
            ->get("https://{$router}/rest/{$endpoint}", $queryParams);

        if ($response->successful() && !empty($response->json())) {
            $data = $response->json();
            return $data[0]['.id'] ?? null;
        }

        return null;
    }

    protected function deleteMikrotikResource($router, $endpoint, $id)
    {
        $username = '';
        $password = '';

        if ($router === 'gsmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'fhu37hfjyu7erh*tU';
        } elseif ($router === 'eqxmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'qehf73j2*fdsh712jhkasdu7GHyt62jH';
        }

        return Http::withBasicAuth($username, $password)
            ->delete("https://{$router}/rest/{$endpoint}/{$id}");
    }

    // Creat New DHCP
    public function createDHCP(string $slan, string $clan, string $ipId, array $data): array
    {
        $ipAddress = RadiusIP::on('mysql')->where('id', $ipId)->value('ip_address');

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
                'buroflow_reference' => $data['reference'],
                'action' => 'VLAN Updated',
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
                'buroflow_reference' => $data['reference'],
                'action' => 'IP Updated',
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
                'buroflow_reference' => $data['reference'],
                'action' => 'DHCP Updated',
                'response' => json_encode($dhcpResp)
            ]);

            if ($dhcpResp['error']) {
                $serverResult['dhcp'] = 'No';
                $serverResult['errors'][] = "DHCP server creation failed: " . $dhcpResp['message'];
                $result[] = $serverResult;
                continue;
            }
            $serverResult['dhcp'] = 'Yes';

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
                'buroflow_reference' => $data['reference'],
                'action' => 'Filter Updated',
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

    public function render()
    {
        return view('livewire.superloop.update-services', [
            'header' => 'Update NBN Service',
        ]);
    }
}
