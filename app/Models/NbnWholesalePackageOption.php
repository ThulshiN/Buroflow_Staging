<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NbnWholesalePackageOption extends Model
{
    use HasFactory;

    protected $table = 'nbn_wholesale_package_options';

    protected $fillable = [
        'reseller_id',
        'wholesale_package_id',
        'wholesale_package_option_code',
        'wholesale_package_option_name',
	    'sq_speed',
        'price',
        'installation_fee0',
        'contract_term',
        'status'
    ];

    public function wholesalePackage()
    {
        return $this->belongsTo(
            NbnWholesalePackage::class,
            'wholesale_package_id'
        );
    }
}
