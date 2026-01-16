<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use GuzzleHttp\Client;
use SimpleXMLElement;
class Order extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'order_id'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function reseller()
    {
        return $this->belongsTo(Reseller::class,'reseller_id','id');
    }

    public function portingdetails()
    {
        return $this->hasOne(PortingDetails::class);
    }

    public function wholesalepackage(){
        return $this->belongsTo(WholesalePackage::class,'wholesale_package_id','id');
    }

    public function wholesalepackageoption(){
        return $this->belongsTo(WholesalePackageOption::class,'wholesale_package_option_id','id');
    }

    public function retailpackage(){
        return $this->belongsTo(RetailPackage::class,'retail_package_id','id');
    }

    public function retailpackageoption(){
        return $this->belongsTo(RetailPackageOption::class,'retail_package_option_id','id');
    }

    public function simcard($mobile_number)
    {
        return SimCard::where('mobile_number',$mobile_number)->first();
        // return $this->hasOne(SimCard::class);
    }

    public function getSIMCard($id){
        return SimCard::find($id);
    }

    public function user($user_id)
    {
        return User::where('id',$user_id)->first();
        // return $this->hasOne(SimCard::class);
    }

    public function getService($order_id){
        return MobileService::where('mobile_service_id',$order_id)->first();
    }

	public function getDataPool($datapool_id){
        return DataPool::where('id', $datapool_id)->first();
    }

    public function getVendorProduct($service){
        $option = WholesalePackageOption::find($service->wholesale_package_option_id);
        // $wholesale_package = WholesalePackage::find($order->wholesale_package_id);
       return  VendorProduct::find($option->vendor_inventory_id);
    }

    public function getCostCentre($id,$reseller_id){
        // return CostCentre::find($id);

        // if($reseller_id != null){
        //     $refresh_token_response = $this->selcommBWRefreshToken();
        //     if($refresh_token_response['success'] == 1){
        //         $access_token_response = $this->selcommBWAccessToken($refresh_token_response['body']);

        //         if($access_token_response['success'] == 1){
        //             $res = $this->selcommBWCostCentreList($access_token_response['body'],$reseller_id);
        //             $cost_centre = "Default";
        //             if($res['body']['Items'] != null){
        //                 foreach($res['body']['Items'] as  $item){
        //                     if($item['Id'] == $id){
        //                         $cost_centre = $item['Name'];
        //                         break;
        //                     }

        //                 }
        //             }

        //             // dd($data);
        //             return $cost_centre;
        //         }
        //     }
        // }
    }

    //NEED TO REFACTOR THIS LATER
    public function selcommBWCostCentreList($access_token,$reseller_id){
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



                $r = $client->request('GET', 'https://api.selcomm.com/CostCenters/Contacts/'.$reseller_id.'?api-version=1.2&SkipRecords=0&CountRecords=Y', [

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

    //NEED TO REFACTOR THIS LATER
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


                $r = $client->request('POST', 'https://api.selcomm.com/authentication/buroservwh/SelcommUser/'.env('BW_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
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


     // NEED TO REFACTOR THIS LATER
    public function getSelcommUser($account_id){
        $refresh_token_response = $this->selcommBURefreshToken();
        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                $headers = [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer '.$access_token_response['body']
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
                        'body'=>$e
                    ];
                    return $res;
                }
            }
        }

    }

    public function getRetailPlanWithService($reatail_package_id){
        $retail_package = RetailPackage::find($reatail_package_id);
        if($retail_package !== null){
            return $retail_package->retail_package_name;
        }else{
            return null;
        }
    }

    public function getRetailOptionWithService($retail_option_id){
        $retail_package_option = RetailPackageOption::find($retail_option_id);
        if($retail_package_option !== null){
            return $retail_package_option->retail_package_option_name;
        }else{
            return null;
        }
    }

    public function getWholesalePlanWithService($wholesale_id){
        $wholesale_package = WholesalePackage::find($wholesale_id);
        if($wholesale_package !== null){
            return $wholesale_package->wholesale_package_name;
        }else{
            return null;
        }
    }

    public function getWholesaleOptionWithService($wholesale_option_id){
        $wholesale_package_option = WholesalePackageOption::find($wholesale_option_id);
        if($wholesale_package_option !== null){
            return $wholesale_package_option->wholesale_package_option_name;
        }else{
            return null;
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

}
