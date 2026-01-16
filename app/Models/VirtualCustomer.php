<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Parental\HasParent;

class VirtualCustomer extends Model
{
    use HasParent;

    protected $attributes = []; // Set attributes dynamically if needed
}
