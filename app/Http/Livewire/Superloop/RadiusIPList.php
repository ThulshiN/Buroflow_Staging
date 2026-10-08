<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use App\Models\RadiusIP;

class RadiusIPList extends Component implements HasTable
{
    use InteractsWithTable;

    protected function getTableQuery(): Builder
    {
        return RadiusIP::on('mysql')
            ->orderByDesc('created_at');
    }

    protected function getTableColumns(): array
    {
        return [

            BadgeColumn::make('ip_address')
                ->label('IP Address')
                ->color('primary')
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('buroflow_reference')
                ->label('Buroflow Reference')
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),

            BadgeColumn::make('service_type')
                ->label('Service Type')
                ->getStateUsing(function ($record) {
                    return $record->ipoe == 1 ? 'IPOE' :
                        ($record->pppoe == 1 ? 'PPPOE' : 'N/A');
                })
                ->colors([
                    'success' => 'IPOE',
                    'primary' => 'PPPOE',
                    'secondary' => 'N/A',
                ])
                ->sortable()
        		->searchable(isIndividual:true, isGlobal:true,
                	query: function ($query, $search) {
                    $query->where(function ($q) use ($search) {
                        if (strtoupper($search) === 'IPOE') {
                            $q->where('ipoe', 1);
                        } elseif (strtoupper($search) === 'PPPOE') {
                            $q->where('pppoe', 1);
                        }
                    });
                }),

            BadgeColumn::make('status')
                ->label('Status')
        		->getStateUsing(function ($record) {
                	if($record->buroflow_reference == '' && $record->status ==null)
                    {
                    	$status = 'Available';
                    }elseif($record->buroflow_reference != ''){
                    	$status = 'Assigned';
                    }elseif($record->status =='Reserved' && $record->buroflow_reference == ''){
                    	$status = 'Reserved';
                    }
                    return $status;
                })
                ->color(fn ($state) => match($state) {
                    'Available' => 'success',
                    'Assigned' => 'warning',
                    'Reserved' => 'danger',
                    default => 'secondary',
                })
                ->sortable()
                ->searchable(
                    isIndividual: true,
                    isGlobal: true,
                    query: function ($query, $search) {
                        $search = strtolower(trim($search));

                        $query->where(function ($q) use ($search) {

                            if (str_contains($search, 'avail')) {
                                $q->where(function ($q) {
                                    $q->where('buroflow_reference', '')
                                    	->where('status',null);
                                });
                            }

                            if (str_contains($search, 'assign')) {
                            	$q->where(function ($q) {
                                    $q->where('buroflow_reference', '!=', '');
                                });
                            }

                            if (str_contains($search, 'reserv')) {
                                $q->where(function ($q) {
                                    $q->where('buroflow_reference', '')
                                    	->where('status','Reserved');
                                });
                            }
                        });
                    }
                ),

            TextColumn::make('created_at')
                ->label('Created At')
                ->dateTime('Y-m-d H:i:s')
                ->sortable()
        		->searchable(isIndividual:true, isGlobal:true),

            TextColumn::make('updated_at')
                ->label('Updated At')
                ->dateTime('Y-m-d H:i:s')
                ->sortable()
        		->searchable(isIndividual:true, isGlobal:true),
        ];
    }

    public function render()
    {
        return view('livewire.superloop.radius-i-p-list');
    }
}
