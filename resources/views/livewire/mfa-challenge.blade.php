<div class="min-h-screen flex flex-col items-center justify-center bg-indigo-900 px-4 py-8">

    {{-- Buroflow Logo --}}
    <div class="mb-6">
        <x-jet-application-logo />
    </div>

    {{-- MFA Card --}}
    <div class="w-full max-w-md bg-white shadow rounded-lg p-6">

        <h2 class="text-xl font-semibold text-center mb-3">
            Multi-Factor Authentication
        </h2>

        <p class="text-sm text-gray-600 text-center mb-6">
            Complete the verification to access your Buroflow account.
        </p>

        @if (session()->has('mfa_message'))
            <div class="mb-4 text-sm text-green-600">
                {{ session('mfa_message') }}
            </div>
        @endif

        @if (!$usingRecoveryCode)

            @if ($method === 'totp')

                <p class="text-sm text-gray-600 mb-4">
                    Enter the six-digit code from your authenticator app.
                </p>

            @elseif ($method === 'email')

                <p class="text-sm text-gray-600 mb-3">
                    Enter the six-digit code sent to your registered email.
                </p>

                <p class="text-xs text-gray-500 mb-4">
                    Registered email: {{ preg_replace('/(?<=.).(?=.*@)/', '*', $userEmail) }}
                </p>

                {{-- Resend email verification code --}}
                <div class="mb-5">
                    <button
                        type="button"
                        wire:click="sendEmailOtp"
                        wire:loading.attr="disabled"
                        wire:target="sendEmailOtp"
                        class="text-sm text-blue-600 underline disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="sendEmailOtp">
                            Resend verification code
                        </span>

                        <span wire:loading wire:target="sendEmailOtp">
                            Sending...
                        </span>
                    </button>
                </div>

            @endif

        @else

            <p class="text-sm text-gray-600 mb-4">
                Enter one of your unused recovery codes.
            </p>

        @endif

        <form wire:submit.prevent="{{ $usingRecoveryCode ? 'verifyRecoveryCode' : 'verify' }}">

            <input
                type="text"
                wire:model.defer="code"
                autocomplete="one-time-code"
                inputmode="{{ $usingRecoveryCode ? 'text' : 'numeric' }}"
                class="w-full border rounded-md px-3 py-2 mb-2"
                placeholder="{{ $usingRecoveryCode ? 'Recovery code' : '6-digit verification code' }}"
            >

            @error('code')
                <p class="text-sm text-red-600 mb-3">
                    {{ $message }}
                </p>
            @enderror

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="verify,verifyRecoveryCode"
                class="w-full bg-indigo-800 hover:bg-indigo-900 text-white rounded-lg py-3 mt-5 disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <span wire:loading.remove wire:target="verify,verifyRecoveryCode">
                    Verify and Continue
                </span>

                <span wire:loading wire:target="verify,verifyRecoveryCode">
                    Verifying...
                </span>
            </button>

            {{-- Alternative: Authenticator App to Email --}}
            @if ($method === 'totp' && $canUseEmail && !$usingRecoveryCode)
                <div class="mt-6 border-t border-gray-200 pt-5 text-center">

                    <p class="text-sm text-gray-500 mb-2">
                        Unable to access your authenticator app?
                    </p>

                    <button
                        type="button"
                        wire:click="useEmailMethod"
                        wire:loading.attr="disabled"
                        wire:target="useEmailMethod"
                        class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="useEmailMethod">
                            Use email verification instead
                        </span>

                        <span wire:loading wire:target="useEmailMethod">
                            Sending email code...
                        </span>
                    </button>

                    <p class="mt-1 text-xs text-gray-400">
                        Verify your identity using email instead.
                    </p>

                </div>
            @endif

            {{-- Alternative: Email to Authenticator App --}}
            @if ($method === 'email' && $canUseAuthenticator && !$usingRecoveryCode)
                <div class="mt-6 border-t border-gray-200 pt-5 text-center">

                    <p class="text-sm text-gray-500 mb-2">
                        Prefer using your authenticator app?
                    </p>

                    <button
                        type="button"
                        wire:click="useAuthenticatorMethod"
                        wire:loading.attr="disabled"
                        wire:target="useAuthenticatorMethod"
                        class="text-sm font-semibold text-indigo-700 hover:text-indigo-900 disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="useAuthenticatorMethod">
                            Use authenticator app
                        </span>

                        <span wire:loading wire:target="useAuthenticatorMethod">
                            Switching...
                        </span>
                    </button>

                    <p class="mt-1 text-xs text-gray-400">
                        Verify your identity using your authenticator app instead.
                    </p>

                </div>
            @endif

        </form>

        {{-- Recovery Code Option --}}
        <div class="text-center mt-5">
            <button
                type="button"
                wire:click="toggleRecoveryCode"
                class="text-sm text-blue-600 underline"
            >
                {{ $usingRecoveryCode ? 'Use verification code instead' : 'Use a recovery code' }}
            </button>
        </div>

    </div>
</div>
