<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RetailPackageOption extends Model
{
    use HasFactory;

    public function retailpackage()
    {
        return $this->belongsTo(RetailPackage::class, 'retail_package_id');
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

    public function getReseller($retail_package_id){
        $retail_package = RetailPackage::find($retail_package_id);
        return Reseller::where('id',$retail_package->reseller_id)->first();
    }
}
