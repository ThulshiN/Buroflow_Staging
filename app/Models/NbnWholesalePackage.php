<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NbnWholesalePackage extends Model
{
    use HasFactory;

    protected $table = 'nbn_wholesale_packages';

    protected $fillable = [
        'reseller_id',
        'wholesale_package_code',
        'wholesale_package_name',
        'status',
    ];

}
