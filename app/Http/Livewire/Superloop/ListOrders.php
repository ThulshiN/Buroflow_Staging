<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Illuminate\Database\Eloquent\Builder;
use App\Models\NbnOrder;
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

class ListOrders extends Component implements Tables\Contracts\HasTable
{
    use Tables\Concerns\InteractsWithTable;

    public string $orderType = 'new';
    public $tenant;

    public function mount(string $type = 'new')
    {
        $this->tenant = tenant();
        $this->orderType = in_array($type, ['new', 'transfer']) ? $type : 'new';
    }

    protected function getTableQuery(): Builder
    {
        if ($this->tenant->id == 'admin2') {
            return NbnOrder::on('mysql')
                ->where('order_type', $this->orderType)
                ->orderByDesc('created_date');
        } else {        	
        	$reseller = Reseller::find(1);     	
        	$reseller_id = $reseller->reseller_id;

            return NbnOrder::on('mysql')
                ->where('order_type', $this->orderType)
                ->where('reseller_id', $reseller_id ?? null)
                ->orderByDesc('created_date');
        }
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('reference')
                ->label('Reference')
                ->sortable()
                ->searchable(),

            TextColumn::make('card_id')
                ->label('Card ID')
                ->sortable()
                ->searchable(),

            TextColumn::make('reseller')
                ->label('Reseller')
                ->sortable()
                ->searchable(),

            BadgeColumn::make('card_stage')
                ->label('Card Stage')
                ->color(fn ($state) => match($state) {
                    'Pending' => 'warning',
                    'Active' => 'success',
                    'Cancelled' => 'danger',
                    default => 'secondary',
                })
                ->sortable()
                ->searchable(),

            BadgeColumn::make('order_status')
                ->label('Order Status')
                ->color(fn ($state) => match($state) {
                    'completed' => 'success',
                    'pending' => 'warning',
                    'cancelled' => 'danger',
                    default => 'primary',
                })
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
                ->url(function (NbnOrder $record) {
                        return route('superloop.show-nbn-order', $record->card_id);
                    })
                ->openUrlInNewTab(),
        ];
    }

	private function logOrderAction(NbnOrder $order, string $action)
	{
    	NBNOrderActionLogs::on('mysql')->create([
        	'buroflow_reference' => $order->reference,
        	'order_id'           => $order->id,
        	'service_type'       => $order->order_type ?? 'nbn',
        	'action'             => $action,
        	'triggered_user'     => Auth::user()->name ?? 'system',
        	'tenant'             => tenant()?->id,
    	]);
	}
	public function render()
	{
    	return view('livewire.superloop.list-orders', [
        	'header' => ucfirst($this->orderType) . ' NBN Orders',
    	]);
	}

}
