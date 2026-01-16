<?php

namespace App\Http\Livewire\Mobileplans;

use App\Models\VendorProduct;
use App\Models\WholesalePackage;
use App\Models\WholesalePackageOption;
use App\Models\User;
use Filament\Tables;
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
use Filament\Tables\Columns\BadgeColumn;
use Carbon\Carbon;

class ListWholeSalePlans extends Component implements Tables\Contracts\HasTable
{

    use Tables\Concerns\InteractsWithTable;

    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    ];


    protected function getTableQuery(): Builder
    {
        $wholesale_package_options = WholesalePackageOption::with('vendorproduct')->with('wholesalepackage');
        return $wholesale_package_options;
    }

    // public function getTableRecordKey(Customer $record): string
    // {
    //     return uniqid();
    // }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('vendorproduct.vendor_product_code')->label('Vendor Code')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->getStateUsing( function (WholesalePackageOption $record){
                    $vendor_product = $record->getVendor($record->vendor_inventory_id);
                    if($vendor_product != null){
                        return $vendor_product->vendor_product_code;
                    }else{
                        return "no vendor product code";
                    }

                 })
        		->hidden(tenant()->id != 'admin2')
        		->searchable(isIndividual:true, isGlobal:true),
                //->searchable(),
            TextColumn::make('vendorproduct.vendor_product_name')->label('Vendor Plan Name')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->wrap()
                ->getStateUsing( function (WholesalePackageOption $record){
                    $vendor_product = $record->getVendor($record->vendor_inventory_id);
                    if($vendor_product != null){
                        return $vendor_product->vendor_product_name;
                    }else{
                        return "no vendor product code";
                    }

                 })
        		->hidden(tenant()->id != 'admin2')
                ->searchable(isIndividual:true, isGlobal:true),  
            TextColumn::make('wholesalepackage.wholesale_package_name')->label('Package Name')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->wrap()
                // ->getStateUsing( function (WholesalePackageOption $record){
                //     $reseller = $record->wholesalepackage->getReseller($record->wholesalepackage->reseller_id);
                //     if($reseller != null){
                //         return $reseller->reseller_name;
                //     }else{
                //         return "no vendor product code";
                //     }

                //  })
                ->searchable(isIndividual:true, isGlobal:true),  
                TextColumn::make('wholesale_package_option_name')->label('Package Option Name')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->wrap()
                // ->getStateUsing( function (WholesalePackageOption $record){
                //     $reseller = $record->wholesalepackage->getReseller($record->wholesalepackage->reseller_id);
                //     if($reseller != null){
                //         return $reseller->reseller_name;
                //     }else{
                //         return "no vendor product code";
                //     }

                //  })
                ->searchable(isIndividual:true, isGlobal:true), 
            TextColumn::make('wholesalepackage.reseller_id')->label('Reseller ID')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->wrap()
                ->getStateUsing( function (WholesalePackageOption $record){
                    $reseller = $record->getReseller($record->wholesale_package_id);
                    if($reseller != null){
                        return $reseller->id;
                    }else{
                        return "no reseller";
                    }

                 })
        		->hidden(tenant()->id != 'admin2')
                ->searchable(isIndividual:true, isGlobal:true), 
            TextColumn::make('reseller_name')->label('Reseller Name')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->wrap()
                ->getStateUsing( function (WholesalePackageOption $record){
                    $reseller = $record->getReseller($record->wholesale_package_id);
                    if($reseller != null){
                        return $reseller->reseller_name;
                    }else{
                        return "no reseller";
                    }

                 })
        		->hidden(tenant()->id != 'admin2')
                ->searchable(isIndividual:true, isGlobal:true,
                 query: function ($query, $search) {
                     $query->whereHas('wholesalepackage', function ($query) use ($search) {
                         $query->join('resellers','wholesale_packages.reseller_id','=','resellers.id')
                         	   ->where('resellers.reseller_name', 'like', "%{$search}%");
                     });
                   }),
            // IconColumn::make('prepaid')
            //     ->boolean()
            //     ->getStateUsing( function (WholesalePackageOption $record){

            //         return 0;

            //      }),
            // TextColumn::make('package_type')->label('Plan Type')
            //     ->extraAttributes(['class' => 'p-px text-sm'])
            //     ->sortable()
            //     ->getStateUsing( function (WholesalePackageOption $record){

            //         return 'wholesale';

            //      }),
            // BadgeColumn::make('status')
            //     ->label('Status')
            //     ->color(fn (string $state): string => match ($state) {
            //         'active' => 'success',
            //         'diactive' => 'danger'
            //     }),
            TextColumn::make('vendorproduct.datapool')
                ->label('Data Pool')
                ->getStateUsing( function (WholesalePackageOption $record){
                    $vendor_product = $record->getVendor($record->vendor_inventory_id);
                    if($vendor_product != null && $vendor_product->datapool){
                        return "YES";
                    }else{
                        return "NO";
                    }

                })
         		->searchable(isIndividual:true, isGlobal:true),
    			
        		TextColumn::make('created_at')->label('Created')
    				->extraAttributes(['class' => 'p-px text-sm'])
    				->dateTime('Y-m-d H:i:s')->sortable()
    				->searchable(isIndividual:true, isGlobal:true),  
        ];
    }

    protected function getTableFilters(): array
    {
        return [
            // MultiSelectFilter::make('currentTeam')->relationship('currentTeam', 'name'),
        ];
    }

    // public function getTableRecordKey(Customer $record): string
    // {
    //     return '';
    // }

    // protected function getTableActions(): array
    // {
    //     return [
    //         Tables\Actions\ActionGroup::make([
    //             // Tables\Actions\ViewAction::make(),
    //             Action::make('Plan Details')
    //                 ->iconButton()
    //                 ->icon('gmdi-view-agenda-o')
    //                 ->url(fn ($record) => "javascript:openViewRecordModal({$record->id})"),
    //                 // ->url(fn (Order $record): string => route('orders.show', $record)),

    //             // Tables\Actions\Action::make('Update Details')
    //             // ->color('primary')
    //             // ->icon('gmdi-edit')
    //             // ->url(fn (VendorProduct $record): string => route('orders.edit', $record)),
    //         ])
    //     ];
    // }

    public function render()
    {
        return view('livewire.mobileplans.list-table');
    }

}
