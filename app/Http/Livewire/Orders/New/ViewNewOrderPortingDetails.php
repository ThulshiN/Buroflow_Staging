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
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\Placeholder;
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
use Carbon\Carbon;
class ViewNewOrderPortingDetails extends Component implements HasForms
{
    use InteractsWithForms;
    public $order;
    public $service;
    public $show_porting= true;

    public function mount(Order $order)
    {
        $this->order = $order;
        // // $this->service = $this->order->getService($this->order->order_id);
        // $vendor_product = $order->getVendorProduct($order);
        // $ws_plan = $order->getWholesalePlanWithService($this->order->wholesale_package_id);
        // $ws_plan_option = $order->getWholesaleOptionWithService($this->order->wholesale_package_option_id);
        // $retail_plan = $order->getRetailPlanWithService($this->order->retail_package_id);
        // $retail_plan_option = $order->getRetailOptionWithService($this->order->retail_package_option_id);


        // $customer_billing_addresses = CustomerAddress::where('customer_id',$order->customer_id)->where('is_billing',1)->first();
        // $customer_delivery_addresses = CustomerAddress::where('customer_id',$order->customer_id)->where('is_delivery',1)->first();

        if($this->order->portingdetails == null){
            $this->show_porting = false;
        }else{
            $this->show_porting = true;
        }

        $mobileNumber = isset($this->order->portingdetails->mobile_number) ? $this->order->portingdetails->mobile_number : "";
        // Check if mobile number doesn't start with '0', then prepend '0' to it
        if (!empty($mobileNumber) && substr($mobileNumber, 0, 1) !== '0') {
            $mobileNumber = '0' . $mobileNumber;
        }

        $this->form->fill([
            'mobile_number' => $mobileNumber,
            'loosing_carrier' =>isset($this->order->portingdetails->loosing_carrier) ? $this->order->portingdetails->loosing_carrier : "",
            'loosing_carrier_account' => isset($this->order->portingdetails->loosing_carrier_account) ? $this->order->portingdetails->loosing_carrier_account : "",
            'date_of_birth' => isset($this->order->portingdetails->date_of_birth) ? Carbon::parse($this->order->portingdetails->date_of_birth)->format("d-m-Y") : "",
        ]);
    }

    protected function getFormSchema(): array
    {
        return [

                Section::make('Porting Details')
                        // ->color("primary")
                        ->icon('heroicon-s-phone')
                        // ->description('upload your SIM cards csv sheet here')
                        // ->columns(2)

                        ->schema([

                            Grid::make(1)
                            ->hidden(fn (Closure $get): bool => $get('show_porting') == false)

                            ->schema([

                                Forms\Components\TextInput::make('mobile_number')
                                    ->label("Mobile Number")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('loosing_carrier')
                                    ->label("Losing Carrier")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('loosing_carrier_account')
                                    ->label("Losing Carrier Account")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1),
                                Forms\Components\TextInput::make('date_of_birth')
                                    ->label("DOB of End User")
                                    ->disabled()
                                    ->extraAttributes(['class' => 'bg-gray-200 text-black-500 font-bold'])
                                    ->columnSpan(1),
                            ]),

                            Grid::make(1)
                            ->hidden(fn (Closure $get): bool => $get('show_porting') == true)

                            ->schema([

                                Placeholder::make('')
                                ->content(new HtmlString('<div style="background-color: black; padding: 20px; color: white;">
                                <h1><b>Not Porting</b></h1>

                            </div>'))
                            ]),
                        ]),
        ];
    }




    public function render()
    {
        return view('livewire.orders.new.view-new-order-porting-details',[
            'order' => $this->order
        ]);
    }



}
