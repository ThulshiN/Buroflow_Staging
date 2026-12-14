<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MfaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Redirect;

class LoginController extends Controller
{
    protected $mfaService;

    public function __construct(MfaService $mfaService)
    {
        $this->mfaService = $mfaService;
    }
    
public function loginUser(Request $request)
    {
        $validateUser = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $host = $request->getHost();
        $tenant = strstr($host, '.', true);

        if (!$tenant) {
            return Redirect::back()->with('error', 'Invalid');
        }

        $user = User::on('tenant')
            ->where('email', $validateUser['email'])
            ->first();

        if (
            is_null($user) ||
            !Hash::check($validateUser['password'], $user->password)
        ) {
            return Redirect::back()->with('error', 'Invalid');
        }

        // Preserve the existing admin2 restriction.
        if ($tenant == 'admin2' && $user->current_team_id != 1) {
            return Redirect::back()->with('error-domain', 'Invalid');
        }

        // Do not authenticate the user before MFA succeeds.
        $request->session()->regenerate();

        // Clear any previous pending MFA login.
        $request->session()->forget([
            'mfa_pending_tenant_id',
            'mfa_pending_user_id',
            'mfa_pending_at',
            'mfa_enrollment_completed',
        ]);

        // Store the pending login details.
        $request->session()->put([
            'mfa_pending_tenant_id' => $tenant,
            'mfa_pending_user_id' => $user->id,
            'mfa_pending_at' => now()->timestamp,
        ]);

        // Existing MFA users must verify their MFA.
        if ($this->mfaService->isMfaEnabled($tenant, $user->id)) {
            return redirect()->route('mfa.challenge');
        }

        // New users must complete MFA enrollment.
        return redirect()->route('mfa.enroll');
    }
}
