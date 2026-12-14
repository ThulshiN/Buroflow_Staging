<?php

namespace App\Http\Livewire;

use Livewire\Component;

use App\Models\User;
use App\Models\UserMfa;

use App\Services\MfaService;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Auth;

class MfaEnrollment extends Component
{
    public $step = 'method';

    public $method = 'totp';

    public $code = '';

    public $secret = '';

    public $qrCode = '';

    public $recoveryCodes = [];

    public $user;

    public $tenantId;

    public $userId;

    protected $mfaService;

    public function boot(MfaService $mfaService)
    {
        $this->mfaService = $mfaService;
    }

    /*
    |--------------------------------------------------------------------------
    | Initialize pending login
    |--------------------------------------------------------------------------
    */

    public function mount()
    {
        $this->tenantId = session('mfa_pending_tenant_id');
        $this->userId = session('mfa_pending_user_id');

        if (!$this->tenantId || !$this->userId) {
            abort(403, 'Invalid MFA enrollment session.');
        }

        // User remains in the tenant database.
        $this->user = User::on('tenant')
            ->find($this->userId);

        if (!$this->user) {
            abort(403, 'User not found.');
        }

        // Do not allow re-enrollment through this page.
        if (
            $this->mfaService->isMfaEnabled(
                $this->tenantId,
                $this->userId
            )
        ) {
            abort(403, 'MFA is already enabled.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Select MFA method
    |--------------------------------------------------------------------------
    */

    public function selectMethod($method)
    {
        $this->validate([
            'method' => 'required|in:totp,email',
        ]);

        if (!in_array($method, ['totp', 'email'], true)) {
            $this->addError('method', 'Invalid MFA method.');
            return;
        }

        $this->method = $method;

        if ($method === 'totp') {
            $this->setupAuthenticator();
        } else {
            $this->setupEmailVerification();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Authenticator setup
    |--------------------------------------------------------------------------
    */

    public function setupAuthenticator()
    {
        $this->secret = $this->mfaService->generateSecret();

        $this->mfaService->createEnrollment(
            $this->tenantId,
            $this->userId,
            'totp',
            $this->secret
        );

        $this->qrCode = $this->mfaService->generateQrCode(
            $this->secret,
            $this->user->email
        );

        $this->step = 'totp';
    }

    /*
    |--------------------------------------------------------------------------
    | Verify authenticator OTP
    |--------------------------------------------------------------------------
    */

    public function verifyAuthenticator()
    {
        $this->validate([
            'code' => 'required|digits:6',
        ]);

        $mfa = $this->mfaService->getUserMfa(
            $this->tenantId,
            $this->userId
        );

if (!$mfa || !$this->mfaService->verifyEnrollmentTotp($mfa, $this->code)) {

            $this->addError(
                'code',
                'Invalid authenticator code. Please try again.'
            );

            $this->mfaService->logEvent(
                $this->tenantId,
                $this->userId,
                'mfa_verification_failed',
                request()->ip()
            );

            return;
        }

        $this->recoveryCodes =
            $this->mfaService->completeEnrollment($mfa);

        $this->step = 'recovery';

        $this->code = '';
    }

    /*
    |--------------------------------------------------------------------------
    | Email enrollment
    |--------------------------------------------------------------------------
    */

    public function setupEmailVerification()
    {
        $this->mfaService->createEnrollment(
            $this->tenantId,
            $this->userId,
            'email'
        );

        $this->sendEmailOtp();

        $this->step = 'email';
    }

    /*
    |--------------------------------------------------------------------------
    | Send email OTP
    |--------------------------------------------------------------------------
    */

    public function sendEmailOtp()
    {
        $key = 'mfa-enrollment-email:' .
            $this->tenantId . ':' . $this->userId;

        // Maximum 3 OTP requests in 5 minutes.
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError(
                'email',
                'Too many requests. Please try again later.'
            );

            return;
        }

        try {           

            $user = $this->user;

            $code = $this->mfaService->generateEmailOtp(
                $this->mfaService->getUserMfa(
                    $this->tenantId,
                    $this->userId
                )
            );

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

    /*
    |--------------------------------------------------------------------------
    | Verify email OTP
    |--------------------------------------------------------------------------
    */

    public function verifyEmail()
    {
        $this->validate([
            'code' => 'required|digits:6',
        ]);

        $mfa = $this->mfaService->getUserMfa(
            $this->tenantId,
            $this->userId
        );

        if (!$mfa || !$this->mfaService->verifyEmailOtp($mfa, $this->code)) {

            $this->addError(
                'code',
                'Invalid or expired verification code.'
            );

            $this->mfaService->logEvent(
                $this->tenantId,
                $this->userId,
                'mfa_verification_failed',
                request()->ip()
            );

            return;
        }

        $this->recoveryCodes =
            $this->mfaService->completeEnrollment($mfa);

        $this->step = 'recovery';

        $this->code = '';
    }

    /*
    |--------------------------------------------------------------------------
    | Back to method selection
    |--------------------------------------------------------------------------
    */

    public function backToMethod()
    {
        $this->step = 'method';
        $this->code = '';
        $this->resetErrorBag();
    }

    /*
    |--------------------------------------------------------------------------
    | Recovery codes saved
    |--------------------------------------------------------------------------
    */

public function confirmRecoveryCodesSaved()
{
    if (empty($this->recoveryCodes)) {
        return;
    }

    // Read pending identity from the server-side session.
    $tenantId = session('mfa_pending_tenant_id');
    $userId = session('mfa_pending_user_id');

    $host = request()->getHost();
    $currentTenant = strstr($host, '.', true);

    if (
        !$tenantId ||
        !$userId ||
        $tenantId !== $currentTenant ||
        $tenantId !== $this->tenantId ||
        (int) $userId !== (int) $this->userId
    ) {
        abort(403, 'Invalid MFA enrollment session.');
    }

    // Reload user from the tenant database.
    $user = User::on('tenant')->find($userId);

    if (!$user) {
        abort(403, 'User not found.');
    }

    // Confirm MFA is actually enabled.
    if (!$this->mfaService->isMfaEnabled($tenantId, (int) $userId)) {
        abort(403, 'MFA enrollment is incomplete.');
    }

    // Log successful enrollment.
    $this->mfaService->logEvent(
        $tenantId,
        (int) $userId,
        'mfa_enrollment_completed',
        request()->ip()
    );

    // Authenticate only after MFA enrollment is complete.
    Auth::login($user);

    request()->session()->regenerate();

    // Clear pending MFA session information.
    request()->session()->forget([
        'mfa_pending_tenant_id',
        'mfa_pending_user_id',
        'mfa_pending_at',
        'mfa_enrollment_completed',
    ]);

    $this->recoveryCodes = [];

    return redirect()->to(
        'http://' . $tenantId . '.buroflow.com.au/dashboard'
    );
}
    /*
    |--------------------------------------------------------------------------
    | Render
    |--------------------------------------------------------------------------
    */

    public function render()
    {
        return view('livewire.mfa-enrollment')
            ->layout('layouts.guest');
    }
}
