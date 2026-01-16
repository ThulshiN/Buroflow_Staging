<?php

namespace App\Http\Livewire\Bulkactions;

use Livewire\Component;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms;
use Filament\Forms\Components;
use App\Models\Reseller;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\SimCard;
use App\Models\BulkOrder; 
use Filament\Notifications\Notification;

class BulkResellerChange extends Component implements HasForms
{
    use InteractsWithForms;

    public $file;
    public $reseller_sim;
    public $tenant_id;

    public function mount(): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }
    }

    public function getFormSchema(): array
    {
        return [
            Wizard::make([
                Wizard\Step::make('Bulk SIM Reseller Change')
                    ->icon('gmdi-dataset-o')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('reseller_sim')
                            ->label('Reseller')
                            ->getSearchResultsUsing(fn (string $search) =>
                                empty($search)
                                ? Reseller::whereNotNull('reseller_short_name')
                                    ->pluck('reseller_short_name', 'id')
                                : Reseller::whereNotNull('reseller_short_name')
                                    ->where('reseller_short_name', 'like', "%{$search}%")
                                    ->limit(50)
                                    ->pluck('reseller_short_name', 'id')
                            )
                            ->options(function () {
                                $resellerOption = Reseller::all()
                                    ->whereNotNull('reseller_short_name')
                                    ->pluck('reseller_short_name', 'id')
                                    ->toArray();
                                asort($resellerOption);
                                return $resellerOption;
                            })
                            ->required(),
                        Forms\Components\FileUpload::make('file')
                            ->label('Upload CSV/Excel File')
                            ->acceptedFileTypes([
                                'application/vnd.ms-excel',
                                'application/ms-excel',
                                'application/msexcel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'text/csv',
                                'text/plain',
                                'application/csv',
                                'excel/*'
                            ])
                            ->reactive()
                            ->required()
                            ->columnSpan(1),
                    ])
            ])
        ];
    }

    public function submit()
    {
        $data = $this->form->getState();

        $filePath = storage_path('app/public/' . $data['file']);

        $importData = Excel::toArray([], $filePath);

        $records = [];

        foreach ($importData[0] as $row) {
            if (isset($row[0])) {
                $records[] = $row[0];
            }
        }

        foreach ($records as $record) {
            $simcard = SimCard::where('sim_card_code',$record)->first();
            if($simcard && $simcard->status=='Available'){
                $resellerId = $data['reseller_sim'];
                $existingReseller = $simcard->reseller_id;
                $existingResellerRecord = Reseller::where('id', $existingReseller)->first();
                $newResellerRecord = Reseller::where('id',$resellerId)->first();

                if ($existingReseller != $resellerId) {
                    if ($existingResellerRecord) {
                        if ($this->tenant_id == 'admin2') {
                            if ($existingResellerRecord->tenant_id == 'admin2') {
                                tenancy()->initialize($newResellerRecord->tenant_id);
                                $existingSim = SimCard::where('sim_card_code', $record)->first();
                                if (!$existingSim) {
                                    $simCard = new SimCard();
                                    $simCard->puk_code = rand(100000, 999999);
                                    $simCard->sim_card_code = $record;
                                    $simCard->mobile_number = 'NA';
                                    $simCard->status = 'Available';
                                    $simCard->shipvia_id = 1;
                                    $simCard->reseller_id = 1;
                                    $simCard->company_id = 1;
                                    $simCard->save();
                                }

                                tenancy()->initialize('admin2');
                                SimCard::where('sim_card_code', $record)->delete();

                                $existingSim = SimCard::where('sim_card_code', $record)->first();
                                if (!$existingSim) {
                                    $simCard = new SimCard();
                                    $simCard->puk_code = rand(100000, 999999);
                                    $simCard->sim_card_code = $record;
                                    $simCard->mobile_number = 'NA';
                                    $simCard->status = 'Available';
                                    $simCard->shipvia_id = 1;
                                    $simCard->reseller_id = $newResellerRecord->id;
                                    $simCard->company_id = 1;
                                    $simCard->save();
                                }
                            } else {
                                tenancy()->initialize($existingResellerRecord->tenant_id);
                                SimCard::where('sim_card_code', $record)->delete();

                                tenancy()->initialize($newResellerRecord->tenant_id);
                                $existingSim = SimCard::where('sim_card_code', $record)->first();
                                if (!$existingSim) {
                                    $simCard = new SimCard();
                                    $simCard->puk_code = rand(100000, 999999);
                                    $simCard->sim_card_code = $record;
                                    $simCard->mobile_number = 'NA';
                                    $simCard->status = 'Available';
                                    $simCard->shipvia_id = 1;
                                    $simCard->reseller_id = 1;
                                    $simCard->company_id = 1;
                                    $simCard->save();
                                }

                                tenancy()->initialize('admin2');
                                SimCard::where('sim_card_code', $record)->delete();
                                //add new record
                                $existingsim = SimCard::where('sim_card_code',$record)->first();
                                //add new simcard to new reseller in admin side
                                if(!$existingsim){
                                    $simcard = new SimCard();
                                    $simcard->puk_code = rand(100000, 999999);
                                    $simcard->sim_card_code = $record;
                                    $simcard->mobile_number = 'NA';
                                    $simcard->status = 'Available';
                                    $simcard->shipvia_id = 1;
                                    $simcard->reseller_id = $newResellerRecord->id;
                                    $simcard->company_id = 1;
                                    $simcard->save();
                                }
                            }
                        }
                    }
                } 
                
            }

        }

        return redirect()->route('simcards.index')->with(
            'notification', Notification::make()
            ->title('Success')
            ->body('Success: Bulk Reseller Change Successful.')
            ->status('success')
            ->send()
        );
    }

    public function render()
    {
        return view('livewire.bulkactions.bulk-reseller-change');
    }
}
