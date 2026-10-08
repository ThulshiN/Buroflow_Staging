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
use App\Models\NbnOrder;
use App\Models\Reseller;
use App\Models\RadiusIP;
use App\Models\IPOERadcheck;
use App\Models\IPOERadreply;
use App\Models\IPOERadusergroup;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use App\Models\NBNServiceActionLog;
use App\Console\Commands\AaptCancel;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Filament\Tables\Filters\SelectFilter;


class ListNbnServices extends Component implements Tables\Contracts\HasTable
{
    use Tables\Concerns\InteractsWithTable;

    public $tenant;
    protected $aaptCancel;
	private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $passphrase = "Bm@8T4mo";
    private $privateKeyFile;

	public function __construct()
	{
    	$this->aaptCancel = new AaptCancel();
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
            return NbnOrder::on('mysql')
                ->whereIn('service_status', ['Activated', 'Terminated', 'Suspended'])
            	->where('service_id', '>' ,0)
                ->orderByDesc('created_date');
        } else {        	
        	$reseller = Reseller::find(1);     	
        	$reseller_id = $reseller->reseller_id;

            return NbnOrder::on('mysql')
                ->whereIn('service_status', ['Activated', 'Terminated', 'Suspended'])
                ->where('reseller_id', $reseller_id ?? null)
            	->where('service_id', '>' ,0)
                ->orderByDesc('created_date');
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
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('password')
                ->label('Password')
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
                    ->url(function (NbnOrder $record) {

                        return route('superloop.show-nbn-service', $record->card_id);
                    })
                    ->openUrlInNewTab(),
                //UPDATE
                Action::make('update')
                    ->label('Update Service')
                    ->color('primary')
                    ->icon('gmdi-edit-o')
                    ->url(function (NbnOrder $record) {

                        return route('superloop.update-nbn-service', $record->card_id);
                    })
                    ->hidden(fn () => $this->tenant->id != 'admin2')
                    ->openUrlInNewTab(),
                
                //TERMINATE
                Action::make('terminate')
                    ->label('Terminate Service')
                    ->icon('iconpark-terminationfile')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->hidden(fn (NbnOrder $record) => strtolower($record->service_status) === 'terminated')
                    ->action(function (NbnOrder $record) {
                        $carrier = strtolower($record->carrier);

                        if ($carrier === 'aapt') {
                            $this->aaptcancel($record);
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
                    ->hidden(fn (NbnOrder $record) => in_array(strtolower($record->service_status), ['terminated', 'suspended']))
                    ->action(fn (NbnOrder $record) => $this->suspend($record)),

                // REACTIVATE
                Action::make('reactivate')
                    ->label('Reactivate Service')
                    ->icon('grommet-connect')
                    ->color('success')
                    ->requiresConfirmation()
                    ->hidden(fn (NbnOrder $record) => in_array(strtolower($record->service_status), ['terminated', 'activated']))
                    ->action(fn (NbnOrder $record) => $this->reactivate($record)),
            ]),
        ];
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

    public function suspend(NbnOrder $record)
    {
		$serviceId   = $record->service_id;
    	// $username    = $record->username;
    	$serviceType = $record->service_type;
    	$password    = $record->password;
    	$ipAddress   = $record->ipAddress;
    	$username = ($record->service_type === 'IPOE') ? $record->avc_id : $record->username;

        try {
            if ($serviceType == 'PPPOE') {
            	if($password == null || empty($password)){
                	$existing = Radcheck::where('username', $username)->first();

        			if ($existing) {
            			$record->password = $existing->value;
                    	$record->save();
        			}
                }
                Radcheck::where('username', trim($username))->update(['value' => '']);
            }
        	if($serviceType == 'IPOE'){
            	Radcheck::where('username', trim($username))->update(['value' => 'Reject']);
                IPOERadcheck::where('username', trim($username))->update(['value' => 'Reject']);
            }
            $metadata = [
                'service_id'    => $serviceId,
                'username'      => $username,
                'service_type'  => $serviceType,
                'password'      => $password,
                'ipAddress'     => $ipAddress,
            ];
            $this->logServiceAction('Suspended', $serviceId, $username, $password, $ipAddress, $serviceType,"Completed", $metadata);
    		
        	$NbnOrder = NbnOrder::on('mysql')->where('service_id', '=' ,$serviceId)->first();
        
        	if($NbnOrder){
            	$NbnOrder->service_status = 'Suspended';
            	$NbnOrder->save();
            }
        
            Notification::make()
                ->title("Service Suspended")
                ->body("Service ID {$serviceId} has been Suspended.")
                ->success()
                ->send();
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
    
        // return redirect()->route('superloop.nbn-services');
    }
    
    public function reactivate(NbnOrder $record)
    {
		$serviceId   = $record->service_id;
    	$username = ($record->service_type === 'IPOE') ? $record->avc_id : $record->username;
    	$serviceType = $record->service_type;
    	$password    = $record->password;
    	$ipAddress   = $record->ipAddress;
    
        try {
            if ($serviceType == 'PPPOE') {
                Radcheck::where('username', trim($username))->update(['value' => $password]);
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
    
        	$NbnOrder = NbnOrder::on('mysql')->where('service_id', '=' ,$serviceId)->first();
        
        	if($NbnOrder){
            	$NbnOrder->service_status = 'Activated';
            	$NbnOrder->save();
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

    public function aaptcancel(NbnOrder $record)
    {
		$data = [
        	'contact_name'         => $record->contact_name ?? null,
        	'contact_email'        => $record->contact_email ?? null,
        	'contact_phone'        => $record->contact_phone ?? null,
        	'access_id'            => $record->access_id ?? null,
        	'service_id'           => $record->service_id,
        	'card_id'              => $record->card_id,
        	'username'             => $record->username,
        	'ipAddress'            => $record->ipAddress ?? null,
        	'password'             => $record->password ?? null,
        	'service_type'         => $record->service_type,
        	'customerRequiredDate' => $record->customerRequiredDate ?? null,
    	];

        try {
            //Get current service status from AAPT
            $currentStatus = $this->aaptCancel->getServiceStatus($data['service_id']);

            if ($currentStatus === null) {
                Notification::make()
                    ->title('Service Status Unknown')
                    ->body("Could not fetch current status for Service ID {$data['service_id']}. Cancel request not submitted.")
                    ->danger()
                    ->send();

                return redirect()->route('superloop.show-nbn-service', $data['card_id']);
            }

            //If already decommissioned → delete radius and log as Terminated
            if ($currentStatus === 'Decommissioned') {

                // Delete radius entries (user-based)
                $radiusDeleted = $this->terminateRadiusEntries($data['username'], $data['service_type']);

            	if ($radiusDeleted === 1){
					$formData['customfield_shorttext29'] = 'Yes';
				}
                // Delete any assigned IP
                if (!empty($data['ipAddress'])) {
                    RadiusIP::on('mysql')->where('buroflow_reference', $record->reference)->delete();

                    // Return IP back to pool
                    RadiusIP::on('mysql')->create([
                        'ip_address'         => $data['ipAddress'],
                        'buroflow_reference' => '',
                        'user_id'            => null,
                        'pppoe'              => ($data['service_type'] === 'PPPOE') ? 1 : 0,
                        'ipoe'               => ($data['service_type'] === 'IPOE') ? 1 : 0,
                        'created_at'         => now(),
                        'updated_at'         => now(),
                        'status'             => null,
                    ]);
                }

                $metadata = [
                    'contact_name'   => $data['contact_name'],
                    'contact_email'  => $data['contact_email'],
                    'contact_phone'  => $data['contact_phone'],
                    'access_id'      => $data['access_id'],
                    'service_id'     => $data['service_id'],
                    'carrier'        => 'AAPT',
                    'card_id'        => $data['card_id'],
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
            	$NbnOrder = NbnOrder::on('mysql')->where('service_id', '=' ,$data['service_id'])->first();
        
        		if($NbnOrder){
            		$NbnOrder->service_status = 'Terminated';
            		$NbnOrder->save();
            	}
            
                $layoutId = $this->resolveLayoutId($NbnOrder);
            	//Update Qntrl Card
				$terminatedStatusMap = [
                    '31914000001903207' => '31914000014247702', // NBN New
                    '31914000000046029' => '31914000014247742', // NBN Transfer
                    '31914000008967923' => '31914000014247618', // IPOE New
                    '31914000009019507' => '31914000014247560', // IPOE Transfer
                    '31914000009020091' => '31914000014247502', // PPPOE New
                    '31914000009009787' => '31914000009803403', // PPPOE Transfer
                ];

                $formData = [
                    'customfield_dropdown4' => $terminatedStatusMap[$layoutId] ?? null,
                ];
				$this->updateQntrlCard($data['card_id'], $formData);
            
                Notification::make()
                    ->title('Service Already Terminated')
                    ->body("Service ID {$data['service_id']} was already {$currentStatus} in AAPT. Radius entries " . ($radiusDeleted ? "removed" : "not found") . " and log updated.")
                    ->success()
                    ->send();

                return redirect()->route('superloop.show-nbn-service', $data['card_id']);
            }
        
        	if($currentStatus === 'Cancellation In Progress'){
                Notification::make()
                    ->title('Service Cancellation In Progress')
                    ->body("Service ID {$data['service_id']} was already {$currentStatus} in AAPT.")
                    ->warning()
                    ->send();
            	return redirect()->route('superloop.show-nbn-service', $data['card_id']);
            }

            //If still active → send cancel request to AAPT
            $responseData = $this->aaptCancel->cancelService([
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
                'card_id'              => $data['card_id'],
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

        } catch (SoapFault $e) {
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

        return redirect()->route('superloop.show-nbn-service', $data['card_id']);
    }

	public function cancel(NbnOrder $record)
	{
    	$serviceId   = $record->service_id;
    	$username = ($record->service_type === 'IPOE') ? $record->avc_id : $record->username;
    	$password    = $record->password;
    	$ipAddress   = $record->ipAddress ?? null;
    	$serviceType = $record->service_type;
    	$carrier     = $record->carrier ?? null;
    	$cardId      = $record->card_id ?? null;
    	$cvlan       = $record->cvlan ?? null;
    	$svlan       = $record->svlan ?? null;

    	$action = 'Termination';

		try {
			$response = null;
			$formData = [];

			if ($carrier === 'Superloop') {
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
							'card_id'      => $cardId,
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

					if ($serviceType === 'IPOE' || $serviceType === 'PPPOE') {
						$radiusResult = $this->terminateRadiusEntries($username, $serviceType);
						$radiusDeleteFlag = $radiusResult['radiusStatus'] ?? 0;

						if ($serviceType === 'IPOE') {
							$dhcpStatus = $this->terminateDhcpAndInterfaces($ipAddress, $cvlan, $svlan, $cardId);
							$dhcpDeleteFlag = $dhcpStatus === '1' ? 1 : 0;
						}
					}
					
					$metadata = [
						'service_id'   => $serviceId,
						'username'     => $username,
						'password'     => $password,
						'ipAddress'    => $ipAddress,
						'service_type' => $serviceType,
						'carrier'      => $carrier,
						'card_id'      => $cardId,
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
                
					if ($radiusDeleteFlag === 1) {
						if ($serviceType === 'IPOE') {
							$formData['customfield_shorttext29'] = 'Yes';
							$formData['customfield_shorttext155'] = 'Yes';
						} elseif ($serviceType === 'PPPOE') {
							$formData['customfield_shorttext29'] = 'Yes';
						}
					}

					if ($dhcpDeleteFlag === 1 && $serviceType === 'IPOE') {
						$formData['customfield_shorttext158'] = 'Yes';
						$formData['customfield_shorttext159'] = 'Yes';
					}

					$formData['customfield_shorttext125'] = 'Terminated';                    

					$ipoe = 0;
					$pppoe = 0;
					if ($serviceType === 'IPOE') {
						$ipoe = 1;
					} elseif ($serviceType === 'PPPOE') {
						$pppoe = 1;
					}

					RadiusIP::on('mysql')->where('buroflow_reference', $record->reference)->delete();

					RadiusIP::on('mysql')->create([
						'ip_address'         => $ipAddress,
						'buroflow_reference' => '',
						'user_id'            => null,
						'pppoe'              => $pppoe,
						'ipoe'               => $ipoe,
						'created_at'         => now(),
						'updated_at'         => now(),
						'status'             => null,
					]);
                	
                	//Update NBNOrder
                	$NbnOrder = NbnOrder::on('mysql')->where('service_id', '=' ,$serviceId)->first();
        
        			if($NbnOrder){
            			$NbnOrder->service_status = 'Terminated';
            			$NbnOrder->save();
            		}
                    
					$layoutId = $this->resolveLayoutId($NbnOrder);
                    //Update Qntrl Card
                    $terminatedStatusMap = [
                        '31914000001903207' => '31914000014247702', // NBN New
                        '31914000000046029' => '31914000014247742', // NBN Transfer
                        '31914000008967923' => '31914000014247618', // IPOE New
                        '31914000009019507' => '31914000014247560', // IPOE Transfer
                        '31914000009020091' => '31914000014247502', // PPPOE New
                        '31914000009009787' => '31914000009803403', // PPPOE Transfer
                    ];

                    $formData = [
                        'customfield_dropdown4' => $terminatedStatusMap[$layoutId] ?? null,
                    ];
                	//Update Qntrl Card
					$this->updateQntrlCard($cardId, $formData);
                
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

		return redirect()->route('superloop.show-nbn-service', $cardId);
	}

	private function terminateRadiusEntries(string $username, string $serviceType): array
	{
		$trimmedUsername = trim($username);

		// Check if radius records exist
		$radExists = Radcheck::where('username', $trimmedUsername)->exists() ||
					Radreply::where('username', $trimmedUsername)->exists() ||
					Radusergroup::where('username', $trimmedUsername)->exists();

		$ipoeExists = IPOERadcheck::where('username', $trimmedUsername)->exists() ||
					IPOERadreply::where('username', $trimmedUsername)->exists() ||
					IPOERadusergroup::where('username', $trimmedUsername)->exists();

		$classicDeleted = true;  // assume true if no records exist
		$ipoeDeleted = true;

		if ($radExists) {
			$classicDeleted = Radcheck::where('username', $trimmedUsername)->delete() +
							Radreply::where('username', $trimmedUsername)->delete() +
							Radusergroup::where('username', $trimmedUsername)->delete() > 0;
		}

		if ($serviceType === 'IPOE' && $ipoeExists) {
			$ipoeDeleted = IPOERadcheck::where('username', $trimmedUsername)->delete() +
						IPOERadreply::where('username', $trimmedUsername)->delete() +
						IPOERadusergroup::where('username', $trimmedUsername)->delete() > 0;
		}

		// radiusStatus = 1 means all found records deleted, or none found (clean)
		if (($serviceType === 'PPPOE' && $classicDeleted) || ($serviceType === 'IPOE' && $classicDeleted && $ipoeDeleted)) {
			$radiusStatus = 1;
		} else {
			$radiusStatus = 0;
		}

		return [
			'radiusStatus' => $radiusStatus
		];
	}

	public function terminateDhcpAndInterfaces(string $ipAddress, string $cvlan, string $svlan, string $cardId): string
	{
		$routers = [
			'eqxmktipoe.buroserv.com.au',
			'gsmktipoe.buroserv.com.au',
		];

		$filterComment = $ipAddress;
		$dhcpName = "Vlan{$svlan}.{$cvlan}";
		$vlanName = "Vlan{$svlan}.{$cvlan}";

		$allDeleted = true;
		$anyExisted = false;

		foreach ($routers as $router) {
			try {
				$deletedForRouter = true;

				$filterId = $this->getMikrotikResourceId($router, 'routing/filter/rule', ['comment' => $filterComment]);
				if ($filterId) {
					$anyExisted = true;
					$deletedForRouter &= $this->deleteMikrotikResource($router, 'routing/filter/rule', $filterId)->successful();
				}

				$dhcpId = $this->getMikrotikResourceId($router, 'ip/dhcp-server', ['name' => $dhcpName]);
				if ($dhcpId) {
					$anyExisted = true;
					$deletedForRouter &= $this->deleteMikrotikResource($router, 'ip/dhcp-server', $dhcpId)->successful();
				}

				$ipAddrId = $this->getMikrotikResourceId($router, 'ip/address', ['interface' => $vlanName]);
				if ($ipAddrId) {
					$anyExisted = true;
					$deletedForRouter &= $this->deleteMikrotikResource($router, 'ip/address', $ipAddrId)->successful();
				}

				$vlanId = $this->getMikrotikResourceId($router, 'interface/vlan', ['name' => $vlanName]);
				if ($vlanId) {
					$anyExisted = true;
					$deletedForRouter &= $this->deleteMikrotikResource($router, 'interface/vlan', $vlanId)->successful();
				}

				$allDeleted &= $deletedForRouter;

			} catch (\Exception $e) {
				Log::error("Failed on router {$router}", ['error' => $e->getMessage()]);
				$allDeleted = false;
			}
		}

		if (!$anyExisted) {
			return '1';
		}

		return $allDeleted ? '1' : '0';
	}

	private function updateQntrlCard($cardId, array $fields)
    {
        $token = ZohoOauth::on('mysql')->latest()->first();
        if (!$token) {
            Log::error("Zoho token not found.");
            return false;
        }

        $accessToken = $token->access_token;
        $formData = array_filter($fields, fn($value) => $value !== null);

        $response = Http::asForm()->withHeaders([
            'Authorization' => "Zoho-oauthtoken {$accessToken}"
        ])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job/' . $cardId, $formData);

        if (!$response->successful()) {
            Log::error("Failed to update card", [
                'cardId' => $cardId,
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return false;
        }

        Log::info("Qntrl card updated successfully", ['cardId' => $cardId]);
        return true;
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

    private function resolveLayoutId($order)
    {
        $map = [
            'AAPT_new' => '31914000001903207',
            'AAPT_transfer' => '31914000000046029',
            'Superloop_new_IPOE' => '31914000008967923',
            'Superloop_transfer_IPOE' => '31914000009019507',
            'Superloop_new_PPPOE' => '31914000009020091',
            'Superloop_transfer_PPPOE' => '31914000009009787',
        ];

        $key = $order->carrier . '_' . $order->order_type;

        if ($order->carrier == 'Superloop') {
            $key .= '_' . $order->service_type;
        }

        return $map[$key] ?? null;
    }

    public function render()
    {
        return view('livewire.superloop.list-nbn-services', [
            'header' => 'NBN Services',
        ]);
    }
}
