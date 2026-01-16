<?php

namespace App\Http\Livewire\Datapools;

use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Livewire\Component;
use App\Models\DataPool;
use App\Models\Tenant;
use Illuminate\Support\Facades\Redirect;
use App\Http\Requests\AddOnceOffBoltOnRequest;
use Artisaninweb\SoapWrapper\SoapWrapper;
use throwable;
use Filament\Notifications\Notification;
use Filament\Notifications\Actions\Action;
use SimpleXMLElement;
use App\Models\ServicesLog;

class AddBolton extends Component implements HasForms
{
    use InteractsWithForms;

    public $tenant_id;

    public $datapool_id;
    public $bolt_on_code;
    public $datapool;

    protected $soapWrapper;

    public function mount($datapool_id): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        $this->datapool_id = $datapool_id;
        $this->datapool = DataPool::find($this->datapool_id);
    }

    public function render()
    {
        return view('livewire.datapools.add-bolton');
    }

    protected function getFormSchema(): array
    {
        return [
            Grid::make()
                ->schema([
                    Forms\Components\Select::make('bolt_on_code')
                    ->label("Top-Up")
                    ->required()
                    ->autofocus()
                    ->options([
                        1 => '10 GB'
                        //2 => 'MSS-CF02-Data Pooling Autoblock Optout'
                    ])
                ])
        ];
    }

    public function submit()
    {
        try
        {
            $state = $this->form->getState();
            $bolt_on_code = $state['bolt_on_code'];

            if($bolt_on_code != null)
            {
                //Map Bolton Code
                if($bolt_on_code == 1)
                {
                    $bolt_on_code = 'CF01';
                }
                else if($bolt_on_code == 2)
                {
                    $bolt_on_code = 'CF02';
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
                                    <orderAction>ADD_ONCEOFF</orderAction>
                                    <orderItems>
                                        <wmeOnceOffBoltonReqItem>
                                        <lineSeqNo>'.$this->datapool->lineseq_no.'</lineSeqNo>
                                        <onceOffBoltonCode>'.$bolt_on_code.'</onceOffBoltonCode>
                                        </wmeOnceOffBoltonReqItem>
                                    </orderItems>
                                </createRequest>
                            </ord:orderCreate>
                            </soapenv:Body>
                        </soapenv:Envelope>';

                curl_setopt_array($curl, array(
                    CURLOPT_URL =>  env('OCTANE_BASE_URL').'/UtbOrder?wsdl',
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

//                         if($this->tenant_id != 'admin2')
//                         {
//                             //duplicate data to Admin
//                             tenancy()->initialize('admin2');
//                             $this->datapool->update([
//                                 'notes' => $order_id,
//                                 'background_job_order_id' => $order_id,
//                                 'background_job_status' => 'DataAddon-Pending-AutoOptout-Pending',
//                                 'background_job_bolt_on_code' => '2'
//                             ]);

//                             tenancy()->end();
//                         }

                        if ($state)
                        {
                            $tenant_id = $this->tenant_id;
                            $tenant = Tenant::find($tenant_id);

                            $tenant->run(function () use ($order_id) {
                                $this->datapool->update([
                                    'notes' => $order_id,
                                    'background_job_order_id' => $order_id,
                                    'background_job_status' => 'DataAddon-Pending-AutoOptout-Pending',
                                    'background_job_bolt_on_code' => '2'
                                ]);
                            });
                        
                        	$tenant->run(function () use ($order_id,$bolt_on_code,$tenant_id) {
                                //Add Trace Log in Tenant
                                $tenant_service_log = new ServicesLog();
                                $tenant_service_log->mobile_number = $this->datapool->service_no;
                                $tenant_service_log->order_id = $this->datapool->datapool_id;
                                $tenant_service_log->action = 'add bolton for pool';
                                $tenant_service_log->notes = 'bolt on code : '.$bolt_on_code;
                                $tenant_service_log->octane_order_id = $order_id;
                                $tenant_service_log->performed_by = auth()->user()->name;
                                $tenant_service_log->performed_by_tenant = isset($tenant_id) ? $tenant_id : null;
                                $tenant_service_log->save();
                            });

                            Notification::make()
                            ->title('Data Top-Up request submitted')
                            ->success()
                            ->body('Top-Up will be added within approximately 30 mins')
                            ->persistent()
                            ->send();
                        }
                    }
                    else
                    {
                        Notification::make()
                        ->title('Error: Data Top-Up failed')
                        ->danger()
                        ->persistent()
                        ->send();
                    }
                }

                /*
                // SOAP API Request
                $data = [
                    'username' => env('OCTANE_USERNAME'),
                    'password' => env('OCTANE_PASSWORD'),
                    'cust_no' => env('OCTANE_DEFAULT_CUSTNO','382422'),
                    'lineSeq_no' => $this->datapool->lineseq_no,
                    'bolt_on_code' => $bolt_on_code
                ];

                $request = new AddOnceOffBoltOnRequest($data);

                $endpoint = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/UtbOrder?wsdl";

                $this->soapWrapper = new SoapWrapper();

                $this->soapWrapper->add('UtbOrderPortBinding', function ($order) use ($endpoint){
                    $order
                        ->wsdl($endpoint) // The WSDL endpoint
                        ->trace(true);  // Optional: (parameter: true/false)
                });

                $response = $this->soapWrapper->call('UtbOrderPortBinding.orderCreate', [
                    new \SoapVar($request->getXmlBody(), XSD_ANYXML)
                ]);

                if ($response != null)
                {
                    //Get OrderID and Error Code
                    $errorCode = $response->return->errorCode;

                    if($errorCode == 0)
                    {
                        $order_id   = $response->return->orderId;

                        if($this->tenant_id != 'admin2')
                        {
                            //duplicate data to Admin
                            tenancy()->initialize('admin2');
                            $this->datapool->update([
                                'notes' => $order_id
                            ]);

                            tenancy()->end();
                        }

                        if ($state) {
                            $tenant_id = $this->tenant_id;
                            $tenant = Tenant::find($tenant_id);

                            $tenant->run(function () use ($order_id) {
                                $this->datapool->update([
                                    'notes' => $order_id,
                                    'background_job_order_id' => $order_id,
                                    'background_job_status' => 'DataAddon-Pending-AutoOptout-Pending',
                                    'background_job_bolt_on_code' => '2'
                                ]);
                            });

                            Notification::make()
                            ->title('Data Top-Up Submitted')
                            ->success()
                            ->body('Top-Up will be added within approximately 15 minutes')
                            ->persistent()
                            ->send();
                        }

                    }
                    else
                    {
                        Notification::make()
                        ->title('Error Ocurred While Adding Data Top-up')
                        ->danger()
                        ->persistent()
                        ->send();
                    }

                }
                else
                {
                    Notification::make()
                    ->title('Error Ocurred While Adding Data Top-up')
                    ->danger()
                    ->persistent()
                    ->send();
                }
                */
            }
        }
        catch(Throwable $e)
        {
            Notification::make()
            ->title('Error: Data Top-Up failed')
            ->danger()
            ->send();
        }

    }
}
