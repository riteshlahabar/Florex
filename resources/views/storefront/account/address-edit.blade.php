{{--
 | Edit one saved address.
 |
 | A screen of its own rather than a form inside the address book: `old()` and
 | the error bag are per request, not per form, so a failed submit on a book
 | holding three addresses would repopulate all three forms with the values
 | that failed and mark the same field invalid in each.
 --}}
<x-account.shell :title="'Edit '.$address->label" active="addresses"
    intro="Update where FLOREX delivers for this address.">
    <section class="account-panel">
        <h3>{{ $address->label }} &middot; {{ $address->recipient_name }}</h3>

        <form method="post" action="{{ route('account.addresses.update', $address->id) }}">
            @csrf
            @method('PATCH')

            <div class="account-form-grid">
                <x-form.input name="recipient_name" label="Recipient name" required
                    :value="$address->recipient_name" wrap="account-field" />
                <x-form.input name="recipient_phone" label="Mobile number" type="tel"
                    inputmode="numeric" maxlength="10" required :value="$address->recipient_phone" wrap="account-field" />
                <x-form.input name="pincode" label="PIN code" inputmode="numeric" maxlength="6" required
                    :value="$address->pincode" :help="setting('delivery.pin_check_help')" wrap="account-field" />
                <x-form.input name="label" label="Address type" required
                    :value="$address->label" help="For example Home or Office." wrap="account-field" />
                <x-form.input name="area" label="Area or locality" required :value="$address->area" wrap="account-field" />
                <x-form.input name="landmark" label="Landmark" :value="$address->landmark" wrap="account-field" />
                {{-- Older addresses have only the one-line address; it pre-fills House / flat so nothing is lost. --}}
                <x-form.input name="house_number" label="House / flat number" required
                    :value="$address->house_number ?? ($address->street === null ? $address->full_address : null)" wrap="account-field" />
                <x-form.input name="street" label="Building / street" :value="$address->street" wrap="account-field" />
                <x-form.input name="city" label="City" :value="$address->city ?? 'Nashik'" readonly wrap="account-field" />
                <x-form.input name="state" label="State" :value="$address->state ?? 'Maharashtra'" readonly wrap="account-field" />

                {{--
                 | An unchecked checkbox sends nothing, and
                 | AddressRequest::addressAttributes() leaves an absent field
                 | absent - so "not ticked" means "leave the default as it is",
                 | never "demote this address". The default address therefore
                 | gets a statement rather than a control.
                 --}}
                <div class="account-field full">
                    @if ($address->is_default)
                        <p class="field-help">
                            This is your default delivery address. To change it, make
                            another address the default from
                            <a href="{{ route('account.addresses') }}">your address book</a>.
                        </p>
                    @else
                        <label>
                            <input type="checkbox" name="is_default" value="1" style="width:auto" @checked(old('is_default'))>
                            Make this my default delivery address
                        </label>
                    @endif
                </div>

                <div class="account-field full">
                    <button type="submit" class="account-btn">Save changes</button>
                    <a class="account-btn light" href="{{ route('account.addresses') }}">Cancel</a>
                </div>
            </div>
        </form>
    </section>
</x-account.shell>
