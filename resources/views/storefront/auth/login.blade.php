{{--
 | Email entry, in the prototype's login markup. One flow serves sign-in and
 | sign-up: an address FLOREX has not seen simply becomes a new customer, so
 | there is no separate registration screen and no password field anywhere -
 | the prototype's email/password form and register page are replaced by this.
 --}}
<x-auth.shell title="Sign in" hero-title="Customer Login"
    hero-text="Access your FLOREX account and keep your flower plans in one place."
    kicker="YOUR FLOWER EXCHANGE" heading="Welcome back"
    lead="Sign in to FLOREX with your email address - new customers are signed up the same way.">
    <form method="post" action="{{ route('login.store') }}" class="auth-form">
        @csrf

        <x-form.input name="email" label="Email address" type="email" inputmode="email" autocomplete="email"
            maxlength="255" required placeholder="you@example.com"
            help="We will email you a one-time code to sign in." wrap="auth-field" />

        <button type="submit" class="auth-submit">SEND CODE &nbsp; &rarr;</button>
    </form>

    <p class="auth-switch">No password needed. Your email address is your FLOREX identity.</p>
</x-auth.shell>
