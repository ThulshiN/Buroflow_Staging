<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MfaRecoveryCode extends Model
{
    protected $connection = 'mysql';

    protected $table = 'mfa_recovery_codes';

    public $timestamps = false;

    protected $fillable = [
        'user_mfa_id',
        'code_hash',
        'used_at',
        'created_at',
    ];

    protected $casts = [
        'used_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function userMfa(): BelongsTo
    {
        return $this->belongsTo(
            UserMfa::class,
            'user_mfa_id'
        );
    }
}
