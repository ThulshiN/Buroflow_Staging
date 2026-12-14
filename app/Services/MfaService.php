<?php

namespace App\Services;

use App\Models\UserMfa;
use App\Models\MfaRecoveryCode;
use App\Models\MfaTrustedDevice;
use App\Models\MfaEmailOtp;
use App\Models\MfaAuditLog;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

use PragmaRX\Google2FA\Google2FA;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MfaService
{
    protected $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Get MFA enrollment
    |--------------------------------------------------------------------------
    */

    public function getUserMfa(string $tenantId, int $userId)
    {
        return UserMfa::where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | 2. Check MFA enabled
    |--------------------------------------------------------------------------
    */

    public function isMfaEnabled(
        string $tenantId,
        int $userId
    ): bool {

        $mfa = $this->getUserMfa($tenantId, $userId);

        return $mfa ? $mfa->isEnabled() : false;
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Create MFA enrollment
    |--------------------------------------------------------------------------
    */

    public function createEnrollment(
        string $tenantId,
        int $userId,
        string $method,
        ?string $secret = null
    ): UserMfa {

        if (!in_array($method, ['totp', 'email'], true)) {
            throw new \InvalidArgumentException(
                'Invalid MFA method.'
            );
        }

        if ($method === 'totp' && empty($secret)) {
            throw new \InvalidArgumentException(
                'Authenticator secret is required.'
            );
        }

        return DB::connection('mysql')->transaction(
            function () use ($tenantId, $userId, $method, $secret) {

                $mfa = UserMfa::where('tenant_id', $tenantId)
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->first();

                if ($mfa && $mfa->isEnabled()) {
                    throw new \RuntimeException(
                        'MFA is already enabled. Use the MFA change process.'
                    );
                }

                if (!$mfa) {
                    $mfa = new UserMfa();
                    $mfa->tenant_id = $tenantId;
                    $mfa->user_id = $userId;
                }

                // Remove old pending enrollment data.
                if ($mfa->exists) {
                    $mfa->recoveryCodes()->delete();
                    $mfa->trustedDevices()->delete();
                    $mfa->emailOtps()->delete();
                }

                $mfa->method = $method;
                $mfa->secret = $method === 'totp' ? $secret : null;
                $mfa->enabled_at = null;
                $mfa->confirmed_at = null;

                $mfa->save();

                return $mfa;
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 4. Generate Google Authenticator secret
    |--------------------------------------------------------------------------
    */

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Generate authenticator QR code
    |--------------------------------------------------------------------------
    */

    public function generateQrCode(
        string $secret,
        string $email
    ): string {

        $company = 'BUROFLOW';

        $otpAuthUrl = $this->google2fa->getQRCodeUrl(
            $company,
            $email,
            $secret
        );

        return (string) QrCode::format('svg')
            ->size(220)
            ->margin(1)
            ->generate($otpAuthUrl);
    }

public function verifyEnrollmentTotp(UserMfa $mfa, string $code): bool
{
    $code = trim($code);

    if (!preg_match('/^[0-9]{6}$/', $code)) {
        return false;
    }

    try {
        return DB::connection('mysql')->transaction(function () use ($mfa, $code) {

            $lockedMfa = UserMfa::where('id', $mfa->id)
                ->lockForUpdate()
                ->first();

            // Enrollment must still be pending.
            if (
                !$lockedMfa ||
                $lockedMfa->method !== 'totp' ||
                $lockedMfa->isEnabled() ||
                empty($lockedMfa->secret)
            ) {
                return false;
            }

            $matchedTimestamp = $this->google2fa->verifyKeyNewer(
                $lockedMfa->secret,
                $code,
                $lockedMfa->last_used_totp_timestamp,
                1
            );
logger()->info('MFA TEST', [
    'code_length' => strlen($code),
    'code_is_numeric' => ctype_digit($code),
    'code_valid' => $this->google2fa->verifyKey(
        $lockedMfa->secret,
        $code,
        1
    ),
]);

            if ($matchedTimestamp === false) {
                return false;
            }

            $lockedMfa->last_used_totp_timestamp = $matchedTimestamp;
            $lockedMfa->save();

            return true;
        });
    } catch (\Throwable $e) {
        report($e);

        return false;
    }
}

    /*
    |--------------------------------------------------------------------------
    | 6. Verify Google Authenticator OTP
    |--------------------------------------------------------------------------
    */
public function verifyTotp(UserMfa $mfa, string $code): bool
{
    if (
        !$mfa->isEnabled() ||
        $mfa->method !== 'totp' ||
        empty($mfa->secret)
    ) {
        return false;
    }

    $code = trim($code);

    if (!preg_match('/^[0-9]{6}$/', $code)) {
        return false;
    }

    try {
        return DB::connection('mysql')->transaction(function () use ($mfa, $code) {

            // Lock the central MFA record to prevent concurrent reuse.
            $lockedMfa = UserMfa::where('id', $mfa->id)
                ->lockForUpdate()
                ->first();

            if (
                !$lockedMfa ||
                !$lockedMfa->isEnabled() ||
                $lockedMfa->method !== 'totp' ||
                empty($lockedMfa->secret)
            ) {
                return false;
            }

            // Verify the code and ensure it is newer than the last accepted code.
            $matchedTimestamp = $this->google2fa->verifyKeyNewer(
                $lockedMfa->secret,
                $code,
                $lockedMfa->last_used_totp_timestamp,
                1
            );

            if ($matchedTimestamp === false) {
                return false;
            }

            // Save the timestamp of the accepted TOTP.
            $lockedMfa->last_used_totp_timestamp = $matchedTimestamp;
            $lockedMfa->save();

            return true;
        });
    } catch (\Throwable $e) {
        report($e);

        return false;
    }
}

    /*
    |--------------------------------------------------------------------------
    | 7. Complete MFA enrollment
    |--------------------------------------------------------------------------
    */

    public function completeEnrollment(UserMfa $mfa): array
    {
        return DB::connection('mysql')->transaction(
            function () use ($mfa) {

                $record = UserMfa::whereKey($mfa->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($record->isEnabled()) {
                    throw new \RuntimeException(
                        'MFA enrollment is already completed.'
                    );
                }

                $record->enabled_at = now();
                $record->confirmed_at = now();
                $record->save();

                // Generate recovery codes only after verification.
                $codes = $this->generateRecoveryCodes($record);

                $this->logEvent(
                    $record->tenant_id,
                    $record->user_id,
                    'mfa_enrollment_completed'
                );

                return $codes;
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 8. Generate recovery codes
    |--------------------------------------------------------------------------
    */

    public function generateRecoveryCodes(
        UserMfa $mfa,
        int $count = 10
    ): array {

        if ($count < 1 || $count > 20) {
            throw new \InvalidArgumentException(
                'Invalid recovery code count.'
            );
        }

        $codes = [];

        // Generate unique, high-entropy recovery codes.
        for ($i = 0; $i < $count; $i++) {

            $code = strtoupper(Str::random(20));

            $codes[] = $code;
        }

        DB::connection('mysql')->transaction(
            function () use ($mfa, $codes) {

                MfaRecoveryCode::where('user_mfa_id', $mfa->id)
                    ->delete();

                foreach ($codes as $code) {

                    MfaRecoveryCode::create([
                        'user_mfa_id' => $mfa->id,
                        'code_hash' => Hash::make($code),
                        'created_at' => now(),
                    ]);
                }
            }
        );

        // Plaintext codes are returned once for display.
        return $codes;
    }

    /*
    |--------------------------------------------------------------------------
    | 9. Verify and consume recovery code
    |--------------------------------------------------------------------------
    */

    public function verifyRecoveryCode(
        UserMfa $mfa,
        string $code
    ): bool {

        return DB::connection('mysql')->transaction(
            function () use ($mfa, $code) {

                $records = MfaRecoveryCode::where(
                    'user_mfa_id',
                    $mfa->id
                )
                    ->whereNull('used_at')
                    ->lockForUpdate()
                    ->get();

                foreach ($records as $record) {

                    if (Hash::check($code, $record->code_hash)) {

                        $record->used_at = now();
                        $record->save();

                        $this->logEvent(
                            $mfa->tenant_id,
                            $mfa->user_id,
                            'mfa_recovery_used'
                        );

                        return true;
                    }
                }

                return false;
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 10. Generate Email OTP
    |--------------------------------------------------------------------------
    */

    public function generateEmailOtp(UserMfa $mfa): string
    {
        return DB::connection('mysql')->transaction(
            function () use ($mfa) {

                // Invalidate previous pending OTPs.
                MfaEmailOtp::where('user_mfa_id', $mfa->id)
                    ->whereNull('verified_at')
                    ->delete();

                $code = (string) random_int(100000, 999999);

                MfaEmailOtp::create([
                    'user_mfa_id' => $mfa->id,
                    'otp_hash' => Hash::make($code),
                    'expires_at' => now()->addMinutes(5),
                    'verified_at' => null,
                    'attempts' => 0,
                    'created_at' => now(),
                ]);

                $this->logEvent(
                    $mfa->tenant_id,
                    $mfa->user_id,
                    'mfa_otp_generated'
                );

                return $code;
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 11. Verify Email OTP
    |--------------------------------------------------------------------------
    */

    public function verifyEmailOtp(
        UserMfa $mfa,
        string $code
    ): bool {

        if (!preg_match('/^[0-9]{6}$/', $code)) {
            return false;
        }

        return DB::connection('mysql')->transaction(
            function () use ($mfa, $code) {

                $otp = MfaEmailOtp::where(
                    'user_mfa_id',
                    $mfa->id
                )
                    ->whereNull('verified_at')
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (!$otp) {
                    return false;
                }

                if ($otp->expires_at->isPast()) {
                    return false;
                }

                if ($otp->attempts >= 5) {
                    return false;
                }

                if (!Hash::check($code, $otp->otp_hash)) {

                    $otp->increment('attempts');

                    return false;
                }

                $otp->verified_at = now();
                $otp->save();

                $this->logEvent(
                    $mfa->tenant_id,
                    $mfa->user_id,
                    'mfa_email_otp_verified'
                );

                return true;
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 12. Audit logging
    |--------------------------------------------------------------------------
    */

    public function logEvent(
        string $tenantId,
        int $userId,
        string $event,
        ?string $ipAddress = null
    ): void {

        MfaAuditLog::create([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'event' => $event,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
