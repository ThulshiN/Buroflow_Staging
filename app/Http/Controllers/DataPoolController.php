<?php

namespace App\Http\Controllers;

use App\Models\OctaneOrders;
use App\Models\Reseller;
use App\Models\DataPool;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;
use GuzzleHttp\Client;
use Filament\Notifications\Notification;
use App\Models\ServicesLog;

class DataPoolController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('datapools.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('datapools.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        return view('datapools.show',['datapool' => $id]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Show the list for managing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function manage($id)
    {
        return view('datapools.manage',['datapool_id' => $id]);
    }

    /**
     * Delete Datapool
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function delete($id)
    {
        try
        {
            //Get Tenant ID
            if (tenant()) {
                $tenant_id = tenant()->id;
            }

            //Find Datapool
            $datapool_id = $id;
            $datapool = DataPool::find($datapool_id);

            //Set Reseller ID & find Reseller
            $reseller_id =  $datapool->reseller_id;
            $reseller = Reseller::where('id',$reseller_id)->first();

            $reseller_tenant_id = $reseller->tenant_id;
        
            // Delete the data pool
            $dataPool = DataPool::find($id);

            $response = $this->deleteApiCall($dataPool);

            if($response != null)
            {
                if($response['success'] == "true")
                {
                    $order_id = $response['orderId'];

                    //Save in tenant DB if selected reseller is not admin2
                    if($reseller_tenant_id != "admin2")
                    {
                        tenancy()->initialize($reseller_tenant_id);

                        //Find Datapool in tenant db
                        $tenant_datapool = DataPool::where('datapool_id',$datapool->datapool_id)->first();


                        $tenant_datapool->update(['status'=> '3',
                                                'notes' => $order_id]);
                    
                        //Add Trace Log in Tenant
                        $tenant_service_log = new ServicesLog();
                        $tenant_service_log->mobile_number = $tenant_datapool->service_no;
                        $tenant_service_log->order_id = $tenant_datapool->datapool_id;
                        $tenant_service_log->action = 'delete datapool';
                        $tenant_service_log->octane_order_id = $order_id;
                        $tenant_service_log->performed_by = auth()->user()->name;
                        $tenant_service_log->performed_by_tenant = isset($tenant_id) ? $tenant_id : null;
                        $tenant_service_log->save();
                    }

                    //Save in Admin Database always for any reseller
                    tenancy()->initialize("admin2");

                    if($tenant_id != 'admin2') //From Other Tenant
                    {
                        $admin_datapool = DataPool::where('datapool_id',$datapool->datapool_id)->first();
                    }
                    else  //From Admin Tenant
                    {
                        $admin_datapool = $datapool;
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
                
                 	//Add Trace Log in Admin
                    $admin_service_log = new ServicesLog();
                    $admin_service_log->mobile_number = $admin_datapool->service_no;
                    $admin_service_log->order_id = $admin_datapool->datapool_id;
                    $admin_service_log->action = 'delete datapool';
                    $admin_service_log->octane_order_id = $order_id;
                    $admin_service_log->performed_by = auth()->user()->name;
                    $admin_service_log->performed_by_tenant = isset($tenant_id) ? $tenant_id : null;
                    $admin_service_log->save();

                    Notification::make()
                    ->title('Data Pool has been successfully deleted')
                    ->success()
                    ->persistent()
                    ->send();

                    return redirect()->route('datapools.index');
                }
                else
                {
                    Notification::make()
                    ->title('Error: Data Pool failed to delete')
                    ->danger()
                    ->persistent()
                    ->send();

                    return back();
                }
            }
            else
            {
                Notification::make()
                ->title('Error: Data Pool failed to delete')
                ->danger()
                ->persistent()
                ->send();

                return back();

            }
        }
        catch(Throwable $e)
        {
            Notification::make()
            ->title('Exception: Data Pool failed to delete')
            ->danger()
            ->persistent()
            ->send();

            return back();
        }
    }

    /**
     * Show the list for adding the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function addService($id)
    {
        return view('datapools.mobile-services.add',['datapool_id' => $id]);
    }

       /**
     * Add Services List from Excel File.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function addServicesBulk($id)
    {
        return view('datapools.mobile-services.add_files_from_file',['datapool_id' => $id]);
    }

     /**
     * Transfer Services List from Excel File.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function transferServicesBulk($id)
    {
        return view('datapools.mobile-services.tansfer_services_from_file',['datapool_id' => $id]);
    }

     /**

     /**
     * Add Bolton for specified data pool.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function addBolton($id)
    {
        return view('datapools.add_bolton',['datapool_id' => $id]);
    }



     /**
     * Add Data Topup for specified data pool.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function addDataTopUp($id)
    {
        return view('datapools.add_data_topup',['datapool' => $id]);
    }

     /**
     * Modify Data Limit Configurations
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function dataLimitConfig($id)
    {
        return view('datapools.data_limit_config',['datapool' => $id]);
    }

     /**
     * Show Data Consumption of Services
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function dataConsumption($id)
    {
        // try
        // {
           //Set current Billing Cycle
            $currentDate = Carbon::now();
            $currentDayOfMonth = $currentDate->day;

            if ($currentDayOfMonth >= 27)
            {
                $billing_start = $currentDate->startOfMonth()->addDays(26);

            }
            else
            {
                $billing_start = $currentDate->subMonth()->setDay(27);
            }

            $startDate = $billing_start->format('Y-m-d');

            $start_date_billing_cycle = $startDate;

            $startDate = \Carbon\Carbon::parse($start_date_billing_cycle);


            //Set Next Billing Cycle
            $next_date_billing_cycle =  $startDate->addMonthNoOverflow()->startOfMonth()->addDays(26);;

            $days_remaining = $next_date_billing_cycle->diffInDays(Carbon::now());

            $total_allowance = null;
            $remaining_data  = null;
            $data_usage      = null;

            $datapool = DataPool::find($id);

            //Get Data Consumption
            $username = env('OCTANE_USERNAME');
            $password = env('OCTANE_PASSWORD');

            $response = Http::withBasicAuth($username, $password)
                        ->get(env('OCTANE_BASE_URL').'/api/v1/datapool', [
                            'custno'    => env('OCTANE_DEFAULT_CUSTNO'),
                            'lineseqno' => $datapool->lineseq_no
                        ]);

            if ($response->OK()) {
                $responseData = $response->json();

                if($responseData['success'] == "true")
                {
                    if(isset($responseData['provider']['dataMaxCap']))
                    {
                        $total_allowance = $responseData['provider']['dataMaxCap'];
                        $total_allowance = $this->extractNumericValue($total_allowance);
                        //$total_allowance = number_format($total_allowance, 2);
                        $total_allowance = number_format($total_allowance, 2, '.', '');
                    }

                    if(isset($responseData['provider']['dataMaxCap']))
                    {
                        $remaining_data = $responseData['provider']['dataUsage'];
                        $remaining_data = $this->extractNumericValue($remaining_data);
                        // $data_usage = number_format($data_usage, 2);
                        $remaining_data = number_format($remaining_data, 2, '.', '');
                    }


                    if ($total_allowance !== null && $remaining_data !== null && $total_allowance !== 0 && $remaining_data !== 0) {

                        $data_usage = $total_allowance - $remaining_data;

                        $data_usage =  number_format($data_usage, 2, '.', '');
                        $remaining_data = number_format($remaining_data, 2, '.', '')." GB";
                    }

                }
            }

            return view('datapools.data_consumption',['datapool_id' => $id,
                                                    'start_date_billing_cycle' => $start_date_billing_cycle,
                                                    'days_remaining' => $days_remaining,
                                                    'total_allowance'=> $total_allowance,
                                                    'data_usage'=> $data_usage,
                                                    'remaining_data' => $remaining_data]);
        // }
        // catch(Throwable $e)
        // {
        //     return view('datapools.data_consumption',['datapool_id' => $id,
        //                 'start_date_billing_cycle' => $start_date_billing_cycle,
        //                 'days_remaining' => $days_remaining,
        //                 'total_allowance'=> $total_allowance,
        //                 'data_usage'=> $data_usage,
        //                 'remaining_data' => $remaining_data]);
        // }
    }

    function extractNumericValue($dataString)
    {
        // Extract numeric part before "GB"
        preg_match('/([0-9.]+)\s*GB/i', $dataString, $matches);

        // Return the extracted numeric value
        return (float) $matches[1] ?? 0;
    }

    public function deleteApiCall($dataPool)
    {
        try
        {
            $username   = env('OCTANE_USERNAME');
            $password   = env('OCTANE_PASSWORD');
            $cust_no    = env('OCTANE_DEFAULT_CUSTNO','382422');
            $lineseq_no = $dataPool->lineseq_no;

            $client = new Client();

            $apiUrl = env('OCTANE_BASE_URL').'/api/v1/datapool/disconnect';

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
        }
        catch(Throwable $e)
        {
            $data = null;
        }

        return $data;
    }
}
