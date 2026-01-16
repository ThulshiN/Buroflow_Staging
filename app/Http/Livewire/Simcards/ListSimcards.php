<?php

namespace App\Http\Livewire\Simcards;

use App\Models\SimCard;
use App\Models\User;
use Filament\Tables;
use App\Models\Reseller;
use Filament\Tables\Actions\LinkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\MultiSelectFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use DB;
use App\Models\Tenant;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Table;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Forms\Components;
use Filament\Forms;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Filters\SelectFilter;

class ListSimcards extends Component implements Tables\Contracts\HasTable
{

    use Tables\Concerns\InteractsWithTable;

    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    ];

    public $statusValue = ['terminated','lost_or_stolen','available','allocated'];
	public $tenant_id;

    public function mount(): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }
    }
    protected function getTableQuery(): Builder
    {
        $simcards = SimCard::with('reseller')->orderBy('id', 'desc');
        return $simcards;
    }


    protected function getTableColumns(): array
    {
        return [
            // TextColumn::make('puk_code')->label('PUK Code')
            //     ->extraAttributes(['class' => 'p-px text-sm'])
            //     ->sortable()
            //     ->searchable(),
            TextColumn::make('shipvia_id')->label('Carrier')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->sortable()
            ->getStateUsing( function (SimCard $record){
                if($record->shipvia_id == 1){
                    return 'Telstra';
                }else if($record->shipvia_id == 2){
                    return 'Symbio';
                }else{
                    return 'Burosev';
                }
             })
             ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('sim_card_code')->label('SIM Card #')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('created_at')->label('Entered Date')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->dateTime('Y-m-d H:i:s')
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),
            BadgeColumn::make('status')
                ->sortable()
                ->color(fn (string $state): string => match ($state) {
                    'Terminated' => 'warning',
                    // 'Lost or Stolen' => 'danger',
                    'Available' => 'primary',
                    'Allocated' => 'success',
                })
                ->searchable(isIndividual:true, isGlobal:true),
                // SelectFilter::make('status')
                // ->options([
                //     'unavailable' => 'unavailable',
                //     'damaged' => 'damaged',
                //     'available' => 'available',
                //     'allocated' => 'allocated',
                //     // Add more options as needed
                // ])
                // ->query(function ($query, $statusValue) {
                //     $query->where('status', $statusValue);
                // }),
            TextColumn::make('mobile_number')->label('Service #')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true)
                ->getStateUsing(function (SimCard $record) {
                    $mobileNumber = $record->mobile_number;
    
                    if (is_numeric($mobileNumber) && !str_starts_with($mobileNumber, '0')) {
                        $mobileNumber = '0' . $mobileNumber;
                    }
            
                    return $mobileNumber;
                }),
            // IconColumn::make('port')
            //     ->boolean(),
            TextColumn::make('reseller.reseller_short_name')->label('Reseller')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

        ];
    }

    // protected function getTableFilters(): array
    // {
    //     return [
    //         // MultiSelectFilter::make('currentTeam')->relationship('currentTeam', 'name'),
    //     ];
    // }

    // public function getTableRecordKey(Customer $record): string
    // {
    //     return '';
    // }

    protected function getTableActions(): array
    {
        return [
            Tables\Actions\ActionGroup::make([
                ViewAction::make('SIM Card Details' )
                        ->iconButton()
                        ->icon('gmdi-view-agenda-o')
                        ->modalHeading('View SIM Card Details ')
                        ->modalContent(fn (SimCard $record) => view('livewire.simcards.show',['simcard' => $record])),

                Tables\Actions\Action::make('updateStatus')
                    ->action(function (SimCard $record, array $data): void {
                        $record->status = $data['status'];
                        $record->mobile_number= "N/A";
                        $record->save();
                    })
                    ->form([
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(function (SimCard $record) {
                                $options = [
                                    'Terminated' => 'Terminated',
                                    'Available' => 'Available',
                                    'Allocated' => 'Allocated',
                                ];
                            
                                // If current status is 'Allocated', remove 'Available' from the list
                                if ($record->status === 'Allocated') {
                                    unset($options['Available']);
                                }
                            
                                return $options;
                            })
                            ->required(),
                    ])
                    ->requiresConfirmation()
                    ->modalSubheading(' ')
                    ->color('success')
                    ->icon('heroicon-o-check'),
            Tables\Actions\Action::make('changeReseller')
                ->action(function (SimCard $record, array $data): void {
                    $existing_reseller = $record->reseller_id; // buroserv
                    $new_reseller = $data['reseller_sim']; //aussiecom
                    $existing_reseller_record =Reseller::where('id',$existing_reseller)->first(); //buroserv record
                    $new_reseller_record = Reseller::where('id',$new_reseller)->first(); //aussiecom record

                    if($existing_reseller != $new_reseller){ //buroserv != aussiecom
                        if($this->tenant ='admin2'){
                            if($existing_reseller_record->tenant_id == 'admin2'){ //buroserv to another reseller
                                
                                tenancy()->initialize($new_reseller_record->tenant_id);
                                $existingsim = SimCard::where('sim_card_code',$record->sim_card_code)->first();
                                if(!$existingsim){
                                    $simcard = new SimCard();
                                    $simcard->puk_code = rand(100000, 999999);
                                    $simcard->sim_card_code = $record->sim_card_code;
                                    $simcard->mobile_number = 'NA';
                                    $simcard->status = 'Available';
                                    $simcard->shipvia_id = 1;
                                    $simcard->reseller_id = 1;
                                    $simcard->company_id = 1;
                                    $simcard->save();
                                }

                                tenancy()->initialize('admin2');
                                SimCard::where('sim_card_code', $record->sim_card_code)->delete();
                                //add new record
                                $existingsim = SimCard::where('sim_card_code',$record->sim_card_code)->first();
                                //add new simcard to new reseller in admin side
                                if(!$existingsim){
                                    $simcard = new SimCard();
                                    $simcard->puk_code = rand(100000, 999999);
                                    $simcard->sim_card_code = $record->sim_card_code;
                                    $simcard->mobile_number = 'NA';
                                    $simcard->status = 'Available';
                                    $simcard->shipvia_id = 1;
                                    $simcard->reseller_id = $new_reseller_record->id;
                                    $simcard->company_id = 1;
                                    $simcard->save();
                                }
    							 Notification::make()
                        			->title('Success')
                        			->duration(20000)
                        			->body('Reseller Changed')
                        			->status('success') 
                        			->send();
                            }
                            else if($existing_reseller_record->tenant_id != 'admin2'){ //aussiecom

                                tenancy()->initialize($existing_reseller_record->tenant_id);
                                SimCard::where('sim_card_code', $record->sim_card_code)->delete();
                                
    
                                tenancy()->initialize($new_reseller_record->tenant_id);
                                $existingsim = SimCard::where('sim_card_code',$record->sim_card_code)->first();
                                if(!$existingsim){
                                    $simcard = new SimCard();
                                    $simcard->puk_code = rand(100000, 999999);
                                    $simcard->sim_card_code = $record->sim_card_code;
                                    $simcard->mobile_number = 'NA';
                                    $simcard->status = 'Available';
                                    $simcard->shipvia_id = 1;
                                    $simcard->reseller_id = 1;
                                    $simcard->company_id = 1;
                                    $simcard->save();
                                }

                                tenancy()->initialize('admin2');
                                SimCard::where('sim_card_code', $record->sim_card_code)->delete();
                                //add new record
                                $existingsim = SimCard::where('sim_card_code',$record->sim_card_code)->first();
                                //add new simcard to new reseller in admin side
                                if(!$existingsim){
                                    $simcard = new SimCard();
                                    $simcard->puk_code = rand(100000, 999999);
                                    $simcard->sim_card_code = $record->sim_card_code;
                                    $simcard->mobile_number = 'NA';
                                    $simcard->status = 'Available';
                                    $simcard->shipvia_id = 1;
                                    $simcard->reseller_id = $new_reseller_record->id;
                                    $simcard->company_id = 1;
                                    $simcard->save();
                                }
                            
                            	Notification::make()
                        			->title('Success')
                        			->duration(20000)
                        			->body('Reseller Changed')
                        			->status('success') 
                        			->send();
                            }
                            
    
    
                        }
                    }
                    else{
                        Notification::make()
                        ->title('Error')
                        ->duration(20000)
                        ->body('Error: Old Reseller & New Reseller Are Same')
                        ->status('danger') 
                        ->send();
                    }
                    
                    
                })
            	->hidden(function (SimCard $record) {
			        return $this->tenant_id !== 'admin2' || $record->status !== 'Available';
 			    })
                ->form([
                    Forms\Components\Select::make('reseller_sim')
                        ->label('Reseller')
                        ->getSearchResultsUsing(fn (string $search) =>
                            empty($search)
                            ? Reseller::whereNotNull('reseller_short_name')
                            ->pluck('reseller_short_name','id')
                            : Reseller::whereNotNull('reseller_short_name')
                            ->where('reseller_short_name', 'like', "%{$search}%")
                            ->limit(50)
                            ->pluck('reseller_short_name','id')
                            )
                        ->options(function () {
                            $resellerOption =  Reseller::all()->whereNotNull('reseller_short_name')->pluck('reseller_short_name','id')->toArray();
                            asort($resellerOption);
                            return $resellerOption;
                        })
                        ->required(),
                ])
            	//->hidden($this->tenant_id != 'admin2')
            	->requiresConfirmation()
                ->modalSubheading(' ')
                ->color('success')
                ->icon('heroicon-s-users'),
            ]),
        ];
    }

    public function getTableFilters(): array
    {
        return [
            SelectFilter::make('status')
                ->options([
                    'Terminated' => 'Terminated',
                    // 'Lost or Stolen' => 'Lost or Stolen',
                    'Available' => 'Available',
                    'Allocated' => 'Allocated',
                ]),
        ];
    }

    // public static function infolist(Infolist $infolist): Infolist
    // {
    //     return $infolist
    //         ->schema([
    //             TextEntry::make('order_id'),
    //             TextEntry::make('order_status'),
    //             TextEntry::make('mobile_number'),
    //             // IconEntry::make('is_visible')
    //             //     ->label('Visibility')
    //             //     ->boolean(),
    //             TextEntry::make('updated_at')
    //                 ->dateTime(),
    //         ])
    //         ->columns(1)
    //         ->inlineLabel();
    // }

    public function render()
    {
        return view('livewire.orders.list-table');
    }

}
