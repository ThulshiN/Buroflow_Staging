<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Actions\Action;
use App\Models\Reseller;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Filament\Forms\Components\DateTimePicker;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use DateTime;
use App\Models\QntrlCard;
use App\Models\SuperloopOrder;
use App\Models\NBNOrderActionLogs;
use Filament\Tables\Actions\ActionGroup;
use App\Models\OrderDetails;


class OrdersList extends Component implements Tables\Contracts\HasTable
{
    use Tables\Concerns\InteractsWithTable;

	protected $queryString = [
    	'tableFilters',
    	'tableSortColumn',
    	'tableSortDirection',
    	'tableSearchQuery' => ['except' => ''],
    	'tableColumnSearchQueries' => ['except' => []],
	];

    public string $orderType = 'new';
    public $tenant;

    public function mount(string $type = 'new')
    {
        $this->tenant = tenant();
        $this->orderType = in_array($type, ['new', 'transfer']) ? $type : 'new';
    }

    protected function getTableQuery(): Builder
    {
        $orderTypeMap = [
            'new' => 'New Order',
            'transfer' => 'Transfer Order',
        ];

        $dbOrderType = $orderTypeMap[$this->orderType] ?? 'New Order';

        if ($this->tenant->id == 'admin2') {
            return OrderDetails::on('mysql')
                ->where('order_type', $dbOrderType)
                ->orderByDesc('created_date');
        } else {
            $reseller = Reseller::find(1);
            $reseller_id = $reseller->reseller_id ?? null;

            return OrderDetails::on('mysql')
                ->where('order_type', $dbOrderType)
                ->where('reseller_id', $reseller_id)
                ->orderByDesc('created_date');
        }
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('reference')
                ->label('Reference')
        		->url(function (OrderDetails $record) {
                	return route('show.nbn-order', $record->id);
                })
                ->sortable()
                ->searchable(),

            TextColumn::make('reseller')
                ->label('Reseller')
                ->sortable()
                ->searchable(),

            BadgeColumn::make('order_status')
                ->label('Order Status')
                ->color(fn ($state) => match($state) {
                    'Completed' => 'success',
                    'Order Submitted' => 'warning',
                    'Cancelled' => 'danger',
                    default => 'primary',
                })
                ->sortable()
                ->searchable(),

            TextColumn::make('order_stage')
                ->label('Order Stage')
                ->sortable()
                ->searchable(),

            TextColumn::make('loc_id')
                ->label('LOC ID')
                ->sortable()
                ->searchable(),

            TextColumn::make('address')
                ->label('Address')
                ->wrap()
                ->sortable()
                ->searchable(),

            TextColumn::make('ip_address')
                ->label('IP Address')
                ->wrap()
                ->sortable()
                ->searchable(),

            TextColumn::make('created_date')
                ->label('Created Date')
                ->dateTime('d-m-Y H:i')
                ->sortable(),

            TextColumn::make('schedule_date')
                ->label('Schedule Date')
                ->dateTime('d-m-Y H:i')
                ->sortable(),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            Tables\Actions\Action::make('view')
                ->label('Show')
                ->button()
                ->url(function (OrderDetails $record) {
                        return route('show.nbn-order', $record->id);
                    })
                ->openUrlInNewTab(),
        ];
    }
    public function render()
    {
        return view('livewire.superloop.orders-list', [
                'header' => ucfirst($this->orderType) . ' NBN Orders',
        ]);
    }

}
