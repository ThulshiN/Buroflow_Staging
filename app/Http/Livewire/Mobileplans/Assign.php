<?php

namespace App\Http\Livewire\Mobileplans;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Filament\Forms\Components;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Http\Integrations\APIHub\Requests\SuperloopLocationQualificationRequest;
use App\Models\Tenant;
use App\Models\VendorProduct;
use App\Models\Customer;
use App\Models\SimCard;
use App\Models\CustomerContactInfo;
use App\Models\Reseller;
use App\Models\User;
use App\Models\ResellerWholesalePackage;
use App\Models\RetailPackage;
use App\Models\WholesalePackage;
use App\Models\RetailPackageOption;
use App\Models\WholesalePackageOption;
use App\Models\CustomerAddress;
use App\Models\MobileNumberPool;
use App\Models\CostCentre;
use App\Models\DataPool;
use App\Models\SelcommTraceLog;
use Redirect;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Card;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use App\Http\Controllers\MobileplanController;
use App\Http\Controllers\OrderController;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;
use Filament\Forms\Set;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Button;
use Closure;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Components\Actions;
use Illuminate\Support\Facades\Blade;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\KeyValue;
use GuzzleHttp\Client;

use Illuminate\Http\Request;
use App\Models\Order;
// use App\Models\SimCard;
use Illuminate\Support\Str;
use Auth;
// use App\Models\Customer;
// use App\Models\CustomerAddress;
// use App\Models\CustomerContactInfo;
use App\Models\PortingDetails;
use CodeDredd\Soap\Facades\Soap;
use Artisaninweb\SoapWrapper\SoapWrapper;
use App\Http\Requests\PortBindingServiceRequest;
use App\Jobs\OrderProcessInBackground;
use App\Http\Controllers\Api\Auth\SimcardQntrlController;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\OrderCreateRequest;
use App\Http\Requests\OctaneReserveMobileNumberRequest;
use App\Http\Requests\OctaneSelectReserveNumberRequest;
use App\Http\Requests\OctaneSimCardStatusRequest;
// use GuzzleHttp\Client;
use SimpleXMLElement;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;

class Assign extends Component implements HasForms
{
    use InteractsWithForms;


    public $account_name;
    public $cost_centre;
    public $retail_package_id;
    public $retail_package_option_id;
    public $company_id;
    public $plan_name;
    public $job_title;
    public $customer_id;
    public $carrier;
    public $customer_name;
    public $customer_link;
    public $mobile_number;
    public $wholesale_or_retail;
    public $vendor_id;
    public $mobile_plan_id;
    public $shipvia_id;
    public $line_one;
    public $line_two;
    public $line_three;
    public $city;
    public $state;
    public $country="Australia";
    public $pt="PT";
    public $postal_code;
    public $is_billing =true;
    public $date_of_birth="";
    public $email;
    public $first_name;
    public $mid_name;
    public $last_name;
    public $website;
    public $gender;
    public $title;
    public $current_phone_number;
    public $primary_contact_name;
    public $retail_customer;
    public $content;
    public $reseller_id;
    public $wholesale_package_id;
    public $wholesale_package_option_id;
    public $retails_discount_mrc_dollar='';
    public $retails_discount_mrc_precentage='';
    public $retail_account_address_details;
    public $retail_account_billing_address;
    public $vendor_product_id;
    public $datapool_id;

    public $show_reseller_packages = false;
    public $show_reseler_dropdown=false;
    public $show_reseller_retail_packages=false;
    public $show_reseller_wholesale_options_packages = false;
    public $show_vendor_plan_text_input = false;
    public $show_data_pool_id=false;
    public $show_loosing_carrier_account=true;
    public $port_payment_type="postpaid";
    public $show_loosing_carrier_date_of_birth;

    public $show_reseller_retail_options_packages = false;
    public $select_wholesale_package_id;
    public $select_retail_package_id;

    public $is_retails_discount_mrc_dollar_disabled = false;
    public $is_retails_discount_mrc_dollar_grayout = false;
    public $is_retails_discount_mrc_precentage_disabled = false;
    public $is_retails_discount_mrc_precentage_grayout = false;

    public $user;

    public $show_port_details=true;
    public $show_new_number_message=false;

    public $show_new_customer=false;
    public $show_retail_account_name=false;

    public $show_street_invalid = false;
    public $show_street_and_unit_invalid = false;
    public $show_unit_invalid = false;
    public $show_address_ok = false;
    public $address_warning = '';

    public $port_or_new_number='port';
    public $existing_or_new_customer='existing';

    public $mobile_plan_name= "";
    public $end_user_title;
    public $end_user_name;
    public $end_user_date_of_birth;
    public $end_user_email;
    public $end_user_address_line_one;
    public $end_user_address_line_two;
    public $end_user_city;
    public $end_user_state;
    public $end_user_country="Australia";
    public $end_user_postal_code;
    public $simcard_id;
    public $new_pool_mobile_number;
    public $wholesale_mrc;
    public $retail_mrc;

    public $loosing_carrier_address;
    public $loosing_carrier;
    public $loosing_carrier_retail_account;
    public $loosing_carrier_date_of_birth;
    public $mobile_number_to_port;
    public $reseller_referance_number;

    public $sessionData;
    public $return_from;
    public $is_delivery =1;
    public $show_delivery_area=false;
    public $initials;

    public $billing_address_postal_code;
    public $billing_address_city;
    public $billing_address_state;
    public $billing_address_country="Australia";
    //public $billing_unit_type;
    //public $billing_unit_no;
    public $billing_address_line_one;
    public $billing_address_line_two;
   // public $billing_street_type;

    public $d_line_one;
    public $d_line_two;
    public $d_postal_code;
    public $d_city;
    public $d_state;
    public $d_country="Australia";
    public $currentStep = 'plan_details';

    public $retail_billing_required = false;
    public $show_retail_area = false;
    public $show_create_costcentre_area=false;
    public $cost_centre_create_btn;
    public $cost_centre_close_btn;
    public $show_abn=false;
    public $customer_type='Individual';
    public $show_dob = true;

    public $enduser_title_label = "Title";
    public $enduser_firstname_label = "First Name";
    public $enduser_lastname_label = "Last Name";

    public $retail_mrc_dollar_css_class = "bg-white text-black";
    public $retail_mrc_precentage_css_class = "bg-white text-black";
    public $show_retail_mrc_dollar=true;
    public $show_retail_mrc_precentage=true;
    public $show_retail_gray_mrc_dollar=false;
    public $show_retail_gray_mrc_precentage=false;
    public $retail_discount_type = 'dollar';
    public $select_retail_customer;
    public $abn;
    public $business_name;
    public $business_trading_name;
    public $business_email;
    public $business_quiz;
    public $business_quiz_answer;
    public $trading_name;
    public $salutation;
    public $employee_no;
    public $quiz;
    public $quiz_answer;
    public $end_user_first_name;
    public $end_user_last_name;
    public $end_user_type;
    public $pool_mobile_numbers;

    public $current_mobile_number;
    public $home_phone_number;
    public $work_mobile_number;
    public $reseller_bu_code;

    // public $filter_retail_package_id;
    public $wholesale_data_allownce_size="0.00";
    public $is_account_detail_show = true;
    public $is_skippable = false;
    public $match_retail_package_ids = [];
    public $match_retail_package_option_ids = [];
    public $costcentre_select_option;
    public $credit_control_plan_select_option;

    public $retail_discount_type_label="Retail MRC $ Discount";
    public $select_reseller_to_costcentre;
    // public $customer_details_label="Customer Details";

    public $credit_control_plan_id;
    public $credit_control_plan_name;
    public $credit_control_plan_select_plan_ids;
    public $credit_control_plan_with_plan_id;

    public $unit_type;
    public $unit_no;
    public $unit_found;
    public $street_no;
    public $street_name;
    public $street_type;
    public $suburb;
    public $country_code;
    public $post_code;
    public $service_address;
    public $selected_address;

    public $reseller_tenant_id;
    public $is_hide_billing =true;
    //public $billing_PO_box;
    public $allow_override_rate;
    public $payments_allowed;
    public $auto_apply_payments;
    public $print_statements;
    public $send_statement_by_email;
    public $shared_credit_policy;
    public $consolidate_statements;
    public $fin_change_apply;
    public $small_balance_allow;
    public $paper_bill=false;
    public $email_bill=true;
	public $sim_type = "Physical";
    public $tenant_id;
    public $reseller;
	public $excess_spend_limit = '80700';

    public $tenant_datapool;
  	public $datapool;

    protected $listeners = ['autocompleted'];

    public function mount($return_from)
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;

        }else{
            $this->tenant_id = "admin2";
        }

        $this->user =User::find(auth()->user()->id);
        // $this->listCreditControlPlans("60000008");
        if($this->tenant_id == 'admin2'){
            $this->select_reseller_to_costcentre = env('BW_ACCOUNT_ID');
        }else{
            $this->reseller = Reseller::where('reseller_status','active')->first();
            $this->reseller_id = $this->reseller->id;
            $this->onResellerSelectChange($this->reseller->id);
        }

        $this->pool_mobile_numbers =  MobileNumberPool::where('status','available')->where('allocated',false)->inRandomOrder()->take(10)->get()->pluck('mobile_number','id');
        $this->retail_discount_type = 'dollar';
        $this->retail_discount_type_label="Retail MRC $ Discount";


        if (session()->has('data')) {
            $this->sessionData = session('data');

            // // Optional: Clear the session data if it's no longer needed
            // session()->forget('form_data');
            $a=[
                "success" => true
            ];
            session(['order-done' => $a]);
            // Continue with other execution
            $this->continueExecution();
            // $this->done();

            // if($abc == 1){
            //     $this->redirect('http://admin.localhost:8000/orders?order_status=new-order');
            // }
        }else{

            // dd($this->user);
            // if($this->user->tenant_role === 'admin2'){
            //     $this->show_reseler_dropdown=true;
            // }
            $this->show_reseler_dropdown=true;
            $this->form->fill([
                'retails_discount_mrc_dollar' => $this->retails_discount_mrc_dollar,
                'retails_discount_mrc_precentage' => $this->retails_discount_mrc_precentage,
            ]);
        }



        // $this->reseller_id = 0;
        // dd(Customer::where('reseller_id',auth()->user()->id)->with('customercontactinfos')->get()->pluck('customercontactinfos.display_name','id'));
    }


    public function updated($propertyName)
    {
        if ($propertyName == 'customer_id') {
            $this->dispatchBrowserEvent('serviceAddressRendered');
        }
    }

    public function onDiscountToggleChange($state){
        if(!$state){
            $this->retail_discount_type_label="Retail MRC $ Discount";
        }else{
            $this->retail_discount_type_label="Retail MRC % Discount";
        }
    }

    public function isBilling($state){
        if($state==true){
            $this->is_hide_billing = true;
        }
        else{
            $this->is_hide_billing = false;
        }
    }
    public function refreshMobileNumbers(){
        $this->pool_mobile_numbers =  MobileNumberPool::where('status','available')->where('allocated',false)->inRandomOrder()->take(10)->get()->pluck('mobile_number','id');
    }

    public function showCreateCostCentre(){
        $this->show_create_costcentre_area = ! $this->show_create_costcentre_area;
    }

    public function done(){
        // dd('done');
        // $this->mount();
        return view('livewire.orders.list-table');
        // return  to_route('orders.index');
        // $this->redirect('https://bitzify.com');
    }

    public function onResellerSelectChange($state)
    {
        // dd($state);
        if($state != null){
            $this->reseller_id = $state;
            $reseller = Reseller::where('id',$this->reseller_id)->first();
            $this->select_reseller_to_costcentre = $reseller->reseller_billing_account_no;
            //Commented because of db value conflict
            //$this->reseller_bu_code = $reseller->business_unit_code;
            $this->reseller_bu_code = $reseller->business_unit_code;
            $this->reseller_tenant_id = $reseller->tenant_id;
            if($reseller !== null && $reseller->retail_billing == "yes"){
                $this->retail_billing_required = true;
                $this->is_account_detail_show = true;
                $this->is_skippable = true;
                // $this->show_retail_area = true;
            }else{
                $this->retail_billing_required = false;
                $this->is_account_detail_show = false;
                $this->is_skippable = false;

            }
            $this->show_reseller_packages = true;

            $this->cost_centre = "";
            $this->wholesale_package_id = "";
            $this->wholesale_package_option_id = "";
            $this->wholesale_mrc = "";
            $this->mobile_plan_id = "";
            $this->mobile_plan_name = "";
            $this->data_pool_id = "";
            $this->retail_package_id = "";
            $this->retail_package_option_id = "";
            $this->retail_mrc = "";
            $this->retail_discount = "";
            // $this->retail_discount_type = "";
            $this->reseller_referance_number = "";
        
        if($reseller->reseller_id != 2 ){

                $this->credit_control_plan_id;

            }else{
                $this->credit_control_plan_id="PT";
            }

        	

        }else{
            $this->retail_billing_required = false;
            $this->is_account_detail_show = true;
            $this->is_skippable = false;
            $this->cost_centre = "";
            $this->wholesale_package_id = "";
            $this->wholesale_package_option_id = "";
            $this->wholesale_mrc = "";
            $this->mobile_plan_id = "";
            $this->mobile_plan_name = "";
            $this->data_pool_id = "";
            $this->retail_package_id = "";
            $this->retail_package_option_id = "";
            $this->retail_mrc = "";
            $this->retail_discount = "";
            $this->retail_discount_type = "dollar";
            $this->reseller_referance_number = "";
            $this->show_vendor_plan_text_input=false;
            // $this->
            // $this->show_retail_area = false;
            // $this->reseller_id = ;
            // $this->show_reseller_packages = false;
        }
        // $this->listCostCentre($this->reseller_id);
        $this->show_retail_area = false;
    }

    public function onPortPaymentTypeChange($state){
        if($state != null && $state == "postpaid"){
            $this->show_loosing_carrier_account = true;
            $this->show_loosing_carrier_date_of_birth = false;
        }else{
            $this->show_loosing_carrier_account = false;
            $this->show_loosing_carrier_date_of_birth = true;
        }
    }

    public function onRetailCustomerSelectChange($state){
        $refresh_token_response = $this->selcommBURefreshToken();
        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                // $customer = Customer::where('id',$state)->with('customercontactinfos')->with('addresses')->first();
                // dd($state);
                $account_response = $this->getCustomerFromSelcomm($access_token_response['body'],$state);
                $customer = $account_response['body'];
                // dd($customer);
                $this->select_retail_customer = $customer;
                // dd($this->select_retail_customer['StreetAddress']['Address1']);
                $this->show_retail_account_name = true;
                if($this->select_retail_customer != null){
                    $this->retail_account_name = $this->select_retail_customer['FirstName']." ".$this->select_retail_customer['Name'];
                    $address_line_one = isset($this->select_retail_customer['StreetAddress']['Address1'])? $this->select_retail_customer['StreetAddress']['Address1']: "";
                    $address_line_two = isset($this->select_retail_customer['StreetAddress']['Address2'])? $this->select_retail_customer['StreetAddress']['Address2']: "";
                    $suburb= isset($this->select_retail_customer['StreetAddress']['Suburb'])? $this->select_retail_customer['StreetAddress']['Suburb']: "";
                    $city = isset($this->select_retail_customer['StreetAddress']['City'])? $this->select_retail_customer['StreetAddress']['City']: "";
                    $state = isset($this->select_retail_customer['StreetAddress']['State'])? $this->select_retail_customer['StreetAddress']['State']: "";
                    $post_code = isset($this->select_retail_customer['StreetAddress']['Postcode'])? $this->select_retail_customer['StreetAddress']['Postcode']: "";
                    $this->retail_account_address_details = $address_line_one." ".$address_line_two." ".$suburb." ".$state." ".$post_code;
                    // dd($this->retail_account_address_details);
                
                	//Set billing address
                    $billing_address_line_one = isset($this->select_retail_customer['BillingAddress']['Address1'])? $this->select_retail_customer['BillingAddress']['Address1']: "";
                    $billing_address_line_two = isset($this->select_retail_customer['BillingAddress']['Address2'])? $this->select_retail_customer['BillingAddress']['Address2']: "";
                    $billing_suburb= isset($this->select_retail_customer['BillingAddress']['Suburb'])? $this->select_retail_customer['BillingAddress']['Suburb']: "";
                    //$billing_city = isset($this->select_retail_customer['BillingAddress']['City'])? $this->select_retail_customer['BillingAddress']['City']: "";
                    $billing_state = isset($this->select_retail_customer['BillingAddress']['State'])? $this->select_retail_customer['BillingAddress']['State']: "";
                    $billing_post_code = isset($this->select_retail_customer['BillingAddress']['Postcode'])? $this->select_retail_customer['BillingAddress']['Postcode']: "";

                    $this->retail_account_billing_address = $billing_address_line_one." ".$billing_address_line_two." ".$billing_suburb." ".$billing_state." ".$billing_post_code;
                
                	//Old Address Validation
                    /*
                    //update unit no and type by splitting address into parts
                    $unitDetails = $this->extractUnitAddressComponents($this->retail_account_address_details);
                    $this->unit_type   = trim($unitDetails['unit_type']);
                    $this->unit_no     = trim($unitDetails['unit_no']);
                    $this->unit_found  = $unitDetails['matched'];

                    //update street details by splitting address into parts
                    $streetDetails = $this->extractStreetAddressComponents($this->retail_account_address_details);
                    $this->street_type   = trim(strtoupper($streetDetails['street_type']));
                    $this->street_name   = trim($streetDetails['street_name']);
                    $this->street_no     = trim($streetDetails['street_number']);

                    //Validate Address using Location Search API Call
                    $valid_address = $this->checkAddress( $this->street_no, $this->street_type,$this->street_name,$suburb,$state,$post_code);

                    if($valid_address == true && ($this->unit_found == true || $this->unit_found === null)) //Both street parts and unit parts are Valid
                    {
                        //$this->address_warning = "Valid Address";
                        $this->show_address_ok = true;
                        $this->show_street_and_unit_invalid = false;
                        $this->show_unit_invalid = false;
                        $this->show_street_invalid = false;
                    }
                    else if($valid_address == false && $this->unit_found == false) //Both street parts and unit parts are Invalid
                    {
                        $this->show_address_ok = false;
                        $this->show_street_and_unit_invalid = true;
                        $this->show_unit_invalid = false;
                        $this->show_street_invalid = false;
                    }
                    else if($valid_address == true  && $this->unit_found == false) //Only unit part is Invalid
                    {
                        $this->show_address_ok = false;
                        $this->show_street_and_unit_invalid = false;
                        $this->show_unit_invalid = true;
                        $this->show_street_invalid = false;
                    }
                   	else if($valid_address == false  && ($this->unit_found == true || $this->unit_found === null)) //only street parts are Invalid
                    {
                        $this->show_address_ok = false;
                        $this->show_street_and_unit_invalid = false;
                        $this->show_unit_invalid = false;
                        $this->show_street_invalid = true;
                    }
                    // else if($valid_address == true && $this->unit_found === null) //address is ok
                    // {
                    //     $this->show_address_ok = true;
                    //     $this->show_street_and_unit_invalid = false;
                    //     $this->show_unit_invalid = false;
                    //     $this->show_street_invalid = false;
                    // }
                    // else if($valid_address == false && $this->unit_found === null) //street address invalid
                    // {
                    //     $this->show_address_ok = false;
                    //     $this->show_street_and_unit_invalid = false;
                    //     $this->show_unit_invalid = false;
                    //     $this->show_street_invalid = true;
                    // } */
                }
                // else
                // {
                //     $this->show_address_ok = false;
                //     $this->show_street_and_unit_invalid = false;
                //     $this->show_unit_invalid = false;
                //     $this->show_street_invalid = false;
                // }
                
            }
        }

    }

    public function onResellerRetailOptionSelectChange($state){
        if($state != null){
            $retailOption = RetailPackageOption::find($state);
            $this->retail_mrc = $retailOption->price;
        }else{
            $this->retail_mrc = "0.00";
        }
    }

    public function onResellerWholesaleOptionSelectChange($state)
    {
        if($state != null){
            $wholesaleOption = WholesalePackageOption::find($state);
            $this->wholesale_mrc = $wholesaleOption->price;
            // $wholesale_package_id = ->wholesale_package_id;
            // $wholesale_package = WholesalePackage::find($wholesale_package_id);
            $vendor_product = VendorProduct::find($wholesaleOption->vendor_inventory_id);
            $this->mobile_plan_name = $vendor_product->vendor_product_name;
            $this->mobile_plan_id = $vendor_product->id;
            $this->wholesale_data_allownce_size = $wholesaleOption->data_allownce;
            $related_retail_package_options = RetailPackageOption::where('vendor_inventory_id',$vendor_product->id)->get();
            $map_retail_package_ids=[];
            $map_retail_package_option_ids=[];
            foreach($related_retail_package_options as $related_retail_package_option){
                $map_retail_package_ids[] = $related_retail_package_option->retail_package_id;
            }
            // $encode_id_array = json_encode($map_retail_package_ids);
            $this->match_retail_package_ids = $map_retail_package_ids;
            // dd($this->match_retail_package_ids);
            // public $match_retail_package_ids = [];
            // public $match_retail_package_option_ids = [];
            // $this->select_retail_package_id = $related_retail_package_option->retail_package_id;
            if($this->tenant_id == "admin2" && $this->retail_billing_required){
                $this->show_retail_area = true;

                $this->show_reseller_retail_packages = true;
            }else if($this->retail_billing_required){
                $this->show_retail_area = true;
            }else{
                $this->show_retail_area = false;
            }
            // dd($wholesaleOption);
            if($vendor_product->datapool){
                $this->show_data_pool_id=true;
            }else{
                $this->show_data_pool_id=false;
            }
            if((Tenant::find($this->tenant_id))->id == "admin2"){
               		$this->show_vendor_plan_text_input = true;
                }
                else{
                    $this->show_vendor_plan_text_input = false;
                }
        }else{
            $this->show_reseller_retail_packages =false;
            $this->show_vendor_plan_text_input = false;
            $this->show_data_pool_id=false;
            $this->wholesale_mrc="0.00";
            if($this->tenant_id == "admin2"){
                $this->show_reseller_retail_packages = true;
            }else{
                $this->show_reseller_retail_packages = false;
            }
        }
    }

    public function onCustomerTypeChange($state){
        if($state != null){
            if($state == "Corporation"){

                $this->date_of_birth =  "1970-01-01";
                $this->show_abn = true;
                $this->enduser_title_label= "Title";
                $this->enduser_firstname_label= "First Name";
                $this->enduser_lastname_label= "Last Name";
                // $this->customer_details_label= "Customer Details";

                $this->show_dob = false;
            }else{
                // $this->customer_details_label= "Contact Details";

                $this->show_abn = false;
                $this->enduser_title_label= "Title";
                $this->enduser_firstname_label= "First Name";
                $this->enduser_lastname_label= "Last Name";
                $this->show_dob = true;
            }
        }
    }

    public function onResellerWholesaleSelectChange($state){
        if($state != null){
            $this->select_wholesale_package_id = $state;
            $wholesale_package = WholesalePackage::find($state);
            // $this->wholesale_mrc = $wholesale_package->wholesale_mrc;
            //
            $this->show_reseller_wholesale_options_packages = true;



        }else{
            $this->show_vendor_plan_text_input = false;
            $this->select_wholesale_package_id = 0;
            // $this->show_vendor_plan_text_input = true;
            // $this->wholesale_mrc = 0;
            $this->show_reseller_retail_packages = false;
            $this->show_reseller_wholesale_options_packages = false;
            // if(auth()->user()->tenant_role == "admin2"){
            //     $this->show_reseller_retail_packages = ! $this->show_reseller_retail_packages;
            // }
        }
        $this->wholesale_package_option_id = "";
        $this->wholesale_mrc = "";
        $this->retail_package_id = "";
        $this->retail_package_option_id = "";
        $this->retail_mrc = "";
    }

    public function onResellerRetailsSelectChange($state)
    {
        if($state != null){
            $this->select_retail_package_id = $state;
            $retail_package = RetailPackage::find($state);
            // $this->retail_mrc = $retail_package->retail_mrc;
            $this->show_reseller_retail_options_packages = true;
        }else{
            $this->selectretail_package_id = 0;
            // $this->retail_mrc = 0;
            $this->show_reseller_retail_options_packages = false;
        }
    }

    public function selcommBWRefreshToken(){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Basic '.env('BW_BASIC_AUTH')
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $body = '"'.env('BW_ACCOUNT_PASSWORD').'"';


                $r = $client->request('POST', 'https://api.selcomm.com/authentication/BuroservWH/SelcommUser/'.env('BW_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
            return $res;
        }

    }

    public function selcommBWAccessToken($refresh_token){
        // dd($refresh_token);
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$refresh_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {


            $r = $client->request('POST', 'https://api.selcomm.com/authentication/SelcommUser/Token/Access?api-version=3.1');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'access token error'
            ];
            return $res;
        }
    }

    public function selcommBWCostCentreCreate($access_token,$cost_centre_name,$reseller_billing_acc_no){
    	$headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            // $body = '{
            //     "ParentId": null,
            //     "CustomerReference": null,
            //     "Name": '.$cost_centre_name.',
            //     "AdditionalInformation1": null,
            //     "AdditionalInformation2": null,
            //     "AdditionalInformation3": null,
            //     "GeneralLedgerAccountCode": null,
            //     "AggregationPoint": false,
            //     "AllocationType": "Date",
            //     "Status": "Open",
            //     "Email": null,
            //     "EFXId": null
            //   }';
            $body = '{
                "ParentId": null,
                "CustomerReference": null,
                "Name": "'.$cost_centre_name.'",
                "AdditionalInformation1": null,
                "AdditionalInformation2": null,
                "AdditionalInformation3": null,
                "GeneralLedgerAccountCode": null,
                "AggregationPoint": false,
                "AllocationType": "Date",
                "Status": "Open",
                "Email": null,
                "EFXId": null
              }';

				### Web Service endpoint updated on 26032026 in Selcomm Cost Centers
                #$r = $client->request('POST', 'https://api.selcomm.com/CostCenters/Contacts/'.$reseller_billing_acc_no.'?api-version=1.2', [
                #    'body' => $body
                #]);
        		$r = $client->request('POST', 'https://api.selcomm.com/CostCenters/Contacts/'.$reseller_billing_acc_no.'?SkipRecords=0&TakeRecords=100&CountRecords=Y&api-version=1.2', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                // dd($response);
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['Id']
                ];
                return $res;
        } catch (\Exception $e) {

            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }
    }

    public function listCostCentre($reseller_billing_account_no){
        if($reseller_billing_account_no != null){
            $refresh_token_response = $this->selcommBWRefreshToken();
            if($refresh_token_response['success'] == 1){
                $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);

                if($access_token_response['success'] == 1){
               // dd($reseller_billing_account_no);
                    $res = $this->selcommBWCostCentreList($access_token_response['body'],$reseller_billing_account_no);
                
                    $data = [];

                	if (isset($res['body']['Items']) && is_array($res['body']['Items']))
                    {
                        foreach($res['body']['Items'] as  $item){
                            $a = [];
                            $a["Id"] =  $item['Id'];
                            $a['Name'] = $item['Name'];
                            array_push($data,$a);
                        }
                        // dd($data);
                        $this->costcentre_select_option =  collect($data)->pluck('Name', 'Id');
                        return collect($data)->pluck('Name', 'Id');
                    }
                }
            }
        }

    }

    public function listCreditControlPlans($reseller_id){

        $refresh_token_response = $this->selcommBURefreshToken();
        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                $res = $this->selcommBUCredtControlPlanList($access_token_response['body']);
                $data = [];
                foreach($res['body'] as  $item)
                {
                    $a = [];
                    $reseller = Reseller::where('id',$this->reseller_id)->first();

                    if($reseller != null)
                    {
                        if($reseller->tenant_id != 'admin2'){
                            if($reseller->business_unit_code == $item['Id']){
                                $a["Id"] =  $item['Id'];
                                $a['Name'] = $item['Name'];
                                // $a['PlanId'] = $item['PlanId'];
                                array_push($data,$a);
                            }
                        }else{
                            if($item['Id'] == 'PC' || $item['Id'] == 'PS'  ||  $item['Id'] == 'PT'){
                                $a["Id"] =  $item['Id'];
                                $a['Name'] = $item['Name'];
                                // $a['PlanId'] = $item['PlanId'];
                                array_push($data,$a);
                            }
                        }
                    }

                }
                $this->credit_control_plan_select_option =  collect($data)->pluck('Name', 'Id');
                $this->credit_control_plan_select_plan_ids =  collect($data)->pluck('Id', 'Id');
                return collect($data)->pluck('Name', 'Id');
            }
        }

    }

    public function onCostCentreSelectChange($selectedValue) {
        // Find the name associated with the selected value
        $selectedName = $this->costcentre_select_option->get($selectedValue);

        $this->cost_centre_name = $selectedName;
    }

    public function onCreditControlPlanSelectChange($selectedValue) {
        // Find the name associated with the selected value
        $selectedName = $this->credit_control_plan_select_option->get($selectedValue);
        // $selectedPlanId = $this->credit_control_plan_select_plan_ids->get($selectedValue);

        $this->credit_control_plan_name = $selectedName;
        // $this->credit_control_plan_with_plan_id = $selectedPlanId;
    }


    public function selcommBWCredtControlPlanList($access_token,$reseller_id){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {



                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/LateCollectionPlans?api-version=1.0', [

                ]);
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {

            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }
    }

    public function selcommBUCredtControlPlanList($access_token){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {

                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/LateCollectionPlans?api-version=1.0', [

                ]);
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {

            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }
    }

    public function selcommBWCostCentreList($access_token,$reseller_billing_account_no){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {



                $r = $client->request('GET', 'https://api.selcomm.com/CostCenters/Contacts/'.$reseller_billing_account_no.'?api-version=1.2&SkipRecords=0&TakeRecords=100&CountRecords=Y', [

                ]);
                $response = $r->getBody()->getContents();

                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {
          	$res =[
                'success'=>0,
                'body'=> $e->getMessage(),
            ];
            return $res;
        }
    }


    public function selcommBUSetCreditControlPlan($access_token,$customer_cotact_code){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        $body = '{
            "PlanId": "'.$this->credit_control_plan_id.'"
        }';

        try {



                $r = $client->request('PUT', 'https://api.selcomm.com/Accounts/LateCollectionPlans/AccountCode/'.$customer_cotact_code.'?api-version=1.0', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {

            $res =[
                'success'=>0,
                'body'=>$e
            ];
            return $res;
        }
    }

    //write selcomm request here
    public function createCostCentre(){
    $cost_centre = new CostCentre();
    if($this->cost_centre_name !== null){
        $refresh_token_response = $this->selcommBWRefreshToken();
        if($refresh_token_response['success'] == 1){
            $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1){
                $reseller_id = isset($this->reseller_id) ? $this->reseller_id : "60000008";
                $reseller = Reseller::where('id', $this->reseller_id)->first();
                if($reseller != null) {
                    $reseller_billing_acc_no = $reseller->reseller_billing_account_no;
                }

                // Check if cost centre name is already assigned
                if (CostCentre::where('name', $this->cost_centre_name)->exists()) {
                    Notification::make()
                        ->title('Error')
                        ->duration(20000)
                        ->body('Error: Cost Centre name is already assigned.')
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                    return;
                }

                $cost_centre_response = $this->selcommBWCostCentreCreate($access_token_response['body'], $this->cost_centre_name, $reseller_billing_acc_no);
                if($cost_centre_response['success'] == 1){
                    $cost_centre->name = $this->cost_centre_name;
                    $cost_centre->status = 'active';
                    $cost_centre->reseller_id = $reseller_id;
                    $cost_centre->save();
                    $this->cost_centre_name = "";
                    $this->show_create_costcentre_area = false;
                    Notification::make()
                        ->title('Success')
                        ->duration(20000)
                        ->body('Cost Centre created.')
                        ->status('success') // This sets the notification to be an error notification
                        ->send();
                } else {
                    Notification::make()
                        ->title('Error')
                        ->duration(20000)
                        ->body('Error: Cost Centre creation failed. '.$cost_centre_response['body'])
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                }
            } else {
                Notification::make()
                    ->title('Error')
                    ->duration(20000)
                    ->body('Error: Cost Centre creation failed - Selcomm access token API error.')
                    ->status('danger') // This sets the notification to be an error notification
                    ->send();
            }
        } else {
            Notification::make()
                ->title('Error')
                ->duration(20000)
                ->body('Error: Cost Centre creation failed - Selcomm refresh token API error.')
                ->status('danger') // This sets the notification to be an error notification
                ->send();
        }
    } else {
        Notification::make()
            ->title('Error')
            ->duration(20000)
            ->body('Cost Centre Name field required.')
            ->status('danger') // This sets the notification to be an error notification
            ->send();
    }
}


    public function closeCostCentre(){
        $this->show_create_costcentre_area = false;
    }

    protected function getFormSchema(): array
    {
        return [
            Wizard::make([

                Wizard\Step::make('plan_details')
                    ->label('Plan Details')
                    ->icon('gmdi-account-tree-r')
                    ->beforeValidation(function ($state, $livewire, $component) {

                    })
                    ->afterValidation(function ($state, $livewire, $component) {
                        // dd($state);
                        if(!$this->retail_billing_required){
                            $this->end_user_name ="";
                                $this->end_user_type = "";
                                $this->end_user_first_name = "";
                                $this->end_user_last_name = "";
                                $this->end_user_email = "";
                                $this->end_user_date_of_birth = "";
                                $this->end_user_address_line_one = "";
                                $this->end_user_address_line_two = "";
                                $this->end_user_city = "";
                                $this->end_user_country = "";
                                $this->end_user_state = "";
                                $this->end_user_postal_code = "";
                        		$this->dispatchBrowserEvent('serviceAddressRendered');
                        }

                       })
                    ->columns(3)
                        ->schema([
                            Forms\Components\Select::make('reseller_id')
                            ->label("Reseller")
                        	->reactive()
                            ->required()
                        	->disabled($this->tenant_id != 'admin2')
                            ->searchable()
                            ->hidden(fn (Closure $get): bool => $get('show_reseler_dropdown') == false)
                            ->afterStateUpdated(function ($state, callable $set) {
        							$this->onResellerSelectChange($state);
        							if (is_null($state)) {
        							$this->select_reseller_to_costcentre = null;
        						}
    						})
                        	->getSearchResultsUsing(fn (string $search) =>
                                empty($search)
                                ? Reseller::whereNotNull('reseller_short_name')
                                ->pluck('reseller_short_name','id')
                                : Reseller::whereNotNull('reseller_short_name')
                                ->where('reseller_short_name', 'like', "%{$search}%")
                                ->limit(50)
                                ->pluck('reseller_short_name','id')
                                )
                            ->options(function () {
                                   $resellerOption =  Reseller::all()->whereNotNull('reseller_short_name')->pluck('reseller_short_name','id')->toArray();
                            	   asort($resellerOption);
                				   return $resellerOption;
                            }),
                            Forms\Components\TextInput::make('reseller_referance_number')
                            ->label("Reseller Reference"),
                            // ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                            // ->hidden(fn (Closure $get): bool => $get('show_retail_account_name') == false),
                            // Forms\Components\Select::make('mobile_plan_id')
                            // ->label("Vendor Package")
                            // ->required()
                            // ->searchable()
                            // ->disablePlaceholderSelection()
                            // ->options(function () {
                            //     return  VendorProduct::all()->pluck('vendor_product_name','id');;
                            // }),
                            // Forms\Components\Select::make('shipvia_id')
                            //     ->label("Carrier")
                            //     // ->required()
                            //     ->default('1')
                            //     // ->hint('[Forgotten your password?](forgotten-password)')
                            //     // ->helperText('Your full name here, including any middle names.')
                            //     ->options([
                            //         '1' => 'Telstra',
                            //         '2' => 'Symbio',
                            // ]),

                            Forms\Components\Select::make('cost_centre')
                                ->label("Cost Centre")
                                ->default('default')
                                // ->hint(view('components.hint-with-icon'))
                                ->hintIcon('heroicon-s-plus-circle')
                                ->hint(new HtmlString('<a href="#" wire:click="showCreateCostCentre"><b>create new</b></a>'))
                                ->searchable()
                                ->afterStateUpdated(fn ($state) => $this->onCostCentreSelectChange($state))
                                // ->options($this->costcentre_select_option),
                                // ->getSearchResultsUsing(fn (string $search) => $this->listCostCentre($search ?: 'buroserv'))
                        		->reactive()
                                ->options(function () {
                                    // return  CostCentre::where('reseller_id',$this->reseller_id)->pluck('name','id');;
                                    return  $this->listCostCentre($this->select_reseller_to_costcentre);
                                }),
                            Card::make()
                                ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                ->label('Create New Cost Centre')
                                ->columns(4)
                                ->schema([
                                    Forms\Components\TextInput::make('cost_centre_name')
                                        ->label("Cost Centre Name")
                                        ->required()
                                        ->autofocus()
                                        ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                        ->columnSpan(1),
                                    // Forms\Components\TextInput::make('cost_centre_email')
                                    //     ->label("Cost Centre Email")
                                    //     // ->required()
                                    //     ->autofocus()
                                    //     ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                    //     ->columnSpan(1),
                                    // Forms\Components\TextInput::make('cost_centre_precentage')
                                    //     ->label("Precentage")
                                    //     // ->required()
                                    //     ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                    //     ->autofocus()
                                    //     ->columnSpan(1),
                                    // Forms\Components\ViewField::make('notifications')->view(new HtmlString('<a href="#" wire:click=""><b>create new</b></a>'))
                                    // Forms\Components\Button::make('Create')
                                    //     ->label('Create')
                                    //     ->action('createCostCentre') // Assuming you have a method named createCostCentre in your Livewire component
                                    //     ->color('primary') // Use a color that matches your theme
                                    //     ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                    //     ->columnSpan(1),
                                    // Forms\Components\Button::make('Close')
                                    //     ->label('Close')
                                    //     ->action('closeForm') // Assuming you have a method named closeForm in your Livewire component
                                    //     ->color('secondary') // Use a color that matches your theme
                                    //     ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                    //     ->columnSpan(1),
                                Forms\Components\ViewField::make('costcentre_create_btn')
                                    ->view('components.form-btn')
                                    ->label('Action')
                                    ->reactive()
                                    ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                    ->columnSpan(1),


                            ]),
                            Card::make()
                                ->hidden(fn (Closure $get): bool => $get('show_reseller_packages') == false)
                                ->columns(3)
                                ->schema([
                                    Forms\Components\Select::make('wholesale_package_id')
                                        ->label("Wholesale Package")
                                        //->searchable()
                                        ->required()
                                        ->reactive()
                                        ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleSelectChange($state))
                                		->options(function () {
                                            $packages = WholesalePackage::where('reseller_id', $this->reseller_id)
                                                ->where('status', 'active')
                                                ->pluck('wholesale_package_name', 'id');
                                    
                                            // Automatically select the only available option if there is exactly one
                                            if ($packages->count() === 1) {
                                                $this->wholesale_package_id = $packages->keys()->first();
                                                $this->onResellerWholesaleSelectChange($this->wholesale_package_id);
                                            }
                                    
                                            return $packages;
                                        })
                                        // ->options(function () {
                                        //     return  WholesalePackage::where('reseller_id',$this->reseller_id)->where('status', 'active')->pluck('wholesale_package_name','id');;
                                        // })
                                		->hidden(fn (Closure $get): bool => $get('show_reseller_packages') == false),
                                    Forms\Components\Select::make('wholesale_package_option_id')
                                        ->label("Wholesale Package Option")
                                        ->searchable()
                                        ->disablePlaceholderSelection()
                                		//->placeholder('Please select a wholesale package option') // Set the placeholder
                                        ->reactive()
                                        ->required()
                                        ->afterStateUpdated(fn ($state) => $this->onResellerWholesaleOptionSelectChange($state))
                                        ->options(function () {
                                            // Fetch and filter the options
                                            $options = WholesalePackageOption::where('wholesale_package_id', $this->select_wholesale_package_id)
                                                ->get()
                                                ->mapWithKeys(function ($wholesale_package_option) {
                                                    $vendorProduct = $wholesale_package_option->getVendor($wholesale_package_option->vendor_inventory_id);
                                    
                                                    if ($vendorProduct !== null && $vendorProduct->status === 'active') {
                                                        return [
                                                            $wholesale_package_option->id =>
                                                            $wholesale_package_option->wholesale_package_option_code . ' - ' .
                                                            $wholesale_package_option->wholesale_package_option_name,
                                                        ];
                                                    }
                                    
                                                    return [];
                                                });
                                        
                                        	// Sort options by data allowance from lowest to highest
                                            $options = $options->sortBy(function ($label, $id) {
                                                return WholesalePackageOption::find($id)?->data_allownce;
                                            });
                                    
                                            // Automatically set the default value if only one option is available
                                            if ($options->count() === 1) {
                                                $this->wholesale_package_option_id = $options->keys()->first();
                                            	$this->onResellerWholesaleOptionSelectChange($this->wholesale_package_option_id);
                                            }
                                    
                                            return $options;
                                        })
                                        ->hidden(fn (Closure $get): bool => $get('show_reseller_wholesale_options_packages') == false),
                                    Forms\Components\Hidden::make('mobile_plan_id'),

                                        Forms\Components\TextInput::make('wholesale_mrc')
                                        ->label("Wholesale MRC $")
                                        ->disabled()
                                        ->hidden(fn (Closure $get): bool => $get('show_reseller_wholesale_options_packages') == false),
                                        Forms\Components\TextInput::make('mobile_plan_name')
                                        ->label("Vendor Plan")
                                        ->disabled()
                                        ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                        ->hidden(fn (Closure $get): bool => $get('show_vendor_plan_text_input') == false),
                                        // ->default('dkdkdk')
                                        // ->placeholder('John Doe')

                                        Forms\Components\Select::make('datapool_id')
                                            ->label("Data Pool")
                                            ->required()
                                            ->hidden(fn (Closure $get): bool => $get('show_data_pool_id') == false)
                                            ->options(function () {
                                                $options = DataPool::query()
                                                    ->where('reseller_id', $this->reseller_id)
                                                    ->whereNot('datapool_id', 0)
                                                    ->whereNot('status', 3)
                                                    ->pluck('description', 'id');
                                        
                                                // Automatically set the default value if only one option is available
                                                if ($options->count() === 1) {
                                                    $this->datapool_id = $options->keys()->first();
                                                }
                                        
                                                return $options;
                                            }),
                                		Forms\Components\Select::make('excess_spend_limit')
                                        	->label("Excess Spend Limit")
                                            ->default('80700')
                                			->disabled(fn (): bool => $this->reseller_tenant_id === 'nbnservices')
                                            ->options(['80700' => '$0 Excess Limit', '80600' => '$10 Excess Limit', '80610' => '$50 Excess Limit', '80620' => '$100 Excess Limit', '80630' => '$200 Excess Limit', '80640' => '$400 Excess Limit', '80641' => '$1000 Excess Limit'])
                                            ->hidden(fn (Closure $get): bool => $get('show_reseller_wholesale_options_packages') == false),

                                //->options(DataPool::query()->where('reseller_id',$this->reseller_id)->whereNot('datapool_id', 0)->whereNot('status', 3)->pluck('description', 'id'))
                            ]),
                            Card::make()
                            ->columns(4)
                            ->hidden(fn (Closure $get): bool => $get('show_retail_area') == false)
                            ->schema([
                                Grid::make(3)
                                ->columns(3)
                                ->schema([
                                    Forms\Components\Select::make('retail_package_id')
    									->label("Retail Package")
    									->searchable()
    									->reactive()
    									->required()
    									->afterStateUpdated(fn ($state) => $this->onResellerRetailsSelectChange($state))
    									->options(function () {
        										$packages = RetailPackage::where('reseller_id', $this->reseller_id)
            										->whereIn('id', $this->match_retail_package_ids)
                                                	->where('status','active')
            										->pluck('retail_package_name', 'id');

        									// Check if there is only one package and if so, automatically select it
        									if ($packages->count() === 1) {
            									$this->form->fill([
                									'retail_package_id' => $packages->keys()->first(),
            									]);

            									// Directly call the state update function to handle any logic
            									$this->onResellerRetailsSelectChange($packages->keys()->first());
        										}

        										return $packages;
    										})
    									->hidden(fn (Closure $get): bool => $get('show_retail_area') == false),

                                   Forms\Components\Select::make('retail_package_option_id')
    									->label("Retail Package Option")
    									->searchable()
    									->required()
    									->reactive()
    									->disablePlaceholderSelection()
    									->afterStateUpdated(fn ($state) => $this->onResellerRetailOptionSelectChange($state))
    									->options(function () {
        									$options = RetailPackageOption::where('retail_package_id', $this->select_retail_package_id)
            								->where('vendor_inventory_id', $this->mobile_plan_id)
            								->get()
            								->mapWithKeys(function ($retail_package_option) {
                								if ($retail_package_option !== null) {
                    								return [
                        								$retail_package_option->id => $retail_package_option->retail_package_option_code . ' - ' . $retail_package_option->retail_package_option_name
                    								];
                								}
            								});

                                        	// Sort options by data allowance from lowest to highest
                                            $options = $options->sortBy(function ($label, $id) {
                                                return RetailPackageOption::find($id)?->data_allownce;
                                            });
                                        
        									// Check if there is only one option and set it as the default value
        									if ($options->count() === 1) {
           										 $this->form->fill([
                									'retail_package_option_id' => $options->keys()->first(),
            									]);

            									// Trigger the state update logic for the selected option
            									$this->onResellerRetailOptionSelectChange($options->keys()->first());
        									}

       										return $options;
    									})
    									->hidden(fn (Closure $get): bool => $get('show_reseller_retail_options_packages') == false),

                                Forms\Components\TextInput::make('retail_mrc')
                                        ->label("Retail MRC $")
                                        ->disabled()
                                        ->hidden(fn (Closure $get): bool => $get('show_reseller_retail_options_packages') == false),
                                ]),

                                Grid::make(3)
                                ->columns(3)
                                ->schema([

                                Forms\Components\TextInput::make('retail_discount')
                                    ->label("Retail Override MRC")
                                    ->reactive()
                                    ->extraAttributes([
                                        // 'class' => $this->is_retails_discount_mrc_precentage_grayout ? 'bg-gray-800 text-gray-500' : 'bg-white text-black',
                                        'class' => $this->retail_mrc_dollar_css_class,
                                    ]),
                                // Forms\Components\Select::make('retail_discount_type')
                                //     ->label("Retail MRC Discount Type")
                                //     // ->reactive()
                                //     // ->inline()
                                //     ->options([
                                //         'dollar' => '$ - Dollar',
                                //         'precentage' => '% - Precentage',
                                //     ])
                                //     ->extraAttributes([
                                //         // 'class' => $this->is_retails_discount_mrc_precentage_grayout ? 'bg-gray-800 text-gray-500' : 'bg-white text-black',
                                //         'class' => $this->retail_mrc_dollar_css_class,
                                //     ]),
                                // ])
                                Forms\Components\Radio::make('retail_discount_type')
                                    // ->label($this->retail_discount_type_label)
                                    ->label('Retail MRC discount type')
                                    ->inline(true)
                                    ->default('dollar')
                                    ->options([
                                        'dollar' => '$',
                                        'precentage' => '%'
                                    ]),
                                    // ->afterStateUpdated(fn ($state) => $this->onDiscountToggleChange($state))
                                    // ->reactive(),
                                    // ->inline()
                                    // ->options([
                                    //     'dollar' => '$ - Dollar',
                                    //     'precentage' => '% - Precentage',
                                    // ])
                                    // ->extraAttributes([
                                    //     // 'class' => $this->is_retails_discount_mrc_precentage_grayout ? 'bg-gray-800 text-gray-500' : 'bg-white text-black',
                                    //     'class' => $this->retail_mrc_dollar_css_class,
                                    // ]),
                                ])

                            ]),

                            // Card::make()
                            // ->hidden(fn (Closure $get): bool => $get('show_retail_area') == false)
                            // ->schema([


                            //         // ->afterStateUpdated(fn ($state) => $this->updatedRetailDiscountMRCDollarDollar($state)),
                            //     // Forms\Components\TextInput::make('retails_discount_mrc_dollar')
                            //     //     ->label("Retail MRC Discount $")
                            //     //     // ->disabled(fn () => !empty($this->is_retails_discount_mrc_precentage_disabled) )
                            //     //     ->reactive()
                            //     //     // ->rule('integer')
                            //     //     // ->numeric()
                            //     //     ->extraAttributes([
                            //     //         // 'class' => $this->is_retails_discount_mrc_precentage_grayout ? 'bg-gray-800 text-gray-500' : 'bg-white text-black',
                            //     //         'class' => $this->retail_mrc_dollar_css_class,
                            //     //         ])
                            //     //     ->afterStateUpdated(fn ($state) => $this->updatedRetailDiscountMRCDollarDollar($state))
                            //     //     ->hidden(fn (Closure $get): bool => $get('show_retail_mrc_dollar') == false),
                            //     // Forms\Components\TextInput::make('retails_discount_mrc_dollar')
                            //     //     ->label("Retail MRC Discount $")
                            //     //     ->disabled(true )
                            //     //     ->reactive()
                            //     //     // ->rule('integer')
                            //     //     // ->numeric()
                            //     //     ->extraAttributes([
                            //     //         // 'class' => $this->is_retails_discount_mrc_precentage_grayout ? 'bg-gray-800 text-gray-500' : 'bg-white text-black',
                            //     //         'class' => 'bg-gray-200 text-gray-500',
                            //     //         ])
                            //     //     ->afterStateUpdated(fn ($state) => $this->updatedRetailDiscountMRCDollarDollar($state))
                            //     //     ->hidden(fn (Closure $get): bool => $get('show_retail_gray_mrc_dollar') == false),


                            //     // Forms\Components\TextInput::make('retails_discount_mrc_precentage')
                            //     //     ->label("Retail MRC Discount %")
                            //     //     // ->disabled(fn () => !empty($this->is_retails_discount_mrc_dollar_disabled))
                            //     //     ->reactive()
                            //     //     // ->rule('integer')
                            //     //     // ->numeric()
                            //     //     ->extraAttributes([
                            //     //         // 'class' => $this->is_retails_discount_mrc_dollar_grayout ? 'bg-gray-800 text-gray-500' : 'bg-white text-black',
                            //     //         'class' => $this->retail_mrc_precentage_css_class,
                            //     //     ])
                            //     //     ->afterStateUpdated(fn ($state) => $this->updatedRetailDiscountMRCDollarPrecentate($state))
                            //     //     ->hidden(fn (Closure $get): bool => $get('show_retail_mrc_precentage') == false),

                            //     // Forms\Components\TextInput::make('retails_discount_mrc_precentage')
                            //     //     ->label("Retail MRC Discount %")
                            //     //     // ->disabled(fn () => !empty($this->is_retails_discount_mrc_dollar_disabled))
                            //     //     ->disabled(true)
                            //     //     ->reactive()

                            //     //     // ->rule('integer')
                            //     //     // ->numeric()
                            //     //     ->extraAttributes([
                            //     //         // 'class' => $this->is_retails_discount_mrc_dollar_grayout ? 'bg-gray-800 text-gray-500' : 'bg-white text-black',
                            //     //         'class' => 'bg-gray-200 text-gray-500',
                            //     //     ])
                            //     //     ->afterStateUpdated(fn ($state) => $this->updatedRetailDiscountMRCDollarPrecentate($state))
                            //     //     ->hidden(fn (Closure $get): bool => $get('show_retail_gray_mrc_precentage') == false),
                            // ])
                            //     ]),


                    ]),

                Wizard\Step::make('account_details')
                    ->label('Account Details')
                    // ->hidden(fn (Closure $get): bool => $get('is_account_detail_show') == false)
                    ->icon('polaris-minor-customers-filled')
                    // ->skippable()
                    ->afterValidation(function ($state, $livewire, $component) {
                        // dd($this->existing_or_new_customer);
                        if($this->retail_billing_required){
                            if($this->existing_or_new_customer == "new"){
                                $this->end_user_name = $this->first_name." ".$this->last_name;
                                $this->end_user_type = $this->customer_type;
                                $this->end_user_title = $this->title;
                                $this->end_user_first_name = $this->first_name;
                                $this->end_user_last_name = $this->last_name;
                                $this->end_user_email = $this->email;
                                $this->end_user_date_of_birth = $this->date_of_birth;
                                $this->end_user_address_line_one = $this->street_no;
                                $this->end_user_address_line_two = $this->street_name;
                                $this->end_user_city = $this->city;
                                $this->end_user_country = $this->country;
                                $this->end_user_state = $this->state;
                                $this->end_user_postal_code = $this->postal_code;
                            }else{

                                if($this->select_retail_customer != null){
                                    if(isset($this->select_retail_customer['Type'])){
                                        if($this->select_retail_customer['Type'] == "Person"){
                                            $customer_type = "Individual";
                                            $this->retail_account_name = $this->select_retail_customer['FirstName']." ".$this->select_retail_customer['Name'];

                                            $this->end_user_name = $this->select_retail_customer['FirstName']." ".$this->select_retail_customer['Name'];
                                            $this->end_user_first_name = $this->select_retail_customer['FirstName'];
                                            $this->end_user_last_name = $this->select_retail_customer['Name'];
                                            $this->end_user_title = isset($this->select_retail_customer['Title'])? $this->select_retail_customer['Title']: "";
                                            $this->end_user_date_of_birth = isset($this->select_retail_customer['DateOfBirth'])? $this->select_retail_customer['DateOfBirth']: "1970-01-01";
                                        }else{
                                            $customer_type = "Corporation";
                                            $this->retail_account_name = $this->select_retail_customer['Name'];

                                            $this->end_user_name = $this->select_retail_customer['PrimaryContactFirstName']." ".$this->select_retail_customer['PrimaryContactName'];
                                            $this->end_user_first_name = $this->select_retail_customer['PrimaryContactFirstName'];
                                            $this->end_user_last_name = $this->select_retail_customer['PrimaryContactName'];
                                            $this->end_user_title = isset($this->select_retail_customer['PrimaryContactTitle'])? $this->select_retail_customer['PrimaryContactTitle']: "";
                                            $this->end_user_date_of_birth = isset($this->select_retail_customer['PrimaryContactDateOfBirth'])? $this->select_retail_customer['PrimaryContactDateOfBirth']: "1970-01-01";
                                        }
                                    }else{
                                        $customer_type = "Individual";
                                    }
                                    $this->end_user_type = $customer_type;
                                    $this->retail_account_address_details = $this->retail_account_address_details;

//                                     //update unit no and type by splitting address into parts
//                                     $unitDetails = $this->extractUnitAddressComponents($this->retail_account_address_details);
//                                     $this->unit_type   = $unitDetails['unit_type'];
//                                     $this->unit_no     = $unitDetails['unit_no'];

//                                     //update street details by splitting address into parts
//                                     $streetDetails = $this->extractStreetAddressComponents($this->retail_account_address_details);
//                                     $this->street_type   = strtoupper($streetDetails['street_type']);
//                                     $this->street_name   = $streetDetails['street_name'];
//                                     $this->street_no     = $streetDetails['street_number'];

                                       $this->end_user_email = $this->select_retail_customer['Email'];

                                    // $this->end_user_address_line_one = isset($this->select_retail_customer['StreetAddress']['Address1'])? $this->select_retail_customer['StreetAddress']['Address1']: "";
                                    // $this->end_user_address_line_two = isset($this->select_retail_customer['StreetAddress']['Address2'])? $this->select_retail_customer['StreetAddress']['Address2']: "";
                                    // $this->end_user_city = isset($this->select_retail_customer['StreetAddress']['Suburb'])? $this->select_retail_customer['StreetAddress']['Suburb']: "";
                                    // $this->end_user_country = isset($this->select_retail_customer['StreetAddress']['CountryCode'])? $this->select_retail_customer['StreetAddress']['CountryCode']: "";
                                    // $this->end_user_state = isset($this->select_retail_customer['StreetAddress']['State'])? $this->select_retail_customer['StreetAddress']['State']: "";
                                    // $this->end_user_postal_code = isset($this->select_retail_customer['StreetAddress']['Postcode'])? $this->select_retail_customer['StreetAddress']['Postcode']: "";
                                    $this->loosing_carrier_date_of_birth = isset($this->select_retail_customer['DateOfBirth'])? $this->select_retail_customer['DateOfBirth']: "1970-01-01";
                                    // $this->loosing_carrier_address = $this->retail_account_address_details;
                                }
                            }
                        }

                       })
                    ->columns(1)
                        ->schema([

                            // Placeholder::make('disable_account_details')
                            //         ->label("")
                            //         ->hidden(fn (Closure $get): bool => $get('show_retail_area') == true)
                            //         ->content(new HtmlString('<div style="background-color: #FFD86B; padding: 20px; ">
                            //         <h1><b>Retails Account Disabled</b></h1>
                            //         <p>You are unable to do anything here if you do not handle retail billing with Buroserv.</p>
                            //     </div>')),
                        	//Add service addres field
                            Forms\Components\TextInput::make('service_address')->required()->columnSpan(4)
                                ->hint('Please Select an Address From Suggessions List')
                                ->placeholder('Start typing here...')
                                ->label('Service Address')
                                ->hidden(fn (Closure $get): bool => $get('show_retail_area') == true)
                                ->autofocus(),
                            Grid::make()
                                ->hidden(fn (Closure $get): bool => $get('show_retail_area') == false)
                                ->schema([
                                    Forms\Components\Radio::make('existing_or_new_customer')
                                    ->label('Search Existing Retail Account or New Retail Account ?')
                                    ->options([
                                        'existing' => 'Existing Account',
                                        'new' => 'New Account'
                                    ])
                                    ->default('existing')
                                    ->reactive()
                                    ->afterStateUpdated(fn ($state) => $this->onExistingOrNewCustomer($state))
                                    ->inline(),

                                Grid::make(2)
                                    ->hidden(fn (Closure $get): bool => $get('show_new_customer') == true)
                                    ->schema([
                                        // Forms\Components\Select::make('customer_id')
                                        //     ->label("Retail Account")
                                        //     ->required()
                                        //     ->hintColor('primary')
                                        //     ->disablePlaceholderSelection()
                                        //     ->reactive()
                                        //     ->afterStateUpdated(fn ($state) => $this->onRetailCustomerSelectChange($state))
                                        //     // ->hintIcon('heroicon-s-plus-circle')
                                        //     // ->hint(new HtmlString('<a href="#" wire:click="show_reseller_packagesCustomerCreateInputs"><b>create customer</b></a>'))
                                        //     ->searchable()
                                        //     ->options(function () {

                                        //         // return  Customer::where('reseller_id',auth()->user()->id)->where('disable_account',0)->with('customercontactinfos')->get()->pluck('customercontactinfos.display_name','id');
                                        //         return  Customer::where('reseller_id',65)->where('disable_account',0)->with('customercontactinfos')->get()->mapWithKeys(function ($customer) {
                                        //             if($customer->customercontactinfos !== null && $customer->customercontactinfos->first_name !== null){
                                        //                  return [$customer->id => $customer->customer_code . ' - ' . $customer->customercontactinfos->first_name.' '.$customer->customercontactinfos->last_name];

                                        //             }
                                        //         });
                                        // }),
                                        Grid::make()
                                        ->schema([
                                            Forms\Components\Select::make('customer_id')
                                                ->label("Retail Account")
                                                ->required()
                                                ->hintColor('primary')
                                                ->disablePlaceholderSelection()
                                                ->reactive()
                                                ->afterStateUpdated(fn ($state) => $this->onRetailCustomerSelectChange($state))
                                                // ->hintIcon('heroicon-s-plus-circle')
                                                // ->hint(new HtmlString('<a href="#" wire:click="show_reseller_packagesCustomerCreateInputs"><b>create customer</b></a>'))
                                                ->searchable()
                                                ->getSearchResultsUsing(fn (string $search) => $this->loadSellcommUsers($search ?: 'buroserv'))
                                                // ->options(function () {

                                                //     // return  Customer::where('reseller_id',auth()->user()->id)->where('disable_account',0)->with('customercontactinfos')->get()->pluck('customercontactinfos.display_name','id');
                                                //     return  $this->loadSellcommUsers('tom');
                                                // })ela
                                         ]),
                                        Grid::make()
                                        ->schema([
                                            Forms\Components\TextInput::make('retail_account_name')
                                                ->label("Account Name")
                                                ->disabled()
                                                ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                ->hidden(fn (Closure $get): bool => $get('show_retail_account_name') == false),
                                            Forms\Components\TextInput::make('retail_account_address_details')
                                                ->label("Account Address")
                                                ->disabled()
                                                ->extraAttributes(['class' => 'bg-gray-200 text-gray-500'])
                                                ->hidden(fn (Closure $get): bool => $get('show_retail_account_name') == false),
                                                                                       /*
                                            Placeholder::make('address_ok')
                                                ->label('Address Status')
                                                ->content('Valid Address')
                                                ->hidden(fn () => !$this->show_address_ok)
                                                ->extraAttributes(fn () => [
                                                    'class' => 'text-green-500'
                                                ]),
                                            Placeholder::make('address_invalid')
                                                ->label('Address Status')
                                                ->content(new HtmlString('Existing address is incorrect.Please validate.<br>Please recheck unit no. and unit type.Unit type should be one from <a href="' . route('unit.types') . '" target="_blank" style="font-weight: bold; text-decoration: underline;">this list</a>.'))
                                                ->hidden(fn () => !$this->show_street_and_unit_invalid)
                                                ->extraAttributes(fn () => [
                                                    'class' => 'text-red-500'
                                                ]),
                                            Placeholder::make('unit_invalid')
                                                ->label('Address Status')
                                                ->content(new HtmlString('Existing address is incorrect.<br>Please recheck unit no. and unit type.<br>Unit type should be one from <a href="' . route('unit.types') . '" target="_blank" style="font-weight: bold; text-decoration: underline;">this list</a>.'))
                                                ->hidden(fn () => !$this->show_unit_invalid)
                                                ->extraAttributes(fn () => [
                                                    'class' => 'text-red-500'
                                                ]),
                                            Placeholder::make('street_invalid')
                                                ->label('Address Status')
                                                ->content('Existing address is incorrect. Please validate.')
                                                ->hidden(fn () => !$this->show_street_invalid)
                                                ->extraAttributes(fn () => [
                                                    'class' => 'text-red-500'
                                                ]),
                                            */
                                            //Add service addres field
                                            Forms\Components\TextInput::make('service_address')->required()->columnSpan(4)
                                            ->hint('Please Select an Address From Suggessions List')
                                            ->placeholder('Start typing here...')
                                            ->label('Service Address')
                                            ->hidden(fn (Closure $get): bool => $get('show_retail_account_name') == false)
                                            ->autofocus()
                                        ])
                                    ])->columns(2),

                                Grid::make(2)
                                    ->hidden(fn (Closure $get): bool => $get('show_new_customer') == false)
                                    ->schema([
                                        Grid::make()
                                        ->columns(4)
                                        ->schema([
                                            Forms\Components\Select::make('customer_type')
                                                ->label("Type")
                                                ->columns(4)
                                                // ->default('default')


                                                ->reactive()
                                                ->required()
                                                ->afterStateUpdated(fn ($state) => $this->onCustomerTypeChange($state))
                                                ->options([
                                                    'Corporation' => 'Business',
                                                    'Individual' => 'Residential',
                                            ]),
                                        ]),

                                        Fieldset::make('Corporate Details')
                                            ->columns(4)
                                            ->hidden(fn (Closure $get): bool => $get('show_abn') == false)
                                            ->schema([

                                            Forms\Components\TextInput::make('abn')
                                            ->label("ABN")
                                            ->required()
                                            ->autofocus()
                                            ->hidden(fn (Closure $get): bool => $get('show_abn') == false)
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('business_name')
                                            ->label("Name")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('business_trading_name')
                                            ->label("Trading Name")
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('business_email')
                                            ->label('Email')
                                            ->email()
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\Select::make('credit_control_plan_id')
                                            ->label("Credit Control Plan")
                                            ->default('PT')
                                            ->searchable()
                                            ->afterStateUpdated(fn ($state) => $this->onCreditControlPlanSelectChange($state))
                                            // ->options($this->costcentre_select_option),
                                            // ->getSearchResultsUsing(fn (string $search) => $this->listCostCentre($search ?: 'buroserv'))
                                            ->options(function () {
                                                // return  CostCentre::where('reseller_id',$this->reseller_id)->pluck('name','id');;
                                                return  $this->listCreditControlPlans($this->select_reseller_to_costcentre);
                                            }),
                                        Forms\Components\TextInput::make('credit_control_plan_name')
                                                        ->label("Credit Control Plan Name")
                                                        ->required()
                                                        ->autofocus()
                                                        ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                                        ->columnSpan(1),
                                        // Forms\Components\Select::make('business_quiz')
                                        //     ->label("Question")
                                        //     ->hintColor('primary')
                                        //     ->disablePlaceholderSelection()

                                        //     ->options([
                                        //         'mother_maiden_name' => "Mother's maiden name",
                                        //         'pet_name' => "First pet's name",
                                        //         'city_were_born' => "City you were born in",
                                        //     ]),
                                        // Forms\Components\TextInput::make('business_quiz_answer')
                                        //     ->label("Answer")
                                        //     ->autofocus()
                                        //     ->columnSpan(1),


                                        ]),
                                        Fieldset::make('Customer Details')
                                        ->label('Customer Details')
                                        ->hidden(fn (Closure $get): bool => $get('show_abn') == true)
                                        ->columns(4)
                                        ->schema([
                                            Forms\Components\Select::make('title')
                                                ->label("Title")
                                                // ->required()
                                                ->default('basic')
                                                ->options([
                                                    'Mr' => 'Mr',
                                                    'Mrs' => 'Mrs',
                                                    'Miss' => 'Miss',
                                                    'Ms' => 'Ms',
                                                    'Dr' => 'Dr',
                                                    'Mr/s' => 'Mr/s',
                                                ]),
                                            Forms\Components\TextInput::make('first_name')
                                            ->label("First Name")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                            Forms\Components\TextInput::make('initials')
                                            ->label("Initials")
                                            ->autofocus()
                                            ->columnSpan(1),
                                            // Forms\Components\TextInput::make('mid_name')
                                            //     ->label("Mid Name")
                                            //     ->required()
                                            //     ->autofocus()
                                            //     ->columnSpan(1),
                                            Forms\Components\TextInput::make('last_name')
                                                ->label("Last Name")
                                                ->required()
                                                ->autofocus()
                                                ->columnSpan(1),
                                            Forms\Components\TextInput::make('trading_name')
                                                ->label("Trading Name")
                                                ->autofocus()
                                                ->columnSpan(1),
                                            Forms\Components\Select::make('gender')
                                                ->label("Gender")
                                                // ->required()
                                                ->default('male')
                                                ->options([
                                                    'Female' => 'Female',
                                                    'Male' => 'Male',
                                                    'Other' =>'Other',
                                                ]),
                                            // Forms\Components\TextInput::make('website')
                                            //     ->label("Website")
                                            //     // ->required()
                                            //     ->autofocus()
                                            //     ->columnSpan(1),
                                            // Forms\Components\TextInput::make('primary_contact_name')
                                            //     ->label("Primary Contact Name")
                                            //     ->autofocus()
                                            //     ->columnSpan(1),
                                            // Forms\Components\TextInput::make('job_title')
                                            //     ->label("Job Title")
                                            //     ->autofocus()
                                            //     ->columnSpan(1),
                                            Forms\Components\TextInput::make('email')
                                                ->label('Email')
                                                ->email()
                                                ->required()
                                                // ->regex('/^.+@.+$/i')
                                                ->autofocus()
                                                ->columnSpan(1),
                                            // Forms\Components\TextInput::make('current_phone_number')
                                            //     ->label('Current Phone Number')
                                            //     ->autofocus(),
                                            Forms\Components\TextInput::make('home_phone_number')
                                            ->label("Home Phone")
                                            ->autofocus()
                                            ->columnSpan(1),
                                            Forms\Components\TextInput::make('current_mobile_number')
                                            ->label("Mobile Phone")
                                            ->autofocus()
                                            ->columnSpan(1),
                                            Forms\Components\TextInput::make('work_mobile_number')
                                            ->label("Work Phone")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                            Forms\Components\DatePicker::make('date_of_birth')
                                                ->label('Date of Birth')
                                                ->displayFormat('d-m-Y')
                                                ->required(),
                                            Forms\Components\Select::make('credit_control_plan_id')
                                                ->label("Credit Control Plan")
                                                ->default('default')
                                                ->searchable()
                                                ->afterStateUpdated(fn ($state) => $this->onCreditControlPlanSelectChange($state))
                                                // ->options($this->costcentre_select_option),
                                                // ->getSearchResultsUsing(fn (string $search) => $this->listCostCentre($search ?: 'buroserv'))
                                                ->options(function () {
                                                    // return  CostCentre::where('reseller_id',$this->reseller_id)->pluck('name','id');;
                                                    return  $this->listCreditControlPlans($this->select_reseller_to_costcentre);
                                                }),
                                            Forms\Components\TextInput::make('credit_control_plan_name')
                                                            ->label("Credit Control Plan Name")
                                                            ->required()
                                                            ->autofocus()
                                                            ->hidden(fn (Closure $get): bool => $get('show_create_costcentre_area') == false)
                                                            ->columnSpan(1),
                                            // Forms\Components\TextInput::make('salutation')
                                            // ->label("Salutation")
                                            // ->autofocus()
                                            // ->columnSpan(1),
                                            // Forms\Components\TextInput::make('employee_no')
                                            // ->label("Employee No")
                                            // ->autofocus()
                                            // ->columnSpan(1),
                                            // Forms\Components\Select::make('quiz')
                                            //     ->label("Question")
                                            //     ->hintColor('primary')
                                            //     ->disablePlaceholderSelection()

                                            //     ->options([
                                            //         'mother_maiden_name' => "Mother's maiden name",
                                            //         'pet_name' => "First pet's name",
                                            //         'city_were_born' => "City you were born in",
                                            //     ]),
                                            // Forms\Components\TextInput::make('quiz_answer')
                                            // ->label("Answer")
                                            // ->autofocus()
                                            // ->columnSpan(1),

                                        ]),

                                        Fieldset::make('Contact Details')
                                        ->label('Contact Details')
                                        ->hidden(fn (Closure $get): bool => $get('show_abn') == false)
                                        ->columns(4)
                                        ->schema([
                                            Forms\Components\Select::make('title')
                                                ->label("Title")
                                                // ->required()
                                                // ->default('basic')
                                                ->options([
                                                    'Mr' => 'Mr',
                                                    'Mrs' => 'Mrs',
                                                    'Miss' => 'Miss',
                                                    'Ms' => 'Ms',
                                                    'Dr' => 'Dr',
                                                    'Mr/s' => 'Mr/s',

                                                ]),
                                            Forms\Components\TextInput::make('first_name')
                                            ->label("First Name")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                            Forms\Components\TextInput::make('initials')
                                            ->label("Initials")
                                            // ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                            // Forms\Components\TextInput::make('mid_name')
                                            //     ->label("Mid Name")
                                            //     ->required()
                                            //     ->autofocus()
                                            //     ->columnSpan(1),
                                            Forms\Components\TextInput::make('last_name')
                                                ->label("Last Name")
                                                ->required()
                                                ->autofocus()
                                                ->columnSpan(1),
                                            Forms\Components\TextInput::make('trading_name')
                                                ->label("Trading Name")
                                                ->autofocus()
                                                ->columnSpan(1),
                                            Forms\Components\Select::make('gender')
                                                ->label("Gender")
                                                // ->required()
                                                ->default('male')
                                                ->options([
                                                    'Female' => 'Female',
                                                    'Male' => 'Male',
                                                    'Other' =>'Other',
                                                ]),
                                            // Forms\Components\TextInput::make('title')
                                            //     ->label("Title")
                                            //     // ->required()
                                            //     ->default('basic') ,
                                            // Forms\Components\TextInput::make('website')
                                            //     ->label("Website")
                                            //     // ->required()
                                            //     ->autofocus()
                                            //     ->columnSpan(1),
                                            // Forms\Components\TextInput::make('primary_contact_name')
                                            //     ->label("Primary Contact Name")
                                            //     ->autofocus()
                                            //     ->columnSpan(1),
                                            // Forms\Components\TextInput::make('job_title')
                                            //     ->label("Job Title")
                                            //     ->autofocus()
                                            //     ->columnSpan(1),
                                            Forms\Components\TextInput::make('email')
                                                ->label('Email')
                                                ->email()
                                                ->required()
                                                // ->regex('/^.+@.+$/i')
                                                ->autofocus()
                                                ->columnSpan(1),
                                            // Forms\Components\TextInput::make('current_phone_number')
                                            //     ->label('Current Phone Number')
                                            //     ->autofocus(),
                                            Forms\Components\TextInput::make('home_phone_number')
                                            ->label("Home Phone")
                                            ->autofocus()
                                            ->columnSpan(1),
                                            Forms\Components\TextInput::make('current_mobile_number')
                                            ->label("Mobile Phone")
                                            ->autofocus()
                                            ->columnSpan(1),
                                            Forms\Components\TextInput::make('work_mobile_number')
                                            ->label("Work Phone")
                                            ->autofocus()
                                            ->columnSpan(1),
                                            Forms\Components\DatePicker::make('date_of_birth')
                                                ->label('Date of Birth')
                                                ->displayFormat('d-m-Y')
                                                ->required(),
                                            // Forms\Components\TextInput::make('salutation')
                                            // ->label("Salutation")
                                            // ->autofocus()
                                            // ->columnSpan(1),
                                            // Forms\Components\TextInput::make('employee_no')
                                            // ->label("Employee No")
                                            // ->autofocus()
                                            // ->columnSpan(1),
                                            // Forms\Components\Select::make('quiz')
                                            //     ->label("Question")
                                            //     ->hintColor('primary')
                                            //     ->disablePlaceholderSelection()

                                            //     ->options([
                                            //         'mother_maiden_name' => "Mother's maiden name",
                                            //         'pet_name' => "First pet's name",
                                            //         'city_were_born' => "City you were born in",
                                            //     ]),
                                            // Forms\Components\TextInput::make('quiz_answer')
                                            // ->label("Answer")
                                            // ->autofocus()
                                            // ->columnSpan(1),

                                        ]),
                                        Fieldset::make('Street Address')
                                            ->label('Street Address')
                                            ->schema([
                                                Forms\Components\Select::make('unit_type')
                                                ->label("Unit Type")
                                                ->options([
                                                    'APT' => 'APARTMENT',
                                                    'ATC' => 'ATCO PORTABLE DWELLING',
                                                    'BS' => 'BARRACKS',
                                                    'B' => 'BASEMENT',
                                                    'BAY' => 'BAY',
                                                    'BT' => 'BERTH',
                                                    'BLK' => 'BLOCK',
                                                    'BG' => 'BUILDING',
                                                    'BG' => 'BUILDING',
                                                    'CRV' => 'CARAVAN',
                                                    'CPO' => 'CARE PO',
                                                    'CB' => 'CHAMBERS',
                                                    'CMA' => 'Community Mail Agent',
                                                    'CMB' => 'Community Mail Bag',
                                                    'CX' => 'COMPLEX',
                                                    'CTGE' => 'COTTAGE',
                                                    'CN' => 'COUNTER',
                                                    'DUP' => 'DUPLEX',
                                                    'ENT' => 'ENTRANCE',
                                                    'FY' => 'FACTORY',
                                                    'FAR' => 'FARM',
                                                    'F' => 'FLAT',
                                                    'FL' => 'FLOOR',
                                                    'GATE' => 'GATE',
                                                    'GPO' => 'GPO BOX',
                                                    'G' => 'GROUND FLOOR',
                                                    'HR' => 'HANGAR',
                                                    'HSE' => 'HOUSE',
                                                    'IG' => 'IGLOO',
                                                    'JY' => 'JETTY',
                                                    'KSK' => 'KIOSK',
                                                    'LN' => 'LANE',
                                                    'L' => 'LEVEL',
                                                    'LB' => 'LOCKED BAG',
                                                    'LOT' => 'LOT',
                                                    'LG' => 'LOWER GROUND FLOOR',
                                                    'MS' => 'Mail Service',
                                                    'MSNT' => 'MAISONETTE',
                                                    'M' => 'MEZZANINE',
                                                    'MB' => 'MARINE BERTH',
                                                    'OFF' => 'OFFICE',
                                                    'PTHS' => 'PENTHOUSE',
                                                    'PIER' => 'PIER',
                                                    'POB' => 'PO BOX',
                                                    'RM' => 'ROOM',
                                                    'RE' => 'RESIDENCE',
                                                    'SHED' => 'SHED',
                                                    'SHOP' => 'SHOP',
                                                    'SITE' => 'SITE',
                                                    'SL' => 'STALL',
                                                    'STU' => 'STUDIO',
                                                    'SE' => 'SUITE',
                                                    'TR' => 'TIER',
                                                    'TW' => 'TOWER',
                                                    'TNHS' => 'TOWNHOUSE',
                                                    'U' => 'UNIT',
                                                    'UG' => 'UPPER GROUND FLOOR',
                                                    'VLLA' => 'VILLA',
                                                    'WARD' => 'WARD',
                                                    'WE' => 'WAREHOUSE',
                                                    'WF' => 'WHARF',
                                                ])
                                                ->searchable()
                                                ->default('APT'),
                                            Forms\Components\TextInput::make('unit_no')
                                                ->label("Unit No")
                                                ->autofocus()
                                                ->columnSpan(1),
                                            Forms\Components\TextInput::make('street_no')
                                                ->label("Street No")
                                                ->required()
                                                ->autofocus()
                                                ->columnSpan(1),
                                            Forms\Components\TextInput::make('street_name')
                                                ->label("Street Name")
                                                ->required()
                                                ->autofocus()
                                                ->columnSpan(1),
                                                Forms\Components\Select::make('street_type')
                                                ->label("Street Type")
                                                ->options([
                                                    'ACCS' => 'ACCESS',
                                                    'ALLY' => 'ALLEY',
                                                    'ALWY' => 'ALLEYWAY',
                                                    'AMBL' => 'AMBLE',
                                                    'ANCG' => 'ANCHORAGE',
                                                    'APP' => 'APPROACH',
                                                    'ARC' => 'ARCADE',
                                                    'ARTL' => 'ARTERIAL',
                                                    'ART' => 'ARTERY',
                                                    'AVE' => 'AVENUE',
                                                    'BA' => 'BANAN',
                                                    'BNK' => 'BANK',
                                                    'BRCKS' => 'BARRACKS',
                                                    'BASN' => 'BASIN',
                                                    'BY' => 'BAY',
                                                    'BCH' => 'BEACH',
                                                    'BEND' => 'BEND',
                                                    'BLK' => 'BLOCK',
                                                    'BWLK' => 'BOARDWALK',
                                                    'BVD' => 'BOULEVARD',
                                                    'BNDRY' => 'BOUNDARY',
                                                    'BWL' => 'BOWL',
                                                    'BRCE' => 'BRACE',
                                                    'BRAE' => 'BRAE',
                                                    'BRCH' => 'BRANCH',
                                                    'BRK' => 'BREAK',
                                                    'BDGE' => 'BRIDGE',
                                                    'BDWY' => 'BROADWAY',
                                                    'BROW' => 'BROW',
                                                    'BLDG' => 'BUILDING',
                                                    'BYPA' => 'BYPASS',
                                                    'BYWY' => 'BYWAY',
                                                    'CAUS' => 'CAUSEWAY',
                                                    'CNWY' => 'CENREWAY',
                                                    'CTR' => 'CENTRE',
                                                    'CHMBRS' => 'CHAMBERS',
                                                    'CH' => 'CHASE',
                                                    'CIR' => 'CIRCLE',
                                                    'CLT' => 'CIRCLET',
                                                    'CCT' => 'CIRCUIT',
                                                    'CRT' => 'CIRCUIT',
                                                    'CRCS' => 'CIRCUS',
                                                    'CL' => 'CLOSE',
                                                    'CLDE' => 'COLONNADE',
                                                    'CMMN' => 'COMMON',
                                                    'COMM' => 'COMMUNITY',
                                                    'CMPLX' => 'COMPLEX',
                                                    'CON' => 'CONCOURSE',
                                                    'CNNCTN' => 'CONNECTION',
                                                    'CPS' => 'COPSE',
                                                    'CNR' => 'CORNER',
                                                    'CSO' => 'CORSO',
                                                    'CORS' => 'COURSE',
                                                    'CT' => 'COURT',
                                                    'CTYD' => 'COURTYARD',
                                                    'COVE' => 'COVE',
                                                    'CK' => 'CREEK',
                                                    'CRES' => 'CRESCENT',
                                                    'CRST' => 'CREST',
                                                    'CRF' => 'CRIEF',
                                                    'CRSS' => 'CROSS',
                                                    'CRSG' => 'CROSSING',
                                                    'CRD' => 'CROSSROAD',
                                                    'COWY' => 'CROSSWAY',
                                                    'CUWY' => 'CRUISEWAY',
                                                    'CDS' => 'CUL-DE-SAC',
                                                    'CTTG' => 'CUTTING',
                                                    'DALE' => 'DALE',
                                                    'DELL' => 'DELL',
                                                    'DEVN' => 'DEVIATION',
                                                    'DIP' => 'DIP',
                                                    'DSTR' => 'DISTRIBUTOR',
                                                    'DWNS' => 'DOWNS',
                                                    'DR' => 'DRIVE',
                                                    'DRWY' => 'DRIVEWAY',
                                                    'EASMNT' => 'EASEMENT',
                                                    'EDGE' => 'EDGE',
                                                    'ELB' => 'ELBOW',
                                                    'END' => 'END',
                                                    'ENT' => 'ENTRANCE',
                                                    'ESP' => 'ESPLANADE',
                                                    'ESTB' => 'ESTABLISHMENT',
                                                    'EST' => 'ESTATE',
                                                    'EXP' => 'EXPRESSWAY',
                                                    'FAIR' => 'FAIR',
                                                    'FAWY' => 'FAIRWAY',
                                                    'FTRK' => 'FIRETRACK',
                                                    'FITR' => 'FIRETRAIL',
                                                    'FLAT' => 'FLAT',
                                                    'FOLW' => 'FOLLOW',
                                                    'FTWY' => 'FOOTWAY',
                                                    'FSHR' => 'FORESHORE',
                                                    'FORM' => 'FORMATION',
                                                    'FWY' => 'FREEWAY',
                                                    'FRNT' => 'FRONT',
                                                    'FRNG' => 'FRONTAGE',
                                                    'GAP' => 'GAP',
                                                    'GDN(S)' => 'GARDEN',
                                                    'GDNS' => 'GARDENS',
                                                    'GTE(S)' => 'GATE',
                                                    'GTES' => 'GATES',
                                                    'GTWY' => 'GATEWAY',
                                                    'GLD' => 'GLADE',
                                                    'GLEN' => 'GLEN',
                                                    'GRA' => 'GRANGE',
                                                    'GRN' => 'GREEN',
                                                    'GRND' => 'GROUND',
                                                    'GR' => 'GROVE',
                                                    'GLY' => 'GULLY',
                                                    'HTH' => 'HEATH',
                                                    'HTS' => 'HEIGHTS',
                                                    'HRD' => 'HIGHROAD',
                                                    'HWY' => 'HIGHWAY',
                                                    'HILL' => 'HILL',
                                                    'HLSD' => 'HILLSIDE',
                                                    'HM' => 'HOME',
                                                    'HMS' => 'HOMES',
                                                    'HSE' => 'HOUSE',
                                                    'INTG' => 'INTERCHANGE',
                                                    'INTN' => 'INTERSECTION',
                                                    'IS' => 'ISLAND',
                                                    'JNC' => 'JUNCTION',
                                                    'KEY' => 'KEY',
                                                    'KNOLL' => 'KNOLL',
                                                    'LDG' => 'LANDING',
                                                    'LANE' => 'LANE',
                                                    'LNWY' => 'LANEWAY',
                                                    'LEES' => 'LEES',
                                                    'LVL' => 'LEVEL',
                                                    'LINE' => 'LINE',
                                                    'LINK' => 'LINK',
                                                    'LT' => 'LITTLE',
                                                    'LCN' => 'LOCATION',
                                                    'LKT' => 'LOOKOUT',
                                                    'LOOP' => 'LOOP',
                                                    'MALL' => 'MALL',
                                                    'MRKT' => 'MARKET',
                                                    'MRKTLND' => 'MARKETLAND',
                                                    'MRKTWN' => 'MARKETTOWN',
                                                    'MNDR' => 'MEANDER',
                                                    'MEW' => 'MEW',
                                                    'MEWS' => 'MEWS',
                                                    'MWY' => 'MOTORWAY',
                                                    'MT' => 'MOUNT',
                                                    'MTN' => 'MOUNTAIN',
                                                    'NW' => 'NEW',
                                                    'NOOK' => 'NOOK',
                                                    'NR' => 'NOT REQUIRED',
                                                    'OTLK' => 'OUTLOOK',
                                                    'OVAL' => 'OVAL',
                                                    'PDE' => 'PARADE',
                                                    'PDSE' => 'PARADISE',
                                                    'PARK' => 'PARK',
                                                    'PKLD' => 'PARKLANDS',
                                                    'PKWY' => 'PARKWAY',
                                                    'PART' => 'PART',
                                                    'PASS' => 'PASS',
                                                    'PSGE' => 'PASSAGE',
                                                    'PATH' => 'PATH',
                                                    'PHWY' => 'PATHWAY',
                                                    'PNSLA' => 'PENINSULA',
                                                    'PIAZ' => 'PIAZZA',
                                                    'PR' => 'PIER',
                                                    'PL' => 'PLACE',
                                                    'PLAT' => 'PLATEAU',
                                                    'PLZA' => 'PLAZA',
                                                    'PKT' => 'POCKET',
                                                    'PNT' => 'POINT',
                                                    'PORT' => 'PORT',
                                                    'PROM' => 'PROMENADE',
                                                    'PUR' => 'PURSUIT',
                                                    'QUAD' => 'QUAD',
                                                    'QDGL' => 'QUADRANGLE',
                                                    'QDRT' => 'QUADRANT',
                                                    'QY(S)' => 'QUAY',
                                                    'QYS' => 'QUAYS',
                                                    'RACECRSE' => 'RACECOURSE',
                                                    'RLYSDNG' => 'RAILWAY SIDING',
                                                    'RMBL' => 'RAMBLE',
                                                    'RAMP' => 'RAMP',
                                                    'RNGE' => 'RANGE',
                                                    'RCH' => 'REACH',
                                                    'RES' => 'RESERVE',
                                                    'REST' => 'REST',
                                                    'RTT' => 'RETREAT',
                                                    'RTRN' => 'RETURN',
                                                    'RIDE' => 'RIDE',
                                                    'RDGE' => 'RIDGE',
                                                    'RGWY' => 'RIDGEWAY',
                                                    'ROWY' => 'RIGHT OF WAY',
                                                    'RING' => 'RING',
                                                    'RISE' => 'RISE',
                                                    'RVR' => 'RIVER',
                                                    'RVWY' => 'RIVERWAY',
                                                    'RVRA' => 'RIVIERA',
                                                    'RD' => 'ROAD',
                                                    'RDS' => 'ROADS',
                                                    'RDSD' => 'ROADSIDE',
                                                    'RDWY' => 'ROADWAY',
                                                    'RNDE' => 'RONDE',
                                                    'RSBL' => 'ROSEBOWL',
                                                    'RTY' => 'ROTARY',
                                                    'RND' => 'ROUND',
                                                    'RTE' => 'ROUTE',
                                                    'ROW' => 'ROW',
                                                    'RWE' => 'ROWE',
                                                    'RUE' => 'RUE',
                                                    'RUN' => 'RUN',
                                                    'SECTN' => 'SECTION',
                                                    'SWY' => 'SERVICE WAY',
                                                    'SVWY' => 'SERVICEWAY',
                                                    'SHUN' => 'SHUNT',
                                                    'SDNG' => 'SIDING',
                                                    'SLPE' => 'SLOPE',
                                                    'SND' => 'SOUND',
                                                    'SPUR' => 'SPUR',
                                                    'SQ' => 'SQUARE',
                                                    'STRS' => 'STAIRS',
                                                    'SHWY' => 'STATE HIGHWAY',
                                                    'STN' => 'STATION',
                                                    'STPS' => 'STEPS',
                                                    'STRGHT' => 'STRAIGHT',
                                                    'STRA' => 'STRAND',
                                                    'ST' => 'STREET',
                                                    'STRP' => 'STRIP',
                                                    'SBWY' => 'SUBWAY',
                                                    'TARN' => 'TARN',
                                                    'TCE' => 'TERRACE',
                                                    'THOR' => 'THOROUGHFARE',
                                                    'TLWY' => 'TOLLWAY',
                                                    'TOP' => 'TOP',
                                                    'TOR' => 'TOR',
                                                    'TWR' => 'TOWER',
                                                    'TWRS' => 'TOWERS',
                                                    'TRK' => 'TRACK',
                                                    'TRL' => 'TRAIL',
                                                    'TRLR' => 'TRAILER',
                                                    'TRI' => 'TRIANGLE',
                                                    'TKWY' => 'TRUNKWAY',
                                                    'TURN' => 'TURN',
                                                    'UPAS' => 'UNDERPASS',
                                                    'VALE' => 'VALE',
                                                    'VLY' => 'VALLEY',
                                                    'VDCT' => 'VIADUCT',
                                                    'VIEW' => 'VIEW',
                                                    'VLGE' => 'VILLAGE',
                                                    'VLLS' => 'VILLAS',
                                                    'VSTA' => 'VISTA',
                                                    'WADE' => 'WADE',
                                                    'WALK' => 'WALK',
                                                    'WKWY' => 'WALKWAY',
                                                    'WTRS' => 'WATERS',
                                                    'WAY' => 'WAY',
                                                    'WHRF' => 'WHARF',
                                                    'WOOD' => 'WOOD',
                                                    'WYND' => 'WYND',
                                                    'YARD' => 'YARD',
                                                ])
                                                ->searchable()
                                                ->default('ALLY') // Replace with the desired default option value
                                                ->required(),

                                                Forms\Components\TextInput::make('city')
                                                    ->label("Suburb")
                                                    ->required()
                                                    ->autofocus()
                                                    ->columnSpan(1),
                                                Forms\Components\Select::make('state')
                                                    ->label("State")
                                                ->autofocus()
                                                ->columnSpan(1)
                                                ->options([
                                                    'ACT' => 'Australian Capital Territory',
                                                    'NSW' => 'New South Wales',
                                                    'NT' => 'Northern Territory',
                                                    'QLD' => 'Queensland',
                                                    'SA' => 'South Australia',
                                                    'TAS' => 'Tasmania',
                                                    'VIC' => 'Victoria',
                                                    'WA' => 'Western Australia',

                                                ])
                                                ->searchable()
                                                ->default('ACT')
                                                ->required(),
                                                Forms\Components\TextInput::make('postal_code')
                                                    ->label("Post Code")
                                                ->required()
                                                ->autofocus()
                                                ->columnSpan(1)
                                                ->maxLength(4)
                                                ->minLength(4)
                                                ->rules(['regex:/^\d{4}$/'])
                                                ->inputMode('numeric')
                                                ->placeholder('Enter 4-digit Post Code'),
                                                Forms\Components\TextInput::make('country')
                                                    ->label("Country")
                                                    ->required()
                                                    ->disabled()
                                                    ->default('AUSTRALIA')
                                                    ->autofocus()
                                                    ->columnSpan(1),
                                                Forms\Components\Toggle::make('is_billing')
                                                    ->label("Set As Billing Address")
                                                    ->reactive()
                                                    ->afterStateUpdated(function ($state) {
                                                        if($state){
                                                        $this->isBilling($state);
                                                        $this->onIsBillingChange($state);
                                                    }
                                                    else{
                                                        $this->isBilling($state);
                                                        $this->onIsBillingChange($state);
                                                    }
                                                    })
                                                    ->inline(false),

                                                // Forms\Components\Checkbox::make('is_delivery')
                                                //     ->label("Fill with Delivery Address")
                                                //     ->reactive()
                                                //     ->afterStateUpdated(fn ($state) => $this->onIsDeliveryAddressChange($state))
                                                //     ->inline(false),
                                                ])
                                            ->columns(4),
                                            Fieldset::make('Billing Address')
											->reactive()
                                            ->hidden(fn (Closure $get): bool => $get('is_hide_billing'))
                                            ->schema([
                                        //         Grid::make()
                                        //         ->reactive()
                                        //         ->hidden(fn (Closure $get): bool => $get('is_hide_billing'))
                                        // ->schema([
                                        //     Forms\Components\Checkbox::make('is_billing')
                                        //             ->label("Same as Street Address")
                                        //             ->reactive()
                                        //             ->afterStateUpdated(fn ($state) => $this->onIsBillingChange($state))
                                        //             ->inline(false),
                                        // ]),
                                        Grid::make()
										->reactive()
                                        ->hidden(fn (Closure $get): bool => $get('is_hide_billing'))
                                        ->columns(4)
                                        ->schema([
                                            // Forms\Components\TextInput::make('billing_address_line_one')
                                            //         ->label("Address Line One")
                                            //         ->required()
                                            //         ->autofocus()
                                            //         ->columnSpan(1),
                                            //     Forms\Components\TextInput::make('billing_address_line_two')
                                            //         ->label("Address Line Two")
                                            //         // ->required()
                                            //         ->autofocus()
                                            //         ->columnSpan(1),
                                        //     Forms\Components\Select::make('billing_unit_type')
                                        //     ->label("Unit Type")
                                        //     ->options([
                                        //         'APT' => 'APARTMENT',
                                        //         'ATC' => 'ATCO PORTABLE DWELLING',
                                        //         'BS' => 'BARRACKS',
                                        //         'BMT' => 'BASEMENT',
                                        //         'BAY' => 'BAY',
                                        //         'BT' => 'BERTH',
                                        //         'BLK' => 'BLOCK',
                                        //         'BLG' => 'BUILDING',
                                        //         'BG' => 'BUILDING',
                                        //         'CRV' => 'CARAVAN',
                                        //         'CPO' => 'CARE PO',
                                        //         'CB' => 'CHAMBERS',
                                        //         'CMA' => 'Community Mail Agent',
                                        //         'CMB' => 'Community Mail Bag',
                                        //         'CX' => 'COMPLEX',
                                        //         'CTG' => 'COTTAGE',
                                        //         'CN' => 'COUNTER',
                                        //         'DUP' => 'DUPLEX',
                                        //         'ENT' => 'ENTRANCE',
                                        //         'FY' => 'FACTORY',
                                        //         'FAR' => 'FARM',
                                        //         'FLT' => 'FLAT',
                                        //         'FLR' => 'FLOOR',
                                        //         'GTE' => 'GATE',
                                        //         'GPO' => 'GPO BOX',
                                        //         'G' => 'GROUND/GROUND FLOOR',
                                        //         'HG' => 'HANGAR',
                                        //         'HSE' => 'HOUSE',
                                        //         'IG' => 'IGLOO',
                                        //         'JT' => 'JETTY',
                                        //         'KSK' => 'KIOSK',
                                        //         'LN' => 'LANE',
                                        //         'LVL' => 'LEVEL',
                                        //         'LB' => 'LOCKED BAG',
                                        //         'LOT' => 'LOT',
                                        //         'LG' => 'LOWER GROUND FLOOR',
                                        //         'MS' => 'Mail Service',
                                        //         'MST' => 'MAISONETTE',
                                        //         'M' => 'MEZZANINE',
                                        //         'OFC' => 'OFFICE',
                                        //         'PHS' => 'PENTHOUSE',
                                        //         'PR' => 'PIER',
                                        //         'POB' => 'PO BOX',
                                        //         'RM' => 'ROOM',
                                        //         'SHD' => 'SHED',
                                        //         'SHP' => 'SHOP',
                                        //         'SIT' => 'SITE',
                                        //         'STL' => 'STALL',
                                        //         'STU' => 'STUDIO',
                                        //         'STE' => 'SUITE',
                                        //         'TR' => 'TIER',
                                        //         'TWR' => 'TOWER',
                                        //         'THS' => 'TOWNHOUSE',
                                        //         'UNT' => 'UNIT',
                                        //         'UG' => 'UPPER GROUND FLOOR',
                                        //         'VIL' => 'VILLA',
                                        //         'WRD' => 'WARD',
                                        //         'WE' => 'WAREHOUSE',
                                        //         'WF' => 'WHARF',
                                        //     ])
                                        //     ->searchable()
                                        //     ->default('APT'),
                                        // Forms\Components\TextInput::make('billing_unit_no')
                                        //     ->label("Unit No")
                                        //     ->autofocus()
                                        //     ->columnSpan(1),
                                        // Forms\Components\TextInput::make('billing_PO_box')
                                        //     ->label("PO Box")
                                        //     ->autofocus()
                                        //     ->columnSpan(1),
                                        Forms\Components\TextInput::make('billing_address_line_one')
                                            ->label("Address Line One")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        Forms\Components\TextInput::make('billing_address_line_two')
                                            ->label("Address Line Two")
                                            //->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                        // Forms\Components\Select::make('billing_street_type')
                                        //     ->label("Street Type")
                                        //     ->options([
                                        //         'ACCS' => 'ACCESS',
                                        //         'ALLY' => 'ALLEY',
                                        //         'ALWY' => 'ALLEYWAY',
                                        //         'AMBL' => 'AMBLE',
                                        //         'ANCG' => 'ANCHORAGE',
                                        //         'APP' => 'APPROACH',
                                        //         'ARC' => 'ARCADE',
                                        //         'ARTL' => 'ARTERIAL',
                                        //         'ART' => 'ARTERY',
                                        //         'AVE' => 'AVENUE',
                                        //         'BA' => 'BANAN',
                                        //         'BNK' => 'BANK',
                                        //         'BRCKS' => 'BARRACKS',
                                        //         'BASN' => 'BASIN',
                                        //         'BY' => 'BAY',
                                        //         'BCH' => 'BEACH',
                                        //         'BEND' => 'BEND',
                                        //         'BLK' => 'BLOCK',
                                        //         'BWLK' => 'BOARDWALK',
                                        //         'BVD' => 'BOULEVARD',
                                        //         'BNDRY' => 'BOUNDARY',
                                        //         'BWL' => 'BOWL',
                                        //         'BRCE' => 'BRACE',
                                        //         'BRAE' => 'BRAE',
                                        //         'BRCH' => 'BRANCH',
                                        //         'BRK' => 'BREAK',
                                        //         'BDGE' => 'BRIDGE',
                                        //         'BDWY' => 'BROADWAY',
                                        //         'BROW' => 'BROW',
                                        //         'BLDG' => 'BUILDING',
                                        //         'BYPA' => 'BYPASS',
                                        //         'BYWY' => 'BYWAY',
                                        //         'CAUS' => 'CAUSEWAY',
                                        //         'CNWY' => 'CENREWAY',
                                        //         'CTR' => 'CENTRE',
                                        //         'CHMBRS' => 'CHAMBERS',
                                        //         'CH' => 'CHASE',
                                        //         'CIR' => 'CIRCLE',
                                        //         'CLT' => 'CIRCLET',
                                        //         'CCT' => 'CIRCUIT',
                                        //         'CRT' => 'CIRCUIT',
                                        //         'CRCS' => 'CIRCUS',
                                        //         'CL' => 'CLOSE',
                                        //         'CLDE' => 'COLONNADE',
                                        //         'CMMN' => 'COMMON',
                                        //         'COMM' => 'COMMUNITY',
                                        //         'CMPLX' => 'COMPLEX',
                                        //         'CON' => 'CONCOURSE',
                                        //         'CNNCTN' => 'CONNECTION',
                                        //         'CPS' => 'COPSE',
                                        //         'CNR' => 'CORNER',
                                        //         'CSO' => 'CORSO',
                                        //         'CORS' => 'COURSE',
                                        //         'CT' => 'COURT',
                                        //         'CTYD' => 'COURTYARD',
                                        //         'COVE' => 'COVE',
                                        //         'CK' => 'CREEK',
                                        //         'CRES' => 'CRESCENT',
                                        //         'CRST' => 'CREST',
                                        //         'CRF' => 'CRIEF',
                                        //         'CRSS' => 'CROSS',
                                        //         'CRSG' => 'CROSSING',
                                        //         'CRD' => 'CROSSROAD',
                                        //         'COWY' => 'CROSSWAY',
                                        //         'CUWY' => 'CRUISEWAY',
                                        //         'CDS' => 'CUL-DE-SAC',
                                        //         'CTTG' => 'CUTTING',
                                        //         'DALE' => 'DALE',
                                        //         'DELL' => 'DELL',
                                        //         'DEVN' => 'DEVIATION',
                                        //         'DIP' => 'DIP',
                                        //         'DSTR' => 'DISTRIBUTOR',
                                        //         'DWNS' => 'DOWNS',
                                        //         'DR' => 'DRIVE',
                                        //         'DRWY' => 'DRIVEWAY',
                                        //         'EASMNT' => 'EASEMENT',
                                        //         'EDGE' => 'EDGE',
                                        //         'ELB' => 'ELBOW',
                                        //         'END' => 'END',
                                        //         'ENT' => 'ENTRANCE',
                                        //         'ESP' => 'ESPLANADE',
                                        //         'ESTB' => 'ESTABLISHMENT',
                                        //         'EST' => 'ESTATE',
                                        //         'EXP' => 'EXPRESSWAY',
                                        //         'FAIR' => 'FAIR',
                                        //         'FAWY' => 'FAIRWAY',
                                        //         'FTRK' => 'FIRETRACK',
                                        //         'FITR' => 'FIRETRAIL',
                                        //         'FLAT' => 'FLAT',
                                        //         'FOLW' => 'FOLLOW',
                                        //         'FTWY' => 'FOOTWAY',
                                        //         'FSHR' => 'FORESHORE',
                                        //         'FORM' => 'FORMATION',
                                        //         'FWY' => 'FREEWAY',
                                        //         'FRNT' => 'FRONT',
                                        //         'FRNG' => 'FRONTAGE',
                                        //         'GAP' => 'GAP',
                                        //         'GDN(S)' => 'GARDEN',
                                        //         'GDNS' => 'GARDENS',
                                        //         'GTE(S)' => 'GATE',
                                        //         'GTES' => 'GATES',
                                        //         'GTWY' => 'GATEWAY',
                                        //         'GLD' => 'GLADE',
                                        //         'GLEN' => 'GLEN',
                                        //         'GRA' => 'GRANGE',
                                        //         'GRN' => 'GREEN',
                                        //         'GRND' => 'GROUND',
                                        //         'GR' => 'GROVE',
                                        //         'GLY' => 'GULLY',
                                        //         'HTH' => 'HEATH',
                                        //         'HTS' => 'HEIGHTS',
                                        //         'HRD' => 'HIGHROAD',
                                        //         'HWY' => 'HIGHWAY',
                                        //         'HILL' => 'HILL',
                                        //         'HLSD' => 'HILLSIDE',
                                        //         'HM' => 'HOME',
                                        //         'HMS' => 'HOMES',
                                        //         'HSE' => 'HOUSE',
                                        //         'INTG' => 'INTERCHANGE',
                                        //         'INTN' => 'INTERSECTION',
                                        //         'IS' => 'ISLAND',
                                        //         'JNC' => 'JUNCTION',
                                        //         'KEY' => 'KEY',
                                        //         'KNOLL' => 'KNOLL',
                                        //         'LDG' => 'LANDING',
                                        //         'LANE' => 'LANE',
                                        //         'LNWY' => 'LANEWAY',
                                        //         'LEES' => 'LEES',
                                        //         'LVL' => 'LEVEL',
                                        //         'LINE' => 'LINE',
                                        //         'LINK' => 'LINK',
                                        //         'LT' => 'LITTLE',
                                        //         'LCN' => 'LOCATION',
                                        //         'LKT' => 'LOOKOUT',
                                        //         'LOOP' => 'LOOP',
                                        //         'MALL' => 'MALL',
                                        //         'MRKT' => 'MARKET',
                                        //         'MRKTLND' => 'MARKETLAND',
                                        //         'MRKTWN' => 'MARKETTOWN',
                                        //         'MNDR' => 'MEANDER',
                                        //         'MEW' => 'MEW',
                                        //         'MEWS' => 'MEWS',
                                        //         'MWY' => 'MOTORWAY',
                                        //         'MT' => 'MOUNT',
                                        //         'MTN' => 'MOUNTAIN',
                                        //         'NW' => 'NEW',
                                        //         'NOOK' => 'NOOK',
                                        //         'NR' => 'NOT REQUIRED',
                                        //         'OTLK' => 'OUTLOOK',
                                        //         'OVAL' => 'OVAL',
                                        //         'PDE' => 'PARADE',
                                        //         'PDSE' => 'PARADISE',
                                        //         'PARK' => 'PARK',
                                        //         'PKLD' => 'PARKLANDS',
                                        //         'PKWY' => 'PARKWAY',
                                        //         'PART' => 'PART',
                                        //         'PASS' => 'PASS',
                                        //         'PSGE' => 'PASSAGE',
                                        //         'PATH' => 'PATH',
                                        //         'PHWY' => 'PATHWAY',
                                        //         'PNSLA' => 'PENINSULA',
                                        //         'PIAZ' => 'PIAZZA',
                                        //         'PR' => 'PIER',
                                        //         'PL' => 'PLACE',
                                        //         'PLAT' => 'PLATEAU',
                                        //         'PLZA' => 'PLAZA',
                                        //         'PKT' => 'POCKET',
                                        //         'PNT' => 'POINT',
                                        //         'PORT' => 'PORT',
                                        //         'PROM' => 'PROMENADE',
                                        //         'PUR' => 'PURSUIT',
                                        //         'QUAD' => 'QUAD',
                                        //         'QDGL' => 'QUADRANGLE',
                                        //         'QDRT' => 'QUADRANT',
                                        //         'QY(S)' => 'QUAY',
                                        //         'QYS' => 'QUAYS',
                                        //         'RACECRSE' => 'RACECOURSE',
                                        //         'RLYSDNG' => 'RAILWAY SIDING',
                                        //         'RMBL' => 'RAMBLE',
                                        //         'RAMP' => 'RAMP',
                                        //         'RNGE' => 'RANGE',
                                        //         'RCH' => 'REACH',
                                        //         'RES' => 'RESERVE',
                                        //         'REST' => 'REST',
                                        //         'RTT' => 'RETREAT',
                                        //         'RTRN' => 'RETURN',
                                        //         'RIDE' => 'RIDE',
                                        //         'RDGE' => 'RIDGE',
                                        //         'RGWY' => 'RIDGEWAY',
                                        //         'ROWY' => 'RIGHT OF WAY',
                                        //         'RING' => 'RING',
                                        //         'RISE' => 'RISE',
                                        //         'RVR' => 'RIVER',
                                        //         'RVWY' => 'RIVERWAY',
                                        //         'RVRA' => 'RIVIERA',
                                        //         'RD' => 'ROAD',
                                        //         'RDS' => 'ROADS',
                                        //         'RDSD' => 'ROADSIDE',
                                        //         'RDWY' => 'ROADWAY',
                                        //         'RNDE' => 'RONDE',
                                        //         'RSBL' => 'ROSEBOWL',
                                        //         'RTY' => 'ROTARY',
                                        //         'RND' => 'ROUND',
                                        //         'RTE' => 'ROUTE',
                                        //         'ROW' => 'ROW',
                                        //         'RWE' => 'ROWE',
                                        //         'RUE' => 'RUE',
                                        //         'RUN' => 'RUN',
                                        //         'SECTN' => 'SECTION',
                                        //         'SWY' => 'SERVICE WAY',
                                        //         'SVWY' => 'SERVICEWAY',
                                        //         'SHUN' => 'SHUNT',
                                        //         'SDNG' => 'SIDING',
                                        //         'SLPE' => 'SLOPE',
                                        //         'SND' => 'SOUND',
                                        //         'SPUR' => 'SPUR',
                                        //         'SQ' => 'SQUARE',
                                        //         'STRS' => 'STAIRS',
                                        //         'SHWY' => 'STATE HIGHWAY',
                                        //         'STN' => 'STATION',
                                        //         'STPS' => 'STEPS',
                                        //         'STRGHT' => 'STRAIGHT',
                                        //         'STRA' => 'STRAND',
                                        //         'ST' => 'STREET',
                                        //         'STRP' => 'STRIP',
                                        //         'SBWY' => 'SUBWAY',
                                        //         'TARN' => 'TARN',
                                        //         'TCE' => 'TERRACE',
                                        //         'THOR' => 'THOROUGHFARE',
                                        //         'TLWY' => 'TOLLWAY',
                                        //         'TOP' => 'TOP',
                                        //         'TOR' => 'TOR',
                                        //         'TWR' => 'TOWER',
                                        //         'TWRS' => 'TOWERS',
                                        //         'TRK' => 'TRACK',
                                        //         'TRL' => 'TRAIL',
                                        //         'TRLR' => 'TRAILER',
                                        //         'TRI' => 'TRIANGLE',
                                        //         'TKWY' => 'TRUNKWAY',
                                        //         'TURN' => 'TURN',
                                        //         'UPAS' => 'UNDERPASS',
                                        //         'VALE' => 'VALE',
                                        //         'VLY' => 'VALLEY',
                                        //         'VDCT' => 'VIADUCT',
                                        //         'VIEW' => 'VIEW',
                                        //         'VLGE' => 'VILLAGE',
                                        //         'VLLS' => 'VILLAS',
                                        //         'VSTA' => 'VISTA',
                                        //         'WADE' => 'WADE',
                                        //         'WALK' => 'WALK',
                                        //         'WKWY' => 'WALKWAY',
                                        //         'WTRS' => 'WATERS',
                                        //         'WAY' => 'WAY',
                                        //         'WHRF' => 'WHARF',
                                        //         'WOOD' => 'WOOD',
                                        //         'WYND' => 'WYND',
                                        //         'YARD' => 'YARD',
                                        //     ])
                                        //     ->searchable()
                                        //     ->default('ALLY') // Replace with the desired default option value
                                        //     ->required(),
                                                Forms\Components\TextInput::make('billing_address_city')
                                                    ->label("Suburb")
                                                    ->required()
                                                    ->autofocus()
                                                    ->columnSpan(1),
                                                Forms\Components\Select::make('billing_address_state')
                                                    ->label("State")
                                                ->autofocus()
                                                ->columnSpan(1)
                                                ->options([
                                                    'ACT' => 'Australian Capital Territory',
                                                    'NSW' => 'New South Wales',
                                                    'NT' => 'Northern Territory',
                                                    'QLD' => 'Queensland',
                                                    'SA' => 'South Australia',
                                                    'TAS' => 'Tasmania',
                                                    'VIC' => 'Victoria',
                                                    'WA' => 'Western Australia',

                                                ])
                                                ->searchable()
                                                ->default('ACT')
                                                ->required(),
                                                Forms\Components\TextInput::make('billing_address_postal_code')
                                                    ->label("Post Code")
                                                ->required()
                                                ->autofocus()
                                                ->columnSpan(1)
                                                ->maxLength(4)
                                                ->minLength(4)
                                                ->rules(['regex:/^\d{4}$/'])
                                                ->inputMode('numeric')
                                                ->placeholder('Enter 4-digit Post Code'),
                                                Forms\Components\TextInput::make('billing_address_country')
                                                    ->label("Country")
                                                    ->default('Australia')
                                                    ->disabled()
                                                    ->required()
                                                    ->autofocus()
                                                    ->columnSpan(1),
                                                 ])
                                                ]),
                                      // Fieldset::make('Delivery Address Details')
                                            // ->schema([
                                            //     Forms\Components\Checkbox::make('is_delivery')
                                            //         ->label("Same as Street Address")
                                            //         ->reactive()
                                            //         ->afterStateUpdated(fn ($state) => $this->onIsDeliveryAddressChange($state))
                                            //         ->inline(false),
                                            //     Forms\Components\TextInput::make('d_line_one')
                                            //         ->label("Address Line One")
                                            //         ->required()
                                            //         ->hidden(fn (Closure $get): bool => $get('show_delivery_area') == false)
                                            //         ->autofocus()
                                            //         ->columnSpan(1),
                                            //     Forms\Components\TextInput::make('d_line_two')
                                            //         ->label("Address Line Two")
                                            //         // ->required()
                                            //         ->hidden(fn (Closure $get): bool => $get('show_delivery_area') == false)
                                            //         ->autofocus()
                                            //         ->columnSpan(1),
                                            //     Forms\Components\TextInput::make('d_postal_code')
                                            //         ->label("Post Code")
                                            //         ->hidden(fn (Closure $get): bool => $get('show_delivery_area') == false)
                                            //         ->required()
                                            //         ->autofocus()
                                            //         ->columnSpan(1),
                                            //     Forms\Components\TextInput::make('d_city')
                                            //         ->label("Suburb")
                                            //         ->hidden(fn (Closure $get): bool => $get('show_delivery_area') == false)
                                            //         ->required()
                                            //         ->autofocus()
                                            //         ->columnSpan(1),
                                            //     Forms\Components\TextInput::make('d_state')
                                            //         ->label("State")
                                            //         ->hidden(fn (Closure $get): bool => $get('show_delivery_area') == false)
                                            //         ->required()
                                            //         ->autofocus()
                                            //         ->columnSpan(1),
                                            //     Forms\Components\TextInput::make('d_country')
                                            //         ->label("Country")
                                            //         ->hidden(fn (Closure $get): bool => $get('show_delivery_area') == false)
                                            //         ->required()
                                            //         ->autofocus()
                                            //         ->columnSpan(1),
                                            //     ])
                                            // ->columns(4),

                                            // Fieldset::make('Account Settings')
                                            // ->schema([
                                            //     Forms\Components\Select::make('retail_account_name')
                                            //     ->label("Account Name")
                                            //     // ->required()
                                            //     ->default('60000500 Aussiecom')
                                            //     // ->hint('[Forgotten your password?](forgotten-password)')
                                            //     // ->helperText('Your full name here, including any middle names.')
                                            //     ->options([
                                            //         '60000500 Aussiecom' => '60000500 Aussiecom',
                                            //     ]),
                                            //     ])
                                            // ->columns(2),
                                    ])->columns(2),

                                    // Fieldset::make('Account Settings')
                                    // ->hidden(fn (Closure $get): bool => $get('show_new_customer') == false)
                                    // ->schema([
                                    // Grid::make()
                                    //     ->columns(6)
                                    //     ->hidden(fn (Closure $get): bool => $get('show_new_customer') == false)
                                    //     ->schema([
                                    //         Forms\Components\Toggle::make('allow_override_rate')->inline(false)->default(false),
                                    //         Forms\Components\Toggle::make('payments_allowed')->inline(false),
                                    //         Forms\Components\Toggle::make('auto_apply_payments')->inline(false),
                                    //         Forms\Components\Toggle::make('print_statements')->inline(false),
                                    //         Forms\Components\Toggle::make('send_statement_by_email')->inline(false),
                                    //         Forms\Components\Toggle::make('shared_credit_policy')->inline(false),
                                    //         Forms\Components\Toggle::make('consolidate_statements')->inline(false),
                                    //         Forms\Components\Toggle::make('fin_change_apply')->inline(false),
                                    //         Forms\Components\Toggle::make('small_balance_allow')->inline(false),
                                    //         Forms\Components\Toggle::make('paper_bill')->inline(false),
                                    //         Forms\Components\Toggle::make('email_bill')->inline(false),
                                    //     ])
                                    // ])

                                ])

                        ]),
                    Wizard\Step::make('enduser_details')
                        ->label('End User Details')
                        ->afterValidation(function ($state, $livewire, $component) {
                            if($this->port_or_new_number == "port"){
                                if($this->existing_or_new_customer == "new"){
                                    $this->loosing_carrier_date_of_birth = $this->date_of_birth;
                                    // $this->loosing_carrier_address = $this->line_one.", ".$this->line_two.", ".$this->city.", ".$this->state.", ".$this->postal_code;
                                    // $this->end_user_name = $this->first_name." ".$this->last_name;
                                    // $this->end_user_email = $this->email;
                                    // $this->end_user_date_of_birth = $this->date_of_birth;
                                    // $this->end_user_address_line_one = $this->line_one;
                                    // $this->end_user_address_line_two = $this->line_two;
                                    // $this->end_user_city = $this->city;
                                    // $this->end_user_country = $this->country;
                                    // $this->end_user_state = $this->state;
                                    // $this->end_user_postal_code = $this->postal_code;
                                }else{

                                    // $this->loosing_carrier_date_of_birth = isset($this->select_retail_customer['DateOfBirth'])? $this->select_retail_customer['DateOfBirth']: "1970-01-01";
                                    $this->loosing_carrier_date_of_birth = $this->end_user_date_of_birth;
                                    // $this->loosing_carrier_address = $this->retail_account_address_details;
                                }


                            }
                        })
                        ->icon('polaris-minor-customers-filled')
                        ->columns(1)
                            ->schema([
                                Grid::make(2)
                                // ->hidden(fn (Closure $get): bool => $get('show_new_customer') == false)
                                ->schema([
                                    Fieldset::make('Customer Details')
                                        ->schema([
                                            Forms\Components\Select::make('end_user_type')
                                                ->label("Type")
                                                ->columns(4)
                                                // ->default('default')


                                                ->reactive()
                                                ->required()
                                                ->afterStateUpdated(fn ($state) => $this->onCustomerTypeChange($state))
                                                ->options([
                                                    'Corporation' => 'Business',
                                                    'Individual' => 'Residential',
                                            ]),
                                            Forms\Components\Select::make('end_user_title')
                                                ->label($this->enduser_title_label)
                                                // ->required()
                                                ->default('basic')
                                                ->options([
                                                    'Mr' => 'Mr',
                                                    'Mrs' => 'Mrs',
                                                    'Miss' => 'Miss',
                                                    'Ms' => 'Ms',
                                                    'Dr' => 'Dr',
                                                    'Mr/s' => 'Mr/s',
                                                ]),
                                            Forms\Components\TextInput::make('end_user_first_name')
                                            ->label("$this->enduser_firstname_label")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                            Forms\Components\TextInput::make('end_user_last_name')
                                            ->label("$this->enduser_lastname_label")
                                            ->required()
                                            ->autofocus()
                                            ->columnSpan(1),
                                            Forms\Components\TextInput::make('end_user_email')
                                                ->label("Email")
                                        		->required()
                                                ->email()
                                                ->autofocus()
                                                ->columnSpan(1),
                                            Forms\Components\DatePicker::make('end_user_date_of_birth')
                                                ->label('Date of Birth')
                                                ->displayFormat('d-m-Y')
                                                ->hidden(fn (Closure $get): bool => $get('show_dob') == false)
                                                //->required()
                                                // ->minDate(now()->subYears(50))
                                                // ->maxDate(now()->subYears(18))
                                                // ->default(now()->subYears(18))
                                            ])
                                        ->columns(4),
                                        Fieldset::make('Street Address')
                                        ->schema([
                                            Forms\Components\TextInput::make('end_user_address_line_one')
                                                ->label("Address Line One")
                                                ->required()
                                                ->autofocus()
                                                ->columnSpan(1),
                                            Forms\Components\TextInput::make('end_user_address_line_two')
                                                ->label("Address Line Two")
                                                ->autofocus()
                                                ->columnSpan(1),
                                            Forms\Components\TextInput::make('end_user_city')
                                                ->label("City")
                                                ->required()
                                                ->autofocus()
                                                ->columnSpan(1),
                                            Forms\Components\Select::make('end_user_state')
                                                ->label("State")
                                                ->autofocus()
                                                ->columnSpan(1)
                                                ->options([
                                                    'ACT' => 'Australian Capital Territory',
                                                    'NSW' => 'New South Wales',
                                                    'NT' => 'Northern Territory',
                                                    'QLD' => 'Queensland',
                                                    'SA' => 'South Australia',
                                                    'TAS' => 'Tasmania',
                                                    'VIC' => 'Victoria',
                                                    'WA' => 'Western Australia',

                                                ])
                                                ->searchable()
                                                ->default('ACT')
                                                ->required(),

                                            Forms\Components\TextInput::make('end_user_postal_code')
                                                ->label("Post Code")
                                                ->required()
                                                ->autofocus()
                                                ->columnSpan(1)
                                        		->maxLength(4)
                                                ->minLength(4)
                                                ->rules(['regex:/^\d{4}$/'])
                                                ->inputMode('numeric')
                                                ->placeholder('Enter 4-digit Post Code'),
                                            Forms\Components\TextInput::make('end_user_country')
                                                ->label("Country")
                                                ->required()
                                                ->default('AUSTRALIA')
                                                ->autofocus()
                                                ->columnSpan(1),
                                            ])
                                        ->columns(4),
                                ])->columns(2),
                            ]),
                Wizard\Step::make('port_or_new_number')
                    ->label('Port OR New Number')
                    ->icon('gmdi-sim-card')
                    ->columns(1)
                        ->schema([
                        	Forms\Components\Radio::make('sim_type')
                                ->label('Type of SIM')
                                ->options([
                                    'Physical' => 'Physical',
                                    'eSIM' => 'eSIM'
                                ])
                                ->default('physical')
                                ->inline(),
                            Forms\Components\Radio::make('port_or_new_number')
                                ->label('Port or New Number')
                                ->options([
                                    'port' => 'Port a Number',
                                    'new' => 'Need a New Number'
                                ])
                                ->default('port')
                                ->reactive()
                                ->afterStateUpdated(fn ($state) => $this->onPortOrNewNumber($state))
                                ->inline(),

                            Grid::make(3)
                                ->hidden(fn (Closure $get): bool => $get('show_port_details') == false)
                                ->schema([
                                    Forms\Components\Select::make('port_payment_type')
                                        ->label("Current Payment Type")
                                        ->required()
                                        ->hintColor('primary')
                                        ->disablePlaceholderSelection()
                                        ->reactive()
                                        ->afterStateUpdated(fn ($state) => $this->onPortPaymentTypeChange($state))
                                        // ->hintIcon('heroicon-s-plus-circle')
                                        // ->hint(new HtmlString('<a href="#" wire:click="show_reseller_packagesCustomerCreateInputs"><b>create customer</b></a>'))
                                        ->searchable()
                                        ->options([
                                            'prepaid' => 'Prepaid',
                                            'postpaid' => 'Postpaid',
                                        ]),
                                    Forms\Components\TextInput::make('mobile_number_to_port')
                                    ->label("Mobile Number to Port")
                                    ->required()
                                    ->autofocus()
                                    ->columnSpan(1)
                                    ->maxLength(10)  // This limits the input to 10 characters
    								->minLength(10)  // This ensures that the input has at least 10 characters
    								->rules(['regex:/^\d{10}$/'])  // This ensures that the input is exactly 10 digits
    								->inputMode('numeric')  // This sets the input mode to numeric for mobile keyboards
    								->placeholder('Enter 10-digit mobile number'),
                                    Forms\Components\TextInput::make('loosing_carrier')

                                    ->hidden(fn (Closure $get): bool => $get('show_loosing_carrier_account') == false)
                                        ->label("Losing Carrier")
                                        // ->required()
                                        // ->autofocus()
                                        ->columnSpan(1),
                                    Forms\Components\DatePicker::make('loosing_carrier_date_of_birth')
                                        ->label("DOB")
                                        ->displayFormat('d-m-Y')
                                        ->required()
                                        ->hidden(fn (Closure $get): bool => $get('show_loosing_carrier_date_of_birth') == false),
                                        // ->required()
                                        // ->autofocus(
                                        // ->minDate(now()->subYears(50))
                                        // ->maxDate(now()->subYears(18))
                                        // ->default(now()->subYears(18)),
                                        // ->columnSpan(1),
                                    Forms\Components\TextInput::make('loosing_carrier_retail_account')
                                        ->label("Losing Carrier Retail Account")
                                        ->hidden(fn (Closure $get): bool => $get('show_loosing_carrier_account') == false)
                                        ->required()
                                        // ->autofocus()
                                        ->columnSpan(1),
                                    // Forms\Components\TextInput::make('loosing_carrier_address')
                                    //     ->label("Losing Carrier Address")
                                    //     ->hidden(fn (Closure $get): bool => $get('show_loosing_carrier_account') == false)
                                    //     // ->required()
                                    //     // ->autofocus()
                                    //     ->columnSpan(1),

                                ])->columns(3),

                            Grid::make(1)
                                ->hidden(fn (Closure $get): bool => $get('show_port_details') == true)
                                ->schema([
                                    // Forms\Components\Select::make('simcard_id')
                                    //     ->label("SIM Card")
                                    //     ->searchable()
                                    //     ->required()
                                    //     ->options(function () {
                                    //         return  SimCard::where('status','Available')->where('reseller_id',$this->reseller_id)->limit(10)->get()->pluck('sim_card_code','id');
                                    //     }),

                                    // Forms\Components\Select::make('new_pool_mobile_number')
                                    //     ->label("New Mobile Number")
                                    //     ->hintIcon('gmdi-refresh')
                                    //     ->hint(new HtmlString('<a href="#" wire:click="refreshMobileNumbers"><b>Refresh</b></a>'))
                                    //     ->searchable()
                                    //     ->required()
                                    //     ->options(function () {
                                    //         return  $this->pool_mobile_numbers;

                                    Placeholder::make('')
                                ->content(new HtmlString('<div style="padding: 20px; ">
                                <p>A new number will be allocated when the SIM is activated by the end user</p>
                            </div>'))

                                // }),


                                ]),


                    ]),


            ])
            // ->skippable($this->is_skippable)
            ->submitAction(new HtmlString(Blade::render(<<<BLADE
            <x-filament::button
                type="submit"
                size="sm"
                wire:loading.attr="disabled"
            >

                Submit
                <span wire:loading>Processing...</span>
            </x-filament::button>


            BLADE)))
        ];
    }

    // public function updated($currentStep)
    // {
    //     // dd($currentStep);
    //     if ($currentStep === 'Account Details') {
    //         // Logic to execute on "Next" button click
    //         // This could be a method call or any other logic
    //         $this->onNextButtonClick();
    //     }
    // }

    // public function onNextButtonClick()
    // {
    //     dd($this->line_one);
    // }

    public function loadSellcommUsers($search_keyword){
        $customers = [];

        $refresh_token_response = $this->selcommBURefreshToken();

        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                $completeResponse = $this->selcommAutoComplete($access_token_response['body'],$search_keyword);
                if($completeResponse['body'] != null && $completeResponse['success'] == 1){
                    $accounts = $completeResponse['body'];

                    for($i=0;$i< count($accounts); $i++){
                        // dd($accounts[$i]);
                        //Return Customers only in Active status
                        if($accounts[$i]['Status'] === 'Active')
                        {
                            $customers[$accounts[$i]['ContactCode']] = $accounts[$i]['ContactCode']."-".$accounts[$i]['Name'];
                        }
                    }
                    return $customers;
                }else{
                    //return $customers;
                    return [];
                }


                // THIS IS FOR LATER USE TRYING TO INCREASE PERFORMACE WITH USING BU TOKEN ALREADY GENERATED.
                // BECAUSE IN HERE USING REFRESH TOKEN TO GENERATE NEW ACCESS TOKEN

                // $refresh_token = $this->selcommBURefreshToken();
                // if($refresh_token['body'] != null){
                //     $access_token = $this->selcommBUAccessToken($refresh_token['body']);
                //     if($access_token['body'] != null){
                //         $completeResponse = $this->selcommAutoComplete($access_token['body'],$search_keyword);
                //         $accounts = $completeResponse['body'];
                //         $account_codes = [];
                //         for($i=0;$i< count($accounts); $i++){
                //             // dd($accounts[$i]);
                //             $account_codes[$accounts[$i]['ContactCode']] = $accounts[$i]['ContactCode']."-".$accounts[$i]['Name'];
                //         }
                //         return $account_codes;
                //     }else{
                //         return [];
                //     }

                // }else{
                //     return [];
                // }



                // return Customer::where('disable_account',0)->with('customercontactinfos')->pluck('customer_code', 'id');
                // ->mapWithKeys(function ($customer) {
                //     if($customer->customercontactinfos !== null && $customer->customercontactinfos->first_name !== null){
                //         return [$customer->id => $customer->customer_code . ' - ' . $customer->customercontactinfos->first_name.' '.$customer->customercontactinfos->last_name];

                //     }else {
                //         return [$customer->id => $customer->customer_code ];
                //     }
                // })
            }
        }

    }

    public function selcommAutoComplete($access_token,$search_keyword){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $body = '"'.env('BU_ACCOUNT_PASSWORD').'"';


                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/AutoComplete?SearchString='.$search_keyword.'&BusinessUnitCode='.$this->reseller_bu_code.'&SkipRecords=0&TakeRecords=100&api-version=1.0');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
            return $res;
        }
    }


    public function getCustomerFromSelcomm($access_token,$account_id){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {


                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/Basic/AccountCode/'.$account_id.'?api-version=1.0');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
            return $res;
        }
    }

    public function selcommBURefreshToken(){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Basic '.env('BU_BASIC_AUTH')
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $body = '"'.env('BU_ACCOUNT_PASSWORD').'"';


            $r = $client->request('POST', 'https://api.selcomm.com/authentication/Buroserv/SelcommUser/'.env('BU_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
                    'body' => $body
                ]);

                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {

            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
            return $res;
        }

    }

    public function selcommBUAccessToken($refresh_token){
        // dd($refresh_token);
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$refresh_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {


            $r = $client->request('POST', 'https://api.selcomm.com/authentication/SelcommUser/Token/Access?api-version=3.1');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'access token error'
            ];
            return $res;
        }
    }



    public function onExistingOrNewCustomer($state)
    {
        if($state != null){
            if($state == "new"){
                $this->show_new_customer = true;
            }else{
                $this->show_new_customer = false;
            }
        }else{
            $this->is_single_add = false;
        }
    }

    public function onPortOrNewNumber($state)
    {
        if($state != null){
            if($state == "new"){
                $this->show_port_details = false;
                $this->show_new_number_message = true;
            }else{
                $this->show_port_details = true;
                $this->show_new_number_message = false;
            }
        }else{
            $this->is_single_add = false;
        }
    }

    public function onIsBillingChange($state){
        if($state == true){
            //$this->billing_unit_type = $this->unit_type;
            //$this->billing_unit_no = $this->unit_no;
            //$this->billing_street_type = $this->street_type;
            $this->billing_address_line_one = $this->street_no;
            $this->billing_address_line_two = $this->street_name;
            $this->billing_address_postal_code = $this->postal_code;
            $this->billing_address_city = $this->city;
            $this->billing_address_state = $this->state;
            $this->billing_address_country = $this->country;
        }else{
            //$this->billing_unit_type = "";
            //$this->billing_unit_no = "";
            //$this->billing_street_type = "";
            $this->billing_address_line_one = "";
            $this->billing_address_line_two = "";
            $this->billing_address_postal_code = "";
            $this->billing_address_city = "";
            $this->billing_address_state ="";
            $this->billing_address_country = $this->country;
        }

    }




    public function onIsDeliveryAddressChange($state){
        if($state){
            $this->d_line_one = $this->line_one;
            $this->d_line_two = $this->line_two;
            $this->d_postal_code = $this->postal_code;
            $this->d_city = $this->city;
            $this->d_state = $this->state;
            $this->d_country = $this->country;
            $this->show_delivery_area = false;

        }else{
            $this->d_line_one = "";
            $this->d_line_two = "";
            $this->d_postal_code = "";
            $this->d_city = "";
            $this->d_state ="";
            $this->d_country = "";

            $this->show_delivery_area = true;
        }
    }

    public function submit()
    {

        // dd($this->cost_centre_name);

        $data = $this->form->getState();
        // if($data['existing_or_new_customer']=="new")
        // {
        //     $data['allow_override_rate'] = $this->checkToggleData($data['allow_override_rate']);
        //     $data['payments_allowed'] = $this->checkToggleData($data['payments_allowed']);
        //     $data['auto_apply_payments'] = $this->checkToggleData($data['auto_apply_payments']);
        //     $data['print_statements'] = $this->checkToggleData($data['print_statements']);
        //     $data['send_statement_by_email'] = $this->checkToggleData($data['send_statement_by_email']);
        //     $data['shared_credit_policy'] = $this->checkToggleData($data['shared_credit_policy']);
        //     $data['consolidate_statements'] = $this->checkToggleData($data['consolidate_statements']);
        //     $data['fin_change_apply'] = $this->checkToggleData($data['fin_change_apply']);
        //     $data['small_balance_allow'] = $this->checkToggleData($data['small_balance_allow']);
        //     $data['paper_bill'] = $this->checkToggleData($data['paper_bill']);
        //     $data['email_bill'] = $this->checkToggleData($data['email_bill']);
        // }
        $orderCreateResponse = $this->continueExecution($data);
        return redirect($orderCreateResponse);
        // return to_route('orders.index',['order_status' => 'new-order']);


    }

     protected function continueExecution($data)
    {
/*
        //
        //  START SAVE DB DATA
        //
        */
        // $data = $this->sessionData;
        $cardResponseData = $this->orderCreateCard($data);
        // $cardResponseData['order_id'] = "2034578";
        if($cardResponseData['order_id'] !== 0){

            //
            // IF BUROSERV DONT NEED TO SELECT SIM CARD IN ORDER CREATION,
            // SO WE DONT NEED TO RUN OCTATE API HERE
            //

            //temp code remove when octane is restore
            if($data['port_or_new_number'] == "new"){
                // $mobile_number = MobileNumberPool::find($data['new_pool_mobile_number'])->mobile_number;
                $mobile_number = "N/A";
            }else{
                $mobile_number = $data['mobile_number_to_port'];
            }
            $octaneResponse['reserve_mobile_number'] =  $mobile_number;

            //end tempcode

            if($octaneResponse['reserve_mobile_number'] !== 0){

                //selcomm customer create
                if(isset($data['existing_or_new_customer'])){
                    if($data['existing_or_new_customer'] === "new"){

                        if($data['retail_package_id'] != null){
                            // NEED TO CREATE ACCOUNT IN BW AND BU IN SELCOMM

                        }else{
                            // NEED TO CREATE ONLY BW ACCOUNT IN SELCOMM

                        }

						$refresh_token_response = $this->selcommBURefreshToken();
                        if($refresh_token_response['success'] == 1)
                        {
                            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
                            if($access_token_response['success'] == 1)
                            {
                                $selcomResponse = $this->selcommAccountCreate($access_token_response['body'],$data);
                                if($selcomResponse['customer_id'] !== 0)
                                {
                                    $customer_id = $selcomResponse['customer_id'];

                                    // SET CREDIT CONTROL PLAN   // NEED TO UNCOMMENT WHEN SELCOMM API WAS SUCCESS
                                    $credit_control_plant_response = $this->selcommBUSetCreditControlPlan($access_token_response['body'],$customer_id);
                                    if($credit_control_plant_response['success'] != 1){
                                        $selcomm_trace_log = new SelcommTraceLog();
                                        $selcomm_trace_log->is_bu = true;
                                        $selcomm_trace_log->contact_code = $customer_id;
                                        $selcomm_trace_log->order_id = 0;
                                        $selcomm_trace_log->action_type = 'set-credit-control-plan';
                                        $selcomm_trace_log->response = $credit_control_plant_response['body'];
                                        $selcomm_trace_log->metadata = "";
                                        $selcomm_trace_log->save();

                                    }

                                }else{
                                    $customer_id = 0;
                                }
                            }
                        }

                    }else{
                        $customer_id = $data['customer_id'];
                    }
                }else{
                    $customer_id = 0;
                }

                // if(isset($data['port_or_new_number'])){
                //     //need to implement enums
                //     if($data['port_or_new_number'] === "new"){
                //         $new_pool_mobile = MobileNumberPool::find($data['new_pool_mobile_number']);
                //         $mobile_number = $new_pool_mobile->mobile_number;
                //     }else{
                //         $mobile_number = $data['mobile_number'];
                //     }
                // }
                if(isset($data['retail_discount_type'])){
                    if($data['retail_discount_type'] == 'dollar'){
                        $dollar_discount = $data["retail_discount"];
                    }else{
                        $dollar_precentage = $data["retail_discount"];
                    }
                }

                //Set Vendor Product ID and Datapool id(if pool compatible)
                if(isset($data['wholesale_package_option_id']))
                {
                    $wholesalePackageOption = WholesalePackageOption::find($data['wholesale_package_option_id']);

                    if($wholesalePackageOption != null)
                    {
                        $vendorProduct = $wholesalePackageOption->getVendor($wholesalePackageOption->vendor_inventory_id);

                        if($vendorProduct != null)
                        {
                            $this->vendor_product_id = $vendorProduct->id;

                            if($vendorProduct->datapool && isset($data['datapool_id']))
                            {
                                $this->datapool_id = $data['datapool_id'];
                                $this->datapool = DataPool::find($this->datapool_id);
                            }
                        }
                    }
                }

                $checkRes = $this->generateLuhnCheckDigit($cardResponseData['order_id']);
                $orderid_with_checkres = $cardResponseData['order_id'].$checkRes;


                // AS a request from buroserv, implemented the data saving in two database in reseller tenant
                // and and admin tenant if selected reseller
                // Not and Admin
                // Duplicate Data in two different databases

                //Set end user addresses to be saved in database
                if(isset($data['existing_or_new_customer'])){
                    if($data['existing_or_new_customer'] === "new")
                    {
                        $this->unit_type = isset($data["unit_type"]) ? $data["unit_type"] : "";
                        $this->unit_no = isset($data["unit_no"]) ? $data["unit_no"] : "";

                        //Set Address Line 1 and Line 2
                        if($this->unit_type == "" and $this->unit_no == "")
                        {
                            $address_line_1 = $data["street_no"]." ".$data["street_name"]." ".$data["street_type"];
                            $address_line_2 = "";
                        }
                        else
                        {
                            $address_line_1 = $this->unit_type." ".$this->unit_no;
                            $address_line_2 = $data["street_no"]." ".$data["street_name"]." ".$data["street_type"];
                        }

                    }
                    else
                    {
                        $address_line_1 = isset($data['end_user_address_line_one']) ? trim($data['end_user_address_line_one']) : "";
                        $address_line_2 = isset($data['end_user_address_line_two']) ? trim($data['end_user_address_line_two']) :"";

                        //No Need this extraction anymore as api does the job
                        /*
                        //Extract address types from updated address
                        $unitDetails = $this->extractUnitAddressComponents($address_line_1." ".$address_line_2);
                        $this->unit_type   = trim($unitDetails['unit_type']);
                        $this->unit_no     = trim($unitDetails['unit_no']);

                        //Update street details by splitting address into parts
                        $streetDetails = $this->extractStreetAddressComponents($address_line_1." ".$address_line_2);
                        $this->street_type   = trim(strtoupper($streetDetails['street_type']));
                        $this->street_name   = trim($streetDetails['street_name']);
                        $this->street_no     = trim($streetDetails['street_number']);
                        */

                        //Get the mapped type key directly using extracted street and unit types
                        $this->street_type  = $this->getStreetTypeKey($this->street_type );
                        $this->unit_type = $this->getUnitTypeKey($this->unit_type);
                    }

                }
                else
                {
 					$address_line_1 = isset($data['end_user_address_line_one']) ? trim($data['end_user_address_line_one']) : "";
                    $address_line_2 = isset($data['end_user_address_line_two']) ? trim($data['end_user_address_line_two']) :"";

                    $this->street_type  = $this->getStreetTypeKey($this->street_type );
                    $this->unit_type = $this->getUnitTypeKey($this->unit_type);
  
                }


                if($this->reseller_tenant_id != "admin2"){

                    // Find the wholesale package code and option code
                    // Find the retail package code and option code
                    if($this->tenant_id == 'admin2'){
                        // need to get correct wholesale and reatails data from tenant DB
                        tenancy()->initialize("admin2");
                        //first collect admin data
                        $admin_wholesale_package = WholesalePackage::find($data["wholesale_package_id"]);
                        $admin_wholesale_package_option = WholesalePackageOption::find($data["wholesale_package_option_id"]);
                        if(isset($data['retail_package_id'])){
                            $admin_retail_package = RetailPackage::find($data["retail_package_id"]);

                        }
                        if(isset($data['retail_package_option_id'])){
                            $admin_retail_package_option = RetailPackageOption::find($data["retail_package_option_id"]);

                        }
                        tenancy()->initialize($this->reseller_tenant_id);
                        // collect tenant data
                        $tenant_wholesale_package = WholesalePackage::where('wholesale_package_code',$admin_wholesale_package->wholesale_package_code)->first();
                        $tenant_wholesale_package_option = WholesalePackageOption::where('wholesale_package_id', $tenant_wholesale_package->id)
                                                                                ->where('wholesale_package_option_code',$admin_wholesale_package_option->wholesale_package_option_code)
                                                                                ->first();
                        $selected_wholesale_id = $tenant_wholesale_package->id;
                        $selected_wholesale_optioin_id = $tenant_wholesale_package_option->id;if(isset($data['retail_package_id'])){
                            $tenant_retail_package = RetailPackage::where('retail_package_code',$admin_retail_package->retail_package_code)->first();
                            $selected_retail_id = $tenant_retail_package->id;
                        }
                        if(isset($data['retail_package_option_id'])){
                            $tenant_retail_package_option = RetailPackageOption::where('retail_package_id', $tenant_retail_package->id)
                                                                                ->where('retail_package_option_code',$admin_retail_package_option->retail_package_option_code)
                                                                                ->first();
                            $selected_retail_optioin_id = $tenant_retail_package_option->id;
                        }

                    }else{
                        tenancy()->initialize($this->reseller_tenant_id);
                        //first collect admin data
                        $tenant_wholesale_package = WholesalePackage::find($data["wholesale_package_id"]);
                        $tenant_wholesale_package_option = WholesalePackageOption::find($data["wholesale_package_option_id"]);
                        $selected_wholesale_id = $tenant_wholesale_package->id;
                        $selected_wholesale_optioin_id = $tenant_wholesale_package_option->id;
                        if(isset($data['retail_package_id'])){
                            $tenant_retail_package = RetailPackage::find($data["retail_package_id"]);
                            $selected_retail_id = $tenant_retail_package->id;
                        }
                        if(isset($data['retail_package_option_id'])){
                            $tenant_retail_package_option = RetailPackageOption::find($data["retail_package_option_id"]);
                            $selected_retail_optioin_id = $tenant_retail_package_option->id;
                        }


                    }

                    tenancy()->initialize($this->reseller_tenant_id);
                

                    //Find tenant datapool
                        //$tenant_dataPoolID = $this->datapool_id;
                    if(isset($this->datapool) && $this->datapool != null)
                    {
                        $this->tenant_datapool  = DataPool::where('datapool_id',$this->datapool->datapool_id)->first();
                        if($this->tenant_datapool != null)
                        {
                            $tenant_datapool_id = $this->tenant_datapool->id;
                        }
                        else
                        {
                            $tenant_datapool_id = null;
                        }
                    }
                    else
                    {
                        $tenant_datapool_id = null;
                    }
                
                
                    $order = new Order();
                    $order->company_id = 1; //set correct company ID
                    $order->order_id = $orderid_with_checkres;
                    $order->octane_order_id = 0;
                    $order->order_status = "new-order";
                    $order->mobile_number = $octaneResponse['reserve_mobile_number'];
                    $order->retail_account_name = "";
                    // $order->site = $data["cost_centre"];
                    $order->cost_centre = $data["cost_centre"];
                    $order->cost_centre_name = $this->cost_centre_name;
                    $order->credit_control_plan_name = $this->credit_control_plan_name;
                    $order->credit_control_plan_id = $this->credit_control_plan_id;
                    $order->customer_id = $customer_id;
                    $order->wholesale_package_id = isset($selected_wholesale_id) ? $selected_wholesale_id : 0;
                    $order->wholesale_package_option_id = isset($selected_wholesale_optioin_id) ? $selected_wholesale_optioin_id : 0;
                    $order->retail_package_id = isset($selected_retail_id) ? $selected_retail_id : 0;
                    $order->retail_package_option_id = isset($selected_retail_optioin_id) ? $selected_retail_optioin_id : 0;
                    $order->retails_discount_mrc_dollar = isset($dollar_discount) ? $dollar_discount : 0;
                    $order->retails_discount_mrc_precentage = isset($dollar_precentage) ? $dollar_precentage : 0;
             		// $order->reseller_id = $data["reseller_id"];
                    $order->reseller_id = 1; //as tenant reseller id is always 1
                    //$order->data_pool_id = isset($data['data_pool_id']) ? $data['data_pool_id'] : null;
                    $order->end_user_name = isset($data['end_user_name']) ? $data['end_user_name'] : $data['end_user_first_name']." ".$data['end_user_last_name'];
                    $order->end_user_first_name = $data["end_user_first_name"];
                    $order->end_user_last_name = $data["end_user_last_name"];
                    $order->end_user_type = $data["end_user_type"];
                    $order->end_user_email = $data["end_user_email"];
                    $order->end_user_date_of_birth = isset($data["end_user_date_of_birth"]) ? $data["end_user_date_of_birth"] : "";
                    $order->end_user_address_line_one = $address_line_1;
                    $order->end_user_address_line_two = $address_line_2;
                    $order->city = $data["end_user_city"];
                    $order->state = $data["end_user_state"];
                    $order->country = $data["end_user_country"];
                    $order->unit_type = isset($data['unit_type']) ? $data['unit_type'] : $this->unit_type;
                    $order->unit_no = isset($data['unit_no']) ? $data['unit_no'] : $this->unit_no;
                    $order->street_no = isset($data['street_no']) ? $data['street_no'] : $this->street_no;
                    $order->street_name = isset($data['street_name']) ? $data['street_name'] : $this->street_name;
                    $order->street_type = isset($data['street_type']) ? $data['street_type'] : $this->street_type;
                    $order->postal_code = $data["end_user_postal_code"];
                    $order->created_by_id = auth()->user()->id;
                    $order->order_by_user = auth()->user()->name;
                    $order->customer_reference = $data['reseller_referance_number'];
                	$order->sim_type=$data['sim_type'];
                    $order->vendor_product_id = $this->vendor_product_id;
                    $order->data_pool_id = $tenant_datapool_id;
                    $order->end_user_billing_address = $this->retail_account_billing_address;
                	$order->excess_spend_limit = isset($data['excess_spend_limit']) ? $data['excess_spend_limit'] : 80700;
                    $order->save();

                    $tenant_order =Order::latest()->first();

                    if(isset($data['port_or_new_number'])){
                        //need to implement enums
                        if($data['port_or_new_number'] === "port"){
                            $order_id = Order::latest()->first()->id;
                            $porting_details = new PortingDetails();
                            $porting_details->mobile_number = $mobile_number;
                            $porting_details->order_id = $order_id;
                            $porting_details->port_payment_type = isset($data['port_payment_type']) ? $data['port_payment_type'] : '';
                            $porting_details->loosing_carrier = isset($data['loosing_carrier']) ? $data['loosing_carrier'] : '';
                            $porting_details->loosing_carrier_address = "";
                            $porting_details->loosing_carrier_account = isset($data['loosing_carrier_retail_account']) ? $data['loosing_carrier_retail_account'] : null;
                            $porting_details->date_of_birth = isset($data['loosing_carrier_date_of_birth']) ? $data['loosing_carrier_date_of_birth'] : '1970-01-01';
                            $porting_details->save();
                            // $
                        }
                    }
                }

                // When tenant reseller place the order need to compare the admin wholesale and retails packages and options

                if($this->tenant_id == 'admin2'){
                    // need to get correct wholesale and reatails data from tenant DB
                    tenancy()->initialize("admin2");
                    //first collect admin data
                    $admin_wholesale_package = WholesalePackage::find($data["wholesale_package_id"]);
                    $admin_wholesale_package_option = WholesalePackageOption::find($data["wholesale_package_option_id"]);
                    $selected_wholesale_id = $admin_wholesale_package->id;
                    $selected_wholesale_optioin_id = $admin_wholesale_package_option->id;
                    if(isset($data['retail_package_id'])){
                        $admin_retail_package = RetailPackage::find($data["retail_package_id"]);
                        $selected_retail_id = $admin_retail_package->id;
                    }
                    if(isset($data['retail_package_option_id'])){
                        $admin_retail_package_option = RetailPackageOption::find($data["retail_package_option_id"]);
                        $selected_retail_optioin_id = $admin_retail_package_option->id;
                    }

                }else{
                    tenancy()->initialize($this->tenant_id);
                    //first collect admin data
                    $tenant_wholesale_package = WholesalePackage::find($data["wholesale_package_id"]);
                    $tenant_wholesale_package_option = WholesalePackageOption::find($data["wholesale_package_option_id"]);
                    if(isset($data['retail_package_id'])){
                        $tenant_retail_package = RetailPackage::find($data["retail_package_id"]);

                    }
                    if(isset($data['retail_package_option_id'])){
                        $tenant_retail_package_option = RetailPackageOption::find($data["retail_package_option_id"]);

                    }

                    tenancy()->initialize("admin2");
                    // collect tenant data
                    $admin_wholesale_package = WholesalePackage::where('wholesale_package_code',$tenant_wholesale_package->wholesale_package_code)->first();
 					$admin_wholesale_package_option = WholesalePackageOption::where('wholesale_package_id', $admin_wholesale_package->id)
                                                                            ->where('wholesale_package_option_code',$tenant_wholesale_package_option->wholesale_package_option_code)
                                                                            ->first();
                    $selected_wholesale_id = $admin_wholesale_package->id;
                    $selected_wholesale_optioin_id = $admin_wholesale_package_option->id;
                    if(isset($data['retail_package_id'])){
                        $admin_retail_package = RetailPackage::where('retail_package_code',$tenant_retail_package->retail_package_code)->first();
                        $selected_retail_id = $admin_retail_package->id;
                    }
                    if(isset($data['retail_package_option_id'])){
                        $admin_retail_package_option = RetailPackageOption::where('retail_package_id', $admin_retail_package->id)
                                                                            ->where('retail_package_option_code',$tenant_retail_package_option->retail_package_option_code)
                                                                            ->first();
                        $selected_retail_optioin_id = $admin_retail_package_option->id;
                    }
                }

                tenancy()->initialize("admin2");
                //Get Reseller in Admin Database
                if($this->tenant_id != 'admin2')
                {
                    $reseller_id_in_adminDB = 0;
                    $datapool_id_in_adminDB = 0;

                    if($this->reseller != null)
                    {
                        $reseller_in_adminDB = Reseller::where('tenant_id',$this->reseller->tenant_id)->first();

                        if($reseller_in_adminDB != null)
                        {
                            $reseller_id_in_adminDB = $reseller_in_adminDB->id;

                            if($this->tenant_datapool != null)
                            {
                                tenancy()->initialize(tenant: "admin2");
                                $admin_datapool   = DataPool::where('datapool_id',$this->tenant_datapool->datapool_id)->first();

                                if($admin_datapool != null)
                                {
                                    $datapool_id_in_adminDB = $admin_datapool->id;
                                }

                            }

                        }
                    }
                }
                else
                {
                    $reseller_id_in_adminDB = $data["reseller_id"];
                    $datapool_id_in_adminDB = $this->datapool_id;
                }

                $order = new Order();
                $order->company_id = 1; //set correct company ID
                $order->order_id = $orderid_with_checkres;
                $order->octane_order_id = 0;
                $order->order_status = "new-order";
                $order->mobile_number = $octaneResponse['reserve_mobile_number'];
                $order->retail_account_name = "";
                // $order->site = $data["cost_centre"];
                $order->cost_centre = $data["cost_centre"];
                $order->cost_centre_name = $this->cost_centre_name;
            	$order->credit_control_plan_name = $this->credit_control_plan_name;
//                 if($this->reseller->tenant_id != 'admin2'){

//                     $order->credit_control_plan_id = $this->credit_control_plan_id;

//                 }else{

//                     $order->credit_control_plan_id = "PT";
//                 }
                $order->credit_control_plan_id = $this->credit_control_plan_id;
                $order->customer_id = $customer_id;
                $order->wholesale_package_id = isset($selected_wholesale_id) ? $selected_wholesale_id : 0;
                $order->wholesale_package_option_id = isset($selected_wholesale_optioin_id) ? $selected_wholesale_optioin_id : 0;
                $order->retail_package_id = isset($selected_retail_id) ? $selected_retail_id : 0;
                $order->retail_package_option_id = isset($selected_retail_optioin_id) ? $selected_retail_optioin_id : 0;
                $order->retails_discount_mrc_dollar = isset($dollar_discount) ? $dollar_discount : 0;
                $order->retails_discount_mrc_precentage = isset($dollar_precentage) ? $dollar_precentage : 0;
                $order->reseller_id = $reseller_id_in_adminDB;
                //$order->data_pool_id = isset($data['data_pool_id']) ? $data['data_pool_id'] : null;
                $order->end_user_name = isset($data['end_user_name']) ? $data['end_user_name'] : $data['end_user_first_name']." ".$data['end_user_last_name'];
                $order->end_user_first_name = $data["end_user_first_name"];
                $order->end_user_last_name = $data["end_user_last_name"];
                $order->end_user_type = $data["end_user_type"];
                $order->end_user_email = $data["end_user_email"];
                $order->end_user_date_of_birth = isset($data["end_user_date_of_birth"]) ? $data["end_user_date_of_birth"] : "";
                $order->end_user_address_line_one = $address_line_1;
                $order->end_user_address_line_two = $address_line_2;
                $order->city = $data["end_user_city"];
                $order->state = $data["end_user_state"];
                $order->country = $data["end_user_country"];
                $order->unit_type = isset($data['unit_type']) ? $data['unit_type'] : $this->unit_type;
                $order->unit_no = isset($data['unit_no']) ? $data['unit_no'] : $this->unit_no;
                $order->street_no = isset($data['street_no']) ? $data['street_no'] : $this->street_no;
                $order->street_name = isset($data['street_name']) ? $data['street_name'] : $this->street_name;
                $order->street_type = isset($data['street_type']) ? $data['street_type'] : $this->street_type;
                $order->postal_code = $data["end_user_postal_code"];
                $order->created_by_id = auth()->user()->id;
                $order->order_by_user = auth()->user()->name;
                $order->customer_reference = $data['reseller_referance_number'];
            	$order->sim_type=$data['sim_type'];
                $order->vendor_product_id = $this->vendor_product_id;
                $order->data_pool_id = $datapool_id_in_adminDB;
            	$order->end_user_billing_address = $this->retail_account_billing_address;
                $order->excess_spend_limit = isset($data['excess_spend_limit']) ? $data['excess_spend_limit'] : 80700;
                $order->save();

                if(isset($data['port_or_new_number'])){
                    //need to implement enums
                    if($data['port_or_new_number'] === "port"){
                        $order_id = Order::latest()->first()->id;
                        $porting_details = new PortingDetails();
                        $porting_details->mobile_number = $mobile_number;
                        $porting_details->order_id = $order_id;
                        $porting_details->port_payment_type = isset($data['port_payment_type']) ? $data['port_payment_type'] : '';
                        $porting_details->loosing_carrier = isset($data['loosing_carrier']) ? $data['loosing_carrier'] : '';
                        $porting_details->loosing_carrier_address = "";
                        $porting_details->loosing_carrier_account = isset($data['loosing_carrier_retail_account']) ? $data['loosing_carrier_retail_account'] : null;
                        $porting_details->date_of_birth = isset($data['loosing_carrier_date_of_birth']) ? $data['loosing_carrier_date_of_birth'] : '1970-01-01';
                        $porting_details->save();
                        // $
                    }
                }
                if($this->tenant_id != "admin2"){
                    return route('orders.view.new.order', $tenant_order);
                }else{
                    return route('orders.view.new.order', $order);

                }

                Notification::make()
                ->title('Success')
                ->duration(20000)
                ->body('New order successfully created.')
                ->status('success')
                ->send();

            }else{
                Notification::make()
                ->title('Error')
                ->duration(20000)
                ->body('An error occurred: '. $octaneResponse['error'])
                ->status('danger') // This sets the notification to be an error notification
                ->send();
            }

        }else{
            Notification::make()
            ->title('Error')
            ->duration(20000)
            ->body('Error: Qntrl card creation failed')
            ->status('danger') // This sets the notification to be an error notification
            ->send();
        }

    }

    public function selcommAccountCreate($access_token,$data){
        // if($data["is_billing"] == true){
        //     //$po_box = "";
        //     $street_no =  $data["street_no"];
        //     $street_name = $data["street_name"] ;
        //     $city = $data["city"];
        //     $state =  $data["state"];
        //     $postal_code = $data["postal_code"];
        // }
        // else{
        //     //$po_box = $data["billing_PO_box"];
        //     $street_no =  $data["billing_address_line_one"];
        //     $street_name = $data["billing_address_line_two"] ;
        //     $city = $data["billing_address_city"];
        //     $state =  $data["billing_address_state"];
        //     $postal_code = $data["billing_address_postal_code"];
        // }

     	//Set Address Line 1 and Line 2
        $this->unit_type = isset($data["unit_type"]) ? $data["unit_type"] : "";
        $this->unit_no = isset($data["unit_no"]) ? $data["unit_no"] : "";

        if($this->unit_type == "" and $this->unit_no == "")
        {
            $address_line_1 = $data["street_no"]." ".$data["street_name"]." ".$data["street_type"];
            $address_line_2 = "";
        }
        else
        {
            $address_line_1 = $this->unit_type." ".$this->unit_no;
            $address_line_2 = $data["street_no"]." ".$data["street_name"]." ".$data["street_type"];
        }

        //Set Billing Address
        if($data["is_billing"] == true){
            //$po_box = "";
            $billing_address_line_1 =  $address_line_1;
            $billing_address_line_2 = $address_line_2 ;
            $city = $data["city"];
            $state =  $data["state"];
            $postal_code = $data["postal_code"];
        }
        else{
          //  $po_box = $data["billing_PO_box"];
            $billing_address_line_1  =  $data["billing_address_line_one"];
            $billing_address_line_2  = $data["billing_address_line_two"] ;
            $city = $data["billing_address_city"];
            $state =  $data["billing_address_state"];
            $postal_code = $data["billing_address_postal_code"];
        }

    	$this->retail_account_billing_address = $billing_address_line_1." ".$billing_address_line_2." ".$city." ".$state." ".$postal_code;

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '. $access_token

        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );

        if($data['customer_type'] == "Individual"){
            $selcommCustomerType = "Person";
        }else{
            $selcommCustomerType = "Corperate";
        }
        $reseller = Reseller::where('id',$data['reseller_id'])->first();
        $name = $data['last_name'];
        try {
            $body = '{
                "BusinessUnitCode": "'.$reseller->business_unit_code.'",
                "SubTypeId": "IN",
                "StatusId": "ACT",
                "Type": "'.$selcommCustomerType.'",
                "Name": "'.$name.'",
                "FirstName": "'.$data['first_name'].'",
                "Title": "'.$data["title"].'",
                "DateOfBirth": "'.$data["date_of_birth"].'",
                "Gender": "'.$data["gender"].'",
                "TradingName": "'.$data["first_name"].'",
                "BusinessNumber": "69131636836",
                "Email": "'.$data["email"].'",
                "HomePhone": "'.$data["home_phone_number"].'",
                "WorkPhone": "'.$data["current_mobile_number"].'",
                "MobilePhone": "'.$data["work_mobile_number"].'",
                "BillingAddress": {
                    "Address1": "'. $billing_address_line_1.'",
                    "Address2": "'.$billing_address_line_2.'",
                    "Suburb": "'.$city.'",
                    "State": "'.$state.'",
                    "Postcode": "'.$postal_code.'",
                    "CountryCode": "AU"
                },
                "StreetAddress": {
                    "Address1": "'.$address_line_1.'",
                    "Address2": "'.$address_line_2.'",
                    "Suburb": "'.$data["city"].'",
                    "State": "'.$data["state"].'",
                    "Postcode": "'.$data["postal_code"].'",
                    "CountryCode": "AU"
                },
                "IPNDAddress": {
                    "Address1": "' . $address_line_1 . '",
                    "Address2": "' . $address_line_2 . '",
                    "Suburb": "' . $data["city"] . '",
                    "State": "' . $data["state"] . '",
                    "Postcode": "' . $data["postal_code"] . '",
                    "CountryCode": "AU"
                  },
                "PaperBill": false,
                "EmailBill": true,
                "ExcelBill": false,
                "BillingCycleCode": "'.$reseller->bu_billing_cycle.'",
                "DealerId": null,
                "TaxId": 1,
                "TimeZoneId": null,
                "CreditLimit": 0,
                "ParentId": "",
                "ExternalPayId": "600000999999"
                }';


                $r = $client->request('POST', 'https://api.selcomm.com/Accounts/Basic/Person?api-version=1.0', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true); // The second parameter 'true' converts the JSON object to an associative array

                    $cusData = [
                        'customer_id' => $array['Id'],
                        'error' => ''
                    ];
                    return $cusData;

        }catch (\Exception $e) {
            $error_message = 'API call failed';
            if ($e->hasResponse()) {
                $response = json_decode($e->getResponse()->getBody()->getContents(), true);
                $error_message = $response['message'] ?? $error_message;

            }
            $cusData = [
                'customer_id' => 0,
                'error' => $error_message
            ];
            return $cusData;

        }
    }



    public function refreshTokenGenerator(){
        $token = ZohoOauth::on('mysql')->latest()->first();
        $refresh_token = $token->refresh_token;
        $tokenUrl = env('BASE_OAUTH_URL', 'https://accounts.zoho.com') . '/oauth/v2/token';
        $params = [
            'grant_type' => 'refresh_token',
            'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
            'client_id' => env('ZOHO_CLIENT_ID'),
            'client_secret' => env('ZOHO_CLIENT_SECRET'),
        ];

        $response = Http::asForm()->post($tokenUrl, $params);
        if ($response->successful()) {
            $tokens = $response->json();

            $accessToken = $tokens['access_token'];

            $token = ZohoOauth::on('mysql')->create([
                'access_token' => $accessToken,
                'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
                'expires_at' => now()->addHour(),
                'token_type' => 'Bearer',
                'api_domain' => 'https://www.modified-domain.com',
            ]);
            $res = [
                'success' =>true,
                'token'=> $tokens
            ];
            // return response()->json(['message' => 'Access token saved successfully']);
            return $res;
            // return response()->json($tokens); // Return tokens as JSON response
        } else {
            $res = [
                'success' =>false,
                'token'=> null
            ];
            return $res;
        }
    }


    public function orderCreateCard(array $data)
    {
        $token = ZohoOauth::on('mysql')->orderBy('id','desc')->first();
        // dd($token);
        //$accessToken = 'Zoho-oauthtoken ' . $token->access_token;
          //$accessToken = $token->access_token;
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;
        // $token  = $this->refreshTokenGenerator();
        // dd($token['token']['access_token']);
        // $accessToken = 'Zoho-oauthtoken ' . $token['token']['access_token'];
        /*
        //
        //  QTRL REQUEST
        //
        */
    
        //Fetch reseller tenant_id
        $reseller = Reseller::where('id', $data['reseller_id'])
                            ->select('tenant_id')
                            ->first();
    
        if($data['port_or_new_number'] == "new"){
            // $mobile_number = MobileNumberPool::find($data['new_pool_mobile_number'])->mobile_number;
            $mobile_number = "N/A";
        }else{
            $number_to_port = $data['mobile_number_to_port'];
        }
        // dd($data);
        if(isset($data['existing_or_new_customer'])){
            if( $data['existing_or_new_customer'] === "new"){


                $cardData = [
                    'title' => 'New Mobile Order - '.$data['first_name']." ".$data['last_name'],
                    'first_name' => isset($data['first_name']) ? $data['first_name'] : "",
                    'last_name' => isset($data['last_name']) ? $data['last_name'] : "",
                    'phone_number' => isset($data['current_phone_number']) ? $data['current_phone_number'] : "",
                    'job_title' => isset($data['job_title']) ? $data['job_title'] : "",
                    'user_title' => isset($data['title']) ? $data['title'] : "",
                    // 'website' => $data['website'],
                    'email' => isset($data['email']) ? $data['email'] : "",
                    'date_of_birth' => isset($data['date_of_birth']) ? $data['date_of_birth'] : "",
                    'line_one' => isset($data['street_no']) ? $data['street_no'] : "",
                    'line_two' => isset($data['street_name']) ? $data['street_name'] : "",
                    'line_three' => isset($data['street_name']) ? $data['street_name'] : "",
                    'city' => isset($data['city']) ? $data['city'] : "",
                    'gender' => isset($data['gender']) ? $data['gender'] : "",
                    'state' => isset($data['state']) ? $data['state'] : "",
                    'postal_code' => isset($data['postal_code']) ? $data['postal_code'] : "",
                    'port_or_new' => isset($data['port_or_new_number']) ? $data['port_or_new_number'] : "",
                    'new_mobile_number' => "NOT ALLOCATED",
                    'mobile_number_to_port' => isset($data['mobile_number_to_port']) ? $number_to_port : "",
                    'simcard_number' => 'NOT ALLOCATED',
                    'loosing_carrier' => isset($data['loosing_carrier']) ? $data['loosing_carrier'] : "",
                    'loosing_carrier_account' => isset($data['loosing_carrier_retail_account']) ? $data['loosing_carrier_retail_account'] : "",
                    'site' => isset($data['cost_centre']) ? $data['cost_centre'] : "",
                    'port_payment_type' => isset($data['port_payment_type']) ? $data['port_payment_type'] : "postpaid",
                    'loosing_carrier_date_of_birth' => isset($data['loosing_carrier_date_of_birth']) ? $data['loosing_carrier_date_of_birth'] : "",
                	'sim_type' => isset($data['sim_type']) ? $data['sim_type'] : "",
                    'reseller_tenant_id' => isset($reseller) ? $reseller->tenant_id : "",
                ];
            }else{

                // LOAD DATA FROM THE SELCOMM API
                // $this->select_retail_customer

                // $customer = Customer::find($data['customer_id']);
                // $customer_address = CustomerAddress::where('customer_id',$data['customer_id'])->first();
                // $customer_contact_info = CustomerContactInfo::where('customer_id',$data['customer_id'])->first();
                // $this->end_user_title = isset($this->select_retail_customer['Title'])? $this->select_retail_customer['Title']: "";


                $cardData = [
                    'title' => 'Customer Mobile Order - '.$this->select_retail_customer['FirstName']." ".$this->select_retail_customer['Name'],
                    'first_name' => isset($this->select_retail_customer['FirstName']) ? $this->select_retail_customer['FirstName'] : "",
                    'last_name' => isset($this->select_retail_customer['Name']) ? $this->select_retail_customer['Name'] : "",
                    'phone_number' => isset($this->select_retail_customer['HomePhone']) ? $this->select_retail_customer['HomePhone'] : "",
                    'user_title' => isset($this->select_retail_customer['Title']) ? $this->select_retail_customer['Title'] : "",
                    'job_title' => "",
                    'email' =>  isset($this->select_retail_customer['Email']) ? $this->select_retail_customer['Email'] : "",
                    'date_of_birth' => isset($this->select_retail_customer['DateOfBirth'])? $this->select_retail_customer['DateOfBirth']: "1970-01-01",
                    'line_one' => isset($this->select_retail_customer['StreetAddress']['Address1'])? $this->select_retail_customer['StreetAddress']['Address1']: "",
                    'line_two' => isset($this->select_retail_customer['StreetAddress']['Address2'])? $this->select_retail_customer['StreetAddress']['Address2']: "",
                    'line_three' => isset($this->select_retail_customer['StreetAddress']['Address2'])? $this->select_retail_customer['StreetAddress']['Address2']: "",
                    'city' => isset($this->select_retail_customer['StreetAddress']['Suburb'])? $this->select_retail_customer['StreetAddress']['Suburb']: "",
                    'state' => isset($this->select_retail_customer['StreetAddress']['State'])? $this->select_retail_customer['StreetAddress']['State']: "" ,
                    'gender' => isset($this->select_retail_customer['StreetAddress'])? $this->select_retail_customer['Gender']: "" ,
                    // 'website' => $customer_contact_info->website ,
                    'postal_code' => isset($this->select_retail_customer['StreetAddress']['Postcode'])? $this->select_retail_customer['StreetAddress']['Postcode']: "",
                    'port_or_new' => isset($data['port_or_new_number']) ? $data['port_or_new_number'] : "",
                    'new_mobile_number' =>  "NOT ALLOCATED",
                    'mobile_number_to_port' => isset($data['mobile_number_to_port']) ? $number_to_port : "",
                    'simcard_number' => 'NOT ALLOCATED',
                    'loosing_carrier' => isset($data['loosing_carrier']) ? $data['loosing_carrier'] : "",
                    'loosing_carrier_account' => isset($data['loosing_carrier_retail_account']) ? $data['loosing_carrier_retail_account'] : "",
                    'site' =>isset($data['cost_centre']) ? $data['cost_centre'] : "",
                    'port_payment_type' => isset($data['port_payment_type']) ? $data['port_payment_type'] : "postpaid",
                    'loosing_carrier_date_of_birth' => isset($data['loosing_carrier_date_of_birth']) ? $data['loosing_carrier_date_of_birth'] : "",
                    'sim_type' => isset($data['sim_type']) ? $data['sim_type'] : "",
                     'reseller_tenant_id' => isset($reseller) ? $reseller->tenant_id : "",
                ];
            }
        }else{
            $cardData = [
                'title' => 'New Mobile Order - '.$data['end_user_first_name']." ".$data['end_user_last_name'],
                'first_name' => isset($data['end_user_first_name']) ? $data['end_user_first_name'] : "",
                'last_name' => isset($data['end_user_last_name']) ? $data['end_user_last_name'] : "",
                'phone_number' => "N/A",
                'job_title' => "N/A",
                'user_title'=> $data['end_user_title'],
                // 'website' => $data['website'],
                'email' => isset($data['end_user_email']) ? $data['end_user_email'] : "",
                'date_of_birth' => isset($data['end_user_date_of_birth']) ? $data['end_user_date_of_birth'] : "",
                'line_one' => isset($data['end_user_address_line_one']) ? $data['end_user_address_line_one'] : "",
                'line_two' => isset($data['end_user_address_line_two']) ? $data['end_user_address_line_two'] : "",
                'line_three' => isset($data['end_user_address_line_two']) ? $data['end_user_address_line_two'] : "",
                'city' => isset($data['end_user_city']) ? $data['end_user_city'] : "",
                'gender' => "N/A",
                'state' => isset($data['end_user_state']) ? $data['end_user_state'] : "",
                'postal_code' => isset($data['end_user_postal_code']) ? $data['end_user_postal_code'] : "",
                'port_or_new' => isset($data['port_or_new_number']) ? $data['port_or_new_number'] : "",
                'new_mobile_number' =>  "NOT ALLOCATED",
                'mobile_number_to_port' => isset($data['mobile_number_to_port']) ? $number_to_port : "",
                'simcard_number' => 'NOT ALLOCATED',
                'loosing_carrier' => isset($data['loosing_carrier']) ? $data['loosing_carrier'] : "",
                'loosing_carrier_account' => isset($data['loosing_carrier_retail_account']) ? $data['loosing_carrier_retail_account'] : "",
                'site' => isset($data['cost_centre']) ? $data['cost_centre'] : "",
                'port_payment_type' => isset($data['port_payment_type']) ? $data['port_payment_type'] : "postpaid",
                'loosing_carrier_date_of_birth' => isset($data['loosing_carrier_date_of_birth']) ? $data['loosing_carrier_date_of_birth'] : "",
                'sim_type' => isset($data['sim_type']) ? $data['sim_type'] : "",
                 'reseller_tenant_id' => isset($reseller) ? $reseller->tenant_id : "",
            ];
        }


        $postData = $this->mapCardData($cardData);
    //dd($postData);
// 		$title = $cardData['title'];
// 		$layout_id = '31914000003282799';

// 		$url = 'https://orchestly.zoho.com/blueprint/api/buroserv/job';
// 		$urlWithParams = $url . '?title=' . urlencode($title) . '&layout_id=' . urlencode($layout_id);

// 		$response = Http::withHeaders([
//     		'Content-Type' => 'application/json',
//     		'Authorization' => 'Bearer ' . $accessToken,
// 		])->post($urlWithParams, json_encode($postData));

        $response = Http::asForm()->withHeaders([
            'Authorization' => $accessToken
            ])->post(
                'https://orchestly.zoho.com/blueprint/api/buroserv/job', $postData);
    //dd($response);
            if ($response->successful()) {
                $return_card = json_decode($response, true);
                $order_id = substr($return_card['id'], -7);
                $data = [
                    'order_id' => $order_id,
                    'simcard_code' => 'NOT ALLOCATED',
                ];
                $orderIDResponse = $this->handleSuccessfulResponse($response,$accessToken);
                return $data;
            } else {
                $data = [
                    'order_id' => 0,
                    'simcard_code' => 'NOT ALLOCATED',
                ];
                return $data;
            }

    }

    private function generateLuhnCheckDigit($number)
    {
        $number = strrev($number);
        $sum = 0;

        for ($i = 0, $length = strlen($number); $i < $length; $i++) {
            $digit = (int)$number[$i];
            if ($i % 2 === 0) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
        }

        $checkDigit = (10 - ($sum % 10)) % 10;

        return $checkDigit;
    }

    private function handleSuccessfulResponse($responseData,$accessToken)
    {
        $responseData = json_decode($responseData, true);
        $orderid = substr($responseData['id'], -7);
        $checkRes = $this->generateLuhnCheckDigit($orderid);
        $orderid_with_checkres = $orderid.$checkRes;
        $jobID = $responseData['id'];

        $headers = [
            'Authorization' => $accessToken,
        ];

        $data['customfield_shorttext83'] = $orderid_with_checkres;

        $url = "https://orchestly.zoho.com/blueprint/api/buroserv/job/{$jobID}";
        $response = Http::asForm()->withHeaders($headers)->post($url, $data);

        $responseBody = $response->body();
        if ($response->successful()) {
            return 1;
        } else {
            return 0;
        }
    }



      public function mapCardData(array $data){

        $account_name = $data['first_name']." ".$data['last_name'];
        $account_address = $data['line_one']." ".$data['line_two']." ".$data['city']." ".$data['state']." ".$data['postal_code'];

       $postData = [
	    'title' => $data['title'],
    	'layout_id' => '31914000003282799',
    	'customfield_shorttext88' =>$data['first_name'],
        'customfield_shorttext90' =>$data['last_name'],
        'customfield_longtext6' => "",
        'customfield_shorttext93' => $data['user_title'],
        'customfield_shorttext72' => $data['email'],
        'customfield_shorttext75' => $data['loosing_carrier_date_of_birth'],
        'customfield_shorttext80' => $data['line_one'],
        'customfield_shorttext78' => $data['line_two'],
        'customfield_shorttext81' => $data['city'],
        'customfield_shorttext89' => $data['state'],
        'customfield_shorttext92' => 'AUS',
        'customfield_shorttext91' => $data['gender'],
        'customfield_shorttext87' => $data['postal_code'],
        'customfield_shorttext76' => $data['phone_number'],
        'customfield_shorttext65' => $data['port_or_new'],
        'customfield_shorttext66' => $data['new_mobile_number'],
        'customfield_shorttext64' => $data['mobile_number_to_port'],
        'customfield_shorttext67' => $data['simcard_number'],
        'customfield_shorttext69' => $data['loosing_carrier'],
        'customfield_shorttext68' => $data['loosing_carrier_account'],
        'customfield_shorttext96' => $data['site'],
        'customfield_shorttext71' => $data['port_payment_type'],
        'customfield_longtext5' => $account_address,
        'customfield_shorttext70' => $account_name,
    	'customfield_shorttext97' => $data['sim_type'],
        'customfield_shorttext98' => $data['reseller_tenant_id'],
	];
        return $postData;
    }






    private function checkWholesale($value){
        if($value == '0'){
            return 0;
        }
        return 1;
    }

    public function updatedRetailDiscountMRCDollarDollar($value)
    {
        if(!empty($value)){
            // $this->is_retails_discount_mrc_dollar_disabled = true;
            // $this->is_retails_discount_mrc_dollar_grayout = true;
            $this->show_retail_mrc_precentage=false;
            $this->show_retail_gray_mrc_precentage=true;
            $this->show_retail_gray_mrc_dollar=false;
        }else{
            // $this->is_retails_discount_mrc_dollar_disabled = false;
            // $this->is_retails_discount_mrc_dollar_grayout = false;
            $this->show_retail_mrc_precentage=true;
            $this->show_retail_gray_mrc_dollar=false;
            $this->show_retail_gray_mrc_precentage=false;
        }
    }

    public function updatedRetailDiscountMRCDollarPrecentate($value)
    {
        if(!empty($value)){
            // $this->is_retails_discount_mrc_precentage_disabled = true;
            // $this->is_retails_discount_mrc_precentage_grayout = true;
            $this->show_retail_mrc_dollar =false;
            $this->show_retail_gray_mrc_precentage=false;
            $this->show_retail_gray_mrc_dollar=true;
        }else{
            // $this->is_retails_discount_mrc_precentage_disabled = false;
            // $this->is_retails_discount_mrc_precentage_grayout = false;
            $this->show_retail_mrc_dollar =true;
            $this->show_retail_gray_mrc_precentage=false;
            $this->show_retail_gray_mrc_dollar=false;
        }
    }
    public function messages()
    {
        $fields = [
            'end_user_address_line_one' => 'Address Line One',
            'billing_address_line_one' => 'Address Line One',
            'line_one' => 'Address Line One',
            'postal_code' => 'Post Code',
            'billing_address_postal_code' =>'Post Code',
            'end_user_postal_code'=>'Post Code',
            'wholesale_package_id' => 'Wholesale Package',
            'retail_package_id' => 'Retail Package',
            'customer_id' => 'Retail Account'
        ];

        $errorMessages = [];

        foreach ($fields as $field => $label) {
            $errorMessages[$field . '.required'] = 'The ' . $label . ' field is required';
        }

        return $errorMessages;
    }

    public function extractStreetAddressComponents($address)
    {

        $components = $this->extractStreetAddressRegex($address);

        if ($components) {
            $street_number = $components['street_number'];
            $street_name = $components['street_name'];
            $street_type = $components['street_type'];

            $data = [
                'street_number' => $street_number,
                'street_name' => $street_name,
                'street_type' => $street_type
            ];
        }
        else
        {
            $data = [
                'street_number' => null,
                'street_name' => null,
                'street_type' => null
            ];
        }

        return $data;
    }

    protected static $streetTypes = [
        'ACCS' => 'ACCESS',
        'ALLY' => 'ALLEY',
        'ALWY' => 'ALLEYWAY',
        'AMBL' => 'AMBLE',
        'ANCG' => 'ANCHORAGE',
        'APP' => 'APPROACH',
        'ARC' => 'ARCADE',
        'ARTL' => 'ARTERIAL',
        'ART' => 'ARTERY',
        'AVE' => 'AVENUE',
        'BA' => 'BANAN',
        'BNK' => 'BANK',
        'BRCKS' => 'BARRACKS',
        'BASN' => 'BASIN',
        'BY' => 'BAY',
        'BCH' => 'BEACH',
        'BEND' => 'BEND',
        'BLK' => 'BLOCK',
        'BWLK' => 'BOARDWALK',
        'BVD' => 'BOULEVARD',
        'BNDRY' => 'BOUNDARY',
        'BWL' => 'BOWL',
        'BRCE' => 'BRACE',
        'BRAE' => 'BRAE',
        'BRCH' => 'BRANCH',
        'BRK' => 'BREAK',
        'BDGE' => 'BRIDGE',
        'BDWY' => 'BROADWAY',
        'BROW' => 'BROW',
        'BLDG' => 'BUILDING',
        'BYPA' => 'BYPASS',
        'BYWY' => 'BYWAY',
        'CAUS' => 'CAUSEWAY',
        'CNWY' => 'CENREWAY',
        'CTR' => 'CENTRE',
        'CHMBRS' => 'CHAMBERS',
        'CH' => 'CHASE',
        'CIR' => 'CIRCLE',
        'CLT' => 'CIRCLET',
        'CCT' => 'CIRCUIT',
        'CRT' => 'CIRCUIT',
        'CRCS' => 'CIRCUS',
        'CL' => 'CLOSE',
        'CLDE' => 'COLONNADE',
        'CMMN' => 'COMMON',
        'COMM' => 'COMMUNITY',
        'CMPLX' => 'COMPLEX',
        'CON' => 'CONCOURSE',
        'CNNCTN' => 'CONNECTION',
        'CPS' => 'COPSE',
        'CNR' => 'CORNER',
        'CSO' => 'CORSO',
        'CORS' => 'COURSE',
        'CT' => 'COURT',
        'CTYD' => 'COURTYARD',
        'COVE' => 'COVE',
        'CK' => 'CREEK',
        'CRES' => 'CRESCENT',
        'CRST' => 'CREST',
        'CRF' => 'CRIEF',
        'CRSS' => 'CROSS',
        'CRSG' => 'CROSSING',
        'CRD' => 'CROSSROAD',
        'COWY' => 'CROSSWAY',
        'CUWY' => 'CRUISEWAY',
        'CDS' => 'CUL-DE-SAC',
        'CTTG' => 'CUTTING',
        'DALE' => 'DALE',
        'DELL' => 'DELL',
        'DEVN' => 'DEVIATION',
        'DIP' => 'DIP',
        'DSTR' => 'DISTRIBUTOR',
        'DWNS' => 'DOWNS',
        'DR' => 'DRIVE',
        'DRWY' => 'DRIVEWAY',
        'EASMNT' => 'EASEMENT',
        'EDGE' => 'EDGE',
        'ELB' => 'ELBOW',
        'END' => 'END',
        'ENT' => 'ENTRANCE',
        'ESP' => 'ESPLANADE',
        'ESTB' => 'ESTABLISHMENT',
        'EST' => 'ESTATE',
        'EXP' => 'EXPRESSWAY',
        'FAIR' => 'FAIR',
        'FAWY' => 'FAIRWAY',
        'FTRK' => 'FIRETRACK',
        'FITR' => 'FIRETRAIL',
        'FLAT' => 'FLAT',
        'FOLW' => 'FOLLOW',
        'FTWY' => 'FOOTWAY',
        'FSHR' => 'FORESHORE',
        'FORM' => 'FORMATION',
        'FWY' => 'FREEWAY',
        'FRNT' => 'FRONT',
        'FRNG' => 'FRONTAGE',
        'GAP' => 'GAP',
        'GDN(S)' => 'GARDEN',
        'GDNS' => 'GARDENS',
        'GTE(S)' => 'GATE',
        'GTES' => 'GATES',
        'GTWY' => 'GATEWAY',
        'GLD' => 'GLADE',
        'GLEN' => 'GLEN',
        'GRA' => 'GRANGE',
        'GRN' => 'GREEN',
        'GRND' => 'GROUND',
        'GR' => 'GROVE',
        'GLY' => 'GULLY',
        'HTH' => 'HEATH',
        'HTS' => 'HEIGHTS',
        'HRD' => 'HIGHROAD',
        'HWY' => 'HIGHWAY',
        'HILL' => 'HILL',
        'HLSD' => 'HILLSIDE',
        'HM' => 'HOME',
        'HMS' => 'HOMES',
        'HSE' => 'HOUSE',
        'INTG' => 'INTERCHANGE',
        'INTN' => 'INTERSECTION',
        'IS' => 'ISLAND',
        'JNC' => 'JUNCTION',
        'KEY' => 'KEY',
        'KNOLL' => 'KNOLL',
        'LDG' => 'LANDING',
        'LANE' => 'LANE',
        'LNWY' => 'LANEWAY',
        'LEES' => 'LEES',
        'LVL' => 'LEVEL',
        'LINE' => 'LINE',
        'LINK' => 'LINK',
        'LT' => 'LITTLE',
        'LCN' => 'LOCATION',
        'LKT' => 'LOOKOUT',
        'LOOP' => 'LOOP',
        'MALL' => 'MALL',
        'MRKT' => 'MARKET',
        'MRKTLND' => 'MARKETLAND',
        'MRKTWN' => 'MARKETTOWN',
        'MNDR' => 'MEANDER',
        'MEW' => 'MEW',
        'MEWS' => 'MEWS',
        'MWY' => 'MOTORWAY',
        'MT' => 'MOUNT',
        'MTN' => 'MOUNTAIN',
        'NW' => 'NEW',
        'NOOK' => 'NOOK',
        'NR' => 'NOT REQUIRED',
        'OTLK' => 'OUTLOOK',
        'OVAL' => 'OVAL',
        'PDE' => 'PARADE',
        'PDSE' => 'PARADISE',
        'PARK' => 'PARK',
        'PKLD' => 'PARKLANDS',
        'PKWY' => 'PARKWAY',
        'PART' => 'PART',
        'PASS' => 'PASS',
        'PSGE' => 'PASSAGE',
        'PATH' => 'PATH',
        'PHWY' => 'PATHWAY',
        'PNSLA' => 'PENINSULA',
        'PIAZ' => 'PIAZZA',
        'PR' => 'PIER',
        'PL' => 'PLACE',
        'PLAT' => 'PLATEAU',
        'PLZA' => 'PLAZA',
        'PKT' => 'POCKET',
        'PNT' => 'POINT',
        'PORT' => 'PORT',
        'PROM' => 'PROMENADE',
        'PUR' => 'PURSUIT',
        'QUAD' => 'QUAD',
        'QDGL' => 'QUADRANGLE',
        'QDRT' => 'QUADRANT',
        'QY(S)' => 'QUAY',
        'QYS' => 'QUAYS',
        'RACECRSE' => 'RACECOURSE',
        'RLYSDNG' => 'RAILWAY SIDING',
        'RMBL' => 'RAMBLE',
        'RAMP' => 'RAMP',
        'RNGE' => 'RANGE',
        'RCH' => 'REACH',
        'RES' => 'RESERVE',
        'REST' => 'REST',
        'RTT' => 'RETREAT',
        'RTRN' => 'RETURN',
        'RIDE' => 'RIDE',
        'RDGE' => 'RIDGE',
        'RGWY' => 'RIDGEWAY',
        'ROWY' => 'RIGHT OF WAY',
        'RING' => 'RING',
        'RISE' => 'RISE',
        'RVR' => 'RIVER',
        'RVWY' => 'RIVERWAY',
        'RVRA' => 'RIVIERA',
        'RD' => 'ROAD',
        'RDS' => 'ROADS',
        'RDSD' => 'ROADSIDE',
        'RDWY' => 'ROADWAY',
        'RNDE' => 'RONDE',
        'RSBL' => 'ROSEBOWL',
        'RTY' => 'ROTARY',
        'RND' => 'ROUND',
        'RTE' => 'ROUTE',
        'ROW' => 'ROW',
        'RWE' => 'ROWE',
        'RUE' => 'RUE',
        'RUN' => 'RUN',
        'SECTN' => 'SECTION',
        'SWY' => 'SERVICE WAY',
        'SVWY' => 'SERVICEWAY',
        'SHUN' => 'SHUNT',
        'SDNG' => 'SIDING',
        'SLPE' => 'SLOPE',
        'SND' => 'SOUND',
        'SPUR' => 'SPUR',
        'SQ' => 'SQUARE',
        'STRS' => 'STAIRS',
        'SHWY' => 'STATE HIGHWAY',
        'STN' => 'STATION',
        'STPS' => 'STEPS',
        'STRGHT' => 'STRAIGHT',
        'STRA' => 'STRAND',
        'ST' => 'STREET',
        'STRP' => 'STRIP',
        'SBWY' => 'SUBWAY',
        'TARN' => 'TARN',
        'TCE' => 'TERRACE',
        'THOR' => 'THOROUGHFARE',
        'TLWY' => 'TOLLWAY',
        'TOP' => 'TOP',
        'TOR' => 'TOR',
        'TWR' => 'TOWER',
        'TWRS' => 'TOWERS',
        'TRK' => 'TRACK',
        'TRL' => 'TRAIL',
        'TRLR' => 'TRAILER',
        'TRI' => 'TRIANGLE',
        'TKWY' => 'TRUNKWAY',
        'TURN' => 'TURN',
        'UPAS' => 'UNDERPASS',
        'VALE' => 'VALE',
        'VLY' => 'VALLEY',
        'VDCT' => 'VIADUCT',
        'VIEW' => 'VIEW',
        'VLGE' => 'VILLAGE',
        'VLLS' => 'VILLAS',
        'VSTA' => 'VISTA',
        'WADE' => 'WADE',
        'WALK' => 'WALK',
        'WKWY' => 'WALKWAY',
        'WTRS' => 'WATERS',
        'WAY' => 'WAY',
        'WHRF' => 'WHARF',
        'WOOD' => 'WOOD',
        'WYND' => 'WYND',
        'YARD' => 'YARD',
    ];

    public function getStreetTypeKey($value)
    {
        // Convert the value to uppercase to ensure case-insensitive matching
        $value = strtoupper($value);

        // Search for the key based on the value
        $key = array_search($value, self::$streetTypes);

        // Return the key if found, otherwise return null
        return $key !== false ? $key : null;
    }

    public function extractStreetAddressRegex($address)
    {
        // Convert address to uppercase for matching
        $upperAddress = strtoupper($address);

        // Build the pattern dynamically from the street types
        $streetTypesPattern = implode('|', array_keys(self::$streetTypes)) . '|' . implode('|', array_values(self::$streetTypes));
        $pattern = '/(\d+)\s+([^\d]+?)\s+(' . $streetTypesPattern . ')\b/i';

        if (preg_match($pattern, $upperAddress, $matches)) {
            // Extract original case components using match positions
            preg_match($pattern, $address, $originalMatches);

            // Determine the street type (either key or value)
            $streetTypeKey = array_search(strtoupper($originalMatches[3]), array_map('strtoupper', self::$streetTypes));
            $streetType = $streetTypeKey !== false ? $streetTypeKey : $originalMatches[3];

            return [
                'street_number' => $originalMatches[1],
                'street_name' => trim($originalMatches[2]),
                'street_type' => $streetType,
            ];
        }

        return null;
    }

    public function extractUnitAddressComponents($address)
    {

        $components = $this->extractUnitAddressRegex($address);
// dd($components);
        if ($components != null) {
            $unit_type = $components['unit_type'];
            $unit_no = $components['unit_no'];
            $matched = $components['matched'];

            $data = [
                'unit_type' => $unit_type,
                'unit_no'   => $unit_no,
                'matched'  => $matched
            ];
        }
        else
        {
            $data = [
                'unit_type' => null,
                'unit_no'   => null,
                'matched'  => null
            ];
        }

        return $data;
    }

    protected static $unitTypes = [
        'APT' => 'APARTMENT',
        'ATC' => 'ATCO PORTABLE DWELLING',
        'BS' => 'BARRACKS',
        'B' => 'BASEMENT',
        'BAY' => 'BAY',
        'BT' => 'BERTH',
        'BLK' => 'BLOCK',
        'BG' => 'BUILDING',
        'BG' => 'BUILDING',
        'CRV' => 'CARAVAN',
        'CPO' => 'CARE PO',
        'CB' => 'CHAMBERS',
        'CMA' => 'Community Mail Agent',
        'CMB' => 'Community Mail Bag',
        'CX' => 'COMPLEX',
        'CTGE' => 'COTTAGE',
        'CN' => 'COUNTER',
        'DUP' => 'DUPLEX',
        'ENT' => 'ENTRANCE',
        'FY' => 'FACTORY',
        'FAR' => 'FARM',
        'F' => 'FLAT',
        'FL' => 'FLOOR',
        'GATE' => 'GATE',
        'GPO' => 'GPO BOX',
        'G' => 'GROUND FLOOR',
        'HR' => 'HANGAR',
        'HSE' => 'HOUSE',
        'IG' => 'IGLOO',
        'JY' => 'JETTY',
        'KSK' => 'KIOSK',
        'LN' => 'LANE',
        'L' => 'LEVEL',
        'LB' => 'LOCKED BAG',
        'LOT' => 'LOT',
        'LG' => 'LOWER GROUND FLOOR',
        'MS' => 'Mail Service',
        'MSNT' => 'MAISONETTE',
        'M' => 'MEZZANINE',
        'MB' => 'MARINE BERTH',
        'OFF' => 'OFFICE',
        'PTHS' => 'PENTHOUSE',
        'PIER' => 'PIER',
        'POB' => 'PO BOX',
        'RM' => 'ROOM',
        'RE' => 'RESIDENCE',
        'SHED' => 'SHED',
        'SHOP' => 'SHOP',
        'SITE' => 'SITE',
        'SL' => 'STALL',
        'STU' => 'STUDIO',
        'SE' => 'SUITE',
        'TR' => 'TIER',
        'TW' => 'TOWER',
        'TNHS' => 'TOWNHOUSE',
        'U' => 'UNIT',
        'UG' => 'UPPER GROUND FLOOR',
        'VLLA' => 'VILLA',
        'WARD' => 'WARD',
        'WE' => 'WAREHOUSE',
        'WF' => 'WHARF',
    ];

 	public function getUnitTypeKey($value)
    {
        // Convert the value to uppercase to ensure case-insensitive matching
        $value = strtoupper($value);

        // Search for the key based on the value
        $key = array_search($value, self::$unitTypes);

        // Return the key if found, otherwise return null
        return $key !== false ? $key : null;
    }

     public function extractUnitAddressRegex($address)
    {
        // Convert address to uppercase for matching
        $upperAddress = strtoupper($address);

        // Build the pattern dynamically from the unit types values and keys
        $unitTypesValuesPattern = implode('|', array_map(function($type) {
            return preg_quote($type, '/');
        }, array_values(self::$unitTypes)));
        $unitTypesKeysPattern = implode('|', array_map(function($key) {
            return preg_quote($key, '/');
        }, array_keys(self::$unitTypes)));

        // First attempt to match unit types values
        $unitPatternValues = '/\b(' . $unitTypesValuesPattern . ')\s+(\d+\s?[A-Z]?)\b/i';

        if (preg_match($unitPatternValues, $upperAddress, $matches)) {
            // Extract original case components using match positions
            preg_match($unitPatternValues, $address, $originalMatches);

            // Determine the unit type key directly from the matched type value
            $unitType = array_search(strtoupper($originalMatches[1]), array_map('strtoupper', self::$unitTypes));

            return [
                'unit_type' => $unitType,
                'unit_no' => $originalMatches[2],
                'matched' => true,
            ];
        }

        // If no match found in values, attempt to match unit types keys
        $unitPatternKeys = '/\b(' . $unitTypesKeysPattern . ')\s+(\d+\s?[A-Z]?)\b/i';

        if (preg_match($unitPatternKeys, $upperAddress, $matches)) {
            // Extract original case components using match positions
            preg_match($unitPatternKeys, $address, $originalMatches);

            // The matched type is already a key, no need for conversion
            $unitType = strtoupper($originalMatches[1]);

            return [
                'unit_type' => $unitType,
                'unit_no' => $originalMatches[2],
                'matched' => true,
            ];
        }

        // Check if the address starts with an alphabet character and extract it
        if (preg_match('/^[A-Za-z]+(?:\s+[A-Za-z]+)?/', $address, $matches)) {
            // Extract the unit type and unit number from the matched parts
            $unitType = $matches[0];
            $remainingAddress = substr($address, strlen($unitType));

            if (preg_match('/^\s*(\d+[A-Z]?)\b/', $remainingAddress, $numberMatches)) {
                return [
                    'unit_type' => $unitType,
                    'unit_no' => $numberMatches[1],
                    'matched' => false,
                ];
            }
        }

        return null;
    }

	public function checkAddress($street_no,$street_type,$street_name,$suburb,$state,$post_code)
    {
        try
        {
            $username = env('OCTANE_USERNAME');
            $password = env('OCTANE_PASSWORD');
            $cust_no = env('OCTANE_DEFAULT_CUSTNO');

            $response = Http::withBasicAuth($username, $password)
                            ->post(env('OCTANE_BASE_URL', 'https://benzine.telcoinabox.com:443/tiab').'/api/v1/address/check', [
                                'sourceType' => "nbn",
                                'searchType' => "address" ,
                                'streetNumber'=> $street_no,
                                'streetName' => $street_name,
                                'streetType' => $street_type ,
                                'suburb'=> $suburb,
                                'state'=> $state,
                                'postcode'=> $post_code
                            ]);

            if ($response->ok()) {
                $responseData = $response->json();

                if (isset($responseData['response']) && is_array($responseData['response']) && count($responseData['response']) > 0)
                {
                    return true;
                } else
                {
                    return false;

                }
            } else {

                return false;
            }

        }
        catch (\Exception $e)
        {
            return false;
        }


    }

    private function checkToggleData($value)
    {
        if ($value == true) {
            return true;
        }
        return false;
    }
    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('User Updated')
            ->body('User has been successfully updated.');
    }

    public function render()
    {
        return view('livewire.mobileplans.assign');
    }

	/**
     * Updates the livewire properties based on the autofilled values
     *
     * @param  array $address
     * @return void
     */
    public function autocompleted($address): void
    {
        $this->unit_type   = $address['unit_type'];
        $this->unit_no     = $address['unit_identifier'];
        $this->street_type = $address['street_type'];
        $this->street_name = $address['street_name'];
        $this->street_no   = $address['street_number_1'];

        if (!empty($address['street_number_2'])) {
            $this->street_no .= '-' . $address['street_number_2'];
        }

        $this->end_user_city             = $address['locality_name'];
        $this->end_user_state            = $address['state_territory'];
        $this->end_user_postal_code      = $address['postcode'];
        $this->end_user_country          = 'Australia';

        $this->end_user_address_line_one = $address['address_line_1'];
        $this->end_user_address_line_two = $address['address_line_2'];

        $this->service_address = $address['full_address'];
    
        //for vaidation
        $this->selected_address = $address['full_address'];
    }
}
