<x-layouts.storefront title="Saved Addresses">
    <x-storefront.breadcrumbs :trail="[['label' => 'My Account', 'url' => route('account.dashboard')], ['label' => 'Saved Addresses']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>Saved Addresses</h1>
        </div>
    </section>

    <section class="section">
        <div class="container account-layout">
            <div class="account-main">
                @if (session('status'))
                    <p class="flash-status" role="status">{{ session('status') }}</p>
                @endif

                @if ($addresses->isEmpty())
                    <p>You have not saved an address yet.</p>
                @else
                    <div class="address-list">
                        @foreach ($addresses as $address)
                            <article class="address-card">
                                <b>{{ $address->label }}</b>
                                @if ($address->is_default)
                                    <span class="address-default">Default</span>
                                @endif

                                <p>
                                    {{ $address->recipient_name }} &middot; {{ $address->recipient_phone }}<br>
                                    {{ $address->full_address }}<br>
                                    {{ $address->area }}
                                    @if ($address->landmark)
                                        &middot; {{ $address->landmark }}
                                    @endif
                                    <br>{{ $address->pincode }}
                                </p>

                                <div class="address-actions">
                                    {{-- Nothing to promote when it is already the default. --}}
                                    @unless ($address->is_default)
                                        <form method="post" action="{{ route('account.addresses.default', $address->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="link-button">Make default</button>
                                        </form>
                                    @endunless

                                    <form method="post" action="{{ route('account.addresses.destroy', $address->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="link-button">Remove</button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                <h2>Add an address</h2>

                <x-form.error-summary />

                <form method="post" action="{{ route('account.addresses.store') }}">
                    @csrf

                    <x-form.input name="label" label="Address name" required help="For example Home or Office." />
                    <x-form.input name="recipient_name" label="Who are the flowers for" required />
                    <x-form.input name="recipient_phone" label="Contact number" type="tel" inputmode="numeric" maxlength="10" required />
                    <x-form.input name="pincode" label="PIN code" inputmode="numeric" maxlength="6" required
                        :help="setting('delivery.pin_check_help')" />
                    <x-form.input name="area" label="Area or locality" required />
                    <x-form.input name="landmark" label="Landmark" />
                    <x-form.textarea name="full_address" label="Full address" required :rows="3" />

                    <div class="form-field">
                        <label>
                            <input type="checkbox" name="is_default" value="1">
                            Make this my default delivery address
                        </label>
                    </div>

                    <button type="submit" class="primary-btn">SAVE ADDRESS</button>
                </form>
            </div>
        </div>
    </section>
</x-layouts.storefront>
