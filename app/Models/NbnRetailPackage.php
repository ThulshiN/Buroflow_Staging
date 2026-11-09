<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NbnRetailPackage extends Model
{
    use HasFactory;

    protected $table = 'nbn_retail_packages';

    protected $fillable = [
        'reseller_id',
        'retail_package_code',
        'retail_package_name',
        'status',
    ];

}
