<?php

namespace App\Http\Livewire\Orders\Complete;

use Livewire\Component;
use Filament\Forms\Components;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Http\Integrations\APIHub\Requests\SuperloopLocationQualificationRequest;
use App\Models\Tenant;
use App\Models\Order;
use App\Models\OctaneOrders;
use App\Models\Customer;
use App\Models\Reseller;
use App\Models\ServicesLog;
use App\Models\MobileService;
use Redirect;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use App\Http\Controllers\CustomerController;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Blade;
use App\Models\CustomerAddress;
use App\Models\CustomerContactInfo;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;
use Auth;

use Illuminate\Support\Facades\Http;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Requests\StoreCustomerRequest;
use GuzzleHttp\Client;
use Carbon\Carbon;
use Filament\Notifications\NotificationManager;
use SimpleXMLElement;

class UpdateProductAccess extends Component implements HasForms
{
    use InteractsWithForms;
    public $order;
    public $service;
    public $international_call;
    public $outgoing_call;
    public $voice_mail;
    public $roaming;
	public $call_forwarding;
    public $call_forward_number;

    public $previous_international_call;
    public $previous_outgoing_call;
    public $previous_voice_mail;
    public $previous_roaming;

    public $international_call_disable=false;
    public $outgoing_call_disable=false;

    public $international_call_hint="";
    public $outgoing_call_hint="";
    public $voice_mail_hint="";
    public $roaming_hint="";
	public $call_forward_hint="";
    public $tenant_id;
    public $previous_callforwarding_number;


    public function mount(Order $order)
    {
    	if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        $this->order = $order;
        $service = $this->order->getService($this->order->order_id);
    	$this->update_access_sent = $service->update_access_sent;

    	if ($service) {

            $datapool_id = $service->datapool_id;

            $dataPool = $this->order->getDataPool($datapool_id);


            if ($dataPool) {

                $service_no = $dataPool->description;

            } else {

				$service_no = "";

            }
        } else {

			$service = "";

        }

        $this->service = $service;
        //NEED TO REFACTOR
        $international_call_octane_order = $this->service->getPendingOctaneOrder($this->service->order_id,"service-international-call-change");
        $outgoing_call_octane_order = $this->service->getPendingOctaneOrder($this->service->order_id,"service-outgoing-call-change");
        $voice_mail_octane_order = $this->service->getPendingOctaneOrder($this->service->order_id,"service-voice-mail-change");
        $roaming_octane_order = $this->service->getPendingOctaneOrder($this->service->order_id,"service-roaming-change");
		$call_forwarding_octane_order = $this->service->getPendingOctaneOrder($this->service->order_id,"service-call-forwarding-change");

        if($international_call_octane_order != null){
            $this->international_call_hint = "<span style='color:red'><b>pending</b></span>";
        }


        if($outgoing_call_octane_order != null){
            $this->outgoing_call_hint = "<span style='color:red'><b>pending</b></span>";
        }


        if($voice_mail_octane_order != null){
            $this->voice_mail_hint = "<span style='color:red'><b>pending</b></span>";
        }


        if($roaming_octane_order != null){
            $this->roaming_hint = "<span style='color:red'><b>pending</b></span>";
        }

		if($call_forwarding_octane_order != null){
            $this->call_forward_hint = "<span style='color:red'><b>pending</b></span>";
        }

        if($this->order->sim_card_code != null){
            $simcard_code = $this->order->sim_card_code;
        }else {
            $simcard = $this->order->simcard($service->mobile_number);
            if(isset($simcard) && $simcard->sim_card_code != null){
                $simcard_code = $simcard->sim_card_code;
            }else{
                $simcard_code = "";
            }
        }


        $this->previous_international_call = $service->international_call;
        $this->previous_outgoing_call = $service->outgoing_call;
        $this->previous_voice_mail = $service->voice_mail;
        $this->previous_roaming = $service->roaming;
		$this->previous_callforwarding = $service->call_forwarding;
        $this->call_forwarding = $service->call_forwarding;
        $this->previous_callforwarding_number = ($this->previous_callforwarding !== false && $this->previous_callforwarding != 0) ? $service->call_forward_number : null;

        // dd($this->previous_international_call);
        // $customer_details = $this->service->getCustomer($this->service->mobile_service_id);
        $selcomm_user_response = $this->order->getSelcommUser($this->order->customer_id);
        $customer_details = $selcomm_user_response['body'];
        $this->form->fill([
            'international_call'=>$service->international_call,
            'outgoing_call'=>$service->outgoing_call,
            'voice_mail'=>$service->voice_mail,
            'roaming'=>$service->roaming,
			'call_forwarding' => $service->call_forwarding,
            'call_forward_number' => ($this->previous_callforwarding !== false && $this->previous_callforwarding != 0) ? $service->call_forward_number : null,

            'sim_no'=>$simcard_code,
        	'data_pool'=>$service_no,
            'data_pool_id'=>isset($dataPool) ? $dataPool->datapool_id : "",
           // 'mobile_number'=> $service->mobile_number,
        	'mobile_number' => (substr($service->mobile_number, 0, 1) !== '0') ? '0' . $service->mobile_number : $service->mobile_number,
            'reseller'=> isset($this->order->reseller) ? $this->order->reseller->reseller_name : "Buroserv",
            'reseller_acc_no'=> isset($this->order->reseller) ? $this->order->reseller->reseller_billing_account_no : "",
            'customer_code'=> isset($customer_details) ? $customer_details['Id'] : "",
            'customer_name'=> isset($customer_details) ? $customer_details['FirstName']." ".$customer_details['Name'] : ""
        ]);
    }


    protected function getFormSchema(): array
    {
        return [
            Section::make('Service Details')
            // ->color("primary")
            ->icon('gmdi-info')
            // ->description('upload your SIM cards csv sheet here')
            // ->columns(2)

            ->schema([
                Grid::make(1)
                ->schema([
                    Forms\Components\TextInput::make('sim_no')
                        ->label("SIM Number")
                        ->disabled()
                        ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold text-2xl'])
                        ->columnSpan(1),
                    Forms\Components\TextInput::make('mobile_number')
                        ->label("Mobile Number")
                        ->disabled()
                        ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                        ->columnSpan(1),
                    Forms\Components\TextInput::make('reseller')
                        ->label("Reseller Name")
                        ->disabled()
                        ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                        ->columnSpan(1),
                    Forms\Components\TextInput::make('reseller_acc_no')
                        ->label("Reseller Account Number")
                        ->disabled()
                        ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                        ->columnSpan(1),
                    Forms\Components\TextInput::make('customer_name')
                        ->label("Retail Customer Name")
                        ->disabled()
                        ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                        ->columnSpan(1)
                		->hidden(function () {
                        	tenancy()->initialize($this->tenant_id);
                            $reseller = Reseller::select('retail_billing')
                                    ->where('id', $this->order->reseller_id)
                                    ->first();
                             return $reseller->retail_billing === 'no';
                         }),
                    Forms\Components\TextInput::make('customer_code')
                        ->label("Retail Customer Account")
                        ->disabled()
                        ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                        ->columnSpan(1)
               			->hidden(function () {
                        	tenancy()->initialize($this->tenant_id);
                            $reseller = Reseller::select('retail_billing')
                                    ->where('id', $this->order->reseller_id)
                                    ->first();
                             return $reseller->retail_billing === 'no';
                         }),
                	Forms\Components\TextInput::make('data_pool')
                        ->label("Data Pool")
                        ->disabled()
    					->hidden(fn ($get) => blank($get('data_pool')))
                        ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                        ->columnSpan(1),
                	Forms\Components\TextInput::make('data_pool_id')
                        ->label("Data Pool ID")
                        ->disabled()
    					->hidden(fn ($get) => blank($get('data_pool_id')))
                        ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                        ->columnSpan(1),

                ])
            ]),
            Section::make('Update Product Access')
                // ->color("primary")
                ->icon('ri-edit-box-line')
                // ->description('upload your SIM cards csv sheet here')
                // ->columns(2)

                ->schema([


                    Grid::make(2)
                    ->schema([
                        Forms\Components\Toggle::make('international_call')
                            ->inline(false)
                            ->reactive()
                            ->hint(new HtmlString($this->international_call_hint))
                            ->afterStateUpdated(function ($state, $livewire) {
                               $this->checkInternational($state);
                            })
                            ->disabled($this->international_call_disable || $this->update_access_sent)
                            ->label('International Calls'),
                        Forms\Components\Toggle::make('outgoing_call')
                            ->inline(false)
                            ->reactive()
                            ->hint(new HtmlString($this->outgoing_call_hint))
                            ->afterStateUpdated(function ($state, $livewire) {
                                $this->checkOutgoing($state);
                             })
                             ->disabled($this->outgoing_call_disable || $this->update_access_sent)
                            ->label('Outgoing Calls'),
                        Forms\Components\Toggle::make('voice_mail')
                            ->inline(false)
                            ->reactive()
                            ->hint(new HtmlString($this->voice_mail_hint))
                            ->afterStateUpdated(function ($state, $livewire) {
                                $this->checkVoiceMail($state);
                             })
							->disabled($this->update_access_sent==1)
                            ->label('Voicemail'),
                        Forms\Components\Toggle::make('roaming')
                            ->inline(false)
                            ->reactive()
                            ->hint(new HtmlString($this->roaming_hint))
                            ->afterStateUpdated(function ($state, $livewire) {
                                $this->checkRoaming($state);
                             })
							->disabled($this->update_access_sent==1)
                            ->label('International Roaming'),
						Forms\Components\Toggle::make('call_forwarding')
                            ->inline(false)
                            ->reactive()
                            ->hint(new HtmlString($this->call_forward_hint))
                            ->afterStateUpdated(function ($state, $livewire) {
                                $this->callforward($state);
                             })
                            ->disabled($this->update_access_sent==1)
                            ->label('Call Forwarding'),
                        Forms\Components\TextInput::make('call_forward_number')
                            ->reactive()
                            ->rules(['required','regex:/^\S*$/','regex:/^\d{10}$/'])
                            ->maxLength(10)
                    		->required($this->call_forwarding==true)
                            ->disabled($this->update_access_sent==1)
                            ->hidden($this->call_forwarding==false),

                    ])
                ])


        ];
    }

    public function checkInternational($state){

        if($this->international_call != $this->previous_international_call && $this->outgoing_call != $this->previous_outgoing_call){
            Notification::make()
            ->title('Error')
            ->duration(20000)
            ->body('International calls and outgoing calls both cannot be changed at the same time')
            ->status('danger') // This sets the notification to be an error notification
            ->send();
            $this->outgoing_call_disable = true;
            // $this->international_call = !$this->international_call;
        }else{
            $this->international_call = $state;
            $this->outgoing_call_disable = false;
        }
    }
    public function checkOutgoing($state){

        if($this->international_call != $this->previous_international_call && $this->outgoing_call != $this->previous_outgoing_call){
            Notification::make()
            ->title('Error')
            ->duration(20000)
            ->body('International calls and outgoing calls both cannot be changed at the same time')
            ->status('danger') // This sets the notification to be an error notification
            ->send();
            $this->international_call_disable= true;
            // $this->outgoing_call = !$this->outgoing_call;
        }else{
            $this->outgoing_call = $state;
            $this->international_call_disable= false;
        }
    }

    public function checkVoiceMail($state){
        $this->voice_mail = $state;
    }

    public function checkRoaming($state){
        $this->roaming = $state;
    }

	public function callforward($state){
        $this->callforward = $state;
    }

    // public function

    private function checkToggleData($value){
        if($value == '0'){
            return 0;
        }
        return 1;
    }

    public function submit(){

        $data = $this->form->getState();
        // if($this->service->update_access_sent){
        //     Notification::make()
        //       ->title('Error')
        //       ->duration(20000)
        //       ->body("Product has already been updated. Please check later.")
        //       ->status('danger') // This sets the notification to be an error notification
        //       ->send();
        // }else{
            $data['international_call'] = $this->checkToggleData($data['international_call']);
            $data['outgoing_call'] = $this->checkToggleData($data['outgoing_call']);
            $data['voice_mail'] = $this->checkToggleData($data['voice_mail']);
            $data['roaming'] = $this->checkToggleData($data['roaming']);
			$data['call_forward_number'] = $this->call_forward_number;
            if($this->international_call != $this->previous_international_call && $this->outgoing_call != $this->previous_outgoing_call){
                Notification::make()
                ->title('Error')
                ->duration(20000)
                ->body('International calls and outgoing calls both cannot be changed at the same time')
                ->status('danger') // This sets the notification to be an error notification
                ->send();
                // $this->outgoing_call = !$this->outgoing_call;
            }else{
                if($this->international_call != $this->previous_international_call){
                    $res = $this->changeInternationalCall($this->service->lineSeqNo,$data['international_call']);
                    // dd($res);
                    if($res !== null){
                        $xml = new SimpleXMLElement($res);
                        $xpath = $xml->xpath('//return');
                        foreach ($xpath as $element) {
                            if((string) $element->errorCode === "0"){

                                $metadata = [
                                    "international_call" => $data['international_call'],
                                ];
                                // Convert array to JSON
                                $json = json_encode($metadata);


                                $base64MetaData = base64_encode($json);
                                $octane_order = new OctaneOrders();
                                $octane_order->service_id = $this->service->order_id;
                                $octane_order->octane_order_id = $element->orderId;
                                $octane_order->action_type = 'service-international-call-change';
                                $octane_order->status = 'pending';
                                $octane_order->attempt = 0;
                                $octane_order->metadata = $base64MetaData;
                                $octane_order->save();

                            	$reseller = Reseller::where('id',$this->service->reseller_id)->first();

                            tenancy()->initialize($reseller->tenant_id);
                            $tenant_service = MobileService::where('mobile_number',$this->service->mobile_number)->first();

                            tenancy()->initialize("admin2");
                            $admin_mobile_service = MobileService::where('mobile_number',$this->service->mobile_number)->first();

                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-international-call-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' .$data['international_call'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                	$tenant_service->update_access_sent =  true;
                                    $tenant_service->save();

                                    tenancy()->initialize('admin2');
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-international-call-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' .$data['international_call'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                	$admin_mobile_service->update_access_sent =  true;
                                    $admin_mobile_service->save();

                                }else{
                                    tenancy()->initialize('admin2');
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-international-call-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' .$data['international_call'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                	$admin_mobile_service->update_access_sent =  true;
                                    $admin_mobile_service->save();

                                }

                                $this->service->update_access_sent =  true;
                                $this->service->save();

                                Notification::make()
                                ->title('Success')
                                ->duration(20000)
                                ->body("International call Change Order placed")
                                ->status('success') // This sets the notification to be an error notification
                                ->send();

                                break;
                            }else{
                                Notification::make()
                                        ->title('Error')
                                        ->duration(20000)
                                        ->body($element->errorMessage)
                                        ->status('danger') // This sets the notification to be an error notification
                                        ->send();
                                        break;
                            }


                        }

                    }else{
                        Notification::make()
                                ->title('Error')
                                ->duration(20000)
                                ->body("Something went wrong, APIs not working")
                                ->status('danger') // This sets the notification to be an error notification
                                ->send();
                    }
                }

                if($this->outgoing_call != $this->previous_outgoing_call){
                    $res = $this->changeOutgoing($this->service->lineSeqNo,$data['outgoing_call']);
                    if($res !== null){
                        $xml = new SimpleXMLElement($res);
                        $xpath = $xml->xpath('//return');
                        foreach ($xpath as $element) {
                            if((string) $element->errorCode === "0"){

                                $metadata = [
                                    "outgoing_call" => $data['outgoing_call'],
                                ];
                                // Convert array to JSON
                                $json = json_encode($metadata);


                                $base64MetaData = base64_encode($json);
                                $octane_order = new OctaneOrders();
                                $octane_order->service_id = $this->service->order_id;
                                $octane_order->octane_order_id = $element->orderId;
                                $octane_order->action_type = 'service-outgoing-call-change';
                                $octane_order->status = 'pending';
                                $octane_order->attempt = 0;
                                $octane_order->metadata = $base64MetaData;
                                $octane_order->save();

                            	$reseller = Reseller::where('id',$this->service->reseller_id)->first();

                            	tenancy()->initialize($reseller->tenant_id);
                            	$tenant_service = MobileService::where('mobile_number',$this->service->mobile_number)->first();

                            	tenancy()->initialize("admin2");
                            	$admin_mobile_service = MobileService::where('mobile_number',$this->service->mobile_number)->first();

                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-outgoing-call-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' .$data['outgoing_call'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                	$tenant_service->update_access_sent =  true;
                                    $tenant_service->save();

                                    tenancy()->initialize('admin2');
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-outgoing-call-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' .$data['outgoing_call'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                	$admin_mobile_service->update_access_sent =  true;
                                    $admin_mobile_service->save();

                                }else{
                                    tenancy()->initialize('admin2');
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-outgoing-call-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' .$data['outgoing_call'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                	$admin_mobile_service->update_access_sent =  true;
                                    $admin_mobile_service->save();
                                }

                            	$this->service->update_access_sent =  true;
                                $this->service->save();

                                Notification::make()
                                ->title('Success')
                                ->duration(20000)
                                ->body("Outgoing Change Order placed")
                                ->status('success') // This sets the notification to be an error notification
                                ->send();
                                break;
                            }else{
                                Notification::make()
                                        ->title('Error')
                                        ->duration(20000)
                                        ->body($element->errorMessage)
                                        ->status('danger') // This sets the notification to be an error notification
                                        ->send();
                                        break;
                            }


                        }

                    }else{
                        Notification::make()
                                ->title('Error')
                                ->duration(20000)
                                ->body("Something went wrong, APIs not working")
                                ->status('danger') // This sets the notification to be an error notification
                                ->send();
                    }
                }
            }

            if($this->voice_mail != $this->previous_voice_mail){
                $res = $this->changeVoiceMail($this->service->lineSeqNo,$data['voice_mail']);
                if($res !== null){
                    $xml = new SimpleXMLElement($res);
                    $xpath = $xml->xpath('//return');
                    foreach ($xpath as $element) {
                        if((string) $element->errorCode === "0"){

                            $metadata = [
                                "voice_mail" => $data['voice_mail'],
                            ];
                            // Convert array to JSON
                            $json = json_encode($metadata);


                            $base64MetaData = base64_encode($json);
                            $octane_order = new OctaneOrders();
                            $octane_order->service_id = $this->service->order_id;
                            $octane_order->octane_order_id = $element->orderId;
                            $octane_order->action_type = 'service-voice-mail-change';
                            $octane_order->status = 'pending';
                            $octane_order->attempt = 0;
                            $octane_order->metadata = $base64MetaData;
                            $octane_order->save();

                        	$reseller = Reseller::where('id',$this->service->reseller_id)->first();
                        	tenancy()->initialize($reseller->tenant_id);
                            $tenant_service = MobileService::where('mobile_number',$this->service->mobile_number)->first();

                            tenancy()->initialize("admin2");
                            $admin_mobile_service = MobileService::where('mobile_number',$this->service->mobile_number)->first();
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-voice-mail-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' .$data['voice_mail'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                	$tenant_service->update_access_sent =  true;
                                    $tenant_service->save();

                                    tenancy()->initialize('admin2');
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-voice-mail-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes ='Set to ' .$data['voice_mail'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                    $admin_mobile_service->update_access_sent =  true;
                                    $admin_mobile_service->save();

                                }else{
                                    tenancy()->initialize('admin2');
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-voice-mail-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' . $data['voice_mail'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                	$admin_mobile_service->update_access_sent =  true;
                                    $admin_mobile_service->save();
                                }

                        	$this->service->update_access_sent =  true;
                            $this->service->save();

                            Notification::make()
                            ->title('Success')
                            ->duration(20000)
                            ->body("Voice Mail Change Order placed")
                            ->status('success') // This sets the notification to be an error notification
                            ->send();

                            break;
                        }else{
                            Notification::make()
                                    ->title('Error')
                                    ->duration(20000)
                                    ->body($element->errorMessage)
                                    ->status('danger') // This sets the notification to be an error notification
                                    ->send();
                                    break;
                        }

                    }

                }else{
                    Notification::make()
                            ->title('Error')
                            ->duration(20000)
                            ->body("Something went wrong, APIs not working")
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();

                }
            }

            if($this->roaming != $this->previous_roaming){
                $res = $this->changeRoaming($this->service->lineSeqNo,$data['roaming']);
                if($res !== null){
                    $xml = new SimpleXMLElement($res);
                    $xpath = $xml->xpath('//return');
                    foreach ($xpath as $element) {
                        if((string) $element->errorCode === "0"){

                            $metadata = [
                                "roaming" => $data['roaming'],
                            ];
                            // Convert array to JSON
                            $json = json_encode($metadata);


                            $base64MetaData = base64_encode($json);
                            $octane_order = new OctaneOrders();
                            $octane_order->service_id = $this->service->order_id;
                            $octane_order->octane_order_id = $element->orderId;
                            $octane_order->action_type = 'service-roaming-change';
                            $octane_order->status = 'pending';
                            $octane_order->attempt = 0;
                            $octane_order->metadata = $base64MetaData;
                            $octane_order->save();

                        	$reseller = Reseller::where('id',$this->service->reseller_id)->first();
                            tenancy()->initialize($reseller->tenant_id);
                            $tenant_service = MobileService::where('mobile_number',$this->service->mobile_number)->first();

                            tenancy()->initialize("admin2");
                            $admin_mobile_service = MobileService::where('mobile_number',$this->service->mobile_number)->first();
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-roaming-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' .$data['roaming'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                	$tenant_service->update_access_sent =  true;
                                    $tenant_service->save();

                                    tenancy()->initialize('admin2');
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-roaming-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' .$data['roaming'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                    $admin_mobile_service->update_access_sent =  true;
                                    $admin_mobile_service->save();

                                }else{
                                    tenancy()->initialize('admin2');
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-roaming-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Set to ' .$data['roaming'];
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                	$admin_mobile_service->update_access_sent =  true;
                                    $admin_mobile_service->save();
                                }


                            $this->service->update_access_sent =  true;
                            $this->service->save();

                            Notification::make()
                            ->title('Success')
                            ->duration(20000)
                            ->body("Roaming Change Order placed")
                            ->status('success') // This sets the notification to be an error notification
                            ->send();

                            break;
                        }else{
                            Notification::make()
                                    ->title('Error')
                                    ->duration(20000)
                                    ->body($element->errorMessage)
                                    ->status('danger') // This sets the notification to be an error notification
                                    ->send();
                                    break;
                        }

                    }

                }else{
                    Notification::make()
                            ->title('Error')
                            ->duration(20000)
                            ->body("Something went wrong, APIs not working")
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                }
            }

            if($this->call_forwarding != $this->previous_callforwarding || $this->call_forward_number != $this->previous_callforwarding_number){
                $res = $this->callforwarding($this->service->lineSeqNo,$data['call_forward_number'],$data['call_forwarding']);
                if($res !== null){
                    $xml = new SimpleXMLElement($res);
                    $xpath = $xml->xpath('//return');
                    foreach ($xpath as $element) {
                        if((string) $element->errorCode === "0"){

                            if($data['call_forwarding']== false){
                                $new_call_forward_number=101;
                            }
                            else{
                                $new_call_forward_number=$data['call_forward_number'];
                            }

                            $metadata = [
                                "call_forwarding" => $data['call_forwarding'],
                                "call_forwarding_number" => $new_call_forward_number,
                            	"line_seq_no" => $this->service->lineSeqNo,
                            ];
                            // Convert array to JSON
                            $json = json_encode($metadata);

                            if($data['call_forwarding']== false){
                                $new_call_forward_number=101;
                            }
                            else{
                                $new_call_forward_number=$data['call_forward_number'];
                            }

                            $base64MetaData = base64_encode($json);
                            $octane_order = new OctaneOrders();
                            $octane_order->service_id = $this->service->order_id;
                            $octane_order->octane_order_id = $element->orderId;
                            $octane_order->action_type = 'service-call-forwarding-change';
                            $octane_order->status = 'pending';
                            $octane_order->attempt = 0;
                            $octane_order->metadata = $base64MetaData;
                            $octane_order->save();

                            $reseller = Reseller::where('id',$this->service->reseller_id)->first();
                            tenancy()->initialize($reseller->tenant_id);
                            $tenant_service = MobileService::where('mobile_number',$this->service->mobile_number)->first();

                            tenancy()->initialize("admin2");
                            $admin_mobile_service = MobileService::where('mobile_number',$this->service->mobile_number)->first();
                                if($reseller != null && $reseller->tenant_id != "admin2"){
                                    tenancy()->initialize($reseller->tenant_id);
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-call-forwarding-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Call forward number updated from ' .$this->service->call_forward_number.' to '.$new_call_forward_number;
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                    $tenant_service->update_access_sent =  true;
                                    $tenant_service->save();

                                    tenancy()->initialize('admin2');
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-call-forwarding-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Call forward number updated from ' .$this->service->call_forward_number.' to '.$new_call_forward_number;
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                    $admin_mobile_service->update_access_sent =  true;
                                    $admin_mobile_service->save();

                                }else{
                                    tenancy()->initialize('admin2');
                                    $service_log = new ServicesLog();
                                    $service_log->mobile_number = $this->service->mobile_number;
                                    $service_log->order_id =$this->service->order_id;
                                    $service_log->action = 'service-call-forwarding-change';
                                    $service_log->octane_order_id = $element->orderId;
                                    $service_log->notes = 'Call forward number updated from ' .$this->service->call_forward_number.' to '.$new_call_forward_number;
                                    $service_log->performed_by = auth()->user()->name;
                                    $service_log->performed_by_tenant = $this->tenant_id;
                                    $service_log->save();

                                    $admin_mobile_service->update_access_sent =  true;
                                    $admin_mobile_service->save();
                                }

                            Notification::make()
                            ->title('Success')
                            ->duration(20000)
                            ->body("Call Forwading Change Order placed")
                            ->status('success') // This sets the notification to be an error notification
                            ->send();

                            break;
                        }else{
                            Notification::make()
                                    ->title('Error')
                                    ->duration(20000)
                                    ->body($element->errorMessage)
                                    ->status('danger') // This sets the notification to be an error notification
                                    ->send();
                                    break;
                        }

                    }

                }else{
                    Notification::make()
                            ->title('Error')
                            ->duration(20000)
                            ->body("Something went wrong, APIs not working")
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                }
            }
    }


    public function render()
    {
        return view('livewire.orders.complete.update-product-access',[
            'order' => $this->order
        ]);
    }


    public function changeInternationalCall($lineSeqNo,$international){
        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
            <ord:orderCreate>
                <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                </login>
                <createRequest>
                    <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                    <orderType>SRVC_ORD</orderType>
                    <orderAction>CHANGE_WME_PRODUCT</orderAction>
                    <orderItems>
                        <wmeChangeProductReqItem>
                        <lineSeqNo>'.$lineSeqNo.'</lineSeqNo>
                        <productCodes>
                            <products>
                                <accessLevel>' . $international . '</accessLevel>
                                <classCode>E0001</classCode>
                                <productCode>CBAID</productCode>
                            </products>
                        </productCodes>
                        </wmeChangeProductReqItem>
                    </orderItems>
                </createRequest>
            </ord:orderCreate>
            </soapenv:Body>
        </soapenv:Envelope>';
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: text/xml;charset=utf-8',
                'Accept: application/xml',
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }
    }


    public function changeRoaming($lineSeqNo,$roaming){
        try {
        $roaming=($roaming == 1) ? 0 : 1;
                $curl = curl_init();
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                <soapenv:Header/>
                <soapenv:Body>
                <ord:orderCreate>
                    <login>
                        <password>'.env('OCTANE_PASSWORD').'</password>
                        <userName>'.env('OCTANE_USERNAME').'</userName>
                    </login>
                    <createRequest>
                        <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                        <orderType>SRVC_ORD</orderType>
                        <orderAction>CHANGE_WME_PRODUCT</orderAction>
                        <orderItems>
                            <wmeChangeProductReqItem>
                            <lineSeqNo>'.$lineSeqNo.'</lineSeqNo>
                            <productCodes>
                                <products>
                                    <accessLevel>' . $roaming . '</accessLevel>
                                    <classCode>E0012</classCode>
                                    <productCode>GSMIR</productCode>
                                </products>
                            </productCodes>
                            </wmeChangeProductReqItem>
                        </orderItems>
                    </createRequest>
                </ord:orderCreate>
                </soapenv:Body>
            </soapenv:Envelope>';
            curl_setopt_array($curl, array(
                CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $postData,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: text/xml;charset=utf-8',
                    'Accept: application/xml',
                ),
            ));

            $response = curl_exec($curl);
            curl_close($curl);

            return $response;
            } catch (\Throwable $th) {
                return $th;
            }
    }

    public function changeOutgoing($lineSeqNo,$outbound){
        try {
            $curl = curl_init();
            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
            <soapenv:Header/>
            <soapenv:Body>
            <ord:orderCreate>
                <login>
                    <password>'.env('OCTANE_PASSWORD').'</password>
                    <userName>'.env('OCTANE_USERNAME').'</userName>
                </login>
                <createRequest>
                    <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                    <orderType>SRVC_ORD</orderType>
                    <orderAction>CHANGE_WME_PRODUCT</orderAction>
                    <orderItems>
                        <wmeChangeProductReqItem>
                        <lineSeqNo>'.$lineSeqNo.'</lineSeqNo>
                        <productCodes>
                            <products>
                                <accessLevel>' . $outbound . '</accessLevel>
                                <classCode>E0001</classCode>
                                <productCode>OBAOC</productCode>
                            </products>
                        </productCodes>
                        </wmeChangeProductReqItem>
                    </orderItems>
                </createRequest>
            </ord:orderCreate>
            </soapenv:Body>
        </soapenv:Envelope>';
        curl_setopt_array($curl, array(
            CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: text/xml;charset=utf-8',
                'Accept: application/xml',
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        return $response;
        } catch (\Throwable $th) {
            return $th;
        }
    }

    public function changeVoiceMail($lineSeqNo,$voicemail){
        try {
        		$voicemail=($voicemail == 1) ? 0 : 1;
                $curl = curl_init();
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                <soapenv:Header/>
                <soapenv:Body>
                <ord:orderCreate>
                    <login>
                        <password>'.env('OCTANE_PASSWORD').'</password>
                        <userName>'.env('OCTANE_USERNAME').'</userName>
                    </login>
                    <createRequest>
                        <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                        <orderType>SRVC_ORD</orderType>
                        <orderAction>CHANGE_WME_PRODUCT</orderAction>
                        <orderItems>
                            <wmeChangeProductReqItem>
                            <lineSeqNo>'.$lineSeqNo.'</lineSeqNo>
                            <productCodes>
                                <products>
                                    <accessLevel>' . $voicemail . '</accessLevel>
                                    <classCode>E0021</classCode>
                                    <productCode>GVMS</productCode>
                                </products>
                            </productCodes>
                            </wmeChangeProductReqItem>
                        </orderItems>
                    </createRequest>
                </ord:orderCreate>
                </soapenv:Body>
            </soapenv:Envelope>';

            curl_setopt_array($curl, array(
                CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $postData,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: text/xml;charset=utf-8',
                    'Accept: application/xml',
                ),
            ));

            $response = curl_exec($curl);
            curl_close($curl);

            return $response;
            } catch (\Throwable $th) {
                return $th;
            }
        // $curlArray = $this->buildCurlArray('UtbOrder', $postData);
        // curl_setopt_array($curl, $curlArray);
        // $response = curl_exec($curl);
        // curl_close($curl);
        // $array = $this->cleanXMLSIM($response);
        // $error = $array["return"]["errorCode"];
        // if ($error == 0) {
        //     $data = [
        //         'error_code' => 0,
        //         'data' => $array,
        //     ];
        //     return $data;
        // } else {
        //     $error_message = $array["return"]["errorMessage"];
        //     $data = [
        //         'error_code' => 1,
        //         'data' => $error_message,
        //     ];
        //     return $data;
        // }
    }

    public function callforwarding($lineSeqNo,$call_forward_number,$callforward){
        try {
        // dd($callforward);
                if (substr($call_forward_number, 0, 1) === '0') {
                    $number =substr($call_forward_number, 1);
                } else {
                    $number = $call_forward_number;
                }
                if($callforward == false){
                    $number = '101';
                }
                $curl = curl_init();
                $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                <soapenv:Header/>
                <soapenv:Body>
                    <ord:orderCreate>
                        <login>
                            <password>'.env('OCTANE_PASSWORD').'</password>
                            <userName>'.env('OCTANE_USERNAME').'</userName>
                        </login>
                        <createRequest>
                            <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                            <orderType>SRVC_ORD</orderType>
                            <orderAction>CHANGE_WME_PRODUCT</orderAction>
                            <orderItems>
                            <wmeChangeProductReqItem>
                        		<lineSeqNo>'.$lineSeqNo.'</lineSeqNo>
                        		<productCodes>
                            		<products>
                                	<accessLevel>'. ($callforward ? '0' : '1') . '</accessLevel>
                                	<classCode>E0011</classCode>
                                	<productCode>GCFU</productCode>
                            		</products>
                        		</productCodes>
                        	</wmeChangeProductReqItem>
                            </orderItems>
                        </createRequest>
                    </ord:orderCreate>
                </soapenv:Body>
                </soapenv:Envelope>';
            curl_setopt_array($curl, array(
                CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $postData,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: text/xml;charset=utf-8',
                    'Accept: application/xml',
                ),
            ));
// dd($postData);
            $response = curl_exec($curl);
            curl_close($curl);
// dd($response);
            return $response;
            } catch (\Throwable $th) {
                return $th;
            }
    }
}
