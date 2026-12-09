<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\ActionGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;
use App\Models\ServiceDetail;
use App\Models\Reseller;
use App\Models\RadiusIP;
use App\Models\IPOERadcheck;
use App\Models\IPOERadreply;
use App\Models\IPOERadusergroup;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use App\Models\NBNServiceActionLog;
use App\Services\SoapClients\AAPTService;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Filament\Tables\Filters\SelectFilter;
use App\Models\OrderDetails;
use App\Models\Radacct;
use Symfony\Component\Process\Process;
use Throwable;

class NbnServicesList extends Component implements Tables\Contracts\HasTable
{
    use Tables\Concerns\InteractsWithTable;

    public $tenant;
    protected $aaptService;
    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $passphrase = "Bm@8T4mo";
    private $privateKeyFile;
	protected $queryString = [
    	'tableFilters',
    	'tableSortColumn',
    	'tableSortDirection',
    	'tableSearchQuery' => ['except' => ''],
    	'tableColumnSearchQueries' => ['except' => []],
	];

    public function __construct()
    {
        $this->aaptService = new AAPTService();
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function mount()
    {
        $this->tenant = tenant();
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    protected function getTableQuery(): Builder
    {
        if ($this->tenant->id == 'admin2') {
            return ServiceDetail::on('mysql')
                ->whereIn('service_status', ['Activated', 'Terminated', 'Suspended'])
                ->where('service_id', '>' ,0)
                ->orderByDesc('created_at');
        } else {
                $reseller = Reseller::find(1);
                $reseller_id = $reseller->reseller_id;

            return ServiceDetail::on('mysql')
                ->whereIn('service_status', ['Activated', 'Terminated', 'Suspended'])
                ->where('reseller_id', $reseller_id ?? null)
                ->where('service_id', '>' ,0)
                ->orderByDesc('created_at');
        }
    }
    protected function getTableColumns(): array
    {
        return [
            BadgeColumn::make('service_status')
                ->label('Service Status')
                ->color(fn($state) => match($state) {
                    'Activated' => 'success',
                    'Suspended' => 'warning',
                    'Terminated' => 'danger',
                    default => 'secondary',
                })
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('service_id')
                ->label('Service ID')
                ->sortable()
        		->url(function (ServiceDetail $record) {
					return route('show.nbn-service', $record->id);
                })
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('service_type')
                ->label('Service Type')
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('reference')
                ->label('Reference')
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('reseller')
                ->label('Reseller')
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('avc_id')
                ->label('AVC ID')
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('end_user')
                ->label('End User')
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('carrier')
                ->label('Carrier')
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('username')
                ->label('Username')
        		->formatStateUsing(fn ($state) => $state == 0 ? '' : $state)
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('password')
                ->label('Password')
        		->formatStateUsing(fn ($state) => $state == 0 ? '' : $state)
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('ip_address')
                ->label('IP Address')
        		->formatStateUsing(fn ($state) => $state == 0 ? '' : $state)
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('address')
                ->label('Site Address')
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

        ];
    }
    protected function getTableActions(): array
    {
        return [
            ActionGroup::make([
                // SHOW
                Tables\Actions\Action::make('view')
                    ->label('Service Details')
                    ->color('primary')
                    ->icon('gmdi-view-agenda-o')
                    ->url(function (ServiceDetail $record) {

                        return route('show.nbn-service', $record->id);
                    })
                    ->openUrlInNewTab(),
                //UPDATE
                Action::make('update')
                    ->label('Update Service')
                    ->color('primary')
                    ->icon('gmdi-edit-o')
                    ->url(function (ServiceDetail $record) {

                        return route('update.nbn-service', $record->id);
                    })
                    ->hidden(fn () => $this->tenant->id != 'admin2')
                    ->openUrlInNewTab(),

                //TERMINATE
                Action::make('terminate')
                    ->label('Terminate Service')
                    ->icon('iconpark-terminationfile')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->hidden(fn (ServiceDetail $record) => strtolower($record->service_status) === 'terminated')
                    ->action(function (ServiceDetail $record) {
                        $carrier = strtolower($record->carrier);

                        if ($carrier === 'aapt') {
                            $this->aaptCancel($record);
                        } elseif ($carrier === 'superloop') {
                            $this->cancel($record);
                        } else {
                            Notification::make()
                                ->title('Unsupported Carrier')
                                ->body("Carrier '{$record->carrier}' is not supported for termination.")
                                ->danger()
                                ->send();
                        }
                    }),

                // SUSPEND
                Action::make('suspend')
                    ->label('Suspend Service')
                    ->icon('gmdi-discount-o')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->hidden(fn (ServiceDetail $record) => in_array(strtolower($record->service_status), ['terminated', 'suspended']))
                    ->action(fn (ServiceDetail $record) => $this->suspend($record)),

                // REACTIVATE
                Action::make('reactivate')
                    ->label('Unsuspend Service')
                    ->icon('grommet-connect')
                    ->color('success')
                    ->requiresConfirmation()
                    ->hidden(fn (ServiceDetail $record) => in_array(strtolower($record->service_status), ['terminated', 'activated']))
                    ->action(fn (ServiceDetail $record) => $this->reactivate($record)),
            ]),
        ];
    }

    public function suspend(ServiceDetail $record)
    {
	    $serviceId   = $record->service_id;
    	// $username    = $record->username;
    	$serviceType = $record->service_type;
    	$password    = $record->password;
    	$ipAddress   = $record->ip_address;
    	$username = ($record->service_type === 'IPOE') ? $record->avc_id : $record->username;
        //dd($serviceId.$serviceType.$password.$ipAddress.$username);
        
        $radiusDisconnected = false;
        $radiusResponse = [];

        $dhcpLeaseDeleted = false;
        $dhcpResponse = [];

        try {
            if ($serviceType == 'PPPOE') {
            	Radcheck::create([
                    'username'  => $username,
                    'attribute' => 'Auth-Type',
                    'op'        => ':=',
                    'value'     => 'Reject',
                ]);
            }
        	if($serviceType == 'IPOE'){
            	Radcheck::where('username', trim($username))->update(['value' => 'Reject']);
            	IPOERadcheck::where('username', trim($username))->update(['value' => 'Reject']);
            }


            try {

                $radiusResponse = $this->dropCurrentRadiusSession($username);

                $radiusDisconnected = $radiusResponse['status'] ?? false;

                if (!$radiusDisconnected) {
                    Log::warning('RADIUS session disconnect failed during suspension', [
                        'service_id' => $serviceId,
                        'username'   => $username,
                        'response'   => $radiusResponse,
                    ]);
                }

            } catch (Throwable $e) {

                Log::error('RADIUS disconnect exception during suspension', [
                    'service_id' => $serviceId,
                    'username'   => $username,
                    'message'    => $e->getMessage(),
                ]);

                $radiusDisconnected = false;
            }

            // Delete DHCP lease only for IPOE services
            if ($serviceType === 'IPOE' && !empty($ipAddress)) {

                try {

                    $dhcpResponse = $this->deleteDhcpLease($ipAddress);

                    $dhcpLeaseDeleted = $dhcpResponse['status'] ?? false;

                    if (!$dhcpLeaseDeleted) {

                        Log::warning(
                            'DHCP lease deletion failed during suspension',
                            [
                                'service_id' => $serviceId,
                                'username'   => $username,
                                'ip_address' => $ipAddress,
                                'response'   => $dhcpResponse,
                            ]
                        );
                    }

                } catch (Throwable $e) {

                    Log::error('DHCP lease deletion exception during suspension', [
                        'service_id' => $serviceId,
                        'username'   => $username,
                        'ip_address' => $ipAddress,
                        'message'    => $e->getMessage(),
                    ]);
                }
            }

            $metadata = [
                'service_id'          => $serviceId,
                'username'            => $username,
                'service_type'        => $serviceType,
                'password'            => $password,
                'ipAddress'           => $ipAddress,
                'radius_disconnected' => $radiusDisconnected,
                'radius_response'     => $radiusResponse,
                'dhcp_lease_deleted'  => $dhcpLeaseDeleted,
                'dhcp_response'       => $dhcpResponse,
            ];

            $this->logServiceAction('Suspended', $serviceId, $username, $password, $ipAddress, $serviceType,"Completed", $metadata);
    		
        	$ServiceDetail = ServiceDetail::on('mysql')->where('service_id', '=' ,$serviceId)->first();
        
        	if($ServiceDetail){
            	$ServiceDetail->service_status = 'Suspended';
            	$ServiceDetail->save();
            }


            if ($radiusDisconnected) {

                Notification::make()
                    ->title('Service Suspended')
                    ->body("Service ID {$serviceId} has been suspended and the active RADIUS session disconnected.")
                    ->success()
                    ->send();

            } else {

                Notification::make()
                    ->title('Service Suspended')
                    ->body("Service ID {$serviceId} has been suspended. However, the RADIUS session could not be disconnected.")
                    ->warning()
                    ->send();
            }        

        } catch (\Exception $e) {
            Log::error('Exception during suspension', [
                'serviceId' => $serviceId,
                'message' => $e->getMessage(),
            ]);
    
            Notification::make()
                ->title('Error')
                ->body('An unexpected error occurred while suspending the service.')
                ->danger()
                ->send();
        }
    }

    //Disconnect active RADIUS session
    public function dropCurrentRadiusSession($username)
    {
        try {

            // Get latest active session
            $session = Radacct::leftJoin(
                    'nas',
                    'nas.nasname',
                    '=',
                    'radacct.nasipaddress'
                )
                ->where('radacct.username', trim($username))
                ->whereNull('radacct.acctstoptime')
                ->orderByDesc('radacct.acctupdatetime')
                ->select(
                    'radacct.username',
                    'radacct.radacctid',
                    'radacct.acctsessionid',
                    'radacct.nasipaddress',
                    'nas.secret'
                )
                ->first();

            if (!$session) {
                return [
                    'status' => false,
                    'message' => 'No active RADIUS session found.',
                ];
            }

            // Validate session details
            if (!$session->username || !$session->nasipaddress || !$session->secret) {
                return [
                    'status' => false,
                    'message' => 'RADIUS session details are incomplete.',
                ];
            }

            // Prepare disconnect request
            $request = 'User-Name = "' . $session->username . '"' . PHP_EOL;

            // Execute radclient
            $process = new Process([
                'radclient',
                '-c', '1',
                '-n', '3',
                '-r', '3',
                '-t', '3',
                '-x',
                $session->nasipaddress . ':3799',
                'disconnect',
                $session->secret,
            ]);

            $process->setInput($request);
            $process->setTimeout(15);
            $process->run();

            $response = trim(
                $process->getOutput() . "\n" . $process->getErrorOutput()
            );

            Log::info('RADIUS Disconnect Response', [
                'username' => $session->username,
                'radacctid' => $session->radacctid,
                'nasipaddress' => $session->nasipaddress,
                'response' => $response,
            ]);

            // Check Disconnect ACK
            if ($process->isSuccessful() && str_contains($response, 'Disconnect-ACK') ) {
                return [
                    'status' => true,
                    'message' => 'Session successfully dropped!',
                    'radacctid' => $session->radacctid,
                    'username' => $session->username,
                    'nasipaddress' => $session->nasipaddress,
                    'details' => $response,
                ];
            }

            return [
                'status' => false,
                'message' => str_contains($response, 'Disconnect-NAK')
                    ? 'NAS rejected the disconnect request.'
                    : 'Failed to drop the RADIUS session.',
                'details' => $response,
            ];

        } catch (Throwable $e) {

            Log::error('Unexpected error while dropping RADIUS session', [
                'username' => $username,
                'message' => $e->getMessage(),
            ]);

            return [
                'status' => false,
                'message' => 'Unexpected error while dropping the RADIUS session.',
                'details' => $e->getMessage(),
            ];
        }
    }


    // Delete DHCP lease from MikroTik routers
    public function deleteDhcpLease($ipAddress)
    {
        $routers = [
            'eqxmktipoe.buroserv.com.au',
            'gsmktipoe.buroserv.com.au',
        ];

        $results = [];

        foreach ($routers as $router) {

            try {

                $username = 'buroflow';

                $password = $router === 'gsmktipoe.buroserv.com.au'
                    ? 'fhu37hfjyu7erh*tU'
                    : 'qehf73j2*fdsh712jhkasdu7GHyt62jH';

                // Get DHCP lease by IP address
                $response = Http::withBasicAuth($username, $password)
                    ->get("https://{$router}/rest/ip/dhcp-server/lease", [
                        'address' => $ipAddress,
                    ]);

                if (!$response->successful()) {

                    $results[$router] = [
                        'status'  => false,
                        'message' => 'Failed to retrieve DHCP lease.',
                        'response' => $response->body(),
                    ];

                    continue;
                }

                $leases = $response->json();

                if (empty($leases)) {

                    $results[$router] = [
                        'status'  => false,
                        'message' => 'No DHCP lease found.',
                    ];

                    continue;
                }

                foreach ($leases as $lease) {

                    $leaseId = $lease['.id'] ?? null;

                    // Validate matching IP and lease ID
                    if ( !$leaseId || ($lease['address'] ?? null) !== $ipAddress ) {
                        continue;
                    }

                    Log::info('MikroTik DHCP lease found', [
                        'router'      => $router,
                        'ip_address'  => $ipAddress,
                        'lease_id'    => $leaseId,
                        'mac_address' => $lease['mac-address'] ?? null,
                        'server'      => $lease['server'] ?? null,
                    ]);

                    // Delete matching DHCP lease
                    $deleteResponse = Http::withBasicAuth( $username, $password )->delete(
                        "https://{$router}/rest/ip/dhcp-server/lease/{$leaseId}"
                    );

                    $results[$router] = [
                        'status' => $deleteResponse->successful(),
                        'message' => $deleteResponse->successful()
                            ? 'DHCP lease successfully deleted.'
                            : 'Failed to delete DHCP lease.',
                        'lease_id' => $leaseId,
                        'response' => $deleteResponse->body(),
                    ];
                }

                // No matching lease ID
                if (!isset($results[$router])) {

                    $results[$router] = [
                        'status'  => false,
                        'message' => 'No matching DHCP lease found.',
                    ];
                }

            } catch (Throwable $e) {

                Log::error('MikroTik DHCP lease operation failed', [
                    'router'     => $router,
                    'ip_address' => $ipAddress,
                    'message'    => $e->getMessage(),
                ]);

                $results[$router] = [
                    'status'  => false,
                    'message' => $e->getMessage(),
                ];
            }
        }

        // True if at least one router successfully deleted the lease
        $successful = collect($results)->contains(function ($result) {
            return $result['status'] === true;
        });

        return [
            'status' => $successful,
            'message' => $successful
                ? 'DHCP lease deleted successfully on at least one router.'
                : 'DHCP lease deletion failed on all routers.',
            'results' => $results,
        ];
    }

    public function reactivate(ServiceDetail $record)
    {
		$serviceId   = $record->service_id;
    	$username = ($record->service_type === 'IPOE') ? $record->avc_id : $record->username;
    	$serviceType = $record->service_type;
    	$password    = $record->password;
    	$ipAddress   = $record->ipAddress;
    
        try {
            if ($serviceType == 'PPPOE') {
                Radcheck::where('username', trim($username))->where('attribute', 'Auth-Type')->where('value', 'Reject')->delete();
            }
        	if($serviceType == 'IPOE'){
            	Radcheck::where('username', trim($username))->update(['value' => 'Accept']);
                IPOERadcheck::where('username', trim($username))->update(['value' => 'Accept']);
            }
            $metadata = [
                'service_id'    => $serviceId,
                'username'      => $username,
                'service_type'  => $serviceType,
                'password'      => $password,
                'ipAddress'     => $ipAddress,
            ];
            $this->logServiceAction('Reactivated', $serviceId, $username, $password, $ipAddress, $serviceType,"Completed", $metadata);
    
        	$ServiceDetail = ServiceDetail::on('mysql')->where('service_id', '=' ,$serviceId)->first();
        
        	if($ServiceDetail){
            	$ServiceDetail->service_status = 'Activated';
            	$ServiceDetail->save();
            }
        
            Notification::make()
                ->title("Service Reactivated")
                ->body("Service ID {$serviceId} has been Reactivated.")
                ->success()
                ->send();
        } catch (\Exception $e) {
    
            Notification::make()
                ->title('Error')
                ->body("An unexpected error occurred while reactivating the service. {$e}")
                ->danger()
                ->send();
        }
    
        // return redirect()->route('superloop.nbn-services');
    }

    public function aaptcancel(ServiceDetail $record)
    {
        $order = OrderDetails::on('mysql')->where('order_id',$record->order_id)->first();
	    
        $data = [
        	'contact_name'         => "Buroserv Provisioning Team",
        	'contact_email'        => "provisioning@buroserv.com.au",
        	'contact_phone'        => "1300726210",
        	'access_id'            => $order->access_id ?? null,
        	'service_id'           => $record->service_id,
        	'username'             => $record->username,
        	'ipAddress'            => $record->ip_address ?? null,
        	'password'             => $record->password ?? null,
        	'service_type'         => $record->service_type,
        	'customerRequiredDate' => $record->schedule_date ?? null,
    	];

        try {
            //Get current service status from AAPT
            $currentStatus = $this->aaptService->getService($data['service_id']);
            if ($currentStatus === null) {
                Notification::make()
                    ->title('Service Status Unknown')
                    ->body("Could not fetch current status for Service ID {$data['service_id']}. Cancel request not submitted.")
                    ->danger()
                    ->send();

                return redirect()->route('show.nbn-service', $record->id);
            }

            //If already decommissioned → delete radius and log as Terminated
            if ($currentStatus === 'Decommissioned') {

                // Delete radius entries (user-based)
                $radiusDeleted = $this->terminateRadiusEntries($data['username'], $data['service_type']);

                // Delete any assigned IP
                if (!empty($data['ipAddress'])) {
//                     RadiusIP::on('mysql')->where('buroflow_reference', $record->reference)->delete();

//                     // Return IP back to pool
//                     RadiusIP::on('mysql')->create([
//                         'ip_address'         => $data['ipAddress'],
//                         'buroflow_reference' => '',
//                         'user_id'            => null,
//                         'pppoe'              => ($data['service_type'] === 'PPPOE') ? 1 : 0,
//                         'ipoe'               => ($data['service_type'] === 'IPOE') ? 1 : 0,
//                         'created_at'         => now(),
//                         'updated_at'         => now(),
//                         'status'             => null,
//                     ]);
                		RadiusIP::on('mysql')
                            ->where('ip_address', $data['ipAddress'])
                            ->where('buroflow_reference', $record->reference)
                            ->update([
                                'buroflow_reference' => '',
                                'status'             => null,
                                'updated_at'         => now(),
                            ]);
                }

                $metadata = [
                    'contact_name'   => $data['contact_name'],
                    'contact_email'  => $data['contact_email'],
                    'contact_phone'  => $data['contact_phone'],
                    'access_id'      => $data['access_id'],
                    'service_id'     => $data['service_id'],
                    'carrier'        => 'AAPT',
                    'previousStatus' => $currentStatus,
                    'note'           => 'Service already decommissioned in AAPT. Radius entries handled locally.',
                ];

                //Log directly as Terminated
                NBNServiceActionLog::on('mysql')->create([
                    'service_id'     => $data['service_id'],
                    'username'       => $data['username'],
                    'password'       => $data['password'],
                    'ipAddress'      => $data['ipAddress'],
                    'service_type'   => $data['service_type'],
                    'action'         => 'Termination',
                    'delete_radius'  => $radiusDeleted ? 1 : 0,
                    'delete_dhcp'    => 0,
                    'triggered_user' => Auth::user()->name ?? 'system',
                    'status'         => 'Terminated',
                    'metadata'       => json_encode($metadata),
                    'tenant'         => tenant('id') ?? 'unknown',
                ]);
            
            	//Update NBN Order record
            	$ServiceDetail = ServiceDetail::on('mysql')->where('service_id', '=' ,$data['service_id'])->first();
        
        		if($ServiceDetail){
            		$ServiceDetail->service_status = 'Terminated';
            		$ServiceDetail->save();
            	}
            
                Notification::make()
                    ->title('Service Already Terminated')
                    ->body("Service ID {$data['service_id']} was already {$currentStatus} in AAPT. Radius entries " . ($radiusDeleted ? "removed" : "not found") . " and log updated.")
                    ->success()
                    ->send();

                return redirect()->route('show.nbn-service', $record->id);
            }
        
        	if($currentStatus === 'Cancellation In Progress'){
                Notification::make()
                    ->title('Service Cancellation In Progress')
                    ->body("Service ID {$data['service_id']} was already {$currentStatus} in AAPT.")
                    ->warning()
                    ->send();
            	return redirect()->route('show.nbn-service', $record->id);
            }

            if (empty($data['access_id']) || $data['access_id'] == 0) {
                Notification::make()
                    ->title('Access ID is missing')
                    ->danger()
                    ->send();
            }
        
            //If still active → send cancel request to AAPT
            $responseData = $this->aaptService->cancelService([
                'name' => $data['contact_name'],
                'email' => $data['contact_email'],
                'phone' => $data['contact_phone'],
                'access_id' => $data['access_id'],
                'serviceOrders' => $data['service_id'],
                'customerRequiredDate' => $data['customerRequiredDate'] ?? null,
            ]);

            $productOrderID = $responseData['productOrderID'] ?? null;

            $metadata = [
                'contact_name'         => $data['contact_name'],
                'contact_email'        => $data['contact_email'],
                'contact_phone'        => $data['contact_phone'],
                'access_id'            => $data['access_id'],
                'service_id'           => $data['service_id'],
                'carrier'              => 'AAPT',
                'customerRequiredDate' => $data['customerRequiredDate'] ?? null,
                'productOrderID'       => $productOrderID,
                'previousStatus'       => $currentStatus,
            ];

            $this->logServiceAction(
                'Termination',
                $data['service_id'],
                $data['username'],
                $data['password'],
                $data['ipAddress'],
                $data['service_type'],
                "In Progress",
                $metadata
            );

            Notification::make()
                ->title('Service Termination Request Submitted')
                ->body("Service ID {$data['service_id']} termination in progress. Previous status: {$currentStatus}")
                ->success()
                ->send();

        } catch (\SoapFault $e) {
            Notification::make()
                ->title('SOAP Fault')
                ->body("SOAP Fault: " . $e->getMessage())
                ->danger()
                ->send();

        } catch (\Exception $e) {
            Notification::make()
                ->title('Error')
                ->body("An unexpected error occurred: " . $e->getMessage())
                ->danger()
                ->send();
        }

        return redirect()->route('show.nbn-service', $record->id);
    }

	public function cancel(ServiceDetail $record)
	{
    	$serviceId   = $record->service_id;
    	$username    = ($record->service_type === 'IPOE') ? $record->avc_id : $record->username;
    	$password    = $record->password;
    	$ipAddress   = $record->ip_address ?? null;
    	$serviceType = $record->service_type;
    	$carrier     = $record->carrier ?? null;
    	$cvlan       = $record->cvlan ?? null;
    	$svlan       = $record->svlan ?? null;

    	$action = 'Termination';

		try {
			$response = null;

			if ($carrier === 'superloop') {
				$token = $this->getToken();
				$accessToken = $token['access_token'] ?? null;

				if (!$accessToken) {
					throw new \Exception('Superloop access token is missing.');
				}

				$getService = Http::withHeaders([
					'Content-Type' => 'application/json;charset=UTF-8',
					'Authorization' => "Bearer {$accessToken}",
					'X-API-VERSION' => '7',
				])->get("https://360-api.superloop.com/api/connect/services/{$serviceId}");

				$data = $getService->json();

				$status = isset($data['cancelledOn']) && $data['cancelledOn'] !== null ? 'cancelled' : 'active';

				if ($status === 'active') {
					$response = Http::withHeaders([
						'Content-Type' => 'application/json',
						'charset' => 'UTF-8',
						'X-API-VERSION' => '7',
						'Authorization' => "Bearer {$accessToken}",
					])->post('https://360-api.superloop.com/api/connect/services/service-cancellations/request', [
						'serviceId' => (int)$serviceId,
						'cancellationDate' => now()->toDateString(),
					]);
               		if ($response && $response->successful()) {
						$metadata = [
							'service_id'   => $serviceId,
							'username'     => $username,
							'password'     => $password,
							'ipAddress'    => $ipAddress,
							'service_type' => $serviceType,
							'carrier'      => $carrier,
							'cvlan'        => $cvlan,
							'svlan'        => $svlan,
						];
						$this->logServiceAction('Termination', $serviceId, $username, $password, $ipAddress, $serviceType, "In Progress", $metadata);

						Notification::make()
							->title('Service Termination Request Submitted')
							->body("Service ID {$serviceId} termination in progress.")
							->success()
							->send();
					} else {
						Notification::make()
							->title('Termination Request Failed')
							->body("Failed to terminate service ID {$serviceId}.")
							->danger()
							->send();
					}
				} 
            	elseif ($status === 'cancelled') {
					$radiusDeleteFlag = 0;
					$dhcpDeleteFlag = 0;

// 					if ($serviceType === 'IPOE' || $serviceType === 'PPPOE') {
// 						$radiusResult = $this->terminateRadiusEntries($username, $serviceType);
// 						$radiusDeleteFlag = $radiusResult['radiusStatus'] ?? 0;

// 						if ($serviceType === 'IPOE') {
// 							$dhcpStatus = $this->terminateDhcpAndInterfaces($ipAddress, $cvlan, $svlan);
// 							$dhcpDeleteFlag = $dhcpStatus === '1' ? 1 : 0;
// 						}
// 					}
					
					$metadata = [
						'service_id'   => $serviceId,
						'username'     => $username,
						'password'     => $password,
						'ipAddress'    => $ipAddress,
						'service_type' => $serviceType,
						'carrier'      => $carrier,
						'cvlan'        => $cvlan,
						'svlan'        => $svlan,
					];

					$create = NBNServiceActionLog::on('mysql')->create([
						'service_id'     => $serviceId,
						'username'       => $username,
						'password'       => $password,
						'ipAddress'      => $ipAddress,
						'service_type'   => $serviceType,
						'action'         => $action,
						'delete_radius'  => $radiusDeleteFlag,
						'delete_dhcp'    => $dhcpDeleteFlag,
						'triggered_user' => Auth::user()->name ?? 'system',
						'status'         => 'Terminated',
						'metadata'       => json_encode($metadata),
						'tenant'         => tenant('id') ?? 'unknown',
					]);
                                   

					$ipoe = 0;
					$pppoe = 0;
					if ($serviceType === 'IPOE') {
						$ipoe = 1;
					} elseif ($serviceType === 'PPPOE') {
						$pppoe = 1;
					}

// 					RadiusIP::on('mysql')->where('buroflow_reference', $record->reference)->delete();

// 					RadiusIP::on('mysql')->create([
// 						'ip_address'         => $ipAddress,
// 						'buroflow_reference' => '',
// 						'user_id'            => null,
// 						'pppoe'              => $pppoe,
// 						'ipoe'               => $ipoe,
// 						'created_at'         => now(),
// 						'updated_at'         => now(),
// 						'status'             => null,
// 					]);
                	if (!empty($ipAddress)) {
                		RadiusIP::on('mysql')
                    		->where('ip_address', $ipAddress)
                        	->where('buroflow_reference', $record->reference)
                        	->update([
                            	'buroflow_reference' => '',
                            	'status'             => null,
                            	'updated_at'         => now(),
                        	]);
                	}
                	//Update ServiceDetail
                	$ServiceDetail = ServiceDetail::on('mysql')->where('service_id', '=' ,$serviceId)->first();
        
        			if($ServiceDetail){
            			$ServiceDetail->service_status = 'Terminated';
            			$ServiceDetail->save();
            		}
                
                	Notification::make()
					->title('Service Termination Request Submitted')
					->body("Service ID {$serviceId} termination in progress.")
					->success()
					->send();
				}
			}
		} catch (\Exception $e) {
			Notification::make()
				->title('Error')
				->body("An unexpected error occurred while terminating the service. Please try again later. {$e->getMessage()}")
				->danger()
				->send();
		}

		return redirect()->route('show.nbn-service',$record->id);
	}

    private function getToken()
    {
        $jwt = $this->getJWT();
        $post_data = [
            "grant_type" => "client_credentials",
            "client_id" => $this->clientId,
            "client_assertion_type" => "urn:ietf:params:oauth:client-assertion-type:jwt-bearer",
            "client_assertion" => $jwt
        ];

        $response = Http::asForm()->post($this->api_url, $post_data);

        return $response->json();
    }

    private function getJWT()
    {
        $now = CarbonImmutable::now()->timezone('Australia/Brisbane');
        $expiry = $now->addHour();
        $payload = [
            "jti" => $this->generateJTI(),
            "iss" => $this->clientId,
            "sub" => $this->clientId,
            "aud" => $this->api_url,
            "exp" => $expiry->timestamp,
            "iat" => $now->timestamp,
            "nbf" => $now->timestamp
        ];

        return JWT::encode($payload, $this->getPrivateKey(), 'RS256');
    }

    private function generateJTI()
    {
        return strtoupper(bin2hex(openssl_random_pseudo_bytes(16)));
    }

    private function getPrivateKey()
    {
        $privateKey = openssl_pkey_get_private(file_get_contents($this->privateKeyFile), $this->passphrase);
        return $privateKey;
    }

    private function terminateRadiusEntries(string $username, $serviceType): array
    {
        $trimmedUsername = trim($username);
        $formData = [];

        $radcheckDeleted = 0;
        $radreplyDeleted = 0;
        $radusergroupDeleted = 0;
        $ipoeRadcheckDeleted = 0;
        $ipoeRadreplyDeleted = 0;
        $ipoeRadusergroupDeleted = 0;

        if ($serviceType === 'PPPOE' || $serviceType === 'IPOE') {
            $radcheckDeleted = Radcheck::where('username', $trimmedUsername)->delete();
            $radreplyDeleted = Radreply::where('username', $trimmedUsername)->delete();
            $radusergroupDeleted = Radusergroup::where('username', $trimmedUsername)->delete();

            if ($serviceType === 'IPOE') {
                // $ipoeRadcheckDeleted = IPOERadcheck::where('username', $trimmedUsername)->delete();
                // $ipoeRadreplyDeleted = IPOERadreply::where('username', $trimmedUsername)->delete();
                // $ipoeRadusergroupDeleted = IPOERadusergroup::where('username', $trimmedUsername)->delete();
            }
        }

        $classicRadiusDeleted = ($radcheckDeleted + $radreplyDeleted + $radusergroupDeleted) > 0;
        $ipoeRadiusDeleted = ($ipoeRadcheckDeleted + $ipoeRadreplyDeleted + $ipoeRadusergroupDeleted) > 0;

        $deleted = false;
	    
    	if ($serviceType === 'PPPOE') {
    	    $deleted = $classicRadiusDeleted;
    	} elseif ($serviceType === 'IPOE') {
        	$deleted = $classicRadiusDeleted && $ipoeRadiusDeleted;
    	}

        return [
            'deleted' => $deleted,
        ];
    }

    public function terminateDhcpAndInterfaces(string $ipAddress, string $cvlan, string $svlan): bool
    {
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

    private function logServiceAction($action, $serviceId, $username, $password, $ipAddress, $serviceType,$status, array $metadata)
	{
		NBNServiceActionLog::on('mysql')->create([
        	'service_id'     => $serviceId,
        	'username'       => $username,
        	'password'       => $password,
        	'ipAddress'      => $ipAddress,
        	'service_type'   => $serviceType,
        	'action'         => $action,
        	'triggered_user' => Auth::user()->name ?? 'system',
        	'status'		 => $status,
            'metadata'       => json_encode($metadata),
        	'tenant'         => tenant('id') ?? 'unknown',
    	]);
	}

    protected function getTableFilters(): array
    {
        return [
                SelectFilter::make('service_status')
                    ->label('Service Status')
                    ->options([
                        'Activated' => 'Activated',
                        'Suspended' => 'Suspended',
                        'Terminated' => 'Terminated',
                    ])
                    ->multiple()
                    ->attribute('service_status')
                    ->default(),
        ];
    }
    public function render()
    {
        return view('livewire.superloop.nbn-services-list', [
            'header' => 'NBN Services',
        ]);
    }
}
