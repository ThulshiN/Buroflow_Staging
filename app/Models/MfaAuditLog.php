<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MfaAuditLog extends Model
{
    protected $connection = 'mysql';

    protected $table = 'mfa_audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'event',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
