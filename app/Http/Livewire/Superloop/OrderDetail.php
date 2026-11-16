<?php

namespace App\Http\Livewire\Superloop;

use App\Models\AppointmentDetail;
use App\Models\NBNOrderActionLogs;
use App\Models\Radacct;
use App\Models\OrderDetails as OrderDetailsModel;
use App\Models\SuperloopWebhook;
use Carbon\Carbon;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use App\Models\ServiceDetail;
use Firebase\JWT\JWT;
use Carbon\CarbonImmutable;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use App\Services\AuthTokenService;
use App\Models\Reseller;
use App\Models\NBNTraceLog;
use Filament\Forms\Components\Textarea;
use Illuminate\Support\Facades\DB;
use App\Models\NbnRetailPackageOption;
use App\Models\NbnWholesalePackageOption;

class OrderDetail extends Component implements HasForms
{
    use InteractsWithForms;

    public $liveStatus = 'UNKNOWN';
    public $order_type;
    public $data;
    public $superloop_event_logs = [];
    public $order_id;
    public $service_id;
    public $connectionAge = null;
    public $header = 'Order Details';
    public $carrier = '';
    public $order_status = '';
    public $urlId = null;
    public $reference;
    public $service_type;
    public $order_details;
    public $orderLogList =[];
    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $passphrase = "Bm@8T4mo";
    private $privateKeyFile;
    
    public function __construct()
    {
        $this->privateKeyFile = storage_path('app/public/buroserv.key');    	
    }
    public function mount($id)
    {
        $order = OrderDetailsModel::on('mysql')->find($id);
        if (!$order) {
            abort(404, 'Order not found');
        }
    
    	if (tenant()) {
    		if (tenant()->id !== 'admin2') {

            	$reseller = Reseller::find(1);
        
            	if ($order->reseller_id !== $reseller->reseller_id) {
                	abort(403, 'UNAUTHORIZED');
            	}
        	}
        }
    
	    $this->order_type = $order->order_type;
        $this->order_details = $order;
        $this->urlId = $id;
        $this->order_id = $order->order_id;
        $this->service_id = $order->service_id;
        $this->order_status = $order->order_status;
        $this->reference = $order->reference;
        $this->service_type = $order->service_type;
        $this->carrier = $order->carrier;

        $actionLogs = DB::connection('mysql')->table('n_b_n_order_action_logs')->where('buroflow_reference', $this->reference)->get();

        $appointmentLogs = DB::connection('mysql')->table('appointment_details')->where('order_id', $this->order_id)->get();

        $this->orderLogList = $actionLogs->merge($appointmentLogs)->sortBy('created_at')->values()->toArray();

        $this->getStatus($order);
        $this->data = $this->getFormState($order);
        $this->form->fill($this->data);
    }

    public function getStatus($order)
    {
        if (($order->service_type ?? '') === 'IPOE') {
            $statusData = $this->checkStatus($order->avc_id ?? '');
            $this->liveStatus = $statusData['status'] ?? 'UNKNOWN';
            $this->connectionAge = $statusData['age'] ?? null;
        } elseif (($order->service_type ?? '') === 'PPPOE' || strtoupper($this->carrier) === 'AAPT') {
            $status = $this->checkStatusPPPOE($order->username ?? '');
            $this->liveStatus = $status;
            $this->connectionAge = null;
        } else {
            $this->liveStatus = 'UNKNOWN';
            $this->connectionAge = null;
        }
    }

    public function checkStatus(string $avc): array
    {
        if (!$avc) return ['status' => 'OFFLINE', 'age' => null, 'connected_at' => null];

        $requestUrl = "https://gsmktipoe.buroserv.com.au/rest/ip/dhcp-server/lease?agent-circuit-id=" . urlencode($avc);

        try {
            $response = Http::withBasicAuth(env('DHCP_API_USERNAME'), env('DHCP_API_PASSWORD'))
                ->withHeaders(['Content-Type' => 'application/json'])
                ->withOptions(['connect_timeout' => 10, 'timeout' => 30])
                ->get($requestUrl);

            if ($response->successful()) {
                $data = $response->json();
                if (!empty($data)) {
                    $rawAge = $data[0]['age'] ?? null;
                    return [
                        'status' => 'ONLINE',
                        'age' => $rawAge ? $this->formatAge($rawAge) : 'Unknown',
                        'connected_at' => $rawAge ? $this->calculateConnectedAt($rawAge) : null,
                    ];
                }
            }
            return ['status' => 'OFFLINE', 'age' => null, 'connected_at' => null];
        } catch (\Exception $e) {
            return ['status' => 'Exception: ' . $e->getMessage(), 'age' => null, 'connected_at' => null];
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
            if (!empty($val)) $parts[] = $val . ' ' . $labels[$i] . ($val > 1 ? 's' : '');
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

            //  ORDER SUMMARY
            Section::make('Order Summary')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('liveStatus')->label('Live Status')->disabled()->extraAttributes(fn ($get) => ['class' => $get('liveStatus') === 'ONLINE'? 'text-green-600 font-semibold': 'text-red-600 font-semibold',]),
                        TextInput::make('loc_id')->label('Location ID')->disabled(),
                        TextInput::make('reference')->disabled(),
                    	TextInput::make('reseller_name')->label('Reseller Name')->disabled(),
                        TextInput::make('order_status')->label('Order Status')->disabled(),
                        TextInput::make('order_stage')->label('Order Stage')->disabled(),
                    	TextInput::make('reject_reason')->label('Rejected Reason')->disabled()->visible(fn () => $this->order_stage == 'Rejected'),
                        TextInput::make('order_id')->label('Order ID')->disabled(),
                        TextInput::make('preffered_order_submission_date')->label('Preferred Order Submission Date')->disabled(),
                        TextInput::make('order_submission_date')->label('Order Submission Date')->disabled(),
                        TextInput::make('date_modified_date')->label('Date Modified')->disabled(),
                        TextInput::make('carrier')->label('Carrier')->disabled(),
                        TextInput::make('created_by')->label('Order Created User')->disabled(),
                    	Textarea::make('nbn_error')->label('Order Failed Error')->disabled()->visible(fn () => $this->order_status == 'Failed' || $this->order_status == 'Order Submission Failed'),
                        TextInput::make('wholesale_price')->label('Wholesale Price')->disabled()->visible(fn () => tenancy()->tenant?->id === 'admin2'),
						TextInput::make('bw_installation_fee')->label('Wholesale Installation Fee')->disabled()->visible(fn () => tenancy()->tenant?->id === 'admin2'),
                    	TextInput::make('retail_price')->label('Retail Price')->disabled()->visible(fn ($get) => tenancy()->tenant?->id === 'admin2' && $get('is_bu') === 'yes'),
                        TextInput::make('bu_installation_fee')->label('Retail Installation Fee')->disabled()->visible(fn ($get) => tenancy()->tenant?->id === 'admin2' && $get('is_bu') === 'yes'),

                    ]),
                ])
                ->columns(3),

            //  CUSTOMER DETAILS
            Section::make('Customer Details')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('customer_ref')->label('Customer Ref')->disabled(),
                        TextInput::make('customer_name')->label('Customer Name')->disabled(),
                        TextInput::make('customer_retail_acc_number')->label('Customer Retail Acc Number')->disabled(),
                        TextInput::make('contract_term')->label('Contract Term')->disabled(),
                        TextInput::make('site_address')->label('Site Address')->disabled(),
                        TextInput::make('site_name')->label('Site Name')->disabled(),
                    ]),
                ])
                ->columns(3),

            //  SERVICE DETAILS
            Section::make('Service Details')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('service_id')->label('Service ID')->disabled(),
                        TextInput::make('service_type')->label('Service Type')->disabled(),
                        TextInput::make('service_activation_date')->label('Service Activation Date')->disabled(),
                        TextInput::make('plan')->label('Plan')->disabled(),
                        TextInput::make('old_avc_id')->label('Old AVC ID')->disabled()->visible(fn () => $this->order_type == 'Transfer Order'),
                        TextInput::make('new_avc_id')->label('New AVC ID')->disabled(),
                        TextInput::make('aggregation_method')->label('Aggregation Method')->disabled(),
                        TextInput::make('port_id')->label('Port ID')->disabled(),
                        TextInput::make('infrastructure_id')->label('Infrastructure ID')->disabled(),

                    ]),
                ])
                ->columns(3),


            // RADIUS DETAILS
            Section::make('Radius Details')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('username')->disabled()->visible(fn () => str_contains(strtoupper($this->service_type), 'PPPOE')),
                        TextInput::make('ip_address')->label('IP Address')->disabled(),
                        TextInput::make('password')->disabled()->visible(fn () => str_contains(strtoupper($this->service_type), 'PPPOE')),
                    ]),
                ])
                ->columns(3),
            Section::make('Superloop Events Timeline')
                ->schema([
                    Placeholder::make('')
                        ->content(fn () => new HtmlString($this->renderSuperloopTimeline()))
                        ->columnSpanFull(),
                ])
                ->visible(fn () => $this->carrier === 'superloop'),
        ];
    }

    public function getFormState($order)
    {
    	$service = null;
    
    	if($order->service_id != null || $order->service_id != 0){
        	$service = ServiceDetail::on('mysql')->where('service_id',$order->service_id)->first();
        }
    
        $wholesalePackageOption = NbnWholesalePackageOption::on('mysql')->find(
            $order->wholesale_package_option_id ?? null
        );

        $retailPackageOption = NbnRetailPackageOption::on('mysql')->find(
            $order->retail_package_option_id ?? null
        );  

    	$reseller = Reseller::where('reseller_id',$order->reseller_id)->first();
    
        return [
            'reference' => $order->reference,
            'order_status' => $order->order_status,
            'superloop_event_logs' => $order->superloop_event_logs ?? [],
            'preffered_order_submission_date' => Carbon::parse($order->schedule_date)->format('Y-m-d H:i:s'),
            'order_submission_date' =>  Carbon::parse($order->created_date)->format('Y-m-d H:i:s'),
            'date_modified_date' =>  Carbon::parse($order->updated_at)->format('Y-m-d H:i:s'),
            'loc_id' => $order->loc_id,
            'customer_ref' => $order->customer_reference,
            'customer_name' => $order->end_user,
            'customer_retail_acc_number' => $order->retail_account,
            'site_address' => $order->address,
            'contract_term' => $order->customer_term,
            'service_id' => $order->service_id,
            'service_type' => $order->service_type,
            'service_activation_date' => $service->service_activation_date ?? null,
            'port_id' => $order->port_id,
            'old_avc_id' => $order->old_avc_id,
            'new_avc_id' => $order->avc_id,
            'aggregation_method' => $order->aggregation_method,
            'ip_address' => $order->ip_address,
            'plan' => $order->plan_name,
            'site_name' => $order->site_name,
            'infrastructure_id' => $order->infrastructure_id,
            'order_id' => $order->order_id,
            'username' => $order->username ?? '',
            'password' => $order->password ?? '',
            'liveStatus' => $this->liveStatus ?? '',
	    	'order_stage' => $order->order_stage ?? '',
	    	'reject_reason' => $order->reject_reason ?? '',
        	'created_by' => $order->user_name ?? '',
        	'carrier' => $order->carrier ?? '',
        	'nbn_error' => $this->getNbnErrorMessage($order->reference) ?? '',
        	'reseller_name' => $order->reseller ?? '',
        	'is_bu' => $reseller->retail_billing ?? 'no',
        	'bw_installation_fee' => $wholesalePackageOption->installation_fee ?? 0,
            'wholesale_price' => $wholesalePackageOption->price ?? 0,
            'bu_installation_fee' => $order->install_fee ?? $retailPackageOption->install_fee ?? 0,
			'retail_price' => $order->mrc ?? $retailPackageOption->price ?? 0,

        ];
    }


    private function getNbnErrorMessage(string $reference): ?string
    {
        $traceLog = NBNTraceLog::where('buroflow_reference', $reference)
            ->whereIn('action', ['Create Superloop Order', 'AAPT Order Error'])
            ->where(function ($query) {
                $query->where('response', 'like', '%Error%')
                    ->orWhere('response', 'like', '%error%');
            })
            ->latest()
            ->first();

        if (! $traceLog || empty($traceLog->response)) {
            return null;
        }

        // For AAPT, return the response directly
        if ($traceLog->action === 'AAPT Order Error') {
            return $traceLog->response;
        }

        // For Superloop, parse the JSON response
        $response = json_decode($traceLog->response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $traceLog->response;
        }

        if (!empty($response['apiSubErrors'][0]['message'])) {
            return $response['apiSubErrors'][0]['message'];
        }

        if (!empty($response['message'])) {
            return $response['message'];
        }

        return $traceLog->response;
    }

    public function cancelOrder($id, AuthTokenService $authService)
    {
        $token = $authService->getToken();
        $accessToken = $token['access_token'] ?? null;
// dd($accessToken);
        if (!$accessToken) {
            abort(500, 'Unable to retrieve API access token.');
        }

        $order = OrderDetailsModel::on('mysql')->find($id);
// dd($order);
        if (!$order) {
            abort(404, 'Order not found');
        }

        $response = null;

        if ($order->carrier === 'superloop' ) {
        	if($order->order_id > 0){

            	$response = Http::withHeaders([
                	'Content-Type' => 'application/json;charset=UTF-8',
                	'X-API-VERSION' => '7',
                	'Authorization' => "Bearer {$accessToken}",
            	])->post('https://360-api.superloop.com/api/connect/orders/cancel', [
                	'orderId' => (int) $order->order_id,
            	]);

            	if ($response && (is_bool($response) || $response->successful())) {

                	$order->update([
                    	'order_status' => 'Pending Cancellation'
                	]);

                	NBNOrderActionLogs::on('mysql')->create([
                    	'buroflow_reference' => $order->reference ?? null,
                    	'order_id' => $order->order_id,
                    	'service_type' => $order->service_type ?? null,
                    	'action' => 'Cancel Order',
                    	'triggered_user' => Auth::user()->name ?? null,
                    	'tenant' => tenant()?->id,
                	]);

                	Notification::make()
                    	->title('Order cancellation requested successfully')
                    	->success()
                    	->send();
            	} else {

                    $error = $response->json();

    				$errorMessage =
        				$error['apiSubErrors'][0]['message']
        				?? $error['message']
        				?? 'Cancellation failed';

                    Notification::make()
                        ->title('Failed to cancel order')
                        ->body($errorMessage)
                        ->danger()
                        ->send();
                }
            }else{
        	
            	$order->order_status = 'Cancelled';
	    		$order->order_stage = 'Cancelled';
            	$order->save();
            }
        } elseif ($order->carrier === 'aapt') {

            $this->terminateRadiusEntries($order->username, $order->service_type);

            $order->order_status = 'Cancelled';
	    	$order->order_stage = 'Cancelled';
            $order->save();
        }

        return redirect()->route('show.nbn-order', $id);
    }

    private function terminateRadiusEntries(string $username, string $serviceType): array
    {
        $trimmedUsername = trim($username);

        if ($trimmedUsername === '') {
            return ['radiusStatus' => 0];
        }

        // Check if radius records exist
        $radExists =
            Radcheck::where('username', $trimmedUsername)->exists() ||
            Radreply::where('username', $trimmedUsername)->exists() ||
            Radusergroup::where('username', $trimmedUsername)->exists();

        $classicDeleted = true;

        if ($radExists) {

            $classicDeleted = (
                Radcheck::where('username', $trimmedUsername)->delete() +
                Radreply::where('username', $trimmedUsername)->delete() +
                Radusergroup::where('username', $trimmedUsername)->delete()
            ) > 0;
        }

        // Only mark radius success for PPPOE
        $radiusStatus = ($serviceType === 'PPPOE' && $classicDeleted) ? 1 : 0;

        return [
            'radiusStatus' => $radiusStatus,
        ];
    }

    public function updatePreferredDate($id, $newDate)
    {
        if (!$newDate) {
            Notification::make()->title('Due date required')->danger()->send();
            return;
        }

        $order = OrderDetailsModel::on('mysql')->find($id);
        if (!$order) abort(404, 'Order not found');

        $order->schedule_date = $newDate;
        $order->save();

        NBNOrderActionLogs::on('mysql')->create([
            'buroflow_reference' => $this->reference,
            'order_id' => $this->order_id,
            'service_type' => $this->order_type,
            'action' => 'Update Preferred Date',
            'triggered_user' => Auth::user()->name,
            'tenant' => tenant()?->id,
        ]);

        Notification::make()->title('Preferred date updated successfully')->success()->send();
        return redirect()->route('show.nbn-order', $id);
    }

    public function renderSuperloopTimeline(): string
    {
        if ($this->carrier === 'superloop') {
            $events= SuperloopWebhook::on('mysql')
                ->where('order_id', $this->order_id)
                ->orWhere('order_id', $this->service_id)
                ->orderByDesc('created_at')
                ->get(['event_type', 'created_at', 'order_id']);
// dd($events);
        $this->superloop_event_logs = $events->map(fn($event) => [
                'event' => ucwords(str_ireplace('event', '', str_replace('.', ' ', $event->event_type))),
                'created_at' => $event->created_at->format('Y-m-d H:i'),
            ])->toArray();
        }

        $events = collect($this->superloop_event_logs)->sortByDesc('created_at')->values();

        if ($events->isEmpty()) {
            return '<div class="text-gray-500 text-center py-4">No Superloop events found</div>';
        }

        $html = '<div class="flex justify-center"><div class="relative max-w-lg w-full space-y-6">';
        foreach ($events as $i => $event) {
            $eventName = strtolower($event['event']);
            $dotColor = 'bg-gray-400';
            if (str_contains($eventName, 'activated')) $dotColor = 'bg-green-500';
            if (str_contains($eventName, 'provision')) $dotColor = 'bg-blue-500';
            if (str_contains($eventName, 'submitted')) $dotColor = 'bg-purple-500';
            if (str_contains($eventName, 'fail') || str_contains($eventName, 'error')) $dotColor = 'bg-red-500';
            if ($i === 0) $dotColor .= ' ring-4 ring-green-300 animate-pulse';
            $line = $i < $events->count() - 1 ? '<div class="w-px h-12 bg-gray-300"></div>' : '';
            $html .= "
            <div class='flex items-start space-x-4'>
                <div class='flex flex-col items-center'>
                    <div class='w-4 h-4 rounded-full {$dotColor}'></div>
                    {$line}
                </div>
                <div class='bg-white dark:bg-gray-900 shadow rounded-xl px-4 py-3 w-full'>
                    <div class='font-semibold text-gray-800 dark:text-gray-200'>● {$event['event']}</div>
                    <div class='text-xs text-gray-500'>{$event['created_at']}</div>
                </div>
            </div>";
        }
        $html .= '</div></div>';

        return $html;
    }

	public function render()
    {
        return view('livewire.superloop.order-detail');
    }
}
