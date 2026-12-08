<x-account.shell title="Account Details" active="profile"
    intro="Keep your personal information up to date.">
    <section class="account-panel">
        <div class="account-panel-head">
            <h3>Personal information</h3>
            <span class="pill">{{ $customer->email }}</span>
        </div>

        <form method="post" action="{{ route('account.profile.update') }}">
            @csrf
            @method('PATCH')

            <div class="account-form-grid">
                <x-form.input name="name" label="Your name" autocomplete="name" required
                    :value="$customer->name" wrap="account-field" />

                <x-form.input name="phone" label="Mobile number" type="tel" inputmode="numeric"
                    autocomplete="tel" maxlength="10" :value="$customer->phone"
                    help="Optional. A number we can call about a delivery." wrap="account-field" />

                {{--
                 | Email is shown but not editable: it is the account's identity
                 | and moving an account to another address means proving
                 | ownership of that address with a code sent to it.
                 --}}
                <div class="form-field account-field">
                    <x-form.label>Email address</x-form.label>
                    <input class="form-control" value="{{ $customer->email }}" disabled>
                    <small class="field-help">Your email address identifies your FLOREX account.</small>
                </div>

                <div class="account-field full">
                    <button type="submit" class="account-btn">Save changes</button>
                </div>
            </div>
        </form>

        {{-- No password panel: FLOREX accounts have none (emailed code sign-in). --}}
        <p class="account-note">You sign in with a one-time code emailed to you, so there is no password to change.</p>
    </section>
</x-account.shell>
