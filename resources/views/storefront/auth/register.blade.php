{{--
 | Sign-up, in the prototype's register markup: name and email address, then
 | the same code screen as login. No password field anywhere.
 --}}
<x-auth.shell title="Create an account" hero-title="Create Account"
    hero-text="Join FLOREX and pre-book fresh flowers for every occasion."
    kicker="JOIN FLOREX" heading="Create your account"
    lead="Tell us your name and email address. We will email you a one-time code.">
    <form method="post" action="{{ route('register.store') }}" class="auth-form">
        @csrf

        <x-form.input name="name" label="Your name" autocomplete="name" maxlength="120" required
            placeholder="Your full name" wrap="auth-field" />

        <x-form.input name="email" label="Email address" type="email" inputmode="email" autocomplete="email"
            maxlength="255" required placeholder="you@example.com" wrap="auth-field" />

        <button type="submit" class="auth-submit">SEND CODE &nbsp; &rarr;</button>
    </form>

    <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</x-auth.shell>
