{{--
 | Login, in the prototype's login markup: the mobile number, then the code on
 | the next screen - nothing else. New customers use Sign up (register).
 --}}
<x-auth.shell title="Sign in" hero-title="Customer Login"
    hero-text="Access your FLOREX account and keep your flower plans in one place."
    kicker="YOUR FLOWER EXCHANGE" heading="Welcome back"
    lead="Sign in with your mobile number. We will send you a one-time code on WhatsApp.">
    <form method="post" action="{{ route('login.store') }}" class="auth-form">
        @csrf

        <x-form.input name="phone" label="Mobile number" type="tel" inputmode="numeric" autocomplete="tel-national"
            maxlength="16" required placeholder="10-digit mobile number"
            help="Use the number you have WhatsApp on. No password needed." wrap="auth-field" />

        <button type="submit" class="auth-submit">SEND CODE &nbsp; &rarr;</button>
    </form>

    <p class="auth-switch">New to FLOREX? <a href="{{ route('register') }}">Create an account</a></p>
</x-auth.shell>
