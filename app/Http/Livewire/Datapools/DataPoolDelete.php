<?php
/*
namespace App\Http\Livewire\Datapools;

use Livewire\Component;
use App\Models\DataPool;
use App\Models\MobileService;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;
use throwable;
use Filament\Notifications\Notification;
use Filament\Notifications\Actions\Action;
use App\Models\OctaneOrders;
use App\Models\Reseller;

class DataPoolDelete extends Component
{

    public $datapool_id;
    public $reseller_id;
    public $tenant_id;

    public $datapool;

    public $reseller_tenant_id;

    protected $listners = ['deleteDatapool'];

    public function render()
    {
        return view('livewire.datapools.data-pool-delete');
    }

    public function mount($datapool_id)
    {
        //Get Tenant ID
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        //Find Datapool
        $this->datapool_id = $datapool_id;
        $this->datapool = DataPool::find($this->datapool_id);

        //Set Reseller ID & find Reseller
        $this->reseller_id =  $this->datapool->reseller_id;
        $reseller = Reseller::where('id',$this->reseller_id)->first();

        $this->reseller_tenant_id = $reseller->tenant_id;

    }


    public function deleteDatapool()
    {
        try
        {

            //Check whether datapool contains any mobile services
            $mobile_services_in_pool = MobileService::where('datapool_id', $this->datapool_id)
            ->orderBy('created_at', 'DESC')
            ->get();

            if ($mobile_services_in_pool->count() === 0)
            {
                // Delete the data pool

                $response = $this->deleteApiCall($this->datapool);

                if($response != null)
                {
                    if($response['success'] == "true")
                    {
                        $order_id = $response['orderId'];

                        //Save in tenant DB if selected reseller is not admin2
                        if($this->reseller_tenant_id != "admin2")
                        {
                            tenancy()->initialize($this->reseller_tenant_id);

                            //Find Datapool in tenant db
                            $tenant_datapool = DataPool::where('datapool_id',$this->datapool->datapool_id)->first();


                            $tenant_datapool->update(['status'=> '3',
                                                    'notes' => $order_id]);
                        }

                        //Save in Admin Database always for any reseller
                        tenancy()->initialize("admin2");

                        if($this->tenant_id != 'admin2') //From Other Tenant
                        {
                            $admin_datapool = DataPool::where('datapool_id',$this->datapool->datapool_id)->first();
                        }
                        else  //From Admin Tenant
                        {
                            $admin_datapool = $this->datapool;
                        }

                        $admin_datapool->update(['status'=> '3',
                                                'notes' => $order_id]);

                        $octane_order = new OctaneOrders();
                        $octane_order->service_id = $admin_datapool->service_no;
                        $octane_order->octane_order_id = $order_id;
                        $octane_order->action_type = 'dp-service-termination';
                        $octane_order->status = 'pending';
                        $octane_order->attempt = 0;
                        $octane_order->metadata = "";
                        $octane_order->save();

                        Notification::make()
                        ->title('Data Pool has been successfully deleted')
                        ->success()
                        ->actions([
                            Action::make('Ok')
                                ->button()
                                ->url(route('datapools.index'), shouldOpenInNewTab: false)
                            ])
                        ->persistent()
                        ->send();

                        return redirect()->route('datapools.index')->with('success', 'Data Pool Has Been Deleted Successfully');
                    }
                    else
                    {
                        Notification::make()
                        ->title('Error: Data Pool failed to delete')
                        ->danger()
                        ->actions([
                            Action::make('Ok')
                                ->button()
                                ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                            ])
                        ->persistent()
                        ->send();

                        //return Session()->flash('message', 'An Error has been occurred while trying to delete the pool');
                    }
                }
                else
                {
                    Notification::make()
                    ->title('Error: Data Pool failed to delete')
                    ->danger()
                    ->persistent()
                    ->send();

                    //return Session()->flash('message', 'An Error has occurred while trying to delete the pool');
                }
            }
            else
            {
                Notification::make()
                ->title('Pool cannot be deleted as it contains services.')
                ->danger()
                ->persistent()
                ->send();

                //return Session()->flash('message', 'Pool cannot be deleted as it contains services');
            }
        }
        catch(Throwable $e)
        {
            Notification::make()
            ->title('Error: Data Pool failed to delete')
            ->danger()
            ->actions([
                Action::make('Ok')
                    ->button()
                    ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
                ])
            ->persistent()
            ->send();
        }
    }

    public function deleteApiCall($dataPool)
    {
        $data = null;

        // try
        // {
            $username   = env('OCTANE_USERNAME');
            $password   = env('OCTANE_PASSWORD');
            $cust_no    = env('OCTANE_DEFAULT_CUSTNO','382422');
            $lineseq_no = $dataPool->lineseq_no;

            $client = new Client();

            $apiUrl = env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab')."/api/v1/datapool/disconnect";

            $requestData = [
                'custno' => $cust_no,
                'lineseqno' => $lineseq_no,
            ];

            $response = $client->post($apiUrl, [
                'json' => $requestData,
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'auth' => [$username, $password],
            ]);


            if ($response->getStatusCode() == 200)
            {
                $responseData = $response->getBody()->getContents();
                $data = json_decode($responseData, true);

                if($data != null)
                {
                    return $data;
                }
            }
        // }
        // catch(Throwable $e)
        // {
        //     $data = null;
        // }

        return $data;
    }

}
*/
