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

        <form method="post" action="{{ route('account.addresses.update', $address->id) }}" data-pincode-form>
            @csrf
            @method('PATCH')

            <div class="account-form-grid">
                <x-form.input name="recipient_name" label="Recipient name" required
                    :value="$address->recipient_name" wrap="account-field" />
                <x-form.input name="recipient_phone" label="Mobile number" type="tel"
                    inputmode="numeric" maxlength="10" required :value="$address->recipient_phone" wrap="account-field" />
                <x-form.input name="label" label="Address type" required
                    :value="$address->label" help="For example Home or Office." wrap="account-field" />
                <x-account.address-fields :address="$address" />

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
                        <label class="check-label">
                            <input type="checkbox" name="is_default" value="1" @checked(old('is_default'))>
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
