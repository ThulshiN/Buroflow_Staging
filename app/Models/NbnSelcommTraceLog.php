<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NbnSelcommTraceLog extends Model
{
    protected $connection = 'mysql';

    protected $table = 'nbn_selcomm_trace_logs';

    protected $fillable = [
        'contact_code',
        'is_bu',
        'order_id',
        'action_type',
        'request',
        'response',
        'metadata',
    ];

    protected $casts = [
        'is_bu' => 'boolean',
        'request' => 'array',
        'response' => 'array',
        'metadata' => 'array',
    ];
}
