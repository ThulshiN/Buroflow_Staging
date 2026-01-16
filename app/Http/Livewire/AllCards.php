<?php

namespace App\Http\Livewire;

use App\Models\QntrlOrder;
use App\Models\Reseller;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Columns\TextColumn;
use Livewire\Component;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use PhpParser\Node\Stmt\Label;

class AllCards extends Component implements HasTable
{
    use InteractsWithTable;

    protected function getTableQuery(): Builder
    {
        $tenant = tenant();
        $reseller = Reseller::find(1);
        
        $query = QntrlOrder::query()->orderBy('card_no', 'desc');

        if ($tenant->id !== 'admin2') {
            // For non-admin tenants, filter by the tenant's reseller_id
            $query->where('reseller_id', $reseller->reseller_id);
        }

        return $query;
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('card_no')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->label('Number')
            // ->description('NT-', 'above')
            ->grow(false)
            ->sortable()
            ->searchable(),
            TextColumn::make('card_id')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->label('Card ID')
            ->grow(false)
            ->sortable()
            ->searchable()
            ->toggleable(),
            TextColumn::make('buroflow_reference')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->label('Reference')
            ->searchable(),
            TextColumn::make('reseller')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->label('Reseller')
            ->wrap()
            ->searchable(),
            TextColumn::make('duedate')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->label('Delivery Date')
            ->wrap()
            ->sortable(),
            TextColumn::make('order_status')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->label('Order Status')
            ->wrap()
            ->enum([
                '31914000000046147' => 'Submitted',
                '31914000000046148' => 'Awaiting Transfer',
                '31914000000046149' => 'Transfer Completed',
                '31914000000046150' => 'Cancelled',
                '31914000000046151' => 'Error',
                '31914000000046152' => 'Closed',
            	'31914000009803403' => 'Terminated',
            	'31914000010021054' => 'Awaiting Order Submission',
     			'31914000010021065' => 'Order Submitted',
            ]),
            TextColumn::make('stage')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->label('Order Stage')
            ->wrap(),
            TextColumn::make('location_id')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->label('LOC ID')
            ->searchable(),
            TextColumn::make('addresses')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->label('Site Address')
            ->formatStateUsing(function ($record) {
                $unitNumber = $record->unit ?? '';
                $streetNumber = $record->street_number ?? '';
                $streetName = $record->street_name ?? '';
                $suburb = $record->suburb ?? '';
                $state = $record->state ?? '';
                $postCode = $record->post_code ?? '';

                return new HtmlString("{$unitNumber} {$streetNumber} {$streetName} <br> {$suburb}, {$state} {$postCode}");
            })
            ->searchable(),
            TextColumn::make('aapt_service')
            ->extraAttributes(['class' => 'p-px text-sm'])
            ->label('Service ID')
            ->searchable()
            ->sortable(),
        ];
    }

    protected function getTableFilters(): array
    {
        return [
            // ...
        ];
    }

    protected function getTableActions(): array
    {
        return [
            Action ::make('Show Details')
                ->url(
                    fn (QntrlOrder $record): string => route(
                        'qntrl.show',
                        ['id' => $record->card_id]
                    )
                )
                ->color('success')
                ->button()
                ->icon('heroicon-s-plus')
        ];
    }

    protected function getTableBulkActions(): array
    {
        return [
            // ...
        ];
    }

    protected function getDefaultTableSortColumn(): ?string
    {
        return 'card_no';
    }

    protected function getDefaultTableSortDirection(): ?string
    {
        return 'desc';
    }

    public function isTableSearchable(): bool
    {
        return true;
    }

    public function render(): View
    {
        return view('livewire.all-cards');
    }
}