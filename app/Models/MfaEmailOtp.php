<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MfaEmailOtp extends Model
{
    protected $connection = 'mysql';

    protected $table = 'mfa_email_otps';

    public $timestamps = false;

    protected $fillable = [
        'user_mfa_id',
        'otp_hash',
        'expires_at',
        'verified_at',
        'attempts',
        'created_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function userMfa(): BelongsTo
    {
        return $this->belongsTo(
            UserMfa::class,
            'user_mfa_id'
        );
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isVerified(): bool
    {
        return !is_null($this->verified_at);
    }
}
