<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceHealthCheck extends Model
{
    use HasFactory;
    protected $table = 'service_health_check';
    protected $fillable = [
        'service_id',
        'request_id',
        'actioned_user',
        'tenant_id',
        'result_json',
        'status',
    ];

    protected $casts = [
        'result_json' => 'array',
    ];
}
