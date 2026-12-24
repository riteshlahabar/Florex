{{--
 | Sign-up, in the prototype's register markup: the customer's details and
 | mobile number, then the same code screen as login. No password anywhere.
 --}}
<x-auth.shell title="Create an account" hero-title="Create Account"
    hero-text="Join FLOREX and pre-book fresh flowers for every occasion."
    kicker="JOIN FLOREX" heading="Create your account"
    lead="Fill in your details. We will send you a one-time code on WhatsApp.">
    <form method="post" action="{{ route('register.store') }}" class="auth-form">
        @csrf

        <x-form.input name="phone" label="Mobile number" type="tel" inputmode="numeric" autocomplete="tel-national"
            maxlength="16" required placeholder="10-digit mobile number"
            help="Use the number you have WhatsApp on." wrap="auth-field" />

        <x-auth.sign-up-fields />

        <button type="submit" class="auth-submit">SEND CODE &nbsp; &rarr;</button>
    </form>

    <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</x-auth.shell>
