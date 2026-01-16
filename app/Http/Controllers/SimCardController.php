<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSimCardRequest;
use App\Http\Requests\UpdateSimCardRequest;
use App\Models\SimCard;
use App\Models\Reseller;
use App\Models\SimBatchOrder;
use App\Imports\SimcardImport;
use Maatwebsite\Excel\Facades\Excel;
use File;
use App\Models\Tenant;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedById;

class SimCardController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('simcards.index');
    }

    public function splitString($inputString) {
        // Ensure the input string is 14 characters long
        if (strlen($inputString) !== 13) {
            throw new InvalidArgumentException('Input string must be exactly 14 characters long.');
        }

        // Extract the first 13 characters
        $firstPart = substr($inputString, 0, 12);

        // Extract the last character
        $lastPart = substr($inputString, -1);

        // Store them in arrays
        $array1 = [$firstPart];
        $array2 = [$lastPart];

        return [$array1, $array2];
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('simcards.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreSimCardRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(array $data)
    {
        $reseller = Reseller::where('id',$data['reseller_id'])->first();
        if($reseller != null )
        {
            if($reseller->tenant_id != 'admin2')
            {
                try
                {
                    tenancy()->initialize($reseller->tenant_id);
                    $sim_batch_order = new SimBatchOrder();
                    $sim_batch_order->company_id = 1;
                    $sim_batch_order->ship_via = $data['shipvia_id'];
                    $sim_batch_order->first_sim_card_id = isset($data['first_sim_card_id']) ? $data['first_sim_card_id'] : 0;
                    $sim_batch_order->last_sim_card_id = isset($data['last_sim_card_id']) ? $data['last_sim_card_id'] : 0;
                    $sim_batch_order->reseller_id = $data['reseller_id'];
                    $sim_batch_order->date_ordered = is_null($data['date_ordered']) ? date("Y-m-d") : $data['date_ordered'];
                    $sim_batch_order->date_received = is_null($data['date_received']) ? date("Y-m-d") : $data['date_received'];
                    $sim_batch_order->save();

                    $last_batch_order_id = SimBatchOrder::latest()->first()->id;

                    if($data['batch_or_single'] == true){ // batch upload
                        if($data['csv_upload_or_not'] == true){ // upload csv file
                            $file_path = storage_path('app/public/'.$data['file']);
                            $simcard_import = new SimcardImport($last_batch_order_id+1,$data['reseller_id'],$data['shipvia_id'],$reseller->tenant_id);
                            Excel::import($simcard_import, $file_path);
                            // if(file_exists($file_path)){
                            //     File::delete($file_path);
                            // }
                        }
                    }else{ // single upload

                        if (strlen($data['single_sim_card_id']) === 13){
                            list($array1, $array2) = $this->splitString($data['single_sim_card_id']);
                            $existingSimCard = SimCard::where('sim_card_code', $data['single_sim_card_id'])->first();
                            if ($existingSimCard) {
                                Notification::make()
                                    ->title('Error: SIM Card already exists')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            } else {
                                $last_digit = $this->generateLuhnCheckDigit($array1[0]);
                                if($array2[0] == $last_digit){
                                    $simcard = new SimCard();
                                    $simcard->puk_code = rand(100000, 999999);
                                    $simcard->sim_card_code = $data['single_sim_card_id'];
                                    $simcard->batch_number = $last_batch_order_id+1;
                                    $simcard->mobile_number = 'NA';
                                    $simcard->status = 'Available';
                                    $simcard->shipvia_id = $data['shipvia_id'];
                                    $simcard->reseller_id = $data['reseller_id'];
                                    $simcard->company_id = 1;
                                    $simcard->save();
                                } else {
                                    Notification::make()
                                        ->title('Error: Invalid Sim Number')
                                        ->danger()
                                        ->persistent()
                                        ->send();
                                }
                            }
                        }


                    }

                    //Copy data to admin
                    tenancy()->initialize("admin2");
                    $sim_batch_order = new SimBatchOrder();
                    $sim_batch_order->company_id = 1;
                    $sim_batch_order->ship_via = $data['shipvia_id'];
                    $sim_batch_order->first_sim_card_id = isset($data['first_sim_card_id']) ? $data['first_sim_card_id'] : 0;
                    $sim_batch_order->last_sim_card_id = isset($data['last_sim_card_id']) ? $data['last_sim_card_id'] : 0;
                    $sim_batch_order->reseller_id = $data['reseller_id'];
                    $sim_batch_order->date_ordered = is_null($data['date_ordered']) ? date("Y-m-d") : $data['date_ordered'];
                    $sim_batch_order->date_received = is_null($data['date_received']) ? date("Y-m-d") : $data['date_received'];
                    $sim_batch_order->save();

                    $last_batch_order_id = SimBatchOrder::latest()->first()->id;

                    if($data['batch_or_single'] == true){ // batch upload
                        if($data['csv_upload_or_not'] == true){ // upload csv file
                            $file_path = storage_path('app/public/'.$data['file']);
                            $simcard_import = new SimcardImport($last_batch_order_id+1,$data['reseller_id'],$data['shipvia_id'],'admin2');
                            Excel::import($simcard_import, $file_path);
                            if(file_exists($file_path)){
                                File::delete($file_path);
                            }
                        }
                    }else{ // single upload

                        if (strlen($data['single_sim_card_id']) === 13){
                            list($array1, $array2) = $this->splitString($data['single_sim_card_id']);
                            $existingSimCard = SimCard::where('sim_card_code', $data['single_sim_card_id'])->first();
                            if ($existingSimCard) {
                                Notification::make()
                                    ->title('Error: SIM Card already exists')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            } else {
                                $last_digit = $this->generateLuhnCheckDigit($array1[0]);
                                if($array2[0] == $last_digit){
                                    $simcard = new SimCard();
                                    $simcard->puk_code = rand(100000, 999999);
                                    $simcard->sim_card_code = $data['single_sim_card_id'];
                                    $simcard->batch_number = $last_batch_order_id+1;
                                    $simcard->mobile_number = 'NA';
                                    $simcard->status = 'Available';
                                    $simcard->shipvia_id = $data['shipvia_id'];
                                    $simcard->reseller_id = $data['reseller_id'];
                                    $simcard->company_id = 1;
                                    $simcard->save();
                                } else {
                                    Notification::make()
                                        ->title('Error: Invalid Sim Number')
                                        ->danger()
                                        ->persistent()
                                        ->send();
                                }
                            }
                        }


                    }
                }
                catch(TenantCouldNotBeIdentifiedById $e)
                {
                    //Copy data to admin
                    tenancy()->initialize("admin2");
                    $sim_batch_order = new SimBatchOrder();
                    $sim_batch_order->company_id = 1;
                    $sim_batch_order->ship_via = $data['shipvia_id'];
                    $sim_batch_order->first_sim_card_id = isset($data['first_sim_card_id']) ? $data['first_sim_card_id'] : 0;
                    $sim_batch_order->last_sim_card_id = isset($data['last_sim_card_id']) ? $data['last_sim_card_id'] : 0;
                    $sim_batch_order->reseller_id = $data['reseller_id'];
                    $sim_batch_order->date_ordered = is_null($data['date_ordered']) ? date("Y-m-d") : $data['date_ordered'];
                    $sim_batch_order->date_received = is_null($data['date_received']) ? date("Y-m-d") : $data['date_received'];
                    $sim_batch_order->save();

                    $last_batch_order_id = SimBatchOrder::latest()->first()->id;

                    if($data['batch_or_single'] == true){ // batch upload
                        if($data['csv_upload_or_not'] == true){ // upload csv file
                            $file_path = storage_path('app/public/'.$data['file']);
                            $simcard_import = new SimcardImport($last_batch_order_id+1,$data['reseller_id'],$data['shipvia_id'],'admin');
                            Excel::import($simcard_import, $file_path);
                            if(file_exists($file_path)){
                                File::delete($file_path);
                            }
                        }
                    }else{ // single upload

                        if (strlen($data['single_sim_card_id']) === 13){
                            list($array1, $array2) = $this->splitString($data['single_sim_card_id']);
                            $existingSimCard = SimCard::where('sim_card_code', $data['single_sim_card_id'])->first();
                            if ($existingSimCard) {
                                Notification::make()
                                    ->title('Error: SIM Card already exists')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            } else {
                                $last_digit = $this->generateLuhnCheckDigit($array1[0]);
                                if($array2[0] == $last_digit){
                                    $simcard = new SimCard();
                                    $simcard->puk_code = rand(100000, 999999);
                                    $simcard->sim_card_code = $data['single_sim_card_id'];
                                    $simcard->batch_number = $last_batch_order_id+1;
                                    $simcard->mobile_number = 'NA';
                                    $simcard->status = 'Available';
                                    $simcard->shipvia_id = $data['shipvia_id'];
                                    $simcard->reseller_id = $data['reseller_id'];
                                    $simcard->company_id = 1;
                                    $simcard->save();
                                } else {
                                    Notification::make()
                                        ->title('Error: Invalid Sim Number')
                                        ->danger()
                                        ->persistent()
                                        ->send();
                                }
                            }
                        }


                    }
                }
            }
            else
            {
                tenancy()->initialize($reseller->tenant_id);
                $sim_batch_order = new SimBatchOrder();
                $sim_batch_order->company_id = 1;
                $sim_batch_order->ship_via = $data['shipvia_id'];
                $sim_batch_order->first_sim_card_id = isset($data['first_sim_card_id']) ? $data['first_sim_card_id'] : 0;
                $sim_batch_order->last_sim_card_id = isset($data['last_sim_card_id']) ? $data['last_sim_card_id'] : 0;
                $sim_batch_order->reseller_id = $data['reseller_id'];
                $sim_batch_order->date_ordered = is_null($data['date_ordered']) ? date("Y-m-d") : $data['date_ordered'];
                $sim_batch_order->date_received = is_null($data['date_received']) ? date("Y-m-d") : $data['date_received'];
                $sim_batch_order->save();

                $last_batch_order_id = SimBatchOrder::latest()->first()->id;

                if($data['batch_or_single'] == true){ // batch upload
                    if($data['csv_upload_or_not'] == true){ // upload csv file
                        $file_path = storage_path('app/public/'.$data['file']);
                        $simcard_import = new SimcardImport($last_batch_order_id+1,$data['reseller_id'],$data['shipvia_id'],$reseller->tenant_id);
                        Excel::import($simcard_import, $file_path);
                        if(file_exists($file_path)){
                            File::delete($file_path);
                        }
                    }
                }else{ // single upload

                    if (strlen($data['single_sim_card_id']) === 13){
                        list($array1, $array2) = $this->splitString($data['single_sim_card_id']);
                        $existingSimCard = SimCard::where('sim_card_code', $data['single_sim_card_id'])->first();
                        if ($existingSimCard) {
                            Notification::make()
                                ->title('Error: SIM Card already exists')
                                ->danger()
                                ->persistent()
                                ->send();
                        } else {
                            $last_digit = $this->generateLuhnCheckDigit($array1[0]);
                            if($array2[0] == $last_digit){
                                $simcard = new SimCard();
                                $simcard->puk_code = rand(100000, 999999);
                                $simcard->sim_card_code = $data['single_sim_card_id'];
                                $simcard->batch_number = $last_batch_order_id+1;
                                $simcard->mobile_number = 'NA';
                                $simcard->status = 'Available';
                                $simcard->shipvia_id = $data['shipvia_id'];
                                $simcard->reseller_id = $data['reseller_id'];
                                $simcard->company_id = 1;
                                $simcard->save();
                            } else {
                                Notification::make()
                                    ->title('Error: Invalid Sim Number')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                        }
                    }

                }
            }
            return to_route('simcards.index');
        }

    }

    private function generateLuhnCheckDigit($sim_number)
    {
        $sim_number = strrev($sim_number);
        $sum = 0;

        for ($i = 0, $length = strlen($sim_number); $i < $length; $i++) {
            $digit = (int)$sim_number[$i];
            if ($i % 2 === 0) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
        }

        $checkDigit = (10 - ($sum % 10)) % 10;

        return $checkDigit;
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\SimCard  $simCard
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $simcard = SimCard::find($id)->with('reseller');
        return view('simcards.show')->with('simcard',$simcard);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\SimCard  $simCard
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateSimCardRequest  $request
     * @param  \App\Models\SimCard  $simCard
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateSimCardRequest $request, SimCard $simCard)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\SimCard  $simCard
     * @return \Illuminate\Http\Response
     */
    public function destroy(SimCard $simCard)
    {
        //
    }
}
