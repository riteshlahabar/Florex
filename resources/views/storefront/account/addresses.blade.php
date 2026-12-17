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

                    <h4 @if ($address->is_default) style="margin-top:12px" @endif>{{ $address->label }} &middot; {{ $address->recipient_name }}</h4>
                    <p>
                        {{ $address->full_address }}<br>
                        {{ $address->area }}, {{ $address->city ?? 'Nashik' }}, {{ $address->state ?? 'Maharashtra' }}<br>
                        {{ $address->area }}@if ($address->landmark), near {{ $address->landmark }}@endif &ndash; {{ $address->pincode }}<br>
                        Mobile: {{ $address->recipient_phone }}
                    </p>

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
                </article>
            @endforeach

            <article class="address-card" style="display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;background:#fdf9fb">
                <div style="font-size:30px;color:#bb3267">＋</div>
                <h4>Add a new address</h4>
                <p>Save another delivery location for future orders.</p>
                <a class="account-btn" href="#add-address">Add address</a>
            </article>
        </div>
    </section>

    <section class="account-panel" id="add-address">
        <h3>Add a delivery address</h3>

        <form method="post" action="{{ route('account.addresses.store') }}">
            @csrf

            <div class="account-form-grid">
                <x-form.input name="recipient_name" label="Recipient name" required placeholder="Full name" wrap="account-field" />
                <x-form.input name="recipient_phone" label="Mobile number" type="tel" inputmode="numeric" maxlength="10" required wrap="account-field" />
                <x-form.input name="pincode" label="PIN code" inputmode="numeric" maxlength="6" required placeholder="6-digit PIN code" wrap="account-field" />
                <x-form.input name="label" label="Address type" required help="For example Home or Office." wrap="account-field" />
                <x-form.input name="area" label="Area or locality" required wrap="account-field" />
                <x-form.input name="landmark" label="Landmark" wrap="account-field" />
                <x-form.input name="house_number" label="House / flat number" required wrap="account-field" />
                <x-form.input name="street" label="Building / street" wrap="account-field" />
                <x-form.input name="city" label="City" value="Nashik" readonly wrap="account-field" />
                <x-form.input name="state" label="State" value="Maharashtra" readonly wrap="account-field" />

                <div class="account-field full">
                    <label><input type="checkbox" name="is_default" value="1" style="width:auto"> Make this my default delivery address</label>
                </div>

                <div class="account-field full">
                    <button type="submit" class="account-btn">Save address</button>
                </div>
            </div>
        </form>

        <p class="account-note">{{ setting('delivery.pin_check_help') }}</p>
    </section>
</x-account.shell>
