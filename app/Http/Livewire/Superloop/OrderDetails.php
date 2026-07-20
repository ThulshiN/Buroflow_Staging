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
use App\Models\NBNOrderActionLogs;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Components\DateTimePicker;
use DateTime;
use App\Models\QntrlCard;
use App\Models\SuperloopOrder;
use Filament\Tables\Actions\ActionGroup;
use App\Models\NbnOrder;
use App\Models\AppointmentDetail;
use App\Models\Radacct;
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
    public $layoutId;
	public $cardData = [];
    public array $data = [];
	public $orderLogList =[];
	public $liveStatus = 'UNKNOWN';

    public function mount($card)
    {
        if (!$card) {
            Notification::make()
                ->title('Error')
                ->body('No card ID provided.')
                ->danger()
                ->send();

            return redirect()->back();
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
            Notification::make()
                ->title('API Error')
                ->body('Failed to fetch card details: ' . $e->getMessage())
                ->danger()
                ->send();

            return redirect()->back();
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
        $this->layoutId = $layoutId;
        $this->order_type = in_array($layoutId, ['31914000001903207','31914000008967923','31914000009020091']) 
            ? 'New Order' 
            : (in_array($layoutId, ['31914000000046029','31914000009019507','31914000009009787']) ? 'Transfer Order' : '');

        // Map status
        if ($layoutId == '31914000008967923') { 
            // IPOE New
            $statusMap = [
                '31914000014247636' => 'Submitted',
                '31914000014247624' => 'Service Delivered',
                '31914000014247634' => 'Awaiting Order Submission',
                '31914000014247626' => 'Closed',
                '31914000014247618' => 'Terminated',
                '31914000014247630' => 'Cancelled',
                '31914000014247628' => 'Error',
                '31914000014247638' => 'Awaiting Transfer',
                '31914000014247640' => 'Transfer Completed',
                '31914000014247622' => 'Appointment Booked',
                '31914000014247620' => 'Awaiting Appointment',
                '31914000014247632' => 'Order Submitted',
            ];

        } elseif ($layoutId == '31914000009019507') { 
            // IPOE Transfer
            $statusMap = [
                '31914000014247578' => 'Submitted',
                '31914000014247568' => 'Service Delivered',
                '31914000014247580' => 'Awaiting Order Submission',
                '31914000014247570' => 'Closed',
                '31914000014247560' => 'Terminated',
                '31914000014247574' => 'Cancelled',
                '31914000014247572' => 'Error',
                '31914000014247576' => 'Awaiting Transfer',
                '31914000014247562' => 'Transfer Completed',
                '31914000014247566' => 'Appointment Booked',
                '31914000014247564' => 'Awaiting Appointment',
                '31914000014247582' => 'Order Submitted',
            ];

        } elseif ($layoutId == '31914000009020091') { 
            // PPPOE New
            $statusMap = [
                '31914000014247524' => 'Submitted',
                '31914000014247508' => 'Service Delivered',
                '31914000014247520' => 'Awaiting Order Submission',
                '31914000014247510' => 'Closed',
                '31914000014247502' => 'Terminated',
                '31914000014247514' => 'Cancelled',
                '31914000014247512' => 'Error',
                '31914000014247522' => 'Awaiting Transfer',
                '31914000014247518' => 'Transfer Completed',
                '31914000014247506' => 'Appointment Booked',
                '31914000014247504' => 'Awaiting Appointment',
                '31914000014247516' => 'Order Submitted',
            ];

        } elseif ($layoutId == '31914000009009787') { 
            // PPPOE Transfer
            $statusMap = [
                '31914000000046147' => 'Submitted',
                '31914000001903501' => 'Service Delivered',
                '31914000010021054' => 'Awaiting Order Submission',
                '31914000000046152' => 'Closed',
                '31914000009803403' => 'Terminated',
                '31914000000046150' => 'Cancelled',
                '31914000000046151' => 'Error',
                '31914000000046148' => 'Awaiting Transfer',
                '31914000000046149' => 'Transfer Completed',
                '31914000008967953' => 'Appointment Booked',
                '31914000008967954' => 'Awaiting Appointment',
                '31914000010021065' => 'Order Submitted',
            ];
        } elseif ($layoutId == '31914000001903207') { 
            // NBN New
            $statusMap = [
                '31914000014247710' => 'Submitted',
                '31914000014247708' => 'Service Delivered',
                '31914000014247706' => 'Awaiting Order Submission',
                '31914000014247704' => 'Closed',
                '31914000014247702' => 'Terminated',
                '31914000014247700' => 'Cancelled',
                '31914000014247698' => 'Error',
                '31914000014247712' => 'Awaiting Transfer',
                '31914000014247714' => 'Transfer Completed',
                '31914000014247716' => 'Appointment Booked',
                '31914000014247718' => 'Awaiting Appointment',
                '31914000014247720' => 'Order Submitted',
            ];

        } elseif ($layoutId == '31914000000046029') { 
            // NBN Transfer
            $statusMap = [
                '31914000014247748' => 'Submitted',
                '31914000014247750' => 'Service Delivered',
                '31914000014247756' => 'Awaiting Order Submission',
                '31914000014247736' => 'Closed',
                '31914000014247742' => 'Terminated',
                '31914000014247746' => 'Cancelled',
                '31914000014247740' => 'Error',
                '31914000014247738' => 'Awaiting Transfer',
                '31914000014247744' => 'Transfer Completed',
                '31914000014247752' => 'Appointment Booked',
                '31914000014247754' => 'Awaiting Appointment',
                '31914000014247758' => 'Order Submitted',
            ];
        }

        $this->order_status = $statusMap[$card['customfield_dropdown4'] ?? ''] ?? '';
            
        if ($layoutId == '31914000008967923') { 
            // IPOE New
            $cardTermMap = [
                '31914000014247650' => '0 Months',
                '31914000014247648' => '12 Months',
                '31914000014247646' => '24 Months',
                '31914000014247644' => '36 Months',
                '31914000014247642' => '48 Months',
            ];

        } elseif ($layoutId == '31914000009019507') { 
            // IPOE Transfer
            $cardTermMap = [
                '31914000014247592' => '0 Months',
                '31914000014247590' => '12 Months',
                '31914000014247588' => '24 Months',
                '31914000014247586' => '36 Months',
                '31914000014247584' => '48 Months',
            ];

        } elseif ($layoutId == '31914000009020091') { 
            // PPPOE New
            $cardTermMap = [
                '31914000014247534' => '0 Months',
                '31914000014247532' => '12 Months',
                '31914000014247530' => '24 Months',
                '31914000014247528' => '36 Months',
                '31914000014247526' => '48 Months',
            ];

        } elseif ($layoutId == '31914000009009787') { 
            // PPPOE Transfer
            $cardTermMap = [
                '31914000001197934' => '0 Months',
                '31914000001197935' => '12 Months',
                '31914000001197936' => '24 Months',
                '31914000001197937' => '36 Months',
                '31914000001197938' => '48 Months',
            ];

        } elseif ($layoutId == '31914000001903207') { 
            // NBN New
            $cardTermMap = [
                '31914000014247692' => '0 Months',
                '31914000014247690' => '12 Months',
                '31914000014247688' => '24 Months',
                '31914000014247686' => '36 Months',
                '31914000014247684' => '48 Months',
            ];

        } elseif ($layoutId == '31914000000046029') { 
            // NBN Transfer
            $cardTermMap = [
                '31914000014247832' => '0 Months',
                '31914000014247830' => '12 Months',
                '31914000014247828' => '24 Months',
                '31914000014247826' => '36 Months',
                '31914000014247824' => '48 Months',
            ];
        }
            
        $card['customfield_dropdown14'] = $cardTermMap[$card['customfield_dropdown14'] ?? ''] ?? '';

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
        if ($this->carrier === 'SUPERLOOP') {

            $events = SuperloopWebhook::on('mysql')
                ->where('order_id', $card['customfield_shorttext122'])
                ->orWhere('order_id', $card['customfield_shorttext35'])
                ->orderByDesc('created_at')
                ->get(['event_type', 'created_at']);



            $this->superloop_event_logs = $events->map(function ($event) {
                return [
                    'event' => ucwords(str_ireplace('event', '', str_replace('.', ' ', $event->event_type))),
                    'created_at' => $event->created_at->format('Y-m-d H:i'),
                ];
            })->toArray();
        }


        $this->reference = $card['customfield_shorttext22'] ?? '';
        $this->qntrl_card_no = ($card['prefix'] ?? '') . '-' . ($card['no'] ?? '');
        $this->Order_stage = $card['stage_name'] ?? '';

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
        $aggregationId = $card['customfield_dropdown31'] ?? null;

        $this->aggregation_method = in_array($aggregationId, [
            '31914000014247662',
            '31914000014247604',
            '31914000014247546',
            '31914000009002008',
        ]) ? 'ETHERNET' : 'L2TP';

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

        $actionLogs = NBNOrderActionLogs::on('mysql')->where('buroflow_reference', $this->reference)->get();

        $appointmentLogs = AppointmentDetail::on('mysql')->where('order_id', $this->order_id)->get();

        $this->orderLogList = $actionLogs->merge($appointmentLogs)->sortBy('created_at')->values()->toArray();
        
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

    private function formatDate($date)
    {
        if (!$date) return null;

        try {
            if (is_numeric($date)) {
                $date = strlen($date) > 10 
                    ? Carbon::createFromTimestampMs($date) 
                    : Carbon::createFromTimestamp($date);
            } 
            elseif (is_string($date)) {
                if (preg_match('/\d{2}\/\d{2}\/\d{4}/', $date)) {
                    $date = Carbon::createFromFormat('d/m/Y h:i A', $date);
                } else {
                    $date = Carbon::parse($date);
                }
            }
        } catch (\Throwable $e) {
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
                        TextInput::make('liveStatus')->label('Live Status')->disabled()->extraAttributes(fn ($get) => ['class' => $get('liveStatus') === 'ONLINE'? 'text-green-600 font-semibold': 'text-red-600 font-semibold',]),
                        TextInput::make('loc_id')->label('Location ID')->disabled(),
                        TextInput::make('qntrl_card')->label('Qntrl Card')->disabled(),
                        TextInput::make('reference')->disabled(),
                        TextInput::make('qntrl_card_no')->label('Qntrl Card No')->disabled(),
                        TextInput::make('order_status')->label('Order Status')->disabled(),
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
                ->visible(fn () => $this->carrier === 'SUPERLOOP'),
        ];
    }

    public function renderSuperloopTimeline(): string
    {
        $events = collect($this->superloop_event_logs)->sortByDesc('created_at')->values();

        if ($events->isEmpty()) {
            return '<div class="text-gray-500 text-center py-4">No Superloop events found</div>';
        }

        $html = '<div class="flex justify-center">
                    <div class="relative max-w-lg w-full space-y-6">'; 

        foreach ($events as $i => $event) {

            // Color mapping
            $eventName = strtolower($event['event']);
            $dotColor = 'bg-gray-400';

            if (str_contains($eventName, 'activated')) $dotColor = 'bg-green-500';
            if (str_contains($eventName, 'provision')) $dotColor = 'bg-blue-500';
            if (str_contains($eventName, 'submitted')) $dotColor = 'bg-purple-500';
            if (str_contains($eventName, 'fail') || str_contains($eventName, 'error')) $dotColor = 'bg-red-500';

            // Latest event highlight
            if ($i === 0) {
                $dotColor .= ' ring-4 ring-green-300 animate-pulse';
            }

            // Line connector below each dot (except last)
            $line = $i < $events->count() - 1 
                ? '<div class="w-px h-12 bg-gray-300"></div>' 
                : '';

            $html .= "
            <div class='flex items-start space-x-4'>
                <div class='flex flex-col items-center'>
                    <div class='w-4 h-4 rounded-full {$dotColor}'></div>
                    {$line}
                </div>

                <div class='bg-white dark:bg-gray-900 shadow rounded-xl px-4 py-3 w-full'> <!-- increased padding -->
                    <div class='font-semibold text-gray-800 dark:text-gray-200'>● {$event['event']}</div>
                    <div class='text-xs text-gray-500'>{$event['created_at']}</div>
                </div>
            </div>";
        }

        $html .= '</div></div>';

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
            'liveStatus' => $this->liveStatus ?? '',
        ];
    }

    public function cancelOrder()
    {
        try {
            $token = ZohoOauth::on('mysql')->latest()->first();
            if (!$token) {
                throw new \Exception('Zoho token not found');
            }

            $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
            $cardId = $this->qntrl_card;
            $layoutId = $this->layoutId;

            if ($layoutId == '31914000001903207') { 
                // NBN New
                $cancelStatusId = '31914000014247700';

            } elseif ($layoutId == '31914000000046029') { 
                // NBN Transfer
                $cancelStatusId = '31914000014247746';

            } elseif ($layoutId == '31914000008967923') { 
                // IPOE New
                $cancelStatusId = '31914000014247630';

            } elseif ($layoutId == '31914000009019507') { 
                // IPOE Transfer
                $cancelStatusId = '31914000014247574';

            } elseif ($layoutId == '31914000009020091') { 
                // PPPOE New
                $cancelStatusId = '31914000014247514';

            } elseif ($layoutId == '31914000009009787') { 
                // PPPOE Transfer
                $cancelStatusId = '31914000000046150';

            } else {
                $cancelStatusId = null;
            }

            $formData = [
                'customfield_dropdown4' => $cancelStatusId,
            ];

            $response = Http::asForm()
                ->withHeaders([
                    'Authorization' => $accessToken,
                ])
                ->post("https://orchestly.zoho.com/blueprint/api/buroserv/job/{$cardId}", $formData);
            
            if ($response->successful()) {
                NBNOrderActionLogs::on('mysql')->create([
                    'buroflow_reference' => $this->reference,
                    'order_id'           => $this->order_id,
                    'service_type'       => $this->order_type,
                    'action'             => 'Cancel Order',
                    'triggered_user'     => Auth::user()->name,
                    'tenant'             => tenant()?->id,
                ]);

                Notification::make()
                ->title('Order cancelled successfully')
                ->success()
                ->send();
            	return redirect()->route('superloop.show-nbn-order', $cardId);

            }

            if (!$response->successful()) {
                throw new \Exception($response->body());
            }                        

        } catch (\Throwable $e) {
            Notification::make()
                ->title('Cancel failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        return redirect()->route('superloop.show-nbn-order', $cardId);

        }
    }

    public function updatePreferredDate($cardId, $newDate)
    {
        if (!$newDate) {
            Notification::make()
                ->title('Due date required')
                ->danger()
                ->send();
            return;
        }

        $carrier = strtolower($this->carrier);

        try {
            $token = ZohoOauth::on('mysql')->latest()->first();
            if (!$token) {
                throw new \Exception('Zoho token not found');
            }

            $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

            if ($carrier === 'aapt') {
                $formData['duedate'] = (new \DateTime($newDate))->format('Y-m-d\TH:i:sO');

                $response = Http::asForm()->withHeaders([
                    'Authorization' => $accessToken
                ])->post("https://orchestly.zoho.com/blueprint/api/buroserv/job/{$cardId}", $formData);

                if (!$response->successful()) {
                    throw new \Exception($response->body());
                }

                $updateStatus = $response->json();
                $update_schedule = QntrlCard::where('qntrl_id', $updateStatus['id'] ?? null)->first();
                $NbnOrder = NbnOrder::on('mysql')->where('card_id', $cardId)->first();

                if ($update_schedule) {
                    $update_schedule->scheduled_time = Carbon::parse($newDate);
                    $update_schedule->user_id = Auth::id();
                    $update_schedule->save();
                }

                if ($NbnOrder) {
                    $NbnOrder->schedule_date = Carbon::parse($newDate);
                    $NbnOrder->save();
                }
            
                NBNOrderActionLogs::on('mysql')->create([
                    'buroflow_reference' => $this->reference,
                    'order_id'           => $this->order_id,
                    'service_type'       => $this->order_type,
                    'action'             => 'Due Date Updated',
                    'triggered_user'     => Auth::user()->name,
                    'tenant'             => tenant()?->id,
                ]);
            
                Notification::make()
                    ->title('Due date updated')
                    ->success()
                    ->send();
            }
            elseif ($carrier === 'superloop') {
                $formData['customfield_date25'] = (new \DateTime($newDate))->format('Y-m-d\TH:i:sO');

                $response = Http::asForm()->withHeaders([
                    'Authorization' => $accessToken
                ])->post("https://orchestly.zoho.com/blueprint/api/buroserv/job/{$cardId}", $formData);

                if (!$response->successful()) {
                    throw new \Exception('Zoho API failed: ' . $response->body());
                }

                $updateStatus = $response->json();
                $scheduled_task = SuperloopOrder::on('mysql')->where('card_id', $cardId)->first();
                $NbnOrder = NbnOrder::on('mysql')->where('card_id', $cardId)->first();

                if ($scheduled_task) {
                    $scheduled_task->scheduled_time = Carbon::parse($newDate);
                    $scheduled_task->save();
                }

                if ($NbnOrder) {
                    $NbnOrder->schedule_date = Carbon::parse($newDate);
                    $NbnOrder->save();
                }

                NBNOrderActionLogs::on('mysql')->create([
                    'buroflow_reference' => $this->reference,
                    'order_id'           => $this->order_id,
                    'service_type'       => $this->order_type,
                    'action'             => 'Due Date Updated',
                    'triggered_user'     => Auth::user()->name,
                    'tenant'             => tenant()?->id,
                ]);

                Notification::make()
                    ->title('Due date updated')
                    ->success()
                    ->send();
            }

        } catch (\Throwable $e) {
            Notification::make()
                ->title('Due date update failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
        return redirect()->route('superloop.show-nbn-order', $cardId);

    }
    public function render()
    {
        return view('livewire.superloop.order-details', [
        	'card' => $this->cardData, // pass the full card
    	]);
    }

}
