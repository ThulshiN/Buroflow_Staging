<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RetailPackage extends Model
{
    use HasFactory;


    public function vendorproducts()
    {
        return $this->belongsTo(VendorProduct::class,'vendor_inventory_id','vendor_inventory_id');
    }

    public function retailpackageoption()
    {
        return $this->hasMany(RetailPackageOption::class, 'retail_package_id');
    }

    public function order()
    {
        return $this->hasMany(Order::class);
    }
	public function reseller(){
        return $this->hasOne(Reseller::class, 'reseller_id', 'id');
    }

}
