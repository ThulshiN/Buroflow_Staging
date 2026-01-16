<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResellerCreditControlPlan extends Model
{
    use HasFactory;
    protected $fillable = [
        'credit_control_plan_code',
        'reseller_id',
        'default',
    ];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }
}
