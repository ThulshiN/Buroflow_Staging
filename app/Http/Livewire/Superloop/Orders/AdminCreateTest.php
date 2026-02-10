<?php

namespace App\Http\Livewire\Superloop\Orders;

use App\Filament\Resources\QntrlCardResource\Pages\CreateQntrlCard;
use App\Http\Controllers\Api\Auth\QntrlControllerTest;
use App\Http\Controllers\Api\Auth\SuperloopQntrlController;
use App\Http\Integrations\Zoho\Requests\QntrlCreateCardRequest;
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
use App\Models\NBNConfigs;
use App\Models\ServiceQualification;
use DateTimeImmutable;
use Filament\Resources\Forms\Components;
use App\Models\IMSRealms;
use App\Models\realm;
use App\Models\Reseller;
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
use Filament\Forms\Components\Wizard;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Concerns\InteractsWithForms;
use phpDocumentor\Reflection\Types\Integer;
use phpDocumentor\Reflection\Types\Null_;

use Stancl\Tenancy\TenantManager;

class AdminCreateTest extends Component implements HasForms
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
    							// ->helperText(function ($get) {
    							// return match ($get('service_type')) {
    							// 'PPPOE' => 'Authentication - Username and password required.',
    							// 'IPOE' => '(IPOE) No Username and password required.',
    							// default => '',
    							// };
    							// })
                    			->afterStateUpdated(function ($state, callable $set, $get) {
								    $set('customfield_dropdown6', null);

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
                                            $set('customfield_dropdown3', '31914000000046146');
                                            $set('rad_pass', $this->radius_password);
                                            $set('ims_user', $this->ims_user);
                                        } else {
                                            // Clear them for IPOE
                                            $set('rad_user', null);
                                            $set('customfield_dropdown3', null);
                                            $set('rad_pass', null);
                                            $set('ims_user', null);
                                        	$set('show_radius', true);
                                        }
                                    })
						   		->columnSpan(5),
                                // ->afterStateUpdated(fn (callable $set) => $set('customfield_dropdown6', null)),
                        Hidden::make('customfield_dropdown9')
                            ->default('31914000000046195'),
                        Hidden::make('user') // Logged in User to Qntrl
                            ->default($this->user['name']),
                        Hidden::make('user_email') // Logged in User email to Qntrl
                            ->default($this->user['email']),
                        TextInput::make('customfield_shorttext22')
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
                        TextInput::make('customfield_shorttext28')
                            ->label('Authority Date')
                            ->default( Date('Y-m-d\TH:i:sP') )
                            ->disabled()
                            ->maxLength(50)
                            ->columnSpan(3),
                        TextInput::make('customfield_shorttext14')->required()
                            ->default(
                                data_get($this->sq->raw, 'locationId')
                            )
                            ->label('Location Id')
                            ->disabled()
                            ->columnSpan(2),

                        // Resellers
                        Select::make('reseller') // customfield_shorttext40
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
                                $set('customfield_shorttext7', $cleanedPhone);
                                $set('customfield_shorttext25', $resellerModel->reseller_email_address);
                                $set('contact_name', $resellerModel->reseller_name);
                                $set('contact_phone', $cleanedPhone);
                                $set('contact_email', $resellerModel->reseller_email_address);
                            })
                            ->columnSpan(6),
                        Hidden::make('resellerId')
                            ->default(2), // customfield_shorttext37
                        Hidden::make('reseller')
                            ->disabled(),

                        TextInput::make('customfield_shorttext7') // Reseller Phone number
                            // ->default('1300 726 210')
                            ->telRegex('((0|[+]61)[2,3,4,7,8]\d{8})|((1300|1800)\d{6})|((13)\d{4})|((\+)\d*)')
			    			->maxLength(12)
                    		->rules(['required','regex:/^\S*$/','regex:/^\d{10}$/'])
                            ->label('Reseller Phone')
                            ->helperText('Landline area code (02, 03 etc) or mobile (04). No spaces.')
                            ->columnSpan(3)
                    		->dehydrateStateUsing(fn ($state) => str_replace(' ', '', $state)),
                        TextInput::make('customfield_shorttext25')->email() // Reseller Email address (required)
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
                        TextInput::make('retail_account')->alphaDash() // Retail Account Number
                            ->label('Retail Account Number')
                            ->maxLength(40)
                            ->columnSpan(2),
                        TextInput::make('mrc') // Monthly Recurring Charge
                            ->label('MRC (Ex GST)')
                            ->placeholder('0.00')
                            ->maxLength(40)
                            ->helperText('Retail Monthly Recurring Charge')
                            ->columnSpan(1),
                        TextInput::make('install_fee') // Installation Fee
                            ->label('Install Fee $')
                            ->placeholder('0.00')
                            ->maxLength(40)
                            ->helperText('Retail Installation Fee')
                            ->columnSpan(1),
                        TextInput::make('site_name') // Site Name
                            ->label('Site Name')
                            ->maxLength(40)
                            ->columnSpan(3),
                    ])
                    ->columns(12),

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
                            $set('customfield_dropdown3', true ? '31914000000046146': null);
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

                        // Qntrl Order Status
                        Hidden::make('customfield_dropdown20')
                            ->default('1399000000201373') // Set to Error 31914000000046151 for testing. Production should be 31914000000046147 Order Submitted.
                            ->disabled(),

                        // Address Details
                        // Unit Number
                        Hidden::make('customfield_shorttext20')
                            ->default(
                                data_get($this->sq->raw, 'addressDetails.unitNumber')
                            )
                            ->label('unitNumber')
                            ->disabled(),
                        // Street Number
                        Hidden::make('customfield_shorttext23')
                            ->default(
                                data_get($this->sq->raw, 'addressDetails.streetNumber')
                            )
                            ->label('streetNumber')
                            ->disabled(),
                        // Street Name
                        Hidden::make('customfield_shorttext9')
                            ->default(
                                data_get($this->sq->raw, 'addressDetails.street')
                            )
                            ->label('street')
                            ->disabled(),
                        // Suburb
                        Hidden::make('customfield_shorttext8')
                            ->default(
                                data_get($this->sq->raw, 'addressDetails.suburb')
                            )
                            ->label('suburb')
                            ->disabled(),
                        // State
                        Hidden::make('customfield_shorttext13')
                            ->default(
                                // data_get($this->sq->raw, 'addressDetails.state')
                                $this->filterStateAU()
                            )
                            ->label('state')
                            ->disabled(),
                        // Post Code
                        Hidden::make('customfield_shorttext11')
                            ->default(
                                data_get($this->sq->raw, 'addressDetails.postcode')
                            )
                            ->label('postcode')
                            ->disabled(),

                        // Location ID, Infrastructure and Port Select, and Technology Type.
                        // Location ID
                        TextInput::make('customfield_shorttext14')->required()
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
                        Hidden::make('customfield_dropdown5')
                            ->default( $this->accessType() )
                            ->disabled(),

                        // Infrastructure
                        Select::make('infrastructureId') // NBN Transfers
                            ->hidden(fn () => $this->ordersType)
                            ->required()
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
							->required()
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
                    		->required() // NBN Transfers
                            ->label('portId')
                            ->view('superloop.orders.components.port-selecttest')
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
								$index = $get('infrastructureId');
				        		$label = data_get($this->sq->raw, "infrastructures.{$index}.infrastructureId");
					 			return Str::startsWith($label, 'NTD');
					 		})
                            ->label('portId')
                            ->view('superloop.orders.components.new-port-selecttest')
                            ->hidden(fn () => !$this->ordersType)
                            ->columnSpan(12),

                        // Add Toggle
                        Toggle::make('show_radius')
                            ->label('Add Radius Details')
                            ->disabled(fn (callable $get) => $get('service_type') === 'IPOE')
                    		->default(true)   
                            ->reactive()
                            ->requiredWith(['rad_user', 'ims_user', 'rad_pass', 'rad_ip', 'radiusIP_id', 'customfield_dropdown3'])
                            ->afterStateUpdated(function ($state, callable $set, $get) {
                                // Check if selected_radius_ip is null and set it if needed ny reserving that ip
                                if ($this->selected_radius_ip == null) {
                                
                                    $this->selected_radius_ip = $this->radiusIP($get('service_type'));
                                }
						
                                // Set values based on state
                                $set('rad_user', $state ? $this->buroflowReference : null);
                                $set('ims_user', $state ? null : $this->ims_user);
                                $set('customfield_dropdown3', $state ? '31914000000046146' : null);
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

                                $resellerModel = Reseller::on('tenant')
                                    ->where('reseller_id', $this->resellerId)
                                    ->first();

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

                        // Make sure the "external order" hidden flag is set & required only when relevant
                        Hidden::make('customfield_dropdown3')
                            ->default('31914000000046146')
                            ->required(fn (Closure $get) => $get('show_radius') && $get('service_type') !== 'IPOE')
                            ->hidden(fn (Closure $get): bool => $get('show_radius') == false),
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
                            TextInput::make('avc_id')
                                ->label('AVC ID')
                                ->columnSpan(2)
                                ->required(fn () => !$this->ordersType)
                                ->hidden(fn () => $this->ordersType)
                                ->rule('regex:/^AVC\d{12}$/')
                                ->helperText('Must start with "AVC" followed by 12 digits, e.g., AVC123456789012'),
 
                            // Select NBN Speed and Contract Term
                            // NBN SPEED
                           Select::make('customfield_dropdown6')
						    ->required()
						    ->label('NBN Speeds')
						    ->options(function (callable $get) {
                                return $this->getPlanOptions($get('service_type'), $get('port_provider'), $this->ordersType, $get('infrastructureId'), $get('ntdType'));
                            })
                            ->afterStateUpdated(function (callable $set, $state, $get) {
                                $serviceType = $get('service_type');
                                $serviceClass = $this->sq->raw['serviceClass'] ?? null;
                                $SuperloopserviceClass = [1, 2, 5, 11, 12, 21, 22, 23, 24, 31, 32, 33, 34];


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

                            // Only show for AAPT
                            Select::make('customfield_dropdown14')
                                ->label('Contract Term')
                                ->options([
                                    '31914000001197934' => '0 Months',
                                    '31914000001197935' => '12 Months',
                                    '31914000001197936' => '24 Months',
                                    '31914000001197937' => '36 Months',
                                    '31914000001197938' => '48 Months'
                                ])
                                ->default('31914000000046215')
                                ->columnSpan(2),

                            // Only show for AAPT
                            DateTimePicker::make('duedate')
							    ->format('Y-m-d\TH:i:sO')
							    ->label('Connection Date')
							    ->minDate(today())
								->maxDate(now()->addMonth(1))
							    ->default(now())
							    ->columnSpan(3),
                                
                            // // Send now for Preferred Date for NBN New Orders.
                            // Hidden::make('duedate')
                            //     ->default(date('Y-m-d\TH:i:sO'))
                            //     ->hidden(fn () => !$this->ordersType),

                            Hidden::make('aggregationMethod')
                                ->default('L2TP'),
                        	hidden::make('port_provider'),                           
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
        return view('livewire.superloop.orders.createtest');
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

// dd($formState);
    	// Remove hidden Unicode characters from phone-related fields
    	$unicodePattern = '/[\x{202A}-\x{202E}\x{2066}-\x{2069}\x{200E}\x{200F}]/u';
    	$fieldsToClean = ['customfield_shorttext7', 'ntdPhoneNumber', 'contact_phone'];

    	foreach ($fieldsToClean as $field) {
        	if (!empty($formState[$field])) {
            	
            	$formState[$field] = preg_replace($unicodePattern, '', $formState[$field]);
            	$formState[$field] = trim($formState[$field]);
        	}
    	}
    	if($formState['infrastructureId'] == "order_additional_cpi"){
        	$formState['additionalCpiFee'] = $this->additionalCpiFee;
        }
        $this->dispatchBrowserEvent('disable-button');
    
        if($formState['service_provider']=="superloop"){

	    $index = $formState['infrastructureId'];
            $label = data_get($this->sq->raw, "infrastructures.{$index}.infrastructureId");
            $formState['infrastructureId'] = $label;
    
            // Current ISP
            $isp = data_get($this->sq->raw, "infrastructures.{$index}");
            $portDetails = $this->form->getState();
            $serviceProvider = $portDetails['portId'] -1;
    
            // Select NTD or CPI
            $formState['ntdId'] = null;
            $formState['cpiId'] = null;
            if (Str::startsWith( $formState['infrastructureId'], "NTD" ))
            {
                $formState['ntdId'] = $formState['infrastructureId'];
                $providerName = data_get($isp, "ntdPorts.{$serviceProvider}.referencedData.serviceProviderName");
            }
            elseif (Str::startsWith( $formState['infrastructureId'], "CPI" ))
            {
                $formState['cpiId'] = $formState['infrastructureId'];
                $providerName = data_get($isp, 'referencedData.serviceProviderName');
            }
    
            if($formState['service_type'] == 'PPPOE'){
                // Set Service Provider Name
                $formState['serviceProviderName'] = $providerName ?? '';		
                $formState['layout_id'] = $this->ordersType ? '31914000009020091' : '31914000009009787';
            }elseif ($formState['service_type'] == 'IPOE') {
                // Set Service Provider Name
                $formState['serviceProviderName'] = $providerName ?? '';		
                $formState['layout_id'] = $this->ordersType ? '31914000008967923' : '31914000009019507';
            }

            $request = new SuperloopQntrlController();
            $data = $request->store($formState,$this->sq);
        }
    
        if($formState['service_provider']=="aapt"){
        // dd('AAPT');

            $formState = $this->form->getState();

            $this->dispatchBrowserEvent('disable-button');

            $index = $formState['infrastructureId'];
            $label = data_get($this->sq->raw, "infrastructures.{$index}.infrastructureId");
            $formState['infrastructureId'] = $label;

            // Current ISP
            $isp = data_get($this->sq->raw, "infrastructures.{$index}");
            $portDetails = $this->form->getState();
            $serviceProvider = $portDetails['portId'] -1;

            // Select NTD or CPI
            $formState['ntdId'] = null;
            $formState['cpiId'] = null;
            if (Str::startsWith( $formState['infrastructureId'], "NTD" ))
            {
                $formState['ntdId'] = $formState['infrastructureId'];
                $providerName = data_get($isp, "ntdPorts.{$serviceProvider}.referencedData.serviceProviderName");
            }
            elseif (Str::startsWith( $formState['infrastructureId'], "CPI" ))
            {
                $formState['cpiId'] = $formState['infrastructureId'];
                $providerName = data_get($isp, 'referencedData.serviceProviderName');
            }

            // Set Service Provider Name
            $formState['serviceProviderName'] = $providerName;

            // Submit form to QntrlController
            $request = new QntrlControllerTest();
            $data = $request->store($formState);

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
        // $reseller = Reseller::where('reseller_id', $this->resellerId)->first();
        // if (!$reseller) {
        //     return [];
        // }
    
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
            !in_array('12Mbps/1Mbps', $apiOptions)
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
    //         if ($nbnReseller && !$nbnReseller->default && $nbnReseller->reseller_conf) {
    //             $superloopSpeeds = $nbnReseller->superloop_speeds ?? [];

    //             return NBNSpeeds::on('mysql')
    //                 ->whereIn('id', $superloopSpeeds)
    //                 ->whereIn('speed', $apiOptions)
    //                 ->pluck('speed', 'id')
    //                 ->toArray();
    //         }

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
        switch($type)
        {
            case 'FTTP':
                return '31914000000046198';
                break;

            case 'FTTN':
                return '31914000000046197';
                break;

            case 'FTTC':
                return '31914000000046197';
                break;

            case 'FTTB':
                return '31914000000046197';
                break;

            case 'HFC':
                return '31914000000046200';
                break;
            case 'FW':
                return '31914000000046199';
                break;
        }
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
//dd($infrastructureId);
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
}
