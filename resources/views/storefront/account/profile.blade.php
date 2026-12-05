<x-account.shell title="Account Details" active="profile"
    intro="Keep your personal information up to date.">
    <section class="account-panel">
        <div class="account-panel-head">
            <h3>Personal information</h3>
            <span class="pill">{{ $customer->phone }}</span>
        </div>

        <form method="post" action="{{ route('account.profile.update') }}">
            @csrf
            @method('PATCH')

            <div class="account-form-grid">
                <x-form.input name="name" label="Your name" autocomplete="name" required
                    :value="$customer->name" wrap="account-field" />

                <x-form.input name="email" label="Email address" type="email" autocomplete="email"
                    :value="$customer->email" help="Optional. Used for order emails only." wrap="account-field" />

                {{--
                 | Phone is shown but not editable: it is the account's identity
                 | and changes only through a verified OTP.
                 --}}
                <div class="form-field account-field">
                    <x-form.label>Mobile number</x-form.label>
                    <input class="form-control" value="{{ $customer->phone }}" disabled>
                    <small class="field-help">Your mobile number identifies your FLOREX account.</small>
                </div>

                <div class="account-field full">
                    <button type="submit" class="account-btn">Save changes</button>
                </div>
            </div>
        </form>

        {{-- No password panel: FLOREX accounts have none (phone OTP sign-in). --}}
        <p class="account-note">You sign in with a one-time code sent to your mobile number, so there is no password to change.</p>
    </section>
</x-account.shell>
