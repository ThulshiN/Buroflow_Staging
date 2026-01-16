<?php

namespace App\Http\Livewire\Orders\Complete;

use Livewire\Component;
use Filament\Forms\Components;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Http\Integrations\APIHub\Requests\SuperloopLocationQualificationRequest;
use App\Models\Tenant;
use App\Models\Order;
use App\Models\CustomerAddress;
use App\Models\Customer;
use Redirect;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use App\Http\Controllers\CustomerController;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use App\Models\User;
use Filament\Tables;
use Filament\Tables\Actions\LinkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use DB;
use Closure;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Table;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Actions\ViewAction;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Forms\Components\Textarea;

class ViewAddressDetails extends Component implements HasForms
{
    use InteractsWithForms;
    public $order;
    public $service;

    public function mount(Order $order)
    {
        $this->order = $order;
        $this->service = $this->order->getService($this->order->order_id);
        $vendor_product = $order->getVendorProduct($order);


        // $customer_billing_addresses = CustomerAddress::where('customer_id',$order->customer_id)->where('is_billing',1)->first();
        // $customer_delivery_addresses = CustomerAddress::where('customer_id',$order->customer_id)->where('is_delivery',1)->first();

        $this->form->fill([
            'billing_address' => isset($this->order->end_user_billing_address) ? $this->order->end_user_billing_address: "Billing address not provided",
            'delivery_address' => isset($this->service->service_address_line_1) ?$this->service->service_address_line_1." ".$this->service->service_address_line_2." ".$this->service->city." ".$this->service->state." ".$this->service->postal_code : "Delivery Address not provided",
        ]);
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make('Address Details')
                // ->color("primary")
                ->icon('gmdi-location-city-o')
                // ->description('upload your SIM cards csv sheet here')
                // ->columns(2)

                ->schema([


                    Grid::make(1)
                    ->schema([
                        Forms\Components\Textarea::make('billing_address')
                        ->label("Billing Address")
                        ->disabled()
                        ->rows(3)
                        ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                        ->columnSpan(1),
                        Forms\Components\Textarea::make('delivery_address')
                        ->label("Delivery Address")
                        ->disabled()
                        ->rows(3)
                        ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                        ->columnSpan(1),
                    ]),

                    ])
        ];
    }




    public function render()
    {
        return view('livewire.orders.complete.view-address-details',[
            'order' => $this->order
        ]);
    }



}
