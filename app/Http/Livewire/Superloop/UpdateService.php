<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Closure;
use Illuminate\Support\HtmlString;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use App\Models\realm;
use App\Models\Reseller;
use App\Models\NbnOrder;
use App\Models\Tenant;
use App\Models\NBNSpeeds;
use App\Services\TenantService;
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
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use App\Models\IPOERadcheck;
use App\Models\IPOERadreply;
use App\Models\IPOERadusergroup;
use App\Models\NBNServiceActionLog;


class UpdateService extends Component implements HasForms
{
    use InteractsWithForms;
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
	public $rad_ip;
	protected $listeners = ['autocompleted'];
	public ?array $realm_data = [];
	public $oldData = [];
	public $realmId;
	public $updateDHCP = false;
	public $updateRadius = false;

    public function mount($card)
    {
        if (!$card) {
            $this->loadError = 'No card ID provided.';
            return;
        }

        $this->card_id = $card;
        $this->user = Auth::user();
        $this->radius_password = Str::random(8);
        $this->buroflowReference = date('ymdhis') . 'B';
        $this->resellers = $this->fetchResellers();

        try {
            $token = ZohoOauth::on('mysql')->latest()->first();

            if (!$token?->access_token) {
                throw new \Exception('Zoho token missing');
            }

            $response = Http::withHeaders([
                'Authorization' => 'Zoho-oauthtoken ' . $token->access_token,
            ])->get(
                'https://orchestly.zoho.com/blueprint/api/buroserv/job/' . $card
            );

            if (!$response->successful()) {
                throw new \Exception('Zoho API failed');
            }

            $cardDetails = $response->json('job_details');

            if ($cardDetails) {
                $this->mapCardDetails($cardDetails);

                $tenant = Tenant::where('id', 'admin2')->first();
                TenantService::switchToTenant($tenant);

                $resellerModel = \App\Models\Reseller::on('tenant')
                    ->where('reseller_id', $cardDetails['customfield_shorttext46'])
                    ->first();
                        
                if ($resellerModel) {
                    $associated_realm = $resellerModel->associated_realm ?? '';
                    $vars = explode('|', $associated_realm);

                    $realmOptions = realm::on('mysql')
                        ->whereIn('realm_id', $vars)
                        ->pluck('realm_name', 'realm_name')
                        ->toArray();

                    $this->form->fill([
                        'realm_options' => $realmOptions,
                        'realm'         => $this->mapped['realm'] ?? array_key_first($realmOptions),
                    ]);

                    $this->realm_data = $realmOptions;
                }
            }

        } catch (\Throwable $e) {
            $this->loadError = $e->getMessage();
        }

        $this->isLoading = false;
    }


    protected function mapCardDetails(array $card): void
    {

		$layoutId = $card['layout_id'] ?? null;
        $this->layout_id = $layoutId;

		if ($layoutId === '31914000001903207'|| $layoutId === '31914000008967923'|| $layoutId === '31914000009020091') {
    		$orderType = 'new';
		} elseif ($layoutId === '31914000000046029'|| $layoutId === '31914000009019507'|| $layoutId === '31914000009009787') {
    		$orderType = 'transfer';
		} 

    	$rawUser = $card['customfield_shorttext47'] ?? null;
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
    	if ($layoutId === '31914000008967923'|| $layoutId === '31914000009020091' || $layoutId === '31914000009019507'|| $layoutId === '31914000009009787') {
    		$service_provider = 'superloop';
		} elseif ($layoutId === '31914000001903207'|| $layoutId === '31914000000046029' ) {
    		$service_provider = 'aapt';
		} 
			if($service_provider === 'superloop'){
			$speed = NBNSpeeds::on('mysql')->where('speed',$card['customfield_shorttext104'])->first();
			}elseif($service_provider === 'aapt'){
                if ($layoutId == '31914000001903207') {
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

                } elseif ($layoutId == '31914000000046029') {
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
                }

                $planSpeed = null;

                if ($service_provider === 'aapt') {
                    $speedId = $card['customfield_dropdown6'] ?? null;

                    if ($speedId) {
                        // Reverse lookup: ID -> Speed Name
                        $planSpeed = array_search($speedId, $speedMap, true);
                        $speed = NBNSpeeds::on('mysql')->where('speed',$planSpeed)->first();
                    }
                }   

            }
    	$rad_IP = null;

    	if($card['customfield_shorttext101'] === 'IPOE'){
        	$showRadius = true;
        	$rad_IP = RadiusIP::on('mysql')->where('ip_address', $card['customfield_shorttext28'])->first(); 
        }elseif($card['customfield_shorttext101'] === 'PPPOE'){
            if(!empty($card['customfield_shorttext28'])){
            	$showRadius = true;
            	$rad_IP = RadiusIP::on('mysql')->where('ip_address', $card['customfield_shorttext28'])->first(); 
            	// dd($rad_IP->id);
            }else{
            	$showRadius = false;
            }
        }

        $selectedId = $card['customfield_dropdown14'] ?? null;

        $contractTerm = '0'; 

        if ($layoutId == '31914000001903207') { // NBN New
            $map = [
                '31914000014247692' => '0',
                '31914000014247690' => '12',
                '31914000014247688' => '24',
                '31914000014247686' => '36',
                '31914000014247684' => '48',
            ];

        } elseif ($layoutId == '31914000000046029') { // NBN Transfer
            $map = [
                '31914000014247832' => '0',
                '31914000014247830' => '12',
                '31914000014247828' => '24',
                '31914000014247826' => '36',
                '31914000014247824' => '48',
            ];

        } elseif ($layoutId == '31914000008967923') { // IPOE New
            $map = [
                '31914000014247650' => '0',
                '31914000014247648' => '12',
                '31914000014247646' => '24',
                '31914000014247644' => '36',
                '31914000014247642' => '48',
            ];

        } elseif ($layoutId == '31914000009019507') { // IPOE Transfer
            $map = [
                '31914000014247592' => '0',
                '31914000014247590' => '12',
                '31914000014247588' => '24',
                '31914000014247586' => '36',
                '31914000014247584' => '48',
            ];

        } elseif ($layoutId == '31914000009020091') { // PPPOE New
            $map = [
                '31914000014247534' => '0',
                '31914000014247532' => '12',
                '31914000014247530' => '24',
                '31914000014247528' => '36',
                '31914000014247526' => '48',
            ];

        } elseif ($layoutId == '31914000009009787') { // PPPOE Transfer
            $map = [
                '31914000001197934' => '0',
                '31914000001197935' => '12',
                '31914000001197936' => '24',
                '31914000001197937' => '36',
                '31914000001197938' => '48',
            ];
        }

        $contractTerm = $map[$selectedId] ?? '0';
       
    	

        $mapped = [
            'service_type'            => $card['customfield_shorttext101'] ?? 'PPPOE',
            'customfield_shorttext22' => $card['customfield_shorttext22'] ?? null,
            'customfield_shorttext14' => $card['customfield_shorttext14'] ?? null,
            'reseller'                => $card['customfield_shorttext24'] ?? null,
        	'resellerId'              => $card['customfield_shorttext46'] ?? null,
            'customfield_shorttext7'  => $card['customfield_shorttext7'] ?? null,
            'customfield_shorttext25' => $card['customfield_shorttext25'] ?? null,
            'customer_name'      	  => $card['customfield_shorttext21'] ?? null,
            'customer_reference'      => $card['customfield_shorttext18'] ?? null,
            'retail_account'          => $card['customfield_shorttext16'] ?? null,
            'mrc'                     => $card['customfield_shorttext55'] ?? null,
            'install_fee'             => $card['customfield_shorttext56'] ?? null,
            'site_name'               => $card['customfield_shorttext34'] ?? null,
            'ordersType'              => $orderType,
            'orderId'                 => $card['customfield_shorttext122'] ?? $card['customfield_shorttext36'] ?? null,
            'serviceId'               => $card['customfield_shorttext35'] ?? null,
            'avc_id'     			  => $card['customfield_shorttext100'] ?? null,
            'ticketRef'               => $card['customfield_shorttext176'] ?? null,
            'svlan'                   => $card['customfield_shorttext106'] ?? null,
            'cvlan'                   => $card['customfield_shorttext114'] ?? null,
            'technologyType'          => $card['customfield_shorttext117'] ?? null,
            'infrastructureId'        => $card['customfield_shorttext113'] ?? null,
            'portId'                  => $card['customfield_shorttext115'] ?? null,
        	'show_radius' 			  => $showRadius ?? false,
            'rad_user'                => $username ?? null,
        	'realm'		              => $realm ?? null,
            'rad_pass'                => $card['customfield_shorttext49'] ?? null,
        	'rad_ip' 				  => $rad_IP?->id,
        	'radiusIP_id'			  => $rad_IP?->id,
        	'customfield_shorttext20' => $card['customfield_shorttext20'] ?? null,
        	'customfield_shorttext23' => $card['customfield_shorttext23'] ?? null,
        	'customfield_shorttext9'  => $card['customfield_shorttext9'] ?? null,
        	'customfield_shorttext8'  => $card['customfield_shorttext8'] ?? null,
        	'customfield_shorttext13' => $card['customfield_shorttext13'] ?? null,
        	'customfield_shorttext11' => $card['customfield_shorttext11'] ?? null,
            'access_id'               => $card['customfield_shorttext45'] ?? null,
            'contact_name'            => $card['customfield_shorttext52'] ?? null,
            'contact_email'           => $card['customfield_shorttext10'] ?? null,
            'contact_phone'           => $card['customfield_shorttext15'] ?? null,
            'customfield_dropdown14'  => $contractTerm ?? null,
        	'service_provider'        => $service_provider ?? null,
        	'customfield_dropdown6'   => $speed->id ?? null, 
        	'duedate'   			  => $card['customfield_date22_utc'] ?? $card['customfield_date6_utc'] ?? null, 
        	'card_id'				  => $card['id'],
        	'realmId'				  => $card['customfield_shorttext27'] ?? null,
        ];

        $this->mapped  = $mapped; 
        $this->oldData = $mapped;
        $this->form->fill($mapped);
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
                            ->reactive()
                        	->columnSpan(5),

                        Hidden::make('user')
                            ->default($this->user['name'] ?? null),

                        TextInput::make('customfield_shorttext22')
                            ->label('Buroflow Reference')
                            ->reactive()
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
                    		->disabled()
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
                        
                    	// TextInput::make('ticketRef')
                    	// ->label('Ticket Reference')
                    	// ->columnSpan(3),
                    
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
                            ->hidden(fn (\Closure $get): bool => $get('service_provider') !== 'superloop')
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
                            ->columnSpan(2),

                        // Radius IP table id
                        Hidden::make('radiusIP_id')
                            ->dehydrated(true),
                    	
						
						Checkbox::make('updateRadius')
							->label('Update Radius')
                            ->visible(fn (callable $get) => $get('show_radius') === true)
                    		// ->hidden()
							->columnSpan(12),

						Checkbox::make('updateDHCP')
							->label('Need to Update DHCP')   
                            // ->visible(fn (callable $get) => $get('show_radius') === true)                 		
                            // ->hidden(fn (\Closure $get): bool =>  $get('service_type') !== 'IPOE')
                    		->hidden()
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
                    		->disabled()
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
                            ->hidden(fn (\Closure $get): bool => $get('service_provider') !== 'superloop'),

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

        $newData = $this->form->getState();
        $oldData = $this->oldData;
		$data = $newData;
    	$card_id = $oldData['card_id'];
    
        if (empty($oldData)) {
            Notification::make()
                ->danger()
                ->title('Original data missing')
                ->send();
            return;
        }
    
		if (!empty($data['updateRadius']) && $data['updateRadius'] == 1) {
    		$updated = $this->updateRadius($oldData, $newData);

    		if (!$updated) {
        		return;
    		}
		}

        $postData = [];
        // update existing card
        if (($data['service_provider'] ?? null) === 'superloop') {

            if($data['service_type'] == 'IPOE'){
                $username = '';
            }elseif($data['service_type'] == 'PPPOE'){
                if (!empty($data['rad_user']) || !empty($data['realm'])) {
                    $username = $this->buildUsername($data);
                } 
            }

            $plan = $this->resolvePlan($data['customfield_dropdown6']);
            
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

            [$downloadSpeed, $uploadSpeed] = explode('/', $planSpeed);

            $download = (int) filter_var($downloadSpeed, FILTER_SANITIZE_NUMBER_INT);
            $upload   = (int) filter_var($uploadSpeed, FILTER_SANITIZE_NUMBER_INT);
        
            $layoutId = $this->layout_id;
            $selectedTerm = $data['customfield_dropdown14'] ?? '0'; // 0,12,24,36,48

            $map = [];

            if ($layoutId == '31914000008967923') { // IPOE New
                $map = [
                    '0'  => '31914000014247650',
                    '12' => '31914000014247648',
                    '24' => '31914000014247646',
                    '36' => '31914000014247644',
                    '48' => '31914000014247642',
                ];

            } elseif ($layoutId == '31914000009019507') { // IPOE Transfer
                $map = [
                    '0'  => '31914000014247592',
                    '12' => '31914000014247590',
                    '24' => '31914000014247588',
                    '36' => '31914000014247586',
                    '48' => '31914000014247584',
                ];

            } elseif ($layoutId == '31914000009020091') { // PPPOE New
                $map = [
                    '0'  => '31914000014247534',
                    '12' => '31914000014247532',
                    '24' => '31914000014247530',
                    '36' => '31914000014247528',
                    '48' => '31914000014247526',
                ];

            } elseif ($layoutId == '31914000009009787') { // PPPOE Transfer
                $map = [
                    '0'  => '31914000001197934',
                    '12' => '31914000001197935',
                    '24' => '31914000001197936',
                    '36' => '31914000001197937',
                    '48' => '31914000001197938',
                ];
            }

            //Get picklist ID from selected month
            $contractTermId = $map[$selectedTerm] ?? null;

            $postData = [
                'title' => ($data['customfield_shorttext22'] ?? '') . ' - ' . ($data['customfield_shorttext14'] ?? ''), //title
                'customfield_shorttext24'  => $data['reseller'] ?? '', //Reseller Name
                'customfield_shorttext46'  => $data['resellerId'] ?? '', //Reseller Id
                'customfield_shorttext7'  => $data['customfield_shorttext7'] ?? '', //Reseller Phone
                'customfield_shorttext25' => $data['customfield_shorttext25'] ?? '', //Reseller Email
                'customfield_shorttext21' => $data['customer_name'] ?? '', //Customer Name
                'customfield_shorttext34' => $data['site_name'] ?? '', //Site Name
                'customfield_shorttext20' => $data['customfield_shorttext20'] ?? '', // Unit Number
                'customfield_shorttext23' => $data['customfield_shorttext23'] ?? '', // Street Number
                'customfield_shorttext9'  => $data['customfield_shorttext9'] ?? '', // Street
                'customfield_shorttext13' => $data['customfield_shorttext13'] ?? '', // State
                'customfield_shorttext11' => $data['customfield_shorttext11'] ?? '', // Post Code
                'customfield_shorttext18' => $data['customer_reference'] ?? '', // Customer Ref
                'customfield_shorttext14' => $data['customfield_shorttext14'] ?? '', // Location Id
                'customfield_shorttext8'  => $data['customfield_shorttext8'], // Suburb
                'customfield_shorttext113' => $data['infrastructureId'] ?? '', // Infrastructure Id
                'customfield_shorttext115' => $data['portId'] ?? '', //Port Id
                'customfield_shorttext47' => $username, // User Name
                'customfield_shorttext49' => $data['rad_pass'] ?? '', // Radius Password
                'customfield_shorttext28' => $radIp->ip_address ?? '', // Radius IP Address
                'customfield_shorttext27' => $data['realmId'] ?? '',// Realm ID
                'customfield_shorttext16' => $data['retail_account'] ?? '', // Retail Account Number
                'customfield_shorttext55' => $data['mrc'] ?? '', // Mrc
                'customfield_shorttext56' => $data['install_fee'] ?? '', // Installation Fee
                'customfield_shorttext52' => $data['contact_name'] ?? '', // Contact Name
                'customfield_shorttext10' => $data['contact_email'] ?? '', //Contact Email
                'customfield_shorttext15' => $data['contact_phone'] ?? '', // Contact Phone
                'customfield_dropdown14' => $contractTermId ?? '', // Contract Term
                'customfield_shorttext117' => $data['technologyType'] ?? '', // Technology Type
                'customfield_shorttext104' => $planSpeed, // Plan Speed
                'customfield_shorttext114' => $data['cvlan'] ?? '', // cvlan
                'customfield_shorttext106' => $data['svlan'] ?? '', // svlan
                'customfield_shorttext35'  => $data['serviceId'] ?? '', // Service ID
                'customfield_shorttext122' => $data['orderId'] ?? '', // Order ID
                'customfield_shorttext100' => $data['avc_id'] ?? '', // AVC ID           	
                'customfield_shorttext128' => $download ?? '', //Download Speed
                'customfield_shorttext124' => $upload ?? '', // Upload Speed
                'customfield_shorttext178'=> 'Yes', //Card Updated
                'customfield_date22'   => !empty($data['duedate']) 
                    ? Carbon::parse($data['duedate'])->format('Y-m-d\TH:i:sO')
                    : null,
                
            ];
            $this->updateCard($card_id,$oldData, $newData,$postData);
        
        }elseif(($data['service_provider'] ?? null) === 'aapt'){
            $speed = NBNSpeeds::on('mysql')->find($data['customfield_dropdown6']);
            if(!empty($data['rad_ip'])){
                $radIp = RadiusIP::on('mysql')->where('id', $data['rad_ip'])->first();
            }else{
                $radIp = null;
            }

            $layoutId = $this->layout_id;
            if ($layoutId == '31914000001903207') {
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

            } elseif ($layoutId == '31914000000046029') {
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
            }
            $NBNSpeed = $speedMap[$speed->speed] ?? null;

            $layoutId = $this->layout_id;
            $selectedTerm = $data['customfield_dropdown14'] ?? '0'; // 0,12,24,36,48

            $map = [];

            if ($layoutId == '31914000001903207') { // NBN New
                $map = [
                    '0'  => '31914000014247692',
                    '12' => '31914000014247690',
                    '24' => '31914000014247688',
                    '36' => '31914000014247686',
                    '48' => '31914000014247684',
                ];

            } elseif ($layoutId == '31914000000046029') { // NBN Transfer
                $map = [
                    '0'  => '31914000014247832',
                    '12' => '31914000014247830',
                    '24' => '31914000014247828',
                    '36' => '31914000014247826',
                    '48' => '31914000014247824',
                ];

            } 

            //Get picklist ID from selected month
            $contractTermId = $map[$selectedTerm] ?? null;

            $postData = [
                'title'                   => $data['customfield_shorttext22'].' - '.$data['customfield_shorttext14'], // Buroflow Reference + LOC ID
                'customfield_shorttext53' => $data['user']['name'], // Buroflow User Name (Like Assignee)
                'customfield_shorttext54' => $data['user']['email'], // Buroflow User Email (Like Assignee)
                'customfield_date6'       => !empty($data['duedate'])
                    ? Carbon::parse($data['duedate'])->format('Y-m-d\TH:i:sO')
                    : null, 
                'customfield_dropdown6'   => $NBNSpeed, // NBN Speed
                'customfield_dropdown14'  => $contractTermId, // Contract term                    
                'customfield_shorttext11' => $data['customfield_shorttext11'], // Post Code
                'customfield_shorttext13' => $data['customfield_shorttext13'], // State
                'customfield_shorttext14' => $data['customfield_shorttext14'], // Location ID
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
                'customfield_shorttext36' => $data['orderId'] ?? '',
                'customfield_shorttext100' => $data['avc_id'] ?? '',
                'customfield_shorttext45' => $data['access_id'] ?? '',
                'customfield_shorttext178'=> 'Yes', //Card Updated
            ];

            if (isset($data['infrastructureId'])) {
                if (str_starts_with($data['infrastructureId'], 'NTD')) {
                    $postData['customfield_shorttext37'] = $data['infrastructureId']; // NTD ID
                } elseif (str_starts_with($data['infrastructureId'], 'CPI')) {
                    $postData['customfield_shorttext42'] = $data['infrastructureId']; // Copper pair ID
                }
            }
            $this->updateCard($card_id,$oldData, $newData,$postData);
        }
        
    }

    public function createNewCard($newData, $oldData, $postData){
            $token = ZohoOauth::on('mysql')->latest()->first();

            if (!$token || empty($token->access_token)) {
                throw new \Exception('Zoho OAuth token missing.');
            }

            $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
            $response = Http::asForm()->withHeaders([
                'Authorization' => $accessToken
                ])->post(
                    'https://orchestly.zoho.com/blueprint/api/buroserv/job', $postData);

            if (!$response->successful()) {
                throw new \Exception('Zoho API error: '.$response->body());
            }       
            $responseBody = $response->json();      
                        
            NbnOrder::on('mysql')
    			->where('card_id', $oldData['card_id'])
    			->update([
                    'reference' 		=> isset($responseBody['fields']['customfield_shorttext22']) ? $responseBody['fields']['customfield_shorttext22'] : null,
                    'card_id'           => isset($responseBody['id']) ? $responseBody['id'] : null,
                    'service_id'		=> isset($responseBody['fields']['customfield_shorttext35']) ? $responseBody['fields']['customfield_shorttext35'] : null,
                    'reseller_id'       => isset($responseBody['fields']['customfield_shorttext46']) ? $responseBody['fields']['customfield_shorttext46'] : null,
                    'reseller'          => isset($responseBody['fields']['customfield_shorttext24']) ? $responseBody['fields']['customfield_shorttext24'] : null,
                    'service_type'      => isset($responseBody['fields']['customfield_shorttext101']) ? $responseBody['fields']['customfield_shorttext101'] : null,
                    'loc_id'        	=> isset($responseBody['fields']['customfield_shorttext14']) ? $responseBody['fields']['customfield_shorttext14'] : null,
                    'address' 			=> 
                        (isset($responseBody['fields']['customfield_shorttext20']) ? $responseBody['fields']['customfield_shorttext20'] . ' ' : '') .
                        (isset($responseBody['fields']['customfield_shorttext23']) ? $responseBody['fields']['customfield_shorttext23'] . ' ' : '') .
                        (isset($responseBody['fields']['customfield_shorttext9']) ? $responseBody['fields']['customfield_shorttext9'] . ' ' : '') .
                        (isset($responseBody['fields']['customfield_shorttext8']) ? $responseBody['fields']['customfield_shorttext8'] . ' ' : '') .
                        (isset($responseBody['fields']['customfield_shorttext13']) ? $responseBody['fields']['customfield_shorttext13'] . ' ' : '') .
                        (isset($responseBody['fields']['customfield_shorttext11']) ? $responseBody['fields']['customfield_shorttext11'] : ''),
                    'end_user'          => isset($responseBody['fields']['customfield_shorttext21']) ? $responseBody['fields']['customfield_shorttext21'] : null,
                    'avc_id'			=> isset($responseBody['fields']['customfield_shorttext100']) ? $responseBody['fields']['customfield_shorttext100'] : null,
                    'svlan'				=> isset($responseBody['fields']['customfield_shorttext106']) ? $responseBody['fields']['customfield_shorttext106'] : null,
                    'cvlan'				=> isset($responseBody['fields']['customfield_shorttext114']) ? $responseBody['fields']['customfield_shorttext114'] : null,
                    'username'       	=> isset($responseBody['fields']['customfield_shorttext47']) ? $responseBody['fields']['customfield_shorttext47'] : null,
                    'password'   		=> isset($responseBody['fields']['customfield_shorttext49']) ? $responseBody['fields']['customfield_shorttext49'] : null,
                    'access_id'   		=> isset($responseBody['fields']['customfield_shorttext45']) ? $responseBody['fields']['customfield_shorttext45'] : null,
                    'contact_name'		=> isset($responseBody['fields']['customfield_shorttext52']) ? $responseBody['fields']['customfield_shorttext52'] : null,
                    'contact_email'     => isset($responseBody['fields']['customfield_shorttext10']) ? $responseBody['fields']['customfield_shorttext10'] : null,
                    'contact_phone'     => isset($responseBody['fields']['customfield_shorttext15']) ? $responseBody['fields']['customfield_shorttext15'] : null,
                    'ipAddress'         => isset($responseBody['fields']['customfield_shorttext28']) ? $responseBody['fields']['customfield_shorttext28'] : null,   
                    'manually_updated_at'      => now(),
                    'manually_updated_by_user' => Auth::user()->name,
                    'old_values'               => json_encode($oldData),
                    'new_values'               => json_encode($newData),
    		]);

            // Update RadiusIP database table.
            if ($newData['show_radius'] != false && $newData['rad_ip'] != null) {
            	            	
            	$oldIP = RadiusIP::on('mysql')->where('buroflow_reference',$newData['customfield_shorttext22'])->first(); //Remove Existing and free up the IP
            	if($oldIP){
                	$oldIP->buroflow_reference = '';
                	$oldIP->status = 'Reserved';
                	$oldIP->save();
                }
            
                $radiusIP = RadiusIP::on('mysql')->where('id',$newData['rad_ip'])->first(); // Allocated the service to new IP
                if (!$radiusIP) {
                    throw new \Exception('Radius IP not found');
                }
                $user_id  = Auth::id();                
                $radiusIP->buroflow_reference = $newData['customfield_shorttext22'];
                $radiusIP->user_id = $user_id;
                $radiusIP->save();
            }
    }

    public function deactivateOldCard($card_id){
            $token = ZohoOauth::on('mysql')->latest()->first();

            if (!$token || empty($token->access_token)) {
                throw new \Exception('Zoho OAuth token missing.');
            }

            $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
            $response = Http::asForm()->withHeaders([
                'Authorization' => $accessToken
                ])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$card_id,['customfield_shorttext180' =>  'Yes']);

            
            if($response->successful()) {
                return true;
            }elseif(!$response->successful()) {
                throw new \Exception('Zoho API error: '.$response->body());
            }  

    }

    private function buildUsername(array $data): string
    {
        return trim(($data['rad_user'] ?? '') . ($data['realm'] ?? ''));
    }

	public function updateCard($card_id,$oldData, $newData, $postData){
            $token = ZohoOauth::on('mysql')->latest()->first();

            if (!$token || empty($token->access_token)) {
                throw new \Exception('Zoho OAuth token missing.');
            }

            $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
            $response = Http::asForm()->withHeaders([
            	'Authorization' => $accessToken
            	])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$card_id, $postData);

            $responseBody = $response->json();      
                        
            NbnOrder::on('mysql')
    			->where('card_id', $card_id)
    			->update([
                'service_id'		=> isset($responseBody['fields']['customfield_shorttext35']) ? $responseBody['fields']['customfield_shorttext35'] : null,
                'reseller_id'       => isset($responseBody['fields']['customfield_shorttext46']) ? $responseBody['fields']['customfield_shorttext46'] : null,
                'reseller'          => isset($responseBody['fields']['customfield_shorttext24']) ? $responseBody['fields']['customfield_shorttext24'] : null,
                'loc_id'        	=> isset($responseBody['fields']['customfield_shorttext14']) ? $responseBody['fields']['customfield_shorttext14'] : null,
                'address' 			=> 
            		(isset($responseBody['fields']['customfield_shorttext20']) ? $responseBody['fields']['customfield_shorttext20'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext23']) ? $responseBody['fields']['customfield_shorttext23'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext9']) ? $responseBody['fields']['customfield_shorttext9'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext8']) ? $responseBody['fields']['customfield_shorttext8'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext13']) ? $responseBody['fields']['customfield_shorttext13'] . ' ' : '') .
                    (isset($responseBody['fields']['customfield_shorttext11']) ? $responseBody['fields']['customfield_shorttext11'] : ''),
                'end_user'          => isset($responseBody['fields']['customfield_shorttext21']) ? $responseBody['fields']['customfield_shorttext21'] : null,
            	'avc_id'			=> isset($responseBody['fields']['customfield_shorttext100']) ? $responseBody['fields']['customfield_shorttext100'] : null,
            	'svlan'				=> isset($responseBody['fields']['customfield_shorttext106']) ? $responseBody['fields']['customfield_shorttext106'] : null,
            	'cvlan'				=> isset($responseBody['fields']['customfield_shorttext114']) ? $responseBody['fields']['customfield_shorttext114'] : null,
                'username'       	=> isset($responseBody['fields']['customfield_shorttext47']) ? $responseBody['fields']['customfield_shorttext47'] : null,
                'password'   		=> isset($responseBody['fields']['customfield_shorttext49']) ? $responseBody['fields']['customfield_shorttext49'] : null,
            	'access_id'   		=> isset($responseBody['fields']['customfield_shorttext45']) ? $responseBody['fields']['customfield_shorttext45'] : null,
            	'contact_name'		=> isset($responseBody['fields']['customfield_shorttext52']) ? $responseBody['fields']['customfield_shorttext52'] : null,
            	'contact_email'     => isset($responseBody['fields']['customfield_shorttext10']) ? $responseBody['fields']['customfield_shorttext10'] : null,
                'contact_phone'     => isset($responseBody['fields']['customfield_shorttext15']) ? $responseBody['fields']['customfield_shorttext15'] : null,
                'ipAddress'         => isset($responseBody['fields']['customfield_shorttext28']) ? $responseBody['fields']['customfield_shorttext28'] : null,   
                'manually_updated_at'      => now(),
                'manually_updated_by_user' => Auth::user()->name,
                'old_values'               => json_encode($oldData),
                'new_values'               => json_encode($newData),
    		]);

            // Update RadiusIP database table.
            if ($newData['show_radius'] != false && $newData['rad_ip'] != null) {
            	            	
            	$oldIP = RadiusIP::on('mysql')->where('buroflow_reference',$newData['customfield_shorttext22'])->first(); //Remove Existing and free up the IP
            	if($oldIP){
                	$oldIP->buroflow_reference = '';
                	$oldIP->status = 'Reserved';
                	$oldIP->save();
                }
            
                $radiusIP = RadiusIP::on('mysql')->where('id',$newData['rad_ip'])->first(); // Allocated the service to new IP
                if (!$radiusIP) {
                    throw new \Exception('Radius IP not found');
                }
                $user_id  = Auth::id();                
                $radiusIP->buroflow_reference = $newData['customfield_shorttext22'];
                $radiusIP->user_id = $user_id;
            	$radiusIP->status = 'Reserved';
                $radiusIP->save();

            }
            Notification::make()
			    ->title('Service Updated')
    			->success()
    			->persistent()
    			->send();
			
    		NBNServiceActionLog::on('mysql')->create([
        		'service_id'     => $responseBody['fields']['customfield_shorttext35'],
        		'username'       => $responseBody['fields']['customfield_shorttext47'],
        		'password'       => $responseBody['fields']['customfield_shorttext49'],
        		'ipAddress'      => $responseBody['fields']['customfield_shorttext28'],
        		'service_type'   => $oldData['service_type'],
        		'action'         => 'Updated',
        		'triggered_user' => Auth::user()->name ?? 'system',
        		'status'		 => 'Completed',
        		'tenant'         => tenant('id') ?? 'unknown',
    		]);
			return redirect()->route('superloop.show-nbn-service', $card_id);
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
        $this->customfield_shorttext20      = $address['unit_identifier'];
        $this->customfield_shorttext9       = $address['street'];
        $this->customfield_shorttext23      = $address['street_number_1'];

        $this->customfield_shorttext8       = $address['locality_name'];
        $this->customfield_shorttext13      = $address['state_territory'];
        $this->customfield_shorttext11      = $address['postcode'];

    }

    protected function updateRadius(array $oldData, array $newData){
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

                // IPOE tables
                if ($this->service_type === 'IPOE') {
                    $ipoeRadCheckId = IPOERadcheck::where('username', $oldUsername)->first();

                    $ipoeRadReplyId = IPOERadreply::where('username', $oldUsername)
                        ->where('value', $oldIp)
                        ->first();

                    $ipoeRadUserGroupId = IPOERadusergroup::where('username', $oldUsername)->first();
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
        
        return true;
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

    public function render()
    {
        return view('livewire.superloop.update-service', [
            'header' => 'Update NBN Service',
        ]);
    }
}
