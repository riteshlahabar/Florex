{{--
 | OTP entry, in the prototype's auth markup. A new customer gives a name here
 | too, so one screen completes both sign-in and sign-up.
 |
 | The code the customer types is handed to Firebase in the browser. What this
 | form actually submits is the Firebase ID token Firebase returns, in the
 | hidden field below - the server verifies that token's signature, issuer,
 | audience and expiry and reads the phone number from its verified claims.
 | Neither the typed code nor any phone field is trusted as proof.
 --}}
<x-auth.shell title="Verify your number" hero-title="Verify your number"
    hero-text="One quick step and you are signed in to FLOREX."
    kicker="ALMOST THERE" heading="Enter your code"
    :lead="'Enter the one-time password sent to '.$phone.'.'"
    image="images/florex/mixed-celebration-bouquet.webp">
    <form method="post" action="{{ route('login.confirm') }}" id="otpForm" class="auth-form">
        @csrf

        {{-- Populated by the Firebase client once the code is accepted. --}}
        <input type="hidden" name="firebase_token" id="firebaseToken" value="{{ old('firebase_token') }}">

        <x-form.field name="firebase_token" wrap="auth-field">
            <x-form.label for="otp" required>One-time password</x-form.label>
            <input class="form-control" id="otp" inputmode="numeric" autocomplete="one-time-code"
                maxlength="6" required placeholder="6-digit code">
        </x-form.field>

        {{-- Asked only of a number FLOREX has not seen before. --}}
        <x-form.input name="name" label="Your name" autocomplete="name" placeholder="Your full name"
            help="Only needed the first time you order with us." wrap="auth-field" />

        <button type="submit" class="auth-submit">VERIFY &nbsp; &rarr;</button>
    </form>

    @if (\Florex\Customers\Services\LocalFakeFirebaseVerifier::enabled())
        <p class="auth-note">Local test mode: enter <strong>{{ \Florex\Customers\Services\LocalFakeFirebaseVerifier::CODE }}</strong>.</p>
        <script>
            document.getElementById('otpForm').addEventListener('submit', function () {
                document.getElementById('firebaseToken').value =
                    'local-otp-dev-token:' + @json($phone) + ':' + document.getElementById('otp').value;
            });
        </script>
    @endif

    <p class="auth-switch"><a href="{{ route('login') }}">Use a different number</a></p>
</x-auth.shell>
