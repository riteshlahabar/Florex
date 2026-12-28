{{--
 | Code entry, in the prototype's auth markup. Finishes both login and sign-up.
 | Only the code is asked for - except when a login found no account for the
 | number (or the sign-up email is taken), when the sign-up fields appear and
 | the same code creates the account.
 |
 | The number being verified is not a field on this form: it is held in the
 | session by the previous screen. A code only proves anything when it is
 | checked against the number it was sent to.
 --}}
<x-auth.shell title="Enter your code" hero-title="Enter your code"
    :hero-text="$isSignup ? 'One quick step and your FLOREX account is ready.' : 'One quick step and you are signed in to FLOREX.'"
    kicker="ALMOST THERE" heading="Check your WhatsApp"
    :lead="'We sent a '.$codeLength.'-digit code on WhatsApp to '.$phone.'. It is valid for '.$expiresInMinutes.' minutes.'"
    image="images/florex/mixed-celebration-bouquet.webp">
    <form method="post" action="{{ route('login.confirm') }}" class="auth-form">
        @csrf

        <x-form.input name="code" label="One-time code" inputmode="numeric" autocomplete="one-time-code"
            :maxlength="$codeLength" required placeholder="{{ $codeLength }}-digit code"
            help="It comes as a WhatsApp message from FLOREX." wrap="auth-field" />

        @if ($askDetails)
            <x-auth.sign-up-fields :details="$details" :wants-offers="$wantsOffers" />
        @endif

        <button type="submit" class="auth-submit">{{ $askDetails || $isSignup ? 'CREATE ACCOUNT' : 'VERIFY' }} &nbsp; &rarr;</button>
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
     | server's own figure and SendPhoneOtpAction refuses an early resend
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

    <p class="auth-switch"><a href="{{ route($isSignup ? 'register' : 'login') }}">Use a different number</a></p>
</x-auth.shell>
