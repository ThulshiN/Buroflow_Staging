<?php

namespace App\Http\Livewire\Mobileplans;

use Livewire\Component;
use Livewire\WithFileUploads;
use Filament\Forms\Components;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Http\Integrations\APIHub\Requests\SuperloopLocationQualificationRequest;
use App\Models\Tenant;
use App\Models\User;
use Redirect;
use Closure;
use Filament\Forms\Components\Tabs;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use App\Http\Controllers\MobileplanController;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\FileUpload;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\SimcardImport;
use App\Models\Reseller;
use Filament\Forms\Components\Radio;
use Auth;
use App\Models\MobilePlans;
use App\Models\VendorProduct;
use App\Models\ResellerWholesalePackage;
use App\Models\RetailPackage;
use App\Models\WholesalePackage;
use App\Models\RetailPackageOption;
use App\Models\WholesalePackageOption;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Fieldset;

class Create extends Component implements HasForms
{
    use InteractsWithForms;
    use WithFileUploads;

    public $plan_name;
    public $plan_code;
    public $is_data_pool;
    public $is_prepaid;
    public $is_auto_topup;
    public $plan_type='wholesale';
    public $package_name;
    public $package_code;
    public $package_option;
    public $vendor_product_option_code;
    public $package_option_code;
    public $package_option_price;
    public $usage_type;
    public $reseller_id;
    public $reseller_ids;
    public $show_single_reseler_dropdown=false;
    public $show_multiple_reseler_dropdown=true;
    public $show_packages=true;
    public $package_mrc;
    public $reseller_is_required = true;
    public $show_vendor_inputs=false;
    public $show_select_vendor_product_name=true;
    public $show_selected_plan_code=false;
    public $existing_package_id;
    public $existing_or_new_package="existing";
    public $show_new_package=false;
    public $package_id;
    public $show_only_retail_packages=false;
    public $show_vendor_datapool_inputs=false;
    public $is_wholesale_data_pool;
    public $show_only_datapool_wholesale=true;
    public $remaining_option_count=9;
    public $show_options_packages=false;
    public $status=true;
    public $included_data;
    public $vendor_id="symbio";
    public $vendor_product_name_label;
    public $vendor_product_id_label;
    // public $options_product_codes = [];

    public function mount(): void
    {
        // dd(Auth::user()->tenant_role);
        $this->vendor_id = "symbio";
        $this->form->fill([
            'vendor_id' => "symbio",
        ]);
    }

    public function onPlanTypeChange($state)
    {
        if($state != null && $state == 'wholesale'){
            $this->show_multiple_reseler_dropdown = true;
            $this->show_single_reseler_dropdown = false;
            $this->show_packages = true;
            $this->show_vendor_inputs = false;
            $this->show_select_vendor_product_name = true;
            $this->reseller_is_required = true;
            $this->show_only_retail_packages=false;
            $this->show_only_datapool_wholesale=true;
        }else if(($state != null && $state == 'vendor') || ($state != null && $state == 'vendordatapool')){
            $this->show_multiple_reseler_dropdown = false;
            $this->show_vendor_inputs = true;
            $this->show_select_vendor_product_name = false;
            $this->show_packages = false;
            $this->reseller_is_required = false;
            $this->show_options_packages=false;
            $this->show_only_retail_packages=false;
            $this->show_only_datapool_wholesale=false;
            if( $state === 'vendordatapool'){
                $this->show_vendor_datapool_inputs = true;
            }else{

                $this->show_vendor_datapool_inputs = false;
            }


        }
        else{
            $this->show_multiple_reseler_dropdown = false;
            $this->show_single_reseler_dropdown = true;
            $this->show_packages = true;
            $this->show_vendor_inputs = false;
            $this->show_select_vendor_product_name = true;
            $this->reseller_is_required = true;
            $this->show_only_retail_packages=true;
            $this->show_only_datapool_wholesale=false;
        }
    }

    public function onExistingOrNewPackage($state)
    {
        if($state != null){
            if($state == "new"){
                $this->show_new_package = true;
                $this->show_options_packages = true;
            }else{
                $this->show_new_package = false;
            }
        }else{
            $this->show_new_package = false;
        }
    }

    public function onWholesalePlanSelectChange($state){
        $options = WholesalePackageOption::where('wholesale_package_id',$state)->count();
        if($options == 9){
            Notification::make()
            ->title('Warinig')
            ->duration(20000)
            ->body('This is more than the maximum of 9 options available.')
            ->status('warning') // This sets the notification to be an error notification
            ->send();
        }else{
            $this->show_options_packages = true;
        }
    }




    protected function getFormSchema(): array
    {
        return [
            Section::make('Add New  Mobile plan')
                // ->color("primary")
                // ->icon('ri-upload-cloud-line')
                // ->description('upload your SIM cards csv sheet here')
                // ->columns(2)

                ->schema([
                    Grid::make(2)
                    ->schema([
                        Forms\Components\Select::make('plan_type')
                        ->label("Plan Type")
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(fn ($state) => $this->onPlanTypeChange($state))
                        ->default('wholesale')
                        ->options([
                            'vendor' => 'Vendor',
                            'vendordatapool' => 'Vendor Data Pool',
                            'wholesale' => 'Wholesale',
                            'retail' => 'Retail',
                        ]),
                        Forms\Components\Select::make('reseller_id')
                        ->label("Reseller")
                        ->required($this->reseller_is_required)
                        ->searchable()
                        ->reactive()
                        ->hidden(fn (Closure $get): bool => $get('show_single_reseler_dropdown') == false)
                        // ->afterStateUpdated(fn ($state) => $this->onResellerSelectChange($state))
                        ->options(function () {
                            return  Reseller::all()->pluck('reseller_name','id');;
                        }),
                        Forms\Components\Select::make('reseller_ids')
                        ->label("Reseller(s)")
                        ->multiple()
                        ->required()
                        ->searchable()
                        ->reactive()
                        ->hidden(fn (Closure $get): bool => $get('show_multiple_reseler_dropdown') == false)
                        // ->afterStateUpdated(fn ($state) => $this->onResellerSelectChange($state))
                        ->options(function () {
                            return  Reseller::all()->pluck('reseller_name','id');;
                        }),
                        Grid::make(4)
                        ->schema([
                            Forms\Components\Toggle::make('status')
                            ->label("Status")
                            // ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->inline(false),
                            Forms\Components\Toggle::make('is_wholesale_data_pool')
                            ->label("Data Pool")
                            ->hidden(fn (Closure $get): bool => $get('show_only_datapool_wholesale') == false)
                            ->inline(false),
                        ])

                    ]),
                    Grid::make()
                    ->hidden(fn (Closure $get): bool => $get('show_vendor_datapool_inputs') == true)
                    ->schema([

                        Forms\Components\TextInput::make('plan_name')
                            ->required()
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->label("Vendor Product Name"),
                        Forms\Components\TextInput::make('plan_code')
                            ->required()
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->label("Vendor Product Code"),
                        Forms\Components\Select::make('vendor_id')
                            ->label('Vendor ID')
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->reactive()
                            ->options([
                                'symbio' => 'Symbio'
                            ]),
                        Forms\Components\TextInput::make('included_data')
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->label("Included Data"),

                    ]),
                    Grid::make()
                    ->hidden(fn (Closure $get): bool => $get('show_vendor_datapool_inputs') == false)
                    ->schema([

                        Forms\Components\TextInput::make('plan_name')
                            ->required()
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->label("Vendor Data Pool Product Name"),
                        Forms\Components\TextInput::make('plan_code')
                            ->required()
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->label("Vendor Data Pool Product Code"),
                        Forms\Components\Select::make('vendor_id')
                            ->label('Vendor ID')
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->reactive()
                            ->options([
                                'symbio' => 'Symbio'
                            ]),
                        Forms\Components\TextInput::make('included_data')
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->label("Included Data"),

                    ]),
                    Grid::make(4)
                    ->hidden(fn (Closure $get): bool => $get('show_vendor_datapool_inputs') == true)
                    ->schema([
                        Forms\Components\Toggle::make('is_data_pool')
                            ->label("Data Pool")
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->inline(false),
                        // Forms\Components\Toggle::make('is_prepaid')->label("Prepaid")->inline(false),
                        Forms\Components\Toggle::make('is_auto_topup')
                            ->label("Auto Topup")
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->inline(false),


                    ]),
                    Grid::make(4)
                    ->hidden(fn (Closure $get): bool => $get('show_vendor_datapool_inputs') == false)
                    ->schema([
                        Forms\Components\Toggle::make('is_data_pool')
                            ->label("Data Pool")
                            ->hidden(true)
                            ->inline(false),
                        // Forms\Components\Toggle::make('is_prepaid')->label("Prepaid")->inline(false),
                        Forms\Components\Toggle::make('is_auto_topup')
                            ->label("Auto Topup")
                            ->hidden(fn (Closure $get): bool => $get('show_vendor_inputs') == false)
                            ->inline(false),


                    ]),
                    Fieldset::make('Package Details')
                    ->columns(1)
                    ->hidden(fn (Closure $get): bool => $get('show_packages') == false)
                    ->schema([
                        Forms\Components\Radio::make('existing_or_new_package')
                        ->label('Search Existing Package or New package ?')
                        ->hidden(fn (Closure $get): bool => $get('show_packages') == false)
                        ->options([
                            'existing' => 'Existing Package',
                            'new' => 'New Package'
                        ])
                        ->default('existing')
                        ->reactive()
                        ->afterStateUpdated(fn ($state) => $this->onExistingOrNewPackage($state))
                        ->inline(),
                        Grid::make()
                        ->hidden(fn (Closure $get): bool => $get('show_packages') == false)
                        ->schema([
                            Grid::make()
                            ->hidden(fn (Closure $get): bool => $get('show_only_retail_packages') == true)
                            ->schema([
                                Forms\Components\Select::make('package_id')
                                ->afterStateUpdated(fn ($state) => $this->onWholesalePlanSelectChange($state))
                                ->options(function () {
                                    return  WholesalePackage::all()->mapWithKeys(function ($wholesale_package) {
                                        if($wholesale_package !== null){
                                            return [$wholesale_package->id => $wholesale_package->wholesale_package_code . ' - ' . $wholesale_package->wholesale_package_name];

                                        }
                                    });
                                })
                                ->hidden(fn (Closure $get): bool => $get('show_new_package') == true)
                                ->searchable()
                                ->reactive()
                                ->hintColor('primary')
                                ->label("Package Name"),

                            ]),
                            Grid::make()
                            ->hidden(fn (Closure $get): bool => $get('show_only_retail_packages') == false)
                            ->schema([
                                Forms\Components\Select::make('package_id')
                                // ->afterStateUpdated(fn ($state) => $this->onPlanSelectChange($state))
                                ->options(function () {
                                    return  RetailPackage::all()->mapWithKeys(function ($retail_package) {
                                        if($retail_package !== null){
                                            return [$retail_package->id => $retail_package->retail_package_code . ' - ' . $retail_package->retail_package_name];

                                        }
                                    });
                                })
                                ->hidden(fn (Closure $get): bool => $get('show_new_package') == true)
                                ->searchable()
                                ->reactive()
                                ->hintColor('primary')
                                ->label("Package Name"),
                            ]),


                            Grid::make()
                            ->hidden(fn (Closure $get): bool => $get('show_new_package') == false)
                            ->schema([
                                Forms\Components\TextInput::make('package_name')
                                    ->label("Package Name"),
                                Forms\Components\TextInput::make('package_code')
                                    ->label("Package Code"),
                                // Forms\Components\TextInput::make('package_mrc')
                                //     ->label("Package MRC $"),
                            //     Forms\Components\Toggle::make('is_wholesale_data_pool')
                            //         ->label("Data Pool")
                            //         ->hidden(fn (Closure $get): bool => $get('show_multiple_reseler_dropdown') == false)
                            //         ->inline(false),
                            ]),


                        ]),
                        Repeater::make('package_options')
                            ->grid(3)
                            ->createItemButtonLabel('Add Option')
                            ->maxItems($this->remaining_option_count)
                            ->hidden(fn (Closure $get): bool => $get('show_options_packages') == false)
                            ->schema([
                                Forms\Components\Select::make('plan_name')
                                    ->searchable()
                                    ->reactive()
                                    ->hintColor('primary')
                                    ->disablePlaceholderSelection()
                                    // ->afterStateUpdated(fn ($state) => $this->onVendorPlanChange($state))
                                    ->options(function () {
                                        return  VendorProduct::all()->mapWithKeys(function ($vendor_product) {
                                            if($vendor_product !== null){
                                                return [$vendor_product->id => $vendor_product->vendor_product_code . ' - ' . $vendor_product->vendor_product_name];

                                            }
                                        });
                                    })
                                    ->afterStateUpdated(function ($state, $set, $livewire) {
                                        $array = $livewire->package_options;
                                        $options_product_codes=[];
                                        foreach ($array as $uuid => $details) {
                                            if($details['plan_name'] != null){
                                                $computedValue = $this->onSelectOptionVendorPlan($details['plan_name']);
                                                if (!array_key_exists("package_options.{$uuid}.vendor_product_option_code", $options_product_codes)) {
                                                    $options_product_codes["package_options.{$uuid}.vendor_product_option_code"] = $computedValue;

                                                }

                                            }

                                        }
                                        // dd($arrayTwo);
                                        $this->form->fill($options_product_codes);
                                        // dd($livewire->package_options);
                                        // Assuming `calculateValueFromDropdown` is a method on the Livewire component

                                    })
                                    ->required()
                                    ->label("Vendor Product Name"),
                                Forms\Components\TextInput::make('vendor_product_option_code')
                                    ->label("Vendor Product Code")
                                    ->disabled()
                                    // ->hidden(fn (Closure $get): bool => $get('show_vendor_plan_text_input') == false)

                                    ->extraAttributes(['class' => 'bg-gray-200 text-gray-500']),
                                    // ->default('dkdkdk')
                                    // ->placeholder('John Doe')
                                Forms\Components\TextInput::make('package_option')
                                ->required()
                                    ->label("Package Option Name"),
                                Forms\Components\TextInput::make('package_option_code')
                                ->required()
                                    ->label("Package Option Code"),

                                Forms\Components\TextInput::make('package_option_price')
                                    ->label("Package MRC $"),
                            ])
                        ])

                ])

        ];
    }

    public function onSelectOptionVendorPlan($state){
        if($state != null){
            $vendor_product = VendorProduct::find($state);
            return $vendor_product->vendor_product_code;
        }
        return "";
    }

    public function submit()
    {
        $data = $this->form->getState();

        // $data = $request->store($state);


        if($data['plan_type'] === 'vendor'){
            $data['is_data_pool'] = $this->checkToggleData($data['is_data_pool']);
            $data['is_auto_topup'] = $this->checkToggleData($data['is_auto_topup']);
            $vendor_products = new VendorProduct();
            $vendor_products->vendor_id = 1;
            $vendor_products->vendor_product_code = $data['plan_code'];
            $vendor_products->vendor_product_name = $data['plan_name'];
            $vendor_products->prepaid =  0;
            $vendor_products->auto_top_up =  $data['is_auto_topup'];
            $vendor_products->datapool =  $data['is_data_pool'];
            $vendor_products->status =  'active';
            $vendor_products->save();
            Notification::make()
            ->title('Success')
            ->duration(20000)
            ->body('Package has been successfully added.')
            ->status('success') // This sets the notification to be an error notification
            ->send();

        return to_route('mobileplans.index');
        }

        if($data['plan_type'] === 'vendordatapool'){
            $data['is_auto_topup'] = $this->checkToggleData($data['is_auto_topup']);
            $vendor_products = new VendorProduct();
            $vendor_products->vendor_id = 1;
            $vendor_products->vendor_product_code = $data['plan_code'];
            $vendor_products->vendor_product_name = $data['plan_name'];
            $vendor_products->prepaid =  0;
            $vendor_products->auto_top_up =  $data['is_auto_topup'];
            $vendor_products->datapool =  true;
            $vendor_products->status =  'active';
            $vendor_products->save();
            Notification::make()
            ->title('Success')
            ->duration(20000)
            ->body('Package has been successfully added.')
            ->status('success') // This sets the notification to be an error notification
            ->send();

        return to_route('mobileplans.index');
        }

        //get last vendor product id
        // $vendor_product_id = VendorProduct::latest()->first()->id;


        if($data['plan_type'] === 'wholesale'){
            foreach($data['reseller_ids'] as $reseller_id){
                if($data['existing_or_new_package'] === "existing"){
                    $reseller_wholesale_package_id = $data['package_id'];
                }else{
                    $data['is_wholesale_data_pool'] = $this->checkToggleData($data['is_wholesale_data_pool']);
                    $reseller_wholesale_package = new WholesalePackage();
                    $reseller_wholesale_package->wholesale_package_code = $data['package_code'];
                    $reseller_wholesale_package->wholesale_package_name = $data['package_name'];
                    $reseller_wholesale_package->wholesale_mrc = isset($data['package_mrc']) ? $data['package_mrc'] : "0";
                    $reseller_wholesale_package->reseller_id = $reseller_id;
                    // $reseller_wholesale_package->vendor_inventory_id = $vendor_product_id;
                    $reseller_wholesale_package->datapool = $data['is_wholesale_data_pool'];
                    $reseller_wholesale_package->save();
                    $reseller_wholesale_package_id = WholesalePackage::latest()->first()->id;
                }
                //get last wholesale package id

                foreach($data['package_options'] as $option){
                    $package_option = new WholesalePackageOption();
                    $package_option->wholesale_package_id = $reseller_wholesale_package_id ;
                    $package_option->wholesale_package_option_code = $option['package_option_code'];
                    $package_option->wholesale_package_option_name = $option['package_option'];
                    $package_option->price = isset($data['package_option_price']) ? $data['package_option_price'] : "0";
                    $package_option->vendor_inventory_id = $option['plan_name'];

                    $package_option->save();
                }

            }


        }else{
            if($data['existing_or_new_package'] === "existing"){
                $retail_package_id = $data['package_id'];
            }else{
                $retail_package = new RetailPackage();
                $retail_package->retail_package_code = $data['package_code'];
                $retail_package->retail_package_name = $data['package_name'];
                $retail_package->retail_mrc = isset($data['package_mrc']) ? $data['package_mrc'] : "0";
                $retail_package->reseller_id = $data['reseller_id'];
                // $retail_package->vendor_inventory_id = $vendor_product_id;
                $retail_package->save();


                //get last retail package id
                $retail_package_id = RetailPackage::latest()->first()->id;
            }

            foreach($data['package_options'] as $option){
                $package_option = new RetailPackageOption();
                $package_option->retail_package_id = $retail_package_id ;
                $package_option->retail_package_option_code = $option['package_option_code'];
                $package_option->retail_package_option_name = $option['package_option'];
                $package_option->price = isset($data['package_option_price']) ? $data['package_option_price'] : "0";
                $package_option->vendor_inventory_id = $option['plan_name'];
                $package_option->save();
            }

        }

        Notification::make()
            ->title('Success')
            ->duration(20000)
            ->body('Package has been successfully added.')
            ->status('success') // This sets the notification to be an error notification
            ->send();

        return to_route('mobileplans.index');
    }


    private function checkToggleData($value){
        if($value == null){
            return 0;
        }
        return 1;
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('User Updated')
            ->body('User has been successfully updated');
    }

    public function render()
    {
        return view('livewire.mobileplans.create');
    }
}
