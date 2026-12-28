<x-account.shell title="Account Details" active="profile"
    intro="Keep your personal information up to date.">
    <x-account.approval-notice :customer="$customer" />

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

                <x-form.input name="email" label="Email address" type="email" inputmode="email"
                    autocomplete="email" maxlength="255" required :value="$customer->email"
                    help="For your order emails." wrap="account-field" />

                {{--
                 | The number is shown but not editable: it is the account's identity
                 | and moving an account to another number means proving ownership
                 | of that number with a code sent to it.
                 --}}
                <div class="form-field account-field">
                    <x-form.label>Mobile number</x-form.label>
                    <input class="form-control" value="{{ $customer->phone }}" disabled>
                    <small class="field-help">Your mobile number identifies your FLOREX account.</small>
                </div>

                @if ($customer->approval_status === \Florex\Customers\Enums\ApprovalStatus::InfoRequested)
                    <x-auth.business-fields :type="$customer->customer_type?->value" :business-name="$customer->business_name"
                        :gstin="$customer->gstin" wrap="account-field" />
                @endif

                <div class="account-field full">
                    <button type="submit" class="account-btn">Save changes</button>
                </div>
            </div>
        </form>

        {{-- Profile photo: the same rules and Actions as the app's /me/avatar. --}}
        <div class="account-panel-head profile-photo-head">
            <h3>Profile photo</h3>
        </div>
        <div class="profile-photo">
            <div class="account-avatar profile-photo-preview">
                @if ($customer->avatar)
                    <img src="{{ asset($customer->avatar) }}" alt="{{ $customer->name ?: $customer->email }}">
                @else
                    <span aria-hidden="true">✿</span>
                @endif
            </div>

            <form method="post" action="{{ route('account.profile.photo.store') }}" enctype="multipart/form-data" class="profile-photo-form">
                @csrf
                <div class="form-field account-field">
                    <x-form.label for="photo" :required="true">{{ $customer->avatar ? 'Replace photo' : 'Upload a photo' }}</x-form.label>
                    <input class="form-control" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" required
                        @if ($errors->has('photo')) aria-invalid="true" aria-describedby="photo-error" @endif>
                    <small class="field-help">JPG, PNG or WebP, under 2 MB.</small>
                    <x-form.error name="photo" />
                </div>
                <button type="submit" class="account-btn">{{ $customer->avatar ? 'Replace photo' : 'Upload photo' }}</button>
            </form>

            @if ($customer->avatar)
                <form method="post" action="{{ route('account.profile.photo.destroy') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="account-btn light">Remove photo</button>
                </form>
            @endif
        </div>
        {{-- No password panel: FLOREX accounts have none (one-time code sign-in). --}}
        <p class="account-note">You sign in with a one-time code sent on WhatsApp, so there is no password to change.</p>
        <p class="account-note"><a href="{{ route('delete-account') }}">Delete my account</a></p>
    </section>

    <section class="account-panel">
        <div class="account-panel-head">
            <h3>Offers and news</h3>
        </div>

        <form method="post" action="{{ route('account.marketing.update') }}">
            @csrf
            @method('PATCH')

            {{-- The hidden 0 is what an unticked box sends. --}}
            <div class="account-form-grid">
                <div class="account-field full">
                    <input type="hidden" name="promotional_email" value="0">
                    <label class="check-label"><input type="checkbox" name="promotional_email" value="1" @checked($offers['promotional_email'])> Email me offers from FLOREX</label>
                </div>
                <div class="account-field full">
                    <input type="hidden" name="promotional_push" value="0">
                    <label class="check-label"><input type="checkbox" name="promotional_push" value="1" @checked($offers['promotional_push'])> Send offers to my phone through the FLOREX app</label>
                </div>
                <div class="account-field full">
                    <button type="submit" class="account-btn">Save choices</button>
                </div>
            </div>
            <p class="account-note">Messages about your orders always come, whatever you choose here.</p>
        </form>
    </section>
</x-account.shell>
