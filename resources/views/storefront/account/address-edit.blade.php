{{--
 | Edit one saved address.
 |
 | A screen of its own rather than a form inside the address book: `old()` and
 | the error bag are per request, not per form, so a failed submit on a book
 | holding three addresses would repopulate all three forms with the values
 | that failed and mark the same field invalid in each.
 --}}
<x-layouts.storefront :title="'Edit '.$address->label">
    <x-storefront.breadcrumbs :trail="[
        ['label' => 'My Account', 'url' => route('account.dashboard')],
        ['label' => 'Saved Addresses', 'url' => route('account.addresses')],
        ['label' => $address->label],
    ]" />

    <section class="inner-hero">
        <div class="container">
            <h1>Edit {{ $address->label }}</h1>
        </div>
    </section>

    <section class="section">
        <div class="container account-layout">
            <div class="account-main">
                <x-form.error-summary />

                <form method="post" action="{{ route('account.addresses.update', $address->id) }}">
                    @csrf
                    @method('PATCH')

                    <x-form.input name="label" label="Address name" required
                        :value="$address->label" help="For example Home or Office." />
                    <x-form.input name="recipient_name" label="Who are the flowers for" required
                        :value="$address->recipient_name" />
                    <x-form.input name="recipient_phone" label="Contact number" type="tel"
                        inputmode="numeric" maxlength="10" required :value="$address->recipient_phone" />
                    <x-form.input name="pincode" label="PIN code" inputmode="numeric" maxlength="6" required
                        :value="$address->pincode" :help="setting('delivery.pin_check_help')" />
                    <x-form.input name="area" label="Area or locality" required :value="$address->area" />
                    <x-form.input name="landmark" label="Landmark" :value="$address->landmark" />
                    <x-form.textarea name="full_address" label="Full address" required :rows="3"
                        :value="$address->full_address" />

                    {{--
                     | An unchecked checkbox sends nothing, and
                     | AddressRequest::addressAttributes() leaves an absent
                     | field absent - so "not ticked" means "leave the default
                     | as it is", never "demote this address". Demoting happens
                     | by promoting another one, in the same transaction.
                     |
                     | The default address therefore gets a statement rather
                     | than a control: there is nothing here for it to do.
                     --}}
                    @if ($address->is_default)
                        <p class="field-help">
                            This is your default delivery address. To change it, make
                            another address the default from
                            <a href="{{ route('account.addresses') }}">your address book</a>.
                        </p>
                    @else
                        <div class="form-field">
                            <label>
                                <input type="checkbox" name="is_default" value="1"
                                    @checked(old('is_default'))>
                                Make this my default delivery address
                            </label>
                        </div>
                    @endif

                    <button type="submit" class="primary-btn">SAVE CHANGES</button>
                    <a href="{{ route('account.addresses') }}">Cancel</a>
                </form>
            </div>
        </div>
    </section>
</x-layouts.storefront>
