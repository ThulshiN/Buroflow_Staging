<?php

namespace App\Http\Livewire\Orders\New;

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

class ViewNewOrderAddressDetails extends Component implements HasForms
{
    use InteractsWithForms;
    public $order;
    public $service;

    public function mount(Order $order)
    {
        $this->order = $order;
        // $this->service = $this->order->getService($this->order->order_id);
        $vendor_product = $order->getVendorProduct($order);
        $ws_plan = $order->getWholesalePlanWithService($this->order->wholesale_package_id);
        $ws_plan_option = $order->getWholesaleOptionWithService($this->order->wholesale_package_option_id);
        $retail_plan = $order->getRetailPlanWithService($this->order->retail_package_id);
        $retail_plan_option = $order->getRetailOptionWithService($this->order->retail_package_option_id);


        // $customer_billing_addresses = CustomerAddress::where('customer_id',$order->customer_id)->where('is_billing',1)->first();
        // $customer_delivery_addresses = CustomerAddress::where('customer_id',$order->customer_id)->where('is_delivery',1)->first();

        $this->form->fill([
            'billing_address' => isset($this->order->end_user_billing_address) ? $this->order->end_user_billing_address: "Billing address not provided",
            'delivery_address' => isset($this->order->end_user_address_line_one) ?$this->order->end_user_address_line_one." ".$this->order->end_user_address_line_two." ".$this->order->city." ".$this->order->state." ".$this->order->postal_code : "Delivery Address not provided",
            'vendor_plan' => isset($vendor_product) ? $vendor_product->vendor_product_name : "not seleted",
            'wholesale_package' => isset($ws_plan) ? $ws_plan : "not seleted",
            'wholesale_package_option' => isset($ws_plan_option) ? $ws_plan_option : "not seleted",
            'retail_package' => isset($retail_plan) ? $retail_plan : "not seleted",
            'retail_package_option' => isset($retail_plan_option) ? $retail_plan_option : "not seleted",
        	'retails_discount_mrc_dollar' => $this->order->retails_discount_mrc_dollar,
        	'retails_discount_mrc_precentage' => $this->order->retails_discount_mrc_precentage,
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

                ]),
                Section::make('Plan Details')
                        // ->color("primary")
                        ->icon('heroicon-s-phone')
                        // ->description('upload your SIM cards csv sheet here')
                        // ->columns(2)

                        ->schema([

                            Grid::make(1)
                            ->schema([

                                Forms\Components\TextInput::make('vendor_plan')
                                    ->label("Vendor Plan")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1)
                            		->hidden(tenant()->id != 'admin2'),
                                Forms\Components\TextInput::make('wholesale_package')
                                    ->label("Wholesale Package")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('wholesale_package_option')
                                    ->label("Wholesale Package Option")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('retail_package')
                                    ->label("Retail Package")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('retail_package_option')
                                    ->label("Retail Package Option")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1),
                        		Forms\Components\TextInput::make('retails_discount_mrc_dollar')
                                    ->label("Retail Override Price $")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1)
                            		->hidden(function () {
                            			$order = Order::select('retails_discount_mrc_dollar')
                                    		->where('order_id', $this->order->order_id)
                                    		->first();
                             			return $order->retails_discount_mrc_dollar <= 0;
                         			}),
                        		Forms\Components\TextInput::make('retails_discount_mrc_precentage')
                                    ->label("Retail Override Price %")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1)
                            		->hidden(function () {
                            			$order = Order::select('retails_discount_mrc_precentage')
                                    		->where('order_id', $this->order->order_id)
                                    		->first();
                             			return $order->retails_discount_mrc_precentage <= 0;
                         			}),
                                ])
                            ]),
        ];
    }




    public function render()
    {
        return view('livewire.orders.new.view-new-order-details',[
            'order' => $this->order
        ]);
    }



}
