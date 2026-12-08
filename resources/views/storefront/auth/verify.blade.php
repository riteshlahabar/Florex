{{--
 | Code entry, in the prototype's auth markup. A new customer gives a name here
 | too, so one screen completes both sign-in and sign-up.
 |
 | The address being verified is not a field on this form: it is held in the
 | session by the previous screen. A code only proves anything when it is
 | checked against the address it was emailed to, so an address the customer
 | could edit here would prove nothing at all.
 --}}
<x-auth.shell title="Enter your code" hero-title="Enter your code"
    hero-text="One quick step and you are signed in to FLOREX."
    kicker="ALMOST THERE" heading="Check your email"
    :lead="'We emailed a '.$codeLength.'-digit code to '.$email.'. It is valid for '.$expiresInMinutes.' minutes.'"
    image="images/florex/mixed-celebration-bouquet.webp">
    <form method="post" action="{{ route('login.confirm') }}" class="auth-form">
        @csrf

        <x-form.input name="code" label="One-time code" inputmode="numeric" autocomplete="one-time-code"
            :maxlength="$codeLength" required placeholder="{{ $codeLength }}-digit code"
            help="Check your spam folder if it is not in your inbox." wrap="auth-field" />

        {{-- Asked only of an address FLOREX has not seen before. --}}
        <x-form.input name="name" label="Your name" autocomplete="name" placeholder="Your full name"
            help="Only needed the first time you order with us." wrap="auth-field" />

        <button type="submit" class="auth-submit">VERIFY &nbsp; &rarr;</button>
    </form>

    <form method="post" action="{{ route('login.resend') }}" class="auth-resend" id="resendForm">
        @csrf
        <button type="submit" class="auth-link" id="resendButton" @disabled($resendIn > 0)>
            Send another code
        </button>
        @if ($resendIn > 0)
            <small class="field-help" id="resendWait">You can ask for another code in {{ $resendIn }} seconds.</small>
        @endif
    </form>

    {{--
     | The countdown is a convenience only - the button starts disabled from the
     | server's own figure and SendEmailOtpAction refuses an early resend
     | regardless, so a customer with no JavaScript is never locked out of
     | asking again and a customer who edits the DOM gains nothing.
     --}}
    @if ($resendIn > 0)
        <script>
            (function () {
                var left = {{ $resendIn }};
                var button = document.getElementById('resendButton');
                var wait = document.getElementById('resendWait');
                var tick = setInterval(function () {
                    left -= 1;
                    if (left > 0) {
                        wait.textContent = 'You can ask for another code in ' + left + ' seconds.';
                        return;
                    }
                    clearInterval(tick);
                    button.disabled = false;
                    wait.textContent = '';
                }, 1000);
            })();
        </script>
    @endif

    <p class="auth-switch"><a href="{{ route('login') }}">Use a different email address</a></p>
</x-auth.shell>
