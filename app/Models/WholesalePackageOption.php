<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WholesalePackageOption extends Model
{
    use HasFactory;

    public function wholesalepackage()
    {
        return $this->belongsTo(WholesalePackage::class, 'wholesale_package_id');
    }

    public function order()
    {
        return $this->hasMany(Order::class);
    }

    public function vendorproduct()
    {
        return $this->hasOne(VendorProduct::class,'vendor_inventory_id','id');
    }

    public function getVendor($vendor_id){
        return VendorProduct::find($vendor_id);
    }

    public function getReseller($wholesale_package_id){
        $wholesale_package = WholesalePackage::find($wholesale_package_id);
        return Reseller::where('id',$wholesale_package->reseller_id)->first();
    }
}
