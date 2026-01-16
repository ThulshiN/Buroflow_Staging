<?php

namespace App\Http\Livewire\Orders\Complete;

use Livewire\Component;
use Filament\Tables\Concerns\InteractsWithTable;
use App\Models\DataPool;
use App\Models\MobileService;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use App\Models\ServicesLog;

class ViewTraceLog extends Component implements HasTable
{
    use InteractsWithTable;

    public $tenant_id;
    public $order;
    public $service;

    public function render()
    {
        return view('livewire.orders.complete.view-trace-log');
    }


    public function mount(Order $order)
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
            tenancy()->initialize($this->tenant_id);
        }

        $this->order = $order;
        $this->service = $this->order->getService($this->order->order_id);
    }

    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    ];

    protected function getTableQuery(): Builder
    {
        $serviceLogs = ServicesLog::where('order_id',$this->order->order_id)->orderBy('created_at', 'DESC');
        return $serviceLogs;
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('action')->label('Action')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),
            TextColumn::make('octane_order_id')->label('Octane Order ID')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),
            TextColumn::make('notes')->label('Notes')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),
            TextColumn::make('performed_by')->label('Performed By')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),
            TextColumn::make('performed_by_tenant')->label('Performed By Tenant')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),
            TextColumn::make('created_at')->label('Performed At')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->dateTime('D jS M H:i:s')->sortable(),

        ];
    }

}
