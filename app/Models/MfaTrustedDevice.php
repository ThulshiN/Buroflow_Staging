<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MfaTrustedDevice extends Model
{
    protected $connection = 'mysql';

    protected $table = 'mfa_trusted_devices';

    public $timestamps = false;

    protected $fillable = [
        'user_mfa_id',
        'token_hash',
        'expires_at',
        'created_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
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
