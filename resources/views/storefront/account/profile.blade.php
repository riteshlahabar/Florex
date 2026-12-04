<x-layouts.storefront title="My Profile">
    <x-storefront.breadcrumbs :trail="[['label' => 'My Account', 'url' => route('account.dashboard')], ['label' => 'My Profile']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>My Profile</h1>
        </div>
    </section>

    <section class="section">
        <div class="container account-layout">
            <div class="account-main">
                @if (session('status'))
                    <p class="flash-status" role="status">{{ session('status') }}</p>
                @endif

                <x-form.error-summary />

                <form method="post" action="{{ route('account.profile.update') }}">
                    @csrf
                    @method('PATCH')

                    <x-form.input
                        name="name"
                        label="Your name"
                        autocomplete="name"
                        required
                        :value="$customer->name"
                    />

                    <x-form.input
                        name="email"
                        label="Email address"
                        type="email"
                        autocomplete="email"
                        :value="$customer->email"
                        help="Optional. Used for order emails only."
                    />

                    {{--
                     | Phone is shown but not editable: it is the account's
                     | identity and changes only through a verified OTP.
                     --}}
                    <div class="form-field">
                        <x-form.label>Mobile number</x-form.label>
                        <input class="form-control" value="{{ $customer->phone }}" disabled>
                        <small class="field-help">Your mobile number identifies your FLOREX account.</small>
                    </div>

                    <button type="submit" class="primary-btn">SAVE CHANGES</button>
                </form>
            </div>
        </div>
    </section>
</x-layouts.storefront>
