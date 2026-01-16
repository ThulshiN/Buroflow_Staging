<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CreditControlPlan extends Model
{
    use HasFactory;
    protected $primaryKey = 'credit_control_plan_code';
    public $incrementing = false;

    protected $fillable = [
        'credit_control_plan_code',
        'credit_control_plan_name',
    ];
}
