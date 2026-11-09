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
use App\Models\OrderDetails;
use App\Models\ServiceDetail as ServiceDetailModel;
use App\Models\Reseller;
use App\Models\Radreply;
use Illuminate\Support\Facades\DB;

class ServiceDetail extends Component implements HasForms
{
    use InteractsWithForms;

    // Basic identifiers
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
    public $order_type;
    public $serviceLogList =[];
	public $service_details;

    public array $data = [];

    public function mount($id)
    {
        $service = ServiceDetailModel::on('mysql')->find($id);
    	
    	if (tenant()) {
    		if (tenant()->id !== 'admin2') {

            	$reseller = Reseller::find(1);
        
            	if ($service->reseller_id !== $reseller->reseller_id) {
                	abort(403, 'UNAUTHORIZED');
            	}
        	}
        }
    	$this->service_details = $service;
        $this->order_id = $service->order_id;
        $this->reference = $service->reference;
        $this->order_type = $service->order_type;
        $this->service_type = $service->service_type;
        $this->carrier = $service->carrier;
        if (!empty($service->service_id)) {
            $this->serviceLog = NBNServiceActionLog::on('mysql')->where('service_id',  $service->service_id)->latest()->first();
            $this->serviceLogList = DB::connection('mysql')->table('n_b_n_service_action_logs')->where('service_id', $service->service_id)->get()->toArray();
        }

        $this->getStatus($service);
        $this->data = $this->getFormState($service);
        $this->form->fill($this->data);

    }

    public function getStatus($service)
    {
        $carrier =$service->carrier;

        if (($service->service_type ?? '') === 'IPOE') {
            $statusData = $this->checkStatus($service->avc_id ?? '');
            $this->liveStatus = $statusData['status'] ?? 'UNKNOWN';
            $this->connectionAge = $statusData['age'] ?? null;
        } elseif (($service->service_type ?? '') === 'PPPOE' || strtoupper($carrier) === 'AAPT') {
            $status = $this->checkStatusPPPOE($service->username ?? '');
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
        if ($username == Null || $username == ''){
        	return 'OFFLINE';
        }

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
                        TextInput::make('carrier')->label('Carrier')->disabled(),
                        TextInput::make('created_by')->label('Order Created User')->disabled(),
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
                        TextInput::make('contract_term')->label('Contract Term')->disabled(),
                        TextInput::make('aggregation_method')->label('Aggregation Method')->disabled(),
                        TextInput::make('avc_id')->label('New AVC ID')->disabled(),
                        TextInput::make('old_avc_id')->label('Old AVC ID')->disabled()->visible(fn () => $this->order_type == 'Transfer Order'),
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
                        TextInput::make('svlan')->label('SLAN')->visible(fn () => $this->isSuperloop() && str_contains(strtoupper($this->service_type), 'IPOE'))->disabled(),
                        TextInput::make('cvlan')->label('CLAN')->visible(fn () => $this->isSuperloop() && str_contains(strtoupper($this->service_type), 'IPOE'))->disabled(),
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
                    	TextInput::make('route_ip')->label('Route IP')->disabled()->visible(fn () => $this->route_ip != NULL),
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

    public function getFormState($service)
    {
		$order = OrderDetails::on('mysql')
    		->where('service_id', $service->service_id)
    		->first();

		$planSpeed = $service->plan_speed ?? null;

		$downloadSpeed = null;
		$uploadSpeed   = null;

		if (!empty($planSpeed) && str_contains($planSpeed, '/')) {
    		[$download, $upload] = explode('/', strtolower($planSpeed));

    		$downloadSpeed = (int) filter_var($download, FILTER_SANITIZE_NUMBER_INT);
    		$uploadSpeed   = (int) filter_var($upload, FILTER_SANITIZE_NUMBER_INT);
		}
        return [
            // From service_details
            'service_id' => $service->service_id,
            'installation_type' => $service->installation_type,
            'technology_type' => $service->technology_type,
            'service_class' => $service->service_class,
            'nbn_poi' => $service->nbn_poi,
            'avc_id' => $service->avc_id,
            'vlan_id' => $service->vlan_id,
            'cvlan' => $service->cvlan,
            'svlan' => $service->svlan,
            'cvc_inclusion' => $service->cvc_inclusion,
            'manually_added_service' => $service->manually_added_service,
            'ticket_reference' => $service->ticket_reference,
            'plan_speed' => $service->plan_speed,
            'reference' => $service->reference,
            'service_status' => $service->service_status,
            'loc_id' => $service->loc_id,
            'username' => $service->username,
            'password' => $service->password,
            'ip_address' => $service->ip_address,
            'order_type' => $service->order_type,
            'address' => $service->address,
            'service_type' => $service->service_type,
            'carrier' => $service->carrier,
            'reseller' => $service->reseller,
            'reseller_id' => $service->reseller_id,
            'end_user' => $service->end_user,
            'access_id' => $service->access_id,
            'region' => $service->region,
            'service_restoration_sla' => $service->service_restoration_sla,
            'service_activation_date' => $service->service_activation_date,
	    	'product_id' => $service->product_id,
            'download_speed' => $downloadSpeed,
            'upload_speed' => $uploadSpeed,
            'contract_term' => $order->customer_term,

	    // From order_details
            'plan' => $order->plan_name,
            'aggregation_method' => $order->aggregation_method,
            'traffic_class' => $order->traffic_class,
            'subsequent_installation_fee' => $order->subsequent_installation_fee,
            'new_development_fee' => $order->new_development_fee,
            'technician_fee' => $order->technician_fee,
            'ntd_installation_fee' => $order->ntd_installation_fee,
            'site_name' => $order->site_name,
            'infrastructure_id' => $order->infrastructure_id,
            'old_avc_id' => $order->old_avc_id,
            'port_id' => $order->port_id,
        	'created_by' => $order->user_name ?? '',
        	'carrier' => $order->carrier ?? '',
        	'route_ip' => $this->getRouteIP($service) ?? '',

        ];
    }

	public function getRouteIP($service){
    	$username = null;
    
    	if($service->service_type == 'IPOE'){
        	$username = $service->avc_id;
        }elseif($service->service_type == 'PPPOE'){
        	$username = $service->username;
        }
    
    	$radReply = Radreply::where('username', $username)->where('attribute','Framed-Route')->first();
        // dd($radReply);	
    	if($radReply){
        	return $radReply->value;
        }else{
        	return null;
        }	

    }

    public function render()
    {
        return view('livewire.superloop.service-detail', [
            'serviceLog' => $this->serviceLog,
        ]);
    }
}
