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
use App\Models\SuperloopWebhook;
use Carbon\Carbon;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Placeholder;
use Illuminate\Support\HtmlString;

class OrderDetails extends Component implements HasForms
{
    use InteractsWithForms;

    // Public properties for Livewire
    public $card_id;
    public $carrier;
    public $reference;
    public $qntrl_card_no;

    public $order_status;
    public $Order_stage;
    public $superloop_event_logs;
    public $preffered_order_submission_date;
    public $order_submission_date;
    public $date_modified_date;
    public $loc_id;
    public $customer_ref;
    public $customer_name;
    public $customer_retail_acc_number;
    public $site_address;
    public $contract_term;
    public $service_id;
    public $service_type;
    public $service_activation_date;
    public $port_id;
    public $old_avc_id;
    public $new_avc_id;
    public $aggregation_method;
    public $qntrl_card;
    public $ip_address;
    public $plan;
    public $site_name;
    public $infrastructure_id;
    public $order_id;
    public $username;
    public $password;
	public $cardData = [];
    public array $data = [];

    public function mount($card)
    {
        if (!$card) {
            Notification::make()
                ->title('Error')
                ->body('No card ID provided.')
                ->danger()
                ->send();

            return redirect()->route('superloop.service-details');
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
            	$this->cardData =$cardDetails;
                if ($cardDetails) {
                    $this->mapCardDetails($cardDetails);
                }
            } else {
                throw new \Exception('Zoho API request failed: ' . $response->status());
            }
        } catch (\Throwable $e) {
        dd($e);
            Notification::make()
                ->title('API Error')
                ->body('Failed to fetch card details: ' . $e->getMessage())
                ->danger()
                ->send();

            return redirect()->route('superloop.service-details');
        }

        $this->card_id = $card;
        $this->data = $this->getFormState();
        $this->form->fill($this->data);
    }


private function mapCardDetails(array $card)
{
    // Detect carrier
    $this->carrier = match ($card['layout_id'] ?? null) {
        '31914000008967923', '31914000009019507', '31914000009020091', '31914000009009787' => 'SUPERLOOP',
        '31914000000046029', '31914000001903207' => 'AAPT',
        default => 'UNKNOWN',
    };

    $layoutId = $card['layout_id'] ?? null;

    $this->order_type = in_array($layoutId, ['31914000001903207','31914000008967923','31914000009020091']) 
        ? 'New Order' 
        : (in_array($layoutId, ['31914000000046029','31914000009019507','31914000009009787']) ? 'Transfer Order' : '');

    // Map status
    $statusMap = [
        '31914000000046147' => 'Submitted',
        '31914000000046148' => 'Awaiting Transfer',
        '31914000000046149' => 'Transfer Completed',
        '31914000010021054' => 'Awaiting Order Submission',
        '31914000000046150' => 'Cancelled',
        '31914000010021065' => 'Order Submitted',
        '31914000000046151' => 'Error',
        '31914000001903501' => 'Service Delivered',
        '31914000000046152' => 'Closed',
        '31914000009803403' => 'Terminated',
    ];
    $this->order_status = $statusMap[$card['customfield_dropdown4'] ?? ''] ?? '';
        
		$cardTerm = $card['customfield_dropdown14'];
        switch($cardTerm)
        {
            case '31914000001197934':
                $card['customfield_dropdown14']  =  '0 Months';
                break;
            case '31914000001197935':
                $card['customfield_dropdown14']  =  '12 Months';
                break;
            case '31914000001197936':
                $card['customfield_dropdown14'] =  '24 Months';
                break;
            case '31914000001197937':
                $card['customfield_dropdown14'] =  '36 Months';
                break;
            case '31914000001197938':
                $card['customfield_dropdown14'] =  '48 Months';
                break;
            default:
                $card['customfield_dropdown14'] =  '';
        }

        $cardPlan = $card['customfield_dropdown6'] ?? '';
        switch($cardPlan)
        {
            case '31914000000046203':
                $card['customfield_dropdown6'] = '25Mbps/5-10Mbps';
                break;
            case '31914000000046204':
                $card['customfield_dropdown6'] =  '25-50Mbps/5-20Mbps';
                break;
            case '31914000000046208':
                $card['customfield_dropdown6'] =  '25-100Mbps/5-40Mbps';
                break;
            case '31914000000046209':
                $card['customfield_dropdown6'] =  '100Mbps/40Mbps';
                break;
            case '31914000000046201':
                $card['customfield_dropdown6'] =  '12Mbps/1Mbps';
                break;
            case '31914000000046202':
                $card['customfield_dropdown6'] =  '25Mbps/5Mbps';
                break;
            case '31914000000046205':
                $card['customfield_dropdown6'] =  '25Mbps/10Mbps';
                break;
            case '31914000000046206':
                $card['customfield_dropdown6'] =  '50Mbps/20Mbps';
                break;
            case '31914000000046207':
                $card['customfield_dropdown6'] =  '100Mbps/20Mbps';
                break;
            case '31914000000046210':
                $card['customfield_dropdown6'] =  '250Mbps/25Mbps';
                break;
            case '31914000000046212':
                $card['customfield_dropdown6'] =  '250Mbps/100Mbps';
                break;
            case '31914000000046211':
                $card['customfield_dropdown6'] =  '500Mbps/200Mbps';
                break;
            case '31914000000046214':
                $card['customfield_dropdown6'] =  '1000Mbps/50Mbps';
                break;
            case '31914000000046213':
                $card['customfield_dropdown6'] =  '1000Mbps/400Mbps';
                break;
            case '31914000000046216':
                $card['customfield_dropdown6'] =  'FW Plus';
                break;
            case '31914000011832277': 
                $card['customfield_dropdown6'] =  '500Mbps/50Mbps';
                break;
            case '31914000011832278': 
                $card['customfield_dropdown6'] =  '750Mbps/50Mbps';
                break;
            case '31914000011832279': 
                $card['customfield_dropdown6'] =  '1000Mbps/100Mbps';
                break;
            case '31914000011832280': 
                $card['customfield_dropdown6'] =  '200-250Mbps/8-20Mbps';
                break;
            case '31914000011832281': 
                $card['customfield_dropdown6'] =  '400Mbps/10-40Mbps';
                break;
            case '31914000011832282': 
                $card['customfield_dropdown6'] =  '2000Mbps/100Mbps';
                break;
            default:
                $card['customfield_dropdown6'] =  '';
        }
    $this->plan = $this->carrier === 'AAPT' 
    		? ($card['customfield_dropdown6'] ?? '') 
    		: ($this->carrier === 'SUPERLOOP' ? ($card['customfield_shorttext104'] ?? '') : '');
    // Latest event (SUPERLOOP only)
    if ($this->carrier === 'SUPERLOOP') {

        $events = SuperloopWebhook::on('mysql')
            ->where('order_id', $card['customfield_shorttext122'])
            ->orWhere('order_id', $card['customfield_shorttext35'])
            ->orderByDesc('created_at')
            ->get(['event_type', 'created_at']);

        // Debug if needed
        // dd($events->toArray());

        $this->superloop_event_logs = $events->map(function ($event) {
            return [
                'event' => ucwords(str_ireplace('event', '', str_replace('.', ' ', $event->event_type))),
                'created_at' => $event->created_at->format('Y-m-d H:i'),
            ];
        })->toArray();
    }


    // Map remaining common fields
    $this->reference = $card['customfield_shorttext22'] ?? '';
    $this->qntrl_card_no = ($card['prefix'] ?? '') . '-' . ($card['no'] ?? '');
    $this->Order_stage = $card['stage_name'] ?? '';

    // Format all date fields using Carbon
    $this->preffered_order_submission_date = $card['due_date_hours'] ?? $card['customfield_date25'] ?? null;
    $this->preffered_order_submission_date = $this->formatDate($this->preffered_order_submission_date);

    $this->order_submission_date = $card['created_date_hours'] ?? $card['customfield_date3_utc'] ?? null;
    $this->order_submission_date = $this->formatDate($this->order_submission_date);

    $this->date_modified_date = $card['modified_date_utc'] ?? null;
    $this->date_modified_date = $this->formatDate($this->date_modified_date);

    $this->service_activation_date = $card['customfield_date22'] ?? $card['customfield_date6'] ?? null;
    $this->service_activation_date = $this->formatDate($this->service_activation_date);

    $this->loc_id = $card['customfield_shorttext14'] ?? '';
    $this->customer_ref = $card['customfield_shorttext18'] ?? '';
    $this->customer_name = $card['customfield_shorttext21'] ?? '';
    $this->customer_retail_acc_number = $card['customfield_shorttext16'] ?? '';
    $this->site_address = "{$card['customfield_shorttext20']} {$card['customfield_shorttext23']} {$card['customfield_shorttext9']} {$card['customfield_shorttext8']} {$card['customfield_shorttext13']} {$card['customfield_shorttext11']}";
    $this->contract_term = $card['customfield_dropdown14'] ?? '';
    $this->service_id = $card['customfield_shorttext35'] ?? '';
    $this->service_type = $card['customfield_shorttext101'] ?? 'PPPOE';

    $this->port_id = $this->carrier === 'AAPT' 
        ? ($card['customfield_shorttext39'] ?? '') 
        : ($card['customfield_shorttext115'] ?? '');
    $this->old_avc_id = $card['customfield_shorttext99'] ?? ''; 
    $this->new_avc_id = $card['customfield_shorttext100'] ?? ''; 
    $this->aggregation_method = ($card['customfield_dropdown31'] ?? null) == 31914000009002008 ? 'ETHERNET' : 'L2TP';
    $this->qntrl_card = $card['id'] ?? ''; 
    $this->ip_address = $card['customfield_shorttext28'] ?? ''; 
    $this->site_name = $card['customfield_shorttext34'] ?? '';
    $this->infrastructure_id = $this->carrier === 'AAPT' 
        ? ($card['customfield_shorttext37'] ?? $card['customfield_shorttext42'] ?? '') 
        : ($card['customfield_shorttext113'] ?? '');
    $this->order_id = $this->carrier === 'AAPT' 
        ? ($card['customfield_shorttext36'] ?? '') 
        : ($card['customfield_shorttext122'] ?? '');
    $this->username = str_contains(strtoupper($this->service_type), 'PPPOE') ? $card['customfield_shorttext47'] ?? '' : '';
    $this->password = str_contains(strtoupper($this->service_type), 'PPPOE') ? $card['customfield_shorttext49'] ?? '' : '';
}

/**
 * Format a date string, timestamp, or milliseconds into 'Y-m-d H:i:s'
 */
private function formatDate($date)
{
    if (!$date) return null;

    try {
        // If numeric, treat as timestamp in seconds or milliseconds
        if (is_numeric($date)) {
            $date = strlen($date) > 10 
                ? Carbon::createFromTimestampMs($date) 
                : Carbon::createFromTimestamp($date);
        } 
        // If string, try common formats
        elseif (is_string($date)) {
            // Detect d/m/Y h:i A format (e.g., 15/02/2024 02:13 PM)
            if (preg_match('/\d{2}\/\d{2}\/\d{4}/', $date)) {
                $date = Carbon::createFromFormat('d/m/Y h:i A', $date);
            } else {
                $date = Carbon::parse($date);
            }
        }
    } catch (\Throwable $e) {
        // Fallback: return null if parsing fails
        return null;
    }

    return $date->format('Y-m-d H:i:s');
}



protected function getFormSchema(): array
{
        return [

            //  ORDER SUMMARY 
            Section::make('Order Summary')
                ->schema([
                    Grid::make(3)->schema([                        
                        TextInput::make('loc_id')->label('Location ID')->disabled(),
                        TextInput::make('qntrl_card')->label('Qntrl Card')->disabled(),
                        TextInput::make('reference')->disabled(),
                        TextInput::make('qntrl_card_no')->disabled(),
                        TextInput::make('order_status')->disabled(),
                        TextInput::make('Order_stage')->label('Order Stage')->disabled(),
                        TextInput::make('order_id')->label('Order ID')->disabled(),
                        TextInput::make('preffered_order_submission_date')->label('Preferred Order Submission Date')->disabled(),
                        TextInput::make('order_submission_date')->label('Order Submission Date')->disabled(),
                        TextInput::make('date_modified_date')->label('Date Modified')->disabled(),
                    ]),
                ])
                ->columns(3)
                ->collapsible(),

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
                ->columns(3)
                ->collapsible(),

            //  SERVICE DETAILS 
            Section::make('Service Details')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('service_id')->label('Service ID')->disabled(),
                        TextInput::make('service_type')->label('Service Type')->disabled(),
                        TextInput::make('service_activation_date')->label('Service Activation Date')->disabled(),
                        TextInput::make('plan')->label('Plan')->disabled(),
                        TextInput::make('old_avc_id')->label('Old AVC ID')->disabled(),
                        TextInput::make('new_avc_id')->label('New AVC ID')->disabled(),
                        TextInput::make('aggregation_method')->label('Aggregation Method')->disabled(),
                        TextInput::make('port_id')->label('Port ID')->disabled(),
                        TextInput::make('infrastructure_id')->label('Infrastructure ID')->disabled(),
                        TextInput::make('ip_address')->label('IP Address')->disabled(),                	

                    ]),
                ])
                ->columns(3),


            // RADIUS DETAILS
            Section::make('Radius Details')
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('username')->disabled()->visible(fn () => str_contains(strtoupper($this->service_type), 'PPPOE')),
                        TextInput::make('ip_address')->disabled(),            	
                        TextInput::make('password')->disabled()->visible(fn () => str_contains(strtoupper($this->service_type), 'PPPOE')),
                    ]),
                ])
                ->columns(3),
            Section::make('Superloop Events')
                ->schema([
                    Placeholder::make('superloop_timeline')
                        ->content(fn () => new HtmlString($this->renderSuperloopTimeline()))
                        ->columnSpanFull(),
                ])
                ->visible(fn () => $this->carrier === 'SUPERLOOP')
                ->collapsible(),
        ];
    }

    public function renderSuperloopTimeline(): string
{
    $events = collect($this->superloop_event_logs ?? [])
        ->sortByDesc('created_at')
        ->values();

    if ($events->isEmpty()) {
        return '<div class="text-gray-500">No events available</div>';
    }

    $html = '<div class="space-y-4 font-mono text-sm">';

    foreach ($events as $index => $event) {
        $isFirst = $index === 0;

        $dotColor = $isFirst ? 'bg-green-500' : 'bg-gray-400';

        $html .= '
        <div class="flex items-start space-x-3">
            <div class="flex flex-col items-center">
                <div class="w-3 h-3 rounded-full '.$dotColor.'"></div>
                '.($index < $events->count() - 1 ? '<div class="w-px h-6 bg-gray-300"></div>' : '').'
            </div>

            <div>
                <div class="font-semibold">'.$event["event"].'</div>
                <div class="text-xs text-gray-500">'.$event["created_at"].'</div>
            </div>
        </div>';
    }

    $html .= '</div>';

    return $html;
}


public function getFormState(): array
{
    return [
        'reference' => $this->reference,
        'qntrl_card_no' => $this->qntrl_card_no,
        'order_status' => $this->order_status,
        'Order_stage' => $this->Order_stage,
        'superloop_event_logs' => $this->superloop_event_logs ?? [],
        'preffered_order_submission_date' => $this->preffered_order_submission_date,
        'order_submission_date' => $this->order_submission_date,
        'date_modified_date' => $this->date_modified_date,
        'loc_id' => $this->loc_id,
        'customer_ref' => $this->customer_ref,
        'customer_name' => $this->customer_name,
        'customer_retail_acc_number' => $this->customer_retail_acc_number,
        'site_address' => $this->site_address,
        'contract_term' => $this->contract_term,
        'service_id' => $this->service_id,
        'service_type' => $this->service_type,
        'service_activation_date' => $this->service_activation_date,
        'port_id' => $this->port_id,
        'old_avc_id' => $this->old_avc_id,
        'new_avc_id' => $this->new_avc_id,
        'aggregation_method' => $this->aggregation_method,
        'qntrl_card' => $this->qntrl_card,
        'ip_address' => $this->ip_address,
        'plan' => $this->plan,
        'site_name' => $this->site_name,
        'infrastructure_id' => $this->infrastructure_id,
        'order_id' => $this->order_id,
        'username' => $this->username ?? '',
        'password' => $this->password ?? '',
    ];
}


    public function render()
    {
        return view('livewire.superloop.order-details', [
        	'card' => $this->cardData, // pass the full card
    	]);
    }

}
