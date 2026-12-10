{{--
 | Code entry, in the prototype's auth markup. Finishes both login and sign-up.
 | Only the code is asked for - except when a login found no account for the
 | address, when a name field appears and the same code creates the account.
 |
 | The address being verified is not a field on this form: it is held in the
 | session by the previous screen. A code only proves anything when it is
 | checked against the address it was emailed to, so an address the customer
 | could edit here would prove nothing at all.
 --}}
<x-auth.shell title="Enter your code" hero-title="Enter your code"
    :hero-text="$isSignup ? 'One quick step and your FLOREX account is ready.' : 'One quick step and you are signed in to FLOREX.'"
    kicker="ALMOST THERE" heading="Check your email"
    :lead="'We emailed a '.$codeLength.'-digit code to '.$email.'. It is valid for '.$expiresInMinutes.' minutes.'"
    image="images/florex/mixed-celebration-bouquet.webp">
    <form method="post" action="{{ route('login.confirm') }}" class="auth-form">
        @csrf

        <x-form.input name="code" label="One-time code" inputmode="numeric" autocomplete="one-time-code"
            :maxlength="$codeLength" required placeholder="{{ $codeLength }}-digit code"
            help="Check your spam folder if it is not in your inbox." wrap="auth-field" />

        @if ($askName)
            {{-- A login found no account for this address: the same code signs up. --}}
            <x-form.input name="name" label="Your name" autocomplete="name" maxlength="120" required
                placeholder="Your full name" wrap="auth-field" />
        @endif

        <button type="submit" class="auth-submit">{{ $askName || $isSignup ? 'CREATE ACCOUNT' : 'VERIFY' }} &nbsp; &rarr;</button>
    </form>

    <form method="post" action="{{ route('login.resend') }}" class="auth-resend" id="resendForm">
        @csrf
        <p class="auth-resend-line">
            Didn't get the code?
            <button type="submit" class="auth-link" id="resendButton" @disabled($resendIn > 0)>Send another code</button>
        </p>
        @if ($resendIn > 0)
            <small class="auth-resend-wait" id="resendWait">You can ask for another code in {{ $resendIn }} seconds.</small>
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

    <p class="auth-switch"><a href="{{ route($isSignup ? 'register' : 'login') }}">Use a different email address</a></p>
</x-auth.shell>
