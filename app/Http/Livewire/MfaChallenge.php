<?php

namespace App\Http\Livewire;

use App\Models\User;
use App\Services\MfaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class MfaChallenge extends Component
{
    public $code = '';

    public $method = 'totp';

    public $userEmail = '';

    public $usingRecoveryCode = false;

    public $canUseEmail = false;

    public $canUseAuthenticator = false;

    protected $mfaService;

    public function boot(MfaService $mfaService)
    {
        $this->mfaService = $mfaService;
    }

    public function mount()
    {
        [$tenantId, $userId, $user, $mfa] = $this->getPendingContext();

        $this->method = $mfa->method;
        $this->userEmail = $user->email;

        $this->canUseEmail = !empty($user->email);
        $this->canUseAuthenticator = $mfa->method === 'totp';

        if ($this->method === 'email') {
            $this->sendEmailOtp();
        }
    }

    /**
     * Read pending identity from the server-side session.
     */
    protected function getPendingContext(): array
    {
        $tenantId = session('mfa_pending_tenant_id');
        $userId = session('mfa_pending_user_id');

        $host = request()->getHost();
        $currentTenant = strstr($host, '.', true);

        if (
            !$tenantId ||
            !$userId ||
            !$currentTenant ||
            $tenantId !== $currentTenant
        ) {
            abort(403, 'Invalid MFA session.');
        }

        $user = User::on('tenant')->find($userId);

        if (!$user) {
            abort(403, 'User not found.');
        }

        $mfa = $this->mfaService->getUserMfa(
            $tenantId,
            (int) $userId
        );

        if (!$mfa || !$mfa->isEnabled()) {
            abort(403, 'MFA is not enabled.');
        }

        return [$tenantId, (int) $userId, $user, $mfa];
    }

    /**
     * Switch to email verification.
     */
    public function useEmailMethod()
    {
        [$tenantId, $userId, $user, $mfa] = $this->getPendingContext();

        // if (empty($user->email_verified_at)) {
        //     $this->addError(
        //         'code',
        //         'Your registered email address is not verified.'
        //     );

        //     return;
        // }

        $this->method = 'email';
        $this->code = '';
        $this->usingRecoveryCode = false;

        $this->resetErrorBag();

        $this->sendEmailOtp();
    }

    /**
     * Switch back to the authenticator app.
     */
    public function useAuthenticatorMethod()
    {
        [$tenantId, $userId, $user, $mfa] = $this->getPendingContext();

        // Only users originally enrolled with TOTP can use TOTP.
        if ($mfa->method !== 'totp') {
            abort(403, 'Authenticator verification is unavailable.');
        }

        $this->method = 'totp';
        $this->code = '';
        $this->usingRecoveryCode = false;

        $this->resetErrorBag();
    }

    /**
     * Send an email verification code.
     */
    public function sendEmailOtp()
    {
        [$tenantId, $userId, $user, $mfa] = $this->getPendingContext();

        // Email verification is available as an alternative
        // only when the registered email address is verified.
        // if (empty($user->email_verified_at)) {
        //     $this->addError(
        //         'code',
        //         'Your registered email address is not verified.'
        //     );

        //     return;
        // }

        $key = 'mfa-challenge-email:' . $tenantId . ':' . $userId;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError(
                'code',
                'Too many requests. Please try again later.'
            );

            return;
        }

        RateLimiter::hit($key, 300);

        try {
            $code = $this->mfaService->generateEmailOtp($mfa);

			$html = view('emails.mfa-verification-code', [
			    'code' => $code,
			    'user' => $user,
			])->render();

			Mail::html($html, function ($message) use ($user) {
    			$message
        		->to($user->email)
        		->subject('Buroflow - Your Verification Code');
			});
        
            session()->flash(
                'mfa_message',
                'A verification code has been sent to your registered email.'
            );
        } catch (\Throwable $e) {
            report($e);

            $this->addError(
                'code',
                'Unable to send the verification email. Please try again.'
            );
        }
    }

    /**
     * Verify the selected MFA method.
     */
    public function verify()
    {
        $this->validate([
            'code' => 'required|digits:6',
        ]);

        [$tenantId, $userId, $user, $mfa] = $this->getPendingContext();

        $verified = false;

        if ($this->method === 'totp') {

            // TOTP is only valid for users originally enrolled with TOTP.
            if ($mfa->method !== 'totp') {
                abort(403, 'Authenticator verification is unavailable.');
            }

            $verified = $this->mfaService->verifyTotp(
                $mfa,
                $this->code
            );

        } elseif ($this->method === 'email') {

            // Re-check email verification on the server.
            // if (empty($user->email_verified_at)) {
            //     abort(403, 'Your registered email address is not verified.');
            // }

            $verified = $this->mfaService->verifyEmailOtp(
                $mfa,
                $this->code
            );

        } else {
            abort(403, 'Invalid MFA verification method.');
        }

        if (!$verified) {
            $this->mfaService->logEvent(
                $tenantId,
                $userId,
                'mfa_verification_failed',
                request()->ip()
            );

            $this->addError(
                'code',
                'Invalid or expired verification code.'
            );

            return;
        }

        $this->mfaService->logEvent(
            $tenantId,
            $userId,
            'mfa_verification_success',
            request()->ip()
        );

        return $this->completeLogin($user);
    }

    /**
     * Verify a one-time recovery code.
     */
    public function verifyRecoveryCode()
    {
        $this->validate([
            'code' => 'required|string|min:4|max:100',
        ]);

        [$tenantId, $userId, $user, $mfa] = $this->getPendingContext();

        $verified = $this->mfaService->verifyRecoveryCode(
            $mfa,
            trim($this->code)
        );

        if (!$verified) {
            $this->mfaService->logEvent(
                $tenantId,
                $userId,
                'mfa_recovery_failed',
                request()->ip()
            );

            $this->addError(
                'code',
                'Invalid or already used recovery code.'
            );

            return;
        }

        $this->mfaService->logEvent(
            $tenantId,
            $userId,
            'mfa_verification_success',
            request()->ip()
        );

        return $this->completeLogin($user);
    }

    /**
     * Authenticate only after successful MFA verification.
     */
    protected function completeLogin(User $user)
    {
        // Re-check pending identity before authenticating.
        [$tenantId, $userId, $pendingUser, $mfa] =
            $this->getPendingContext();

        if ((int) $pendingUser->id !== (int) $user->id) {
            abort(403, 'Invalid MFA user.');
        }

        Auth::login($pendingUser);

        request()->session()->regenerate();

        request()->session()->forget([
            'mfa_pending_tenant_id',
            'mfa_pending_user_id',
            'mfa_pending_at',
            'mfa_enrollment_completed',
        ]);

        return redirect()->to(
            'http://' . $tenantId . '.buroflow.com.au/dashboard'
        );
    }

    public function toggleRecoveryCode()
    {
        $this->getPendingContext();

        $this->usingRecoveryCode = !$this->usingRecoveryCode;

        $this->code = '';

        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.mfa-challenge')
            ->layout('layouts.guest');
    }
}
