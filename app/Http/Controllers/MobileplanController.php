<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use SimpleXMLElement;
use App\Models\MobilePlans;
use App\Models\VendorProduct;
use App\Models\ResellerWholesalePackage;
use App\Models\RetailPackage;
use App\Models\WholesalePackage;
use App\Models\RetailPackageOption;
use App\Models\WholesalePackageOption;


class MobileplanController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('mobileplans.index');
    }

    public function redirectToZoho()
    {

        $clientId = env('ZOHO_CLIENT_ID');

        // $params = http_build_query([
        //     'response_type' => 'code',
        //     'client_id' => env('ZOHO_CLIENT_ID'),
        //     'scope' => env('ZOHO_SCOPE'),
        //     'redirect_uri' => 'http://admin.localhost:8000/simcard-qntrl/handleCallback',
        //     'access_type' => 'offline',
        // ]);


        // return redirect()->away('https://accounts.zoho.com/oauth/v2/auth?' . $params);

        // dd($clientId);
        // $redirectUri = 'https://admin.buroserv.bitzify.com/simcard-qntrl/handleCallback';
        $redirectUri = 'http://admin.localhost:8000/simcard-qntrl/handleCallback';
        $scope =  env('ZOHO_SCOPE');
        $authUrl = "https://accounts.zoho.com.au/oauth/v2/auth?scope=Qntrl.job.READ,Qntrl.job.CREATE,Qntrl.job.UPDATE,Qntrl.job.DELETE,Qntrl.layout.READ,Qntrl.customfield.READ,Qntrl.customfield.CREATE,Qntrl.customfield.UPDATE,Qntrl.customfield.DELETE,Qntrl.blueprint.READ,Qntrl.stage.READ,Qntrl.stage.CREATE,Qntrl.stage.UPDATE,Qntrl.customview.READ,Qntrl.customfield.READ,Qntrl.customfunction.READ,Qntrl.customfunction.CREATE,Qntrl.customfunction.UPDATE,Qntrl.customfunction.DELETE,Qntrl.reports.READ,Qntrl.attachment.READ,Qntrl.attachment.CREATE,Orchestly.job.ALL,Orchestly.org.ALL,Orchestly.transition.ALL,Orchestly.jobcomment.ALL,Orchestly.customfield.ALL,Orchestly.layout.ALL,Orchestly.stage.ALL,Orchestly.attachment.ALL,Orchestly.blueprint.ALL,Orchestly.customview.ALL,Orchestly.customfunction.ALL,Orchestly.reports.ALL,Orchestly.table.ALL,Orchestly.connector.ALL,Qntrl.Card.Update,Qntrl.Card.All&client_id=$clientId&response_type=code&access_type=offline&redirect_uri=$redirectUri";
        // header("Location: $authUrl");
        // exit();
        return $authUrl;
    }

    public function create()
    {
        // dd('kdkdkd');
        // $this->redirectToZoho();
        return view('mobileplans.create');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(array $data)
    {

        $vendor_products = new VendorProduct();
        $vendor_products->vendor_id = 1;
        $vendor_products->vendor_product_code = $data['plan_code'];
        $vendor_products->vendor_product_name = $data['plan_name'];
        $vendor_products->prepaid =  $data['is_prepaid'];
        $vendor_products->package_type =  $data['plan_type'];
        $vendor_products->save();

        //get last vendor product id
        $vendor_product_id = VendorProduct::latest()->first()->id;


        if($data['plan_type'] === 'wholesale'){
            $reseller_wholesale_package = new WholesalePackage();
            $reseller_wholesale_package->wholesale_pakage_code = $data['plan_code'];
            $reseller_wholesale_package->wholesale_pakage_name = $data['plan_name'];
            $reseller_wholesale_package->reseller_id = $data['reseller_id'];
            $reseller_wholesale_package->vendor_inventory_id = $vendor_product_id;
            $reseller_wholesale_package->datapool = $data['is_data_pool'];
            $reseller_wholesale_package->save();

            //get last wholesale package id
            $reseller_wholesale_package_id = WholesalePackage::latest()->first()->id;

            $package_option = new WholesalePackageOption();
            $package_option->wholesale_pakage_id = $reseller_wholesale_package_id ;
            $package_option->wholesale_pakage_code = $data['package_option_code'];
            $package_option->wholesale_pakage_option_name = $data['package_option'];
            $package_option->price = $data['package_option_price'];

            $package_option->save();

        }else{
            $retail_package = new RetailPackage();
            $retail_package->retail_pakage_code = $data['plan_code'];
            $retail_package->retail_pakage_name = $data['plan_name'];
            $retail_package->reseller_id = $data['reseller_id'];
            $retail_package->vendor_inventory_id = $vendor_product_id;
            $retail_package->save();

            //get last retail package id
            $retail_package_id = RetailPackage::latest()->first()->id;

            $package_option = new RetailPackageOption();
            $package_option->retail_package_id = $retail_package_id ;
            $package_option->retail_pakage_code = $data['package_option_code'];
            $package_option->retail_pakage_option_name = $data['package_option'];
            $package_option->price = $data['package_option_price'];
            $package_option->save();
        }

        return to_route('mobileplans.index');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function assignMobilePlan(Request  $request)
    {
        $return_from = $request->return_from;
        // dd('djdjdj');
        // return view('mobileplans.assign')
        // ->with('return_from', $return_from);
        // $authURL = $this->redirectToZoho();
        // dd($authURL);
        return view('mobileplans.assign')
            // ->with('authURL',$authURL)
            ->with('reidrect_to_zoho', false)
            ->with('return_from', $return_from);
    }


}
