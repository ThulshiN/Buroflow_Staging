<?php

namespace App\Http\Livewire\Orders;

use App\Models\Order;
use App\Models\OctaneTraceLog;
use Filament\Tables;
use Filament\Tables\Actions\LinkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use DB;
use Closure;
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
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;

class ListTraceLogs extends Component implements Tables\Contracts\HasTable
{

    use Tables\Concerns\InteractsWithTable;
    protected static string $view = 'resources.views.livewire.orders.show-order';



    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    ];

    public $order_status;
    public $orders;
    public $show_porting=false;
    public $porting = "Yes";
    public $order_date_label = "Date Ordered";

    public function mount()
    {



        // $this->order_status = $order_status;
        // if($this->order_status == 'new-order'){
        //     $this->show_porting=true;
        // }
        // if($this->order_status == 'completed'){
        //     $this->order_date_label = "Order Date";
        // }
        // $this->tableOrderShow($order_status);

    }

    protected function getTableQuery(): Builder
    {
        $orders = OctaneTraceLog::where('order_id','!=',0)
            ->orderBy('id', 'desc');

        return $orders;
    }

    protected function getTableColumns(): array
    {
        return [

            TextColumn::make('order_id')->label('Order ID')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('action_type')->label('Action Type')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),
            TextColumn::make('sim_card_code')->label('SIM #')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),
        	TextColumn::make('created_at')
                ->label('Created At')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual: true, isGlobal: true),
            TextColumn::make('response')->label('Octane Error Response')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(isIndividual:true, isGlobal:true),
        ];
    }

    // protected function getTableFilters(): array
    // {
    //     return [
    //         SelectFilter::make('order_status')
    //         ->options([
    //             'new-order' => 'New order',
    //             'pending' => 'Pending Confirmation',
    //             'order-lodged' => 'Order Lodged',
    //             'rejected' => 'Rejected',
    //             'cancelled' => 'Cancelled',
    //             'completed' => 'Completed',
    //             ]),
    //     ];
    // }

    // public function getTableRecordKey(Customer $record): string
    // {
    //     return '';
    // }

    public function tableOrderShow($status){
        switch ($status) {
            case 'new-order':
                    $this->show_porting = true;
                break;
            case 'order-lodged':
                // Code to execute if $variable equals value2
                break;
            // You can add more cases as needed
            case 'pending':

                break;
            default:
                // Code to execute if $variable doesn't match any case
                $this->show_porting = true;
        }
    }

    protected function mutateFormDataBeforeFill(array $data): array
{
    $data['user_id'] = auth()->id();

    return $data;
}


    protected function getTableActions(): array
    {

        if($this->order_status == "new-order" || $this->order_status == "order-lodged" || $this->order_status == "pending"){
            return [
                // Action::make('order details')
                //     ->iconButton()
                //     ->icon('heroicon-s-plus-circle')
                //     ->url(fn (Order $record): string => route('orders.show', $record)),
                Tables\Actions\ActionGroup::make([
                    ViewAction::make('Order Details' )
                        ->iconButton()
                        ->icon('gmdi-view-agenda-o')
                        ->modalHeading('View Order ')
                        ->modalContent(fn (Order $record) => view('livewire.orders.view-order',['order' => $record])),
                    Tables\Actions\Action::make('Update Details')
                    ->color('primary')
                    ->icon('gmdi-edit')
                    ->url(fn (Order $record): string => route('orders.edit', $record)),

                ]),




               ];
        }else if($this->order_status == "completed"){
            return [
                Tables\Actions\ActionGroup::make([
                    ViewAction::make('Order Details' )
                        ->iconButton()
                        ->icon('gmdi-view-agenda-o')
                        ->modalHeading('View Order ')
                        ->modalContent(fn (Order $record) => view('livewire.orders.view-order',['order' => $record])),


                ]),
            ];
        }else{
            return [];
        }

    }


    public function render()
    {
        return view('livewire.orders.list-table');
    }

}
