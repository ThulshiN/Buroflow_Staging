<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MobileService extends Model
{
    use HasFactory;

    protected $table = 'mobile_services';
    protected $fillable = [
        'datapool_id',
        'status_in_datapool',
        'data_used',
        'data_limit',
        'data_quota',
        'order_id',
        'notes',
        'background_job_status',
        'background_job_datapool_id',
        'background_job_order_id',
        'background_vendor_product_code',
        'vendor_product_id',
        'wholesale_package_id',
        'wholesale_package_option_id',
        'retail_package_id',
        'retail_package_option_id',
        'background_wholesale_package_id',
        'background_wholesale_package_option_id',
        'background_retail_package_id',
        'background_retail_package_option_id',
        'background_vendor_product_id',
    	'background_effective_date'
    ];

    public function simCard()
    {
        return $this->hasOne(SimCard::class, 'mobile_number', 'mobile_number');
    }

    public function customers()
    {
        return $this->hasOne(Customer::class, 'mobile_service_id', 'mobile_service_id');
    }
    public function orders()
    {
        return $this->hasOne(Order::class, 'order_id', 'order_id');
    }
    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id', 'id');
    }

    public function reseller_mobile_change_logs	()
    {
        return $this->hasOne(ResellerMobileChangeLogs::class, 'mobile_service_id', 'mobile_service_id');
    }

    public function wholesale_packages()
    {
        return $this->hasOne(WholesalePackage::class, 'id', 'wholesale_package_id');
    }
	public function wholesale_package_option()
    {
        return $this->hasOne(WholesalePackageOption::class,'id','wholesale_package_option_id');
    }
    public function retail_packages()
    {
        return $this->hasOne(RetailPackage::class, 'id', 'retail_package_id');
    }

    public function scopeCompleted($query)
    {
        return $query->where('service_status', 'COMPLETED');
    }

    public function scopeUpdatedWithinLast24Hours($query)
    {
        return $query->where('updated_at', '>=', now()->subHours(24));
    }

    public function user($user_id)
    {
        return User::where('id',$user_id)->first();
        // return $this->hasOne(SimCard::class);
    }

    public function getOrderID($order_id){
        return Order::where('order_id',$order_id)->first();
    }

    public function getCustomer($mobile_service_id){
        $order = Order::where('order_id',$mobile_service_id)->with('customer')->first();
        if($order != null){
            return $order->customer_id;
        }else{
            return null;
        }
    }

    public function getSimCard($id){
        return SimCard::find($id);
    }

    public function getWholesalePlan($wholesale_id){
        $wholesale_package = WholesalePackage::find($wholesale_id);
        if($wholesale_package !== null){
            return $wholesale_package->wholesale_package_name;
        }else{
            return null;
        }
    }

    public function getWholesaleOption($wholesale_option_id){
        $wholesale_package_option = WholesalePackageOption::find($wholesale_option_id);
        if($wholesale_package_option !== null){
            return $wholesale_package_option->wholesale_package_option_name;
        }else{
            return null;
        }
    }

    public function getCostCentre($order_id){
        $order = Order::where('order_id',$order_id)->first();
        $cost_centre = CostCentre::find($order->cost_centre);
        return $cost_centre;
    }

    public function getRetailPlan($reatail_package_id){
        $retail_package = RetailPackage::find($reatail_package_id);
        if($retail_package !== null){
            return $retail_package->retails_package_name;
        }else{
            return null;
        }
    }

    public function getRetailOption($retail_option_id){
        $retail_package_option = RetailPackageOption::find($retail_option_id);
        if($retail_package_option !== null){
            return $retail_package_option->retail_package_option_name;
        }else{
            return null;
        }
    }

    public function getPendingOctaneOrder($service_id,$type){
        return OctaneOrders::where('service_id',$service_id)
            ->where('status','pending')
            ->where('action_type',$type)
            ->first();
    }


}
