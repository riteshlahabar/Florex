{{--
 | Phone entry. One flow serves sign-in and sign-up: a number FLOREX has not
 | seen simply becomes a new customer, so there is no separate registration
 | screen and no password field anywhere.
 --}}
<x-layouts.storefront title="Sign in">
    <section class="inner-hero">
        <div class="container">
            <h1>Sign in to FLOREX</h1>
        </div>
    </section>

    <section class="section">
        <div class="container auth-layout">
            <div class="auth-card">
                <x-form.error-summary />

                <p class="auth-intro">
                    Enter your mobile number and we will send you a one-time password.
                </p>

                <form method="post" action="{{ route('login.store') }}">
                    @csrf

                    <x-form.input
                        name="phone"
                        label="Mobile number"
                        type="tel"
                        inputmode="numeric"
                        autocomplete="tel"
                        maxlength="10"
                        required
                        help="A 10-digit Indian mobile number."
                    />

                    <button type="submit" class="primary-btn">SEND OTP &nbsp; &rarr;</button>
                </form>

                <p class="auth-note">
                    No password needed. Your mobile number is your FLOREX identity.
                </p>
            </div>
        </div>
    </section>
</x-layouts.storefront>
