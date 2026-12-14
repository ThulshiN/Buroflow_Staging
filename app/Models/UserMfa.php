<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserMfa extends Model
{
    protected $connection = 'mysql';

    protected $table = 'user_mfa';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'method',
        'secret',
        'enabled_at',
        'confirmed_at',
    ];

    protected $casts = [
        'secret' => 'encrypted',
        'enabled_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function recoveryCodes(): HasMany
    {
        return $this->hasMany(
            MfaRecoveryCode::class,
            'user_mfa_id'
        );
    }

    public function trustedDevices(): HasMany
    {
        return $this->hasMany(
            MfaTrustedDevice::class,
            'user_mfa_id'
        );
    }

    public function emailOtps(): HasMany
    {
        return $this->hasMany(
            MfaEmailOtp::class,
            'user_mfa_id'
        );
    }

    public function isEnabled(): bool
    {
        return !is_null($this->enabled_at)
            && !is_null($this->confirmed_at);
    }
}
