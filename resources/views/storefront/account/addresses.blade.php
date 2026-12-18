<x-account.shell title="Saved Addresses" active="addresses"
    intro="Manage the places where FLOREX can deliver your flowers.">
    <section class="account-panel">
        <div class="account-panel-head">
            <h3>Your delivery addresses</h3>
            <span class="pill">{{ $addresses->count() }} saved</span>
        </div>

        <div class="account-cards">
            @foreach ($addresses as $address)
                <article class="address-card">
                    @if ($address->is_default)
                        <span class="pill">Default address</span>
                    @endif

                    <h4>{{ $address->label }} &middot; {{ $address->recipient_name }}</h4>
                    <p>
                        <x-address-lines :of="$address" /><br>
                        Mobile: {{ $address->recipient_phone }}
                    </p>

                    <div class="address-card-actions">
                    <a class="account-btn light" href="{{ route('account.addresses.edit', $address->id) }}">Edit address</a>

                    {{-- Nothing to promote when it is already the default. --}}
                    @unless ($address->is_default)
                        <form method="post" action="{{ route('account.addresses.default', $address->id) }}" class="inline-form">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="account-btn light">Make default</button>
                        </form>
                    @endunless

                    <form method="post" action="{{ route('account.addresses.destroy', $address->id) }}" class="inline-form">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="account-btn light">Remove</button>
                    </form>
                    </div>
                </article>
            @endforeach

            <article class="address-card is-new">
                <div class="address-card-plus" aria-hidden="true">＋</div>
                <h4>Add a new address</h4>
                <p>Save another delivery location for future orders.</p>
                <a class="account-btn" href="#add-address">Add address</a>
            </article>
        </div>
    </section>

    <section class="account-panel" id="add-address">
        <h3>Add a delivery address</h3>

        <form method="post" action="{{ route('account.addresses.store') }}" data-pincode-form>
            @csrf

            <div class="account-form-grid">
                <x-form.input name="recipient_name" label="Recipient name" required placeholder="Full name" wrap="account-field" />
                <x-form.input name="recipient_phone" label="Mobile number" type="tel" inputmode="numeric" maxlength="10" required wrap="account-field" />
                <x-form.input name="label" label="Address type" required help="For example Home or Office." wrap="account-field" />
                <x-account.address-fields />

                <div class="account-field full">
                    <label class="check-label"><input type="checkbox" name="is_default" value="1"> Make this my default delivery address</label>
                </div>

                <div class="account-field full">
                    <button type="submit" class="account-btn">Save address</button>
                </div>
            </div>
        </form>

        <p class="account-note">{{ setting('delivery.pin_check_help') }}</p>
    </section>
</x-account.shell>
