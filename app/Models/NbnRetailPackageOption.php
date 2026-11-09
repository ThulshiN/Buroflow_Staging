<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NbnRetailPackageOption extends Model
{
    use HasFactory;

    protected $table = 'nbn_retail_package_options';

    protected $fillable = [
        'reseller_id',
        'retail_package_id',
        'retail_package_option_code',
        'retail_package_option_name',
	    'sq_speed',
        'price',
        'installation_fee',
        'contract_term',
        'status'
    ];

    public function retailPackage()
    {
        return $this->belongsTo(
            NbnRetailPackage::class,
            'retail_package_id'
        );
    }
}
