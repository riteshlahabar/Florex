{{--
 | Login, in the prototype's login markup: the email address, then the code on
 | the next screen - nothing else. New customers use Sign up (register).
 --}}
<x-auth.shell title="Sign in" hero-title="Customer Login"
    hero-text="Access your FLOREX account and keep your flower plans in one place."
    kicker="YOUR FLOWER EXCHANGE" heading="Welcome back"
    lead="Sign in with your email address. We will email you a one-time code.">
    <form method="post" action="{{ route('login.store') }}" class="auth-form">
        @csrf

        <x-form.input name="email" label="Email address" type="email" inputmode="email" autocomplete="email"
            maxlength="255" required placeholder="you@example.com"
            help="No password needed - just the code we email you." wrap="auth-field" />

        <button type="submit" class="auth-submit">SEND CODE &nbsp; &rarr;</button>
    </form>

    <p class="auth-switch">New to FLOREX? <a href="{{ route('register') }}">Create an account</a></p>
</x-auth.shell>
