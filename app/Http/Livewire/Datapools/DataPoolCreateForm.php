<?php

namespace App\Http\Livewire\Datapools;

use Filament\Forms\Contracts\HasForms;
use Livewire\Component;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Models\DataPool;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Wizard;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use App\Http\Requests\CreateDatapoolRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use throwable;
use Filament\Notifications\Notification;
use Filament\Notifications\Actions\Action;
use App\Models\Reseller;

use SimpleXMLElement;

class DataPoolCreateForm extends Component implements HasForms
{
    use InteractsWithForms;

    public $customer= 'John Green';
    public $carrier = 'Telstra WME';
    public $reseller_id;
    public $pool_name;
    public $department='Buroserv';
    public $rate_plan = '11139460';
    public $email_address_1;
    public $email_address_2;
    public $email_address_3;
    public $tenant_id;
    public $note_id;

    public $reseller_tenant_id;

    protected $soapWrapper;

    public function render()
    {
        return view('livewire.datapools.data-pool-create-form');
    }

    public function mount(): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        if($this->tenant_id != 'admin2')
        {
            $reseller = Reseller::on('tenant')->first();
            $this->reseller_id = $reseller->id;

            //set reseller tenant_id
            $this->reseller_tenant_id = $reseller->tenant_id;
        }

    }

    public function onResellerSelectChange($state)
    {
        // dd($state);
        if($state != null){
            $this->reseller_id = $state;
            $reseller = Reseller::where('id',$this->reseller_id)->first();
            $this->reseller_tenant_id = $reseller->tenant_id;
        }
        else
        {
            $this->reseller_tenant_id = null;
        }
    }

    protected function getFormSchema(): array
    {
        return [
            Grid::make()
                ->schema([
                    // Forms\Components\TextInput::make('datapool_id')
                    // ->label("Data Pool ID")
                    // ->required()
                    // ->disabled()
                    // ->columnSpan(1),
                    Forms\Components\Select::make('reseller_id')
                    ->label("Reseller")
                    ->required()
                    ->options(function () {
                        if($this->tenant_id == 'admin2')
                        {
                            return  Reseller::all()->whereNotNull('reseller_short_name')->pluck('reseller_short_name','id')->toArray();
                        }
                    })
                    ->hidden($this->tenant_id != 'admin2')
                    ->reactive()
                    ->afterStateUpdated(fn ($state) => $this->onResellerSelectChange($state))
                    ->columnSpan(1),
                    Forms\Components\Select::make('carrier')
                    ->label("Carrier")
                    ->required()
                    ->autofocus()
                    ->hidden()
                    ->disabled()
                    ->options([
                        1 => 'Telstra WME'
                    ]),
                    Forms\Components\TextInput::make('pool_name')
                    ->label("Pool Name")
                    ->required()
                    ->autofocus()
                    ->columnSpan(1),
                    Forms\Components\TextInput::make('department')
                        ->label('Department')
                        ->disabled()
                        ->autofocus()
                        ->hidden()
                        ->columnSpan(1),
                    Forms\Components\Select::make('rate_plan')
                        ->label('Type')
                        ->required()
                        ->options([
                            11139460 => 'MANUAL TOP UP',
                            11139459 => 'AUTO TOP UP',
                        ])
                        ->disablePlaceholderSelection(),
                        Forms\Components\TextInput::make('email_address_1')
                        ->label('Email #1')
                        ->required()
                        ->autofocus()
                        ->columnSpan(1),
                        Forms\Components\TextInput::make('email_address_2')
                        ->label('Email #2')
                        ->autofocus()
                        ->columnSpan(1),
                        Forms\Components\TextInput::make('email_address_3')
                        ->label('Email #3')
                        ->autofocus()
                        ->columnSpan(1),
                    ])
        ];
    }

    public function submit()
    {
        try
        {
            $state = $this->form->getState();
            if($state)
            {
                $pool_name = $state['pool_name'];
                $customer = $this->customer;

                $carrier =  $this->carrier;
                $department = $this->department;
                $data_plan_id = $state['rate_plan'];
                $email_address_1 = $state['email_address_1'];
                $email_address_2 = $state['email_address_2'];
                $email_address_3 = $state['email_address_3'];

                    $curl = curl_init();
                    $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                                <soapenv:Header/>
                                <soapenv:Body>
                                    <ord:orderCreate>
                                        <!--Optional:-->
                                        <login>
                                            <password>'.env('OCTANE_PASSWORD').'</password>
                                            <userName>'.env('OCTANE_USERNAME').'</userName>
                                        </login>
                                        <!--Optional:-->
                                        <createRequest>
                                            <!--Optional:-->
                                            <custNo>'.env('OCTANE_DEFAULT_CUSTNO').'</custNo>
                                            <!--Optional:-->
                                            <orderType>SRVC_ORD</orderType>
                                            <!--Optional:-->
                                            <orderAction>ADD_WME_NEW</orderAction>
                                            <orderItems>
                                                <WmeNewDataPoolReqItem>
                                                    <department>'.$department.'</department>
                                                    <planNo>'.$data_plan_id.'</planNo>
                                                    <serviceNotes></serviceNotes>
                                                    <notificationEmail>'.$email_address_1.'</notificationEmail>
                                                    <poolName>'.$pool_name.'</poolName>
                                                </WmeNewDataPoolReqItem>
                                            </orderItems>
                                        </createRequest>
                                    </ord:orderCreate>
                                </soapenv:Body>
                            </soapenv:Envelope>';

                curl_setopt_array($curl, array(
                    CURLOPT_URL =>  env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab').'/UtbOrder?wsdl',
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

                $xml = new SimpleXMLElement($response);
                $xpath = $xml->xpath('//return');

                foreach ($xpath as $element)
                {
                    $errorCode = (string) $element->errorCode;
                    if ($errorCode === "0")
                    {
                        $order_id = (string) $element->orderId;

                        $note_id = Str::uuid()->toString();

                        //Save in tenant DB if selected reseller is not admin2
                        if($this->reseller_tenant_id != "admin2")
                        {
                            tenancy()->initialize($this->reseller_tenant_id);

                            //Set reseller id to 1 as this is tenant db
                            $reseller_id = 1;

                            DataPool::create([
                                "description" => $pool_name,
                                "customer_name" => $customer,
                                "department" => $department,
                                "carrier" => $carrier,
                                "email_address_1" => $email_address_1,
                                "email_address_2" => $email_address_2,
                                "email_address_3" => $email_address_3,
                                "reseller_id" => $reseller_id,
                                "data_plan_id" => $data_plan_id,
                                "order_id" => $order_id,
                                "note_id" => $note_id
                            ]);
                        }

                        //Save in Admin Database always for any reseller
                        tenancy()->initialize("admin2");

                        //Set Reseller in in admin db
                        if($this->tenant_id != 'admin2') //Pool Placed by Other Tenant
                        {
                            $reseller_id_in_adminDB = 0;

                            if($this->reseller_tenant_id != null)
                            {
                                //find reseller in admin db by selected reseller's tenant id
                                $reseller_in_adminDB = Reseller::where('tenant_id',$this->reseller_tenant_id)->first();

                                if($reseller_in_adminDB != null)
                                {
                                    $reseller_id_in_adminDB = $reseller_in_adminDB->id;
                                }
                            }
                        }
                        else  //Check Pool Placed By Admin Tenant
                        {
                            $reseller_id_in_adminDB = $state["reseller_id"];
                        }

                        DataPool::create([
                            "description" => $pool_name,
                            "customer_name" => $customer,
                            "department" => $department,
                            "carrier" => $carrier,
                            "email_address_1" => $email_address_1,
                            "email_address_2" => $email_address_2,
                            "email_address_3" => $email_address_3,
                            "reseller_id" => $reseller_id_in_adminDB,
                            "data_plan_id" => $data_plan_id,
                            "order_id" => $order_id,
                            "note_id" => $note_id
                        ]);

                        Notification::make()

                        ->title('Data Pool creation request submitted')
                        ->success()
                        ->body('Pool will be created within approximately 15 mins')
                        // ->actions([
                        //     Action::make('Ok')
                        //         ->button()
                        //         ->url(route('datapools.index'), shouldOpenInNewTab: false)
                        //     ])
                        ->persistent()
                        ->send();

                            return redirect()->to('/datapools');
                    }
                    else
                    {
                        Notification::make()
                        ->title('Error: Data Pool creation failed - API call error')
                        ->danger()
                        ->send();
                    }
                }
            }
            else
            {
                Notification::make()
                ->title('Error: Data Pool creation failed')
                ->danger()
                ->send();
            }

            return $response;
        }
	    catch (\Exception $e)
        {
            dd($e->getMessage());
            Notification::make()
            ->title('Error: Exception error on creating Data Pool')
            ->danger()
            ->send();
        }

    }
}

