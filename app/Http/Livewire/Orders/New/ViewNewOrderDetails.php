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

class ViewNewOrderDetails extends Component implements HasForms
{
    use InteractsWithForms;
    public $order;
    public $service;

    public function mount(Order $order)
    {
        $this->order = $order;
        // $this->service = $this->order->getService($this->order->order_id);
        $vendor_product = $order->getVendorProduct($this->order);
        $user_details = $order->user($order->created_by_id);
        if( $user_details != null){
            $order_by = $user_details->name;
        }else{
            $order_by ="";
        }

        // $cost_centre = $this->service->getCostCentre($this->order->order_id);
        $ws_plan = $order->getWholesalePlanWithService($this->order->wholesale_package_id);
        $ws_plan_option = $order->getWholesaleOptionWithService($this->order->wholesale_package_option_id);
        $retail_plan = $order->getRetailPlanWithService($this->order->retail_package_id);
        $retail_plan_option = $order->getRetailOptionWithService($this->order->retail_package_option_id);




        $this->form->fill([
            'order_id' => $this->order->order_id,
            'order_status' => 'new-order',
            'ordered_by' => ucfirst($order->order_by_user),
            'order_contact' => $order->reseller->reseller_email_address,
            'order_date' => $this->order->created_at,
            'cost_centre' => isset($order->cost_centre_name) ? $order->cost_centre_name : "",
            'credit_control_plan_name' => isset($order->credit_control_plan_name) ? $order->credit_control_plan_name : "",
            'end_user_name' => $this->order->end_user_name,
            'port' => isset($order->portingdetails) ? "YES" : "NO",
            'end_user_email' => $this->order->end_user_email,
            'end_user_birthday' => $this->order->end_user_date_of_birth,
            'end_user_address' => $this->order->end_user_address_line_one." ".$this->order->end_user_address_line_two." ".$this->order->city." ".$this->order->state." ".$this->order->postal_code,
            'vendor_plan' => isset($vendor_product) ? $vendor_product->vendor_product_name : "not seleted",
            'wholesale_package' => isset($ws_plan) ? $ws_plan : "not seleted",
            'wholesale_package_option' => isset($ws_plan_option) ? $ws_plan_option : "not seleted",
            'retail_package' => isset($retail_plan) ? $retail_plan : "not seleted",
            'retail_package_option' => isset($retail_plan_option) ? $retail_plan_option : "not seleted",

        ]);
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make('Order Details')
                // ->color("primary")
                ->icon('gmdi-info')
                // ->description('upload your SIM cards csv sheet here')
                // ->columns(2)

                ->schema([


                    Grid::make(2)
                    ->schema([
                        Forms\Components\TextInput::make('order_status')
                            ->label("Status")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-green-500 font-bold '])
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('order_id')
                            ->label("Order ID")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),

                    ]),
                    Grid::make(1)
                    ->schema([
                        Forms\Components\TextInput::make('ordered_by')
                            ->label("Ordered By")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold text-2xl'])
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('order_contact')
                            ->label("Order Contact")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),
                        Forms\Components\DatePicker::make('order_date')
                            ->label("Date Ordered")
                            ->disabled()
                            ->displayFormat('d-m-Y')
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('cost_centre')
                            ->label("Cost Centre")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('credit_control_plan_name')
                            ->label("Credit Control Plan")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('port')
                            ->label("Port")
                            ->disabled()
                            ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                            ->columnSpan(1),
                    ])
                    ]),
                    Section::make('End User Details')
                    // ->color("primary")
                    ->icon('ri-user-3-fill')
                    // ->description('upload your SIM cards csv sheet here')
                    // ->columns(2)

                    ->schema([

                        Grid::make(1)
                        ->schema([

                            Forms\Components\TextInput::make('end_user_name')
                                ->label("Name")
                                ->disabled()
                                ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                ->columnSpan(1),
                            Forms\Components\TextInput::make('end_user_email')
                                ->label("Email")
                                ->disabled()
                                ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                ->columnSpan(1),
                            Forms\Components\DatePicker::make('end_user_birthday')
                                ->label("DOB")
                                ->disabled()
                                ->displayFormat('d-m-Y')
                                ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                ->columnSpan(1),
                            Forms\Components\Textarea::make('end_user_address')
                                ->label("Address")
                                ->disabled()
                                ->rows(3)
                                ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                ->columnSpan(1),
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
