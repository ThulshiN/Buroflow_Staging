<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Filament\Forms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Filament\Forms\Components\Card;
use Filament\Forms\Components\Section;
use Carbon\Carbon;
use App\Models\Radacct;
use App\Models\NBNServiceActionLog;

class ServiceDetails extends Component implements HasForms
{
    use InteractsWithForms;

    public $card_id;
    public $carrier;
    public $reference;
    public $qntrl_card_no;
    public $reseller;
    public $service_id;
    public $service_type;
    public $technology_type;
    public $service_activation_date;
    public $download_speed;
    public $upload_speed;
    public $traffic_class;
    public $nbn_poi;
    public $region;
    public $service_restoration_sla;
    public $cvc_inclusion;
    public $slan;
    public $clan;
    public $order_id;
    public $username;
    public $password;
    public $plan;
    public $port_id;
    public $aggregation_method;
	public $cardData = [];
	public $liveStatus = 'UNKNOWN';
	public $connectionAge = null;
	public $manuallyUpdated = null;
	public $loc_id, $termination_status, $radius_status, $dhcp_status, $log_status;
	public $terminated_by, $termination_date, $log_action;
	public $product_id, $subsequent_installation_fee, $new_development_fee;
	public $technician_fee, $ntd_installation_fee;
	public $serviceLog;
	public $serviceLogList =[];

    public array $data = [];

    public function mount($card)
    {
        if (!$card) {
            Notification::make()
                ->title('Error')
                ->body('No card ID provided.')
                ->danger()
                ->send();

            return redirect()->route('superloop.nbn-services');
        }

        try {
            $token = ZohoOauth::on('mysql')->orderBy('id', 'desc')->first();
            if (!$token || empty($token->access_token)) {
                throw new \Exception('Zoho access token not found or expired.');
            }

            $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

            $response = Http::withHeaders(['Authorization' => $accessToken])
                ->timeout(30)
                ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job/' . $card);

            if ($response->successful()) {
                $data = $response->json();
                $cardDetails = $data['job_details'] ?? null;
            	$this->cardData = $cardDetails;
                if ($cardDetails) {
                    $this->mapCardDetails($cardDetails);
                }
            } else {
                throw new \Exception('Zoho API request failed: ' . $response->status());
            }
        } catch (\Throwable $e) {
            Notification::make()
                ->title('API Error')
                ->body('Failed to fetch card details: ' . $e->getMessage())
                ->danger()
                ->send();

            return redirect()->route('superloop.nbn-services');
        }

        $this->card_id = $card;
        $this->data = $this->getFormState();
        $this->form->fill($this->data);
    }

    //Map Card Details
    private function mapCardDetails(array $card)
    {
        // Detect carrier
        $this->carrier = match ($card['layout_id']) {
            '31914000008967923', '31914000009019507', '31914000009020091', '31914000009009787' => 'SUPERLOOP',
            '31914000000046029', '31914000001903207' => 'AAPT',
            default => 'UNKNOWN',
        };
    	
    	$layoutId = $card['layout_id'] ?? null;

		if ($layoutId === '31914000001903207'|| $layoutId === '31914000008967923'|| $layoutId === '31914000009020091') {
    		$orderType = 'New Order';
		} elseif ($layoutId === '31914000000046029'|| $layoutId === '31914000009019507'|| $layoutId === '31914000009009787') {
    		$orderType = 'Transfer Order';
		}   
    
        if (!empty($card['customfield_shorttext35'])) {
            $this->serviceLog = NBNServiceActionLog::on('mysql')->where('service_id',  $card['customfield_shorttext35'])->latest()->first();
            $this->serviceLogList = NBNServiceActionLog::on('mysql')->where('service_id', $card['customfield_shorttext35'])->get()->toArray();
        }

        // COMMON 
        $this->reference = $card['customfield_shorttext22'] ?? '';
        $this->qntrl_card_no = ($card['prefix'] ?? '') . '-' . ($card['no'] ?? '');
        $this->reseller = $card['customfield_shorttext24'] ?? '';
        $this->service_id = $card['customfield_shorttext35'] ?? '';
        $this->service_type = $card['customfield_shorttext101'] ?? '';
		$date = $card['customfield_date22'] ?? $card['customfield_date6'] ?? null;

		$this->service_activation_date = $date
    		? Carbon::createFromTimestampMs($date)->format('Y-m-d H:i:s')
    		: null;
    	$this->port_id = $this->carrier === 'AAPT' 
            ? ($card['customfield_shorttext39'] ?? '') 
            : ($card['customfield_shorttext115'] ?? '');
    	$this->old_avc_id = $card['customfield_shorttext99'] ?? ''; 
        $this->new_avc_id = $card['customfield_shorttext100'] ?? '';  

        $aggregationId = $card['customfield_dropdown31'] ?? null;

        $this->aggregation_method = in_array($aggregationId, [
            '31914000014247662',
            '31914000014247604',
            '31914000014247546',
            '31914000009002008',
        ]) ? 'ETHERNET' : 'L2TP';

        $this->qntrl_card = $card['id'] ?? ''; 
        $this->ip_address = $card['customfield_shorttext28'] ?? ''; 
        $this->order_type = $orderType ?? ''; 

        if ($layoutId == '31914000001903207') {
            // NBN New Order
            $cardPlanMap = [
                '31914000000046201' => '12Mbps/1Mbps',
                '31914000000046202' => '25Mbps/5Mbps',
                '31914000000046203' => '25Mbps/10Mbps',
                '31914000000046205' => '25Mbps/10Mbps',
                '31914000000046204' => '50Mbps/20Mbps',
                '31914000000046206' => '50Mbps/20Mbps',
                '31914000000046207' => '100Mbps/20Mbps',
                '31914000009361996' => '100Mbps/40Mbps',
                '31914000000046208' => '100Mbps/40Mbps',
                '31914000000046209' => '100Mbps/40Mbps',
                '31914000000046210' => '250Mbps/25Mbps',
                '31914000000046212' => '250Mbps/100Mbps',
                '31914000000046211' => '500Mbps/200Mbps',
                '31914000000046214' => '1000Mbps/50Mbps',
                '31914000000046213' => '1000Mbps/400Mbps',
                '31914000000046216' => 'Fixed Wireless Plus',
                '31914000011832277' => '500Mbps/50Mbps',
                '31914000011832278' => '750Mbps/50Mbps',
                '31914000011832279' => '1000Mbps/100Mbps',
                '31914000011832280' => '250Mbps/20Mbps',
                '31914000011832281' => '400Mbps/40Mbps',
                '31914000011832282' => '2000Mbps/100Mbps',
            ];

        } elseif ($layoutId == '31914000000046029') {
            // NBN Transfer Order
            $cardPlanMap = [
                '31914000014247810' => '12Mbps/1Mbps',
                '31914000014247808' => '25Mbps/5Mbps',
                '31914000014247804' => '25Mbps/10Mbps',
                '31914000014247796' => '25Mbps/10Mbps',
                '31914000014247800' => '50Mbps/20Mbps',
                '31914000014247792' => '50Mbps/20Mbps',
                '31914000014247788' => '100Mbps/20Mbps',
                '31914000014247768' => '100Mbps/40Mbps',
                '31914000014247786' => '100Mbps/40Mbps',
                '31914000014247782' => '100Mbps/40Mbps',
                '31914000014247780' => '250Mbps/25Mbps',
                '31914000014247778' => '250Mbps/100Mbps',
                '31914000014247776' => '500Mbps/200Mbps',
                '31914000014247774' => '1000Mbps/50Mbps',
                '31914000014247772' => '1000Mbps/400Mbps',
                '31914000014247770' => 'Fixed Wireless Plus',
                '31914000014247806' => '500Mbps/50Mbps',
                '31914000014247802' => '750Mbps/50Mbps',
                '31914000014247798' => '1000Mbps/100Mbps',
                '31914000014247794' => '250Mbps/20Mbps',
                '31914000014247790' => '400Mbps/40Mbps',
                '31914000014247784' => '2000Mbps/100Mbps',
            ];
        }
        
        $card['customfield_dropdown6'] = $cardPlanMap[$card['customfield_dropdown6'] ?? ''] ?? '';

		$this->plan = $this->carrier === 'AAPT' 
                ? ($card['customfield_dropdown6'] ?? '') 
                : ($this->carrier === 'SUPERLOOP' ? ($card['customfield_shorttext104'] ?? '') : '');
    	$this->site_name = $card['customfield_shorttext34'] ?? ''; // AAPT & Superloop
		$this->infrastructure_id = $this->carrier === 'AAPT' 
    		? ($card['customfield_shorttext37'] ?? $card['customfield_shorttext42'] ?? '') 
    		: ($this->carrier === 'SUPERLOOP' ? ($card['customfield_shorttext113'] ?? '') : '');
       $this->order_id = $this->carrier === 'AAPT' 
    		? ($card['customfield_shorttext36'] ?? '') 
    		: ($this->carrier === 'SUPERLOOP' ? ($card['customfield_shorttext122'] ?? '') : '');
        $this->loc_id = $card['customfield_shorttext14'] ?? ''; // AAPT & Superloop
    	if ($this->serviceLog) {
            $this->termination_status = $this->serviceLog->status ?? '';
            $this->radius_status = $this->serviceLog->delete_radius ? '✓ Deleted' : 'Pending';
            $this->dhcp_status = $this->serviceLog->delete_dhcp ? '✓ Deleted' : 'Pending';
            $this->log_status = $this->serviceLog->status ?? '';
            $this->terminated_by = $this->serviceLog->triggered_user ?? '';
            $this->termination_date = $this->serviceLog->created_at ?? '';
            $this->log_action = $this->serviceLog->action ?? '';
        }


            $this->download_speed = $card['customfield_shorttext128'] ?? '';
            $this->upload_speed = $card['customfield_shorttext124'] ?? '';
            $this->traffic_class = $card['customfield_shorttext107'] ?? '';
            $this->nbn_poi = $card['customfield_shorttext120'] ?? '';
            $this->region = $card['customfield_shorttext123'] ?? '';

            $restorationSla = $card['customfield_dropdown21'] ?? null;

            $this->service_restoration_sla = in_array($restorationSla, [
                31914000014247734,
                31914000014247654,
                31914000014247596,
                31914000014247538,
                31914000001903310
            ]) ? 'Standard' : 'Enhanced - 12';
            $this->cvc_inclusion = $card['customfield_shorttext119'] ?? '';
            $this->slan = $card['customfield_shorttext106'] ?? '';
            $this->clan = $card['customfield_shorttext114'] ?? '';
        	$this->technology_type = $card['customfield_shorttext117'] ?? '';
        	$this->product_id = $card['customfield_shorttext40'] ?? ''; // Superloop
			$this->subsequent_installation_fee = $card['customfield_decimal1'] ?? false; // Superloop
        	$this->new_development_fee = $card['customfield_decimal2'] ?? false; // Superloop
        	$this->technician_fee = $card['customfield_shorttext172'] ?? false; // Superloop
        	$this->ntd_installation_fee = $card['customfield_shorttext173'] ?? ''; // Superloop

            $this->username = !str_contains(strtoupper((string)$this->service_type), 'IPOE') ? $card['customfield_shorttext47'] ?? '' : '';
            $this->password = !str_contains(strtoupper((string)$this->service_type), 'IPOE') ? $card['customfield_shorttext49'] ?? '' : '';
        
    	
    	$this->manuallyUpdated = $card['customfield_shorttext175'] ?? '';
    	$this->getStatus($card);

    }

    public function getStatus(array $card)
    {
        $carrier = $this->carrier;

        if (($card['customfield_shorttext101'] ?? '') === 'IPOE') {
            $statusData = $this->checkStatus($card['customfield_shorttext100'] ?? '');
            $this->liveStatus = $statusData['status'] ?? 'UNKNOWN';
            $this->connectionAge = $statusData['age'] ?? null;
        } elseif (($card['customfield_shorttext101'] ?? '') === 'PPPOE' || strtoupper($carrier) === 'AAPT') {
            $status = $this->checkStatusPPPOE($card['customfield_shorttext47'] ?? '');
            $this->liveStatus = $status;
            $this->connectionAge = null;
        } else {
            $this->liveStatus = 'UNKNOWN';
            $this->connectionAge = null;
        }
    }

    public function checkStatus(string $avc): array
    {
        if (!$avc) {
            return [
                'status' => 'OFFLINE',
                'age' => null,
                'connected_at' => null,
            ];
        }

        $requestUrl = "https://gsmktipoe.buroserv.com.au/rest/ip/dhcp-server/lease?agent-circuit-id=" . urlencode($avc);

        try {
            $username = env('DHCP_API_USERNAME');
            $password = env('DHCP_API_PASSWORD');

            $response = Http::withBasicAuth($username, $password)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->withOptions(['connect_timeout' => 10, 'timeout' => 30])
                ->get($requestUrl);

            if ($response->successful()) {
                $data = $response->json();

                if (!empty($data)) {
                    $rawAge = $data[0]['age'] ?? null;
                    $formattedAge = $rawAge ? $this->formatAge($rawAge) : 'Unknown';
                    $connectedAt = $rawAge ? $this->calculateConnectedAt($rawAge) : null;

                    return [
                        'status' => 'ONLINE',
                        'age' => $formattedAge,
                        'connected_at' => $connectedAt,
                    ];
                } else {
                    return [
                        'status' => 'OFFLINE',
                        'age' => null,
                        'connected_at' => null,
                    ];
                }
            }

            return [
                'status' => 'Error: HTTP ' . $response->status(),
                'age' => null,
                'connected_at' => null,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'Exception: ' . $e->getMessage(),
                'age' => null,
                'connected_at' => null,
            ];
        }
    }

    public function checkStatusPPPOE(string $username): string
    {
        if (!$username) return 'OFFLINE';

        $online = Radacct::where('username', $username)
            ->whereNull('acctstoptime')
            ->exists();

        return $online ? 'ONLINE' : 'OFFLINE';
    }

    private function formatAge(string $age): string
    {
        preg_match('/(?:(\d+)w)?(?:(\d+)d)?(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?/', $age, $matches);

        $labels = ['week', 'day', 'hour', 'minute', 'second'];
        $values = array_slice($matches, 1);
        $parts = [];

        foreach ($values as $i => $val) {
            if (!empty($val)) {
                $parts[] = $val . ' ' . $labels[$i] . ($val > 1 ? 's' : '');
            }
        }

        return $parts ? implode(', ', $parts) : 'Unknown';
    }

    private function calculateConnectedAt(string $age): ?string
    {
        preg_match('/(?:(\d+)w)?(?:(\d+)d)?(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?/', $age, $matches);

        $weeks = isset($matches[1]) ? (int)$matches[1] : 0;
        $days = isset($matches[2]) ? (int)$matches[2] : 0;
        $hours = isset($matches[3]) ? (int)$matches[3] : 0;
        $minutes = isset($matches[4]) ? (int)$matches[4] : 0;
        $seconds = isset($matches[5]) ? (int)$matches[5] : 0;

        $connectedAt = Carbon::now()
            ->subWeeks($weeks)
            ->subDays($days)
            ->subHours($hours)
            ->subMinutes($minutes)
            ->subSeconds($seconds);

        return $connectedAt->format('Y-m-d H:i:s');
    }

    protected function getFormSchema(): array
    {

        return [

            //  CUSTOMER DETAILS 
            Section::make('Customer Details')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('reference')->disabled(),
                        TextInput::make('reseller')->disabled(),
                        TextInput::make('site_name')->label('Site Name')->disabled(),
                        TextInput::make('loc_id')->label('LOC ID')->disabled(),
                    ]),
                ])
                ->columns(3),

            //  ORDER DETAILS 
            Section::make('Order Details')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('order_id')->label('Order ID')->disabled(),
                        TextInput::make('order_type')->label('Order Type')->disabled(),
                        TextInput::make('service_id')->label('Service ID')->disabled(),
                        TextInput::make('qntrl_card_no')->label('Qntrl Card No')->disabled(),
                        TextInput::make('qntrl_card')->label('Qntrl Card')->disabled(),
                    ]),
                ])
                ->columns(3),

            //  SERVICE DETAILS 
            Section::make('Service Details')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('service_type')->label('Service Type')->disabled(),
                        TextInput::make('service_activation_date')->label('Service Activation Date')->disabled(),
                        TextInput::make('plan')->disabled(),
                        TextInput::make('aggregation_method')->label('Aggregation Method')->disabled(),
                        TextInput::make('new_avc_id')->label('New AVC ID')->disabled(),
                        TextInput::make('old_avc_id')->label('Old AVC ID')->disabled(),
                        TextInput::make('product_id')->label('Product ID')->visible(fn () => $this->isSuperloop())->disabled(),
                        TextInput::make('download_speed')->label('Download Speed')->visible(fn () => $this->isSuperloop())->disabled(),
                        TextInput::make('upload_speed')->label('Upload Speed')->visible(fn () => $this->isSuperloop())->disabled(),
                        TextInput::make('traffic_class')->label('Traffic Class')->visible(fn () => $this->isSuperloop())->disabled(),
                        TextInput::make('nbn_poi')->label('NBN POI')->visible(fn () => $this->isSuperloop())->disabled(),
                        TextInput::make('region')->visible(fn () => $this->isSuperloop())->disabled(),
                        TextInput::make('service_restoration_sla')->label('Service Restoration SLA')->visible(fn () => $this->isSuperloop())->disabled(),
                        TextInput::make('cvc_inclusion')->label('CVC Inclusion')->visible(fn () => $this->isSuperloop())->disabled(),
                        TextInput::make('port_id')->label('Port ID')->disabled(),
                        TextInput::make('infrastructure_id')->label('Infrastructure ID')->disabled(),
                        TextInput::make('slan')->label('SLAN')->visible(fn () => $this->isSuperloop() && str_contains(strtoupper($this->service_type), 'IPOE'))->disabled(),
                        TextInput::make('clan')->label('CLAN')->visible(fn () => $this->isSuperloop() && str_contains(strtoupper($this->service_type), 'IPOE'))->disabled(),
                        TextInput::make('technology_type')->label('Technology Type')->visible(fn () => $this->isSuperloop())->disabled(),
                        TextInput::make('subsequent_installation_fee')->label('Subsequent Installation Fee')->disabled()->visible(fn () =>$this->isSuperloop() && !is_null($this->subsequent_installation_fee) && $this->subsequent_installation_fee > 0),
                        TextInput::make('new_development_fee')->disabled()->label('New Development Fee')->visible(fn () => $this->isSuperloop() && !is_null($this->new_development_fee) && $this->new_development_fee > 0),
                        TextInput::make('technician_fee')->label('Technician Fee')->disabled()->visible(fn () => $this->isSuperloop() && !is_null($this->technician_fee) && $this->technician_fee > 0),
                        TextInput::make('ntd_installation_fee')->label('NTD Installation Fee')->disabled()->visible(fn () => $this->isSuperloop() && !is_null($this->ntd_installation_fee) && $this->ntd_installation_fee > 0),
                    ]),
                ])
                ->columns(3),

            // RADIUS DETAILS
            Section::make('Radius Details')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('username')->disabled()->hidden(fn () => str_contains(strtoupper($this->service_type), 'IPOE')),
                        TextInput::make('ip_address')->label('IP Address')->disabled(),            	
                        TextInput::make('password')->disabled()->hidden(fn () => str_contains(strtoupper($this->service_type), 'IPOE')),
                    ]),
                ])
                ->columns(3),

        ];


    }

    private function isSuperloop(): bool
    {
        return strtoupper($this->carrier) === 'SUPERLOOP';
    }

    private function isAapt(): bool
    {
        return strtoupper($this->carrier) === 'AAPT';
    }

    public function getFormState(): array
    {
        return [
            'reference' => $this->reference,
            'qntrl_card_no' => $this->qntrl_card_no,
            'reseller' => $this->reseller,
            'service_id' => $this->service_id,
            'service_type' => $this->service_type,
            'technology_type' => $this->technology_type,
            'service_activation_date' => $this->service_activation_date,
            'plan' => $this->plan,
            'port_id' => $this->port_id,
            'aggregation_method' => $this->aggregation_method,
            'download_speed' => $this->download_speed,
            'upload_speed' => $this->upload_speed,
            'traffic_class' => $this->traffic_class,
            'nbn_poi' => $this->nbn_poi,
            'region' => $this->region,
            'service_restoration_sla' => $this->service_restoration_sla,
            'cvc_inclusion' => $this->cvc_inclusion,
            'slan' => $this->slan,
            'clan' => $this->clan,
            'order_id' => $this->order_id,
            'username' => $this->username,
            'password' => $this->password,
        	'old_avc_id' => $this->old_avc_id,
        	'new_avc_id' => $this->new_avc_id,
        	'qntrl_card' => $this->qntrl_card,
            'ip_address' => $this->ip_address,
            'order_type' => $this->order_type,
        	'site_name' => $this->site_name,
        	'infrastructure_id' => $this->infrastructure_id,
            'loc_id' => $this->loc_id,         
            'product_id' => $this->product_id,
            'subsequent_installation_fee' => $this->subsequent_installation_fee,
            'new_development_fee' => $this->new_development_fee,
            'technician_fee' => $this->technician_fee,
            'ntd_installation_fee' => $this->ntd_installation_fee,

        ];
    }

    public function render()
    {
        return view('livewire.superloop.service-details', [
            'serviceLog' => $this->serviceLog,
        ]);
    }
}







