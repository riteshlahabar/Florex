{{--
 | Phone entry, in the prototype's login markup. One flow serves sign-in and
 | sign-up: a number FLOREX has not seen simply becomes a new customer, so
 | there is no separate registration screen and no password field anywhere -
 | the prototype's email/password form and register page are replaced by this.
 --}}
<x-auth.shell title="Sign in" hero-title="Customer Login"
    hero-text="Access your FLOREX account and keep your flower plans in one place."
    kicker="YOUR FLOWER EXCHANGE" heading="Welcome back"
    lead="Sign in to FLOREX with your mobile number - new customers are signed up the same way.">
    <form method="post" action="{{ route('login.store') }}" class="auth-form">
        @csrf

        <x-form.input name="phone" label="Mobile number" type="tel" inputmode="numeric" autocomplete="tel"
            maxlength="10" required placeholder="10-digit mobile number"
            help="We will send a one-time password to this number." wrap="auth-field" />

        <button type="submit" class="auth-submit">SEND OTP &nbsp; &rarr;</button>
    </form>

    <p class="auth-switch">No password needed. Your mobile number is your FLOREX identity.</p>
</x-auth.shell>
