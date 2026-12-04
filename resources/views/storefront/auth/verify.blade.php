{{--
 | OTP entry. A new customer gives a name here too, so one screen completes
 | both sign-in and sign-up.
 |
 | The code the customer types is handed to Firebase in the browser. What this
 | form actually submits is the Firebase ID token Firebase returns, in the
 | hidden field below - the server verifies that token's signature, issuer,
 | audience and expiry and reads the phone number from its verified claims.
 | Neither the typed code nor any phone field is trusted as proof.
 --}}
<x-layouts.storefront title="Verify your number">
    <section class="inner-hero">
        <div class="container">
            <h1>Verify your number</h1>
        </div>
    </section>

    <section class="section">
        <div class="container auth-layout">
            <div class="auth-card">
                <x-form.error-summary />

                <p class="auth-intro">
                    Enter the one-time password sent to {{ $phone }}.
                </p>

                <form method="post" action="{{ route('login.confirm') }}" id="otpForm">
                    @csrf

                    {{-- Populated by the Firebase client once the code is accepted. --}}
                    <input type="hidden" name="firebase_token" id="firebaseToken"
                        value="{{ old('firebase_token') }}">

                    <x-form.field name="firebase_token">
                        <x-form.label for="otp" required>One-time password</x-form.label>
                        <input
                            class="form-control"
                            id="otp"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="6"
                            required
                        >
                    </x-form.field>

                    {{-- Asked only of a number FLOREX has not seen before. --}}
                    <x-form.input
                        name="name"
                        label="Your name"
                        autocomplete="name"
                        help="Only needed the first time you order with us."
                    />

                    <button type="submit" class="primary-btn">VERIFY &nbsp; &rarr;</button>
                </form>

                <a href="{{ route('login') }}" class="auth-note">Use a different number</a>
            </div>
        </div>
    </section>
</x-layouts.storefront>
