<?php

namespace App\Http\Livewire\Datapools;
use Illuminate\Http\Request;
use App\Models\Tenant;
use App\Services\TenantService;
use Filament\Forms;
use Filament\Pages\Actions\Action;
use Filament\Forms\Components\Grid;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Livewire\Component;
use App\Models\DataPool;
use Illuminate\Support\Facades\Redirect;
use Filament\Notifications\Notification;
use Throwable;
use App\Models\Reseller;

class DataPoolShow extends Component implements HasForms
{
    use InteractsWithForms;

    public $reseller_id;
    public $carrier;
    public $pool_name;
    public $department;
    public $rate_plan;
    public $email_address_1;
    public $email_address_2;
    public $email_address_3;
    public $tenant_id;

    public $rate_plan_name;
    public $reseller_name;

    public $datapool_id;

    public $datapool;

    public function render()
    {
        return view('livewire.datapools.data-pool-show');
    }

    public function mount($id): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        if($this->tenant_id != 'admin2')
        {
            $reseller = Reseller::on('tenant')->first();
            $this->reseller_id = $reseller->id;
        }

        // Use the $id parameter to perform actions or retrieve data pool
        $datapool = DataPool::find($id);
        $this->datapool = $datapool;

        $this->pool_name = $datapool->description;
        $this->reseller_id = $datapool->reseller_id;
        $this->department = $datapool->department;
        $this->rate_plan = $datapool->data_plan_id;
        $this->email_address_1 =$datapool->email_address_1;
        $this->email_address_2 =$datapool->email_address_2;
        $this->email_address_3 =$datapool->email_address_3;
        $this->carrier = $datapool->carrier;

        //Set Reseller name
        $reseller = Reseller::where('id',$this->reseller_id)->first();
        if($reseller != null)
        {
            $this->reseller_name = $reseller->reseller_name;
        }

        //Set Rate Plan Name
        if($this->rate_plan == '11139460')
        {
            $this->rate_plan_name = 'MANUAL TOP-UP';
        }
        else if($this->rate_plan == '11139459')
        {
            $this->rate_plan_name = 'AUTO TOP-UP';
        }

        if($datapool->datapool_id == 0)
        {
            $this->datapool_id = "Pending";
        }
        else
        {
            $this->datapool_id = $datapool->datapool_id;
        }
    }


    protected function getFormSchema(): array
    {
        return [
            Grid::make()
                ->schema([
                    Forms\Components\TextInput::make('datapool_id')
                    ->label("Data Pool ID")
                    ->disabled()
                    ->hidden()
                    ->columnSpan(1),
                    Forms\Components\Select::make('reseller_id')
                    ->label("Reseller")
                    ->searchable()
                    ->options(function () {
                        if($this->tenant_id == 'admin2')
                        {
                            return  Reseller::all()->pluck('reseller_name','id');
                        }
                    })
                    ->hidden($this->tenant_id != 'admin2')
                    ->disabled()
                    ->hidden()
                    ->columnSpan(1),
                    Forms\Components\Select::make('carrier')
                    ->label("Carrier")
                    ->required()
                    ->disabled()
                    ->hidden()
                    ->options([
                        1 => 'Telstra WME'
                    ]),
                    Forms\Components\TextInput::make('pool_name')
                    ->label("Pool Name")
                    ->disabled()
                    ->hidden()
                    ->columnSpan(1),
                    Forms\Components\TextInput::make('department')
                        ->label('Department')
                        ->disabled()
                        ->hidden()
                        ->columnSpan(1),
                    Forms\Components\Select::make('rate_plan')
                        ->label('Data Pool Type')
                        ->disabled()
                        ->hidden()
                        ->options([
                            11139460 => 'MANUAL TOP-UP',
                            11139459 => 'AUTO TOP-UP',
                        ]),
                    Forms\Components\TextInput::make('email_address_1')
                        ->label('Email #1')
                        ->hidden()
                        ->disabled()
                        ->columnSpan(1),
                    Forms\Components\TextInput::make('email_address_2')
                        ->label('Email #2')
                        ->columnSpan(1),
                    Forms\Components\TextInput::make('email_address_3')
                        ->label('Email #3')
                        ->columnSpan(1),
                    ])
        ];
    }

    public function update()
    {
        // try
        // {
            $state = $this->form->getState();
            $pool_name = $state['pool_name'];

            if($this->tenant_id != 'admin2')
            {
                $reseller_id = $this->reseller_id;
            }
            else
            {
                $reseller_id = $state['reseller_id'];
            }

            $data_plan_id = $state['rate_plan'];
            $email_address_1 = $state['email_address_1'];
            $email_address_2 = $state['email_address_2'];
            $email_address_3 = $state['email_address_3'];

            if($this->tenant_id != 'admin2' && $state)
            {
                //duplicate data to Admin
                tenancy()->initialize('admin2');
                $this->datapool->update([
                    "description" => $pool_name,
                    "email_address_1" => $email_address_1,
                    "email_address_2" => $email_address_2,
                    "email_address_3" => $email_address_3,
                    "reseller_id" => $reseller_id,
                    "data_plan_id" => $data_plan_id,
                ]);
                tenancy()->end();
            }

            if($this->tenant_id == 'admin2')
            {

                $current_team_id = 1;
            }
            else{
                $current_team_id = 0;
            }

            if ($state) {
                $tenant_id = $this->tenant_id;
                $tenant = Tenant::find($tenant_id);

                $tenant->run(function () use ($pool_name,$data_plan_id, $email_address_1,$email_address_2,
                                              $email_address_3, $reseller_id, $current_team_id)
                {
                    $this->datapool->update([
                        "description" => $pool_name,
                        "email_address_1" => $email_address_1,
                        "email_address_2" => $email_address_2,
                        "email_address_3" => $email_address_3,
                        "reseller_id" => $reseller_id,
                        "data_plan_id" => $data_plan_id,
                    ]);
                });

                session()->flash('message', 'Data Pool Details Updated Successfully');
                // Notification::make()
                // ->title('Saved successfully')
                // ->success()
                // ->send();

                return redirect()->back();
            }
        // }
        // catch(Throwable $e)
        // {
        //     session()->flash('message', 'An Error Occurred While Updating Datapool Details');
        // }

    }
}
