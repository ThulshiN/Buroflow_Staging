<div class="min-h-screen flex flex-col items-center justify-center bg-indigo-900 px-4 py-8">

    {{-- Buroflow Logo --}}
    <div class="mb-6">
        <x-jet-application-logo />
    </div>

    {{-- MFA Enrollment Card --}}
    <div class="w-full max-w-lg bg-white rounded-xl shadow-xl p-8">

        <div class="text-center mb-7">
            <p class="text-sm text-gray-500">
                Secure your account
            </p>
        </div>

        {{-- STEP 1: Select MFA method --}}
        @if($step === 'method')

            <h2 class="text-xl font-bold text-center mb-3">
                Multi-Factor Authentication
            </h2>

            <p class="text-sm text-gray-600 text-center mb-6">
                Multi-Factor Authentication is required to continue.
                Choose your preferred verification method.
            </p>

            <button
                wire:click="selectMethod('totp')"
                wire:loading.attr="disabled"
                class="w-full border-2 border-indigo-300 rounded-lg p-4 mb-4 text-left hover:bg-indigo-50"
            >
                <div class="flex items-center">
                    <div class="text-2xl mr-4">ðŸ›¡ï¸�</div>

                    <div>
                        <h3 class="font-semibold">
                            Authenticator App
                        </h3>

                        <p class="text-xs text-gray-500">
                            Use Google Authenticator, Microsoft
                            Authenticator or another compatible app.
                        </p>
                    </div>
                </div>
            </button>

            <button
                wire:click="selectMethod('email')"
                wire:loading.attr="disabled"
                class="w-full border rounded-lg p-4 text-left hover:bg-indigo-50"
            >
                <div class="flex items-center">
                    <div class="text-2xl mr-4">âœ‰ï¸�</div>

                    <div>
                        <h3 class="font-semibold">
                            Email Verification
                        </h3>

                        <p class="text-xs text-gray-500">
                            Receive a one-time verification code
                            at your registered email address.
                        </p>
                    </div>
                </div>
            </button>

            @error('method')
                <p class="text-red-600 text-sm mt-3">{{ $message }}</p>
            @enderror

        @endif


        {{-- STEP 2: Authenticator QR --}}
        @if($step === 'totp')

            <h2 class="text-xl font-bold text-center mb-3">
                Set up your authenticator app
            </h2>

            <p class="text-sm text-gray-600 text-center mb-5">
                Scan this QR code using your authenticator application.
            </p>

            <div class="flex justify-center mb-5">
                <div class="p-3 border rounded-lg">
                    {!! $qrCode !!}
                </div>
            </div>

            <div class="text-center mb-5">

                <p class="text-xs text-gray-500 mb-2">
                    Manual setup key
                </p>

                <div class="bg-gray-100 rounded-lg p-3 font-mono text-sm break-all">
                    {{ $secret }}
                </div>

            </div>

            <div class="bg-indigo-50 p-4 rounded-lg text-sm mb-5">

                <p class="font-semibold mb-2">
                    Setup instructions
                </p>

                <ol class="list-decimal ml-5 space-y-1">
                    <li>1. Open your authenticator application.</li>
                    <li>2. Add a new account.</li>
                    <li>3. Scan the QR code or enter the setup key.</li>
                    <li>4. Enter the six-digit verification code.</li>
                </ol>

            </div>

            <form wire:submit.prevent="verifyAuthenticator">

                <label class="block text-sm font-medium mb-2">
                    Authentication Code
                </label>

                <input
                    type="text"
                    wire:model.defer="code"
                    maxlength="6"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    placeholder="000000"
                    class="w-full border rounded-lg p-3 text-center text-2xl tracking-widest"
                >

                @error('code')
                    <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                @enderror

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="verifyAuthenticator"
                    class="w-full bg-indigo-800 hover:bg-indigo-900 text-white rounded-lg py-3 mt-5 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <span wire:loading.remove wire:target="verifyAuthenticator">
                        Verify and Enable MFA
                    </span>

                    <span wire:loading wire:target="verifyAuthenticator">
                        Verifying...
                    </span>
                </button>

            </form>

            <button
                wire:click="backToMethod"
                class="w-full text-indigo-700 text-sm mt-4"
            >
                Back to setup
            </button>

        @endif


        {{-- STEP 3: Email OTP --}}
        @if($step === 'email')

            <h2 class="text-xl font-bold text-center mb-3">
                Verify your email address
            </h2>

            <p class="text-sm text-gray-600 text-center mb-5">
                We sent a six-digit verification code to
                <strong>{{ $user->email }}</strong>.
            </p>

            @if(session()->has('mfa_message'))
                <div class="bg-green-100 text-green-700 rounded-lg p-3 mb-4 text-sm">
                    {{ session('mfa_message') }}
                </div>
            @endif

            <form wire:submit.prevent="verifyEmail">

                <input
                    type="text"
                    wire:model.defer="code"
                    maxlength="6"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    placeholder="000000"
                    class="w-full border rounded-lg p-3 text-center text-2xl tracking-widest"
                >

                @error('code')
                    <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                @enderror

                @error('email')
                    <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                @enderror

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="verifyEmail"
                    class="w-full bg-indigo-800 hover:bg-indigo-900 text-white rounded-lg py-3 mt-5 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <span wire:loading.remove wire:target="verifyEmail">
                        Verify and Enable MFA
                    </span>

                    <span wire:loading wire:target="verifyEmail">
                        Verifying...
                    </span>
                </button>

            </form>

            <button
                wire:click="sendEmailOtp"
                wire:loading.attr="disabled"
                class="w-full text-indigo-700 text-sm mt-4"
            >
                Resend Code
            </button>

            <button
                wire:click="backToMethod"
                class="w-full text-gray-500 text-sm mt-3"
            >
                Back to setup
            </button>

        @endif


        {{-- STEP 4: Recovery codes --}}
        @if($step === 'recovery')

            <h2 class="text-xl font-bold text-center mb-3">
                Save your recovery codes
            </h2>

            {{-- Important Warning --}}
            <div class="bg-amber-50 border border-amber-400 rounded-lg p-4 text-sm mb-6">

                <div class="flex items-start gap-3">

                    <div class="flex-shrink-0 text-amber-600">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="w-6 h-6"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 9v3m0 4h.01M10.3 3.9L2.6 17.3A2 2 0 004.3 20h15.4a2 2 0 001.7-2.7L13.7 3.9a2 2 0 00-3.4 0z"/>
                        </svg>
                    </div>

                    <div>
                        <p class="font-bold text-amber-800 mb-1">
                            Important: Keep these codes somewhere safe. Each code can only be used once.
                        </p>
                    </div>

                </div>
            </div>

            {{-- Recovery Codes --}}
            <div class="grid grid-cols-2 gap-2 mb-8">

                @foreach($recoveryCodes as $recoveryCode)

                    <div class="bg-indigo-50 border border-indigo-100 p-3 rounded-lg text-center font-mono text-sm">
                        {{ $recoveryCode }}
                    </div>

                @endforeach

            </div>

            {{-- Copy and Download Buttons --}}
            <div class="grid grid-cols-2 gap-3 mb-6">

                {{-- Copy Codes --}}
                <button
                    type="button"
                    data-codes="{{ implode('|', $recoveryCodes) }}"
                    onclick="
                        const codes = this.dataset.codes.split('|').join('\n');

                        navigator.clipboard.writeText(codes)
                            .then(() => alert('Recovery codes copied successfully.'))
                            .catch(() => alert('Unable to copy recovery codes. Please copy them manually.'));
                    "
                    class="flex items-center justify-center gap-2 border border-indigo-700 text-indigo-700 hover:bg-indigo-50 rounded-lg py-3 font-semibold transition"
                >
                    <svg xmlns="http://www.w3.org/2000/svg"
                        class="w-5 h-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2">
                        <rect x="8" y="8" width="13" height="13" rx="2"/>
                        <path stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M16 8V5a2 2 0 00-2-2H5a2 2 0 00-2 2v9a2 2 0 002 2h3"/>
                    </svg>

                    Copy Codes
                </button>

                {{-- Download Codes --}}
                <button
                    type="button"
                    data-codes="{{ implode('|', $recoveryCodes) }}"
                    onclick="
                        const codes = this.dataset.codes.split('|').join('\n');
                        const downloadUrl = 'data:text/plain;charset=utf-8,' + encodeURIComponent(codes);

                        const link = document.createElement('a');
                        link.href = downloadUrl;
                        link.download = 'buroflow-recovery-codes.txt';

                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                    "
                    class="flex items-center justify-center gap-2 border border-indigo-700 text-indigo-700 hover:bg-indigo-50 rounded-lg py-3 font-semibold transition"
                >
                    <svg xmlns="http://www.w3.org/2000/svg"
                        class="w-5 h-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2">
                        <path stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 3v12m0 0l-4-4m4 4l4-4M5 17v3h14v-3"/>
                    </svg>

                    Download Codes
                </button>

            </div>

            {{-- Confirm Recovery Codes Saved --}}
            <button
                type="button"
                wire:click="confirmRecoveryCodesSaved"
                wire:loading.attr="disabled"
                wire:target="confirmRecoveryCodesSaved"
                class="w-full bg-indigo-800 hover:bg-indigo-900 text-white rounded-lg py-3 font-semibold disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <span wire:loading.remove wire:target="confirmRecoveryCodesSaved">
                    I Have Saved My Codes
                </span>

                <span wire:loading wire:target="confirmRecoveryCodesSaved">
                    Completing MFA Setup...
                </span>
            </button>

            <script>
                function copyMfaCodes() {
                    const codes = @json($recoveryCodes);

                    navigator.clipboard.writeText(codes.join('\n'))
                        .then(() => alert('Recovery codes copied.'));
                }

                function downloadMfaCodes() {
                    const codes = @json($recoveryCodes);

                    const blob = new Blob(
                        [codes.join('\n')],
                        { type: 'text/plain' }
                    );

                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');

                    link.href = url;
                    link.download = 'buroflow-recovery-codes.txt';
                    link.click();

                    URL.revokeObjectURL(url);
                }
            </script>

        @endif


        {{-- STEP 5: Completed --}}
        @if($step === 'completed')

            <div class="text-center">

                <div class="text-5xl text-green-600 mb-4">
                    âœ“
                </div>

                <h2 class="text-xl font-bold mb-3">
                    MFA Enrollment Completed
                </h2>

                <p class="text-sm text-gray-600">
                    Your account has been successfully enrolled
                    in Multi-Factor Authentication.
                </p>

                <p class="text-sm text-gray-500 mt-4">
                    Your account is now protected by MFA.
                </p>

            </div>

        @endif

        <p class="text-center text-xs text-gray-400 mt-7">
            Buroflow Security
        </p>

    </div>

</div>
