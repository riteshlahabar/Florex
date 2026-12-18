{{--
 | The standard address fields, in the standard order. Shared by the add and
 | edit forms. pincode-place.js fills a blank District and State from the PIN.
 --}}
@props(['address' => null])

@php($labels = \App\Support\Address\AddressFormat::LABELS)

<x-form.input name="full_address" :label="$labels['full_address']" required maxlength="500" :value="$address?->full_address"
    placeholder="House / flat number, building, street" wrap="account-field full" />
<x-form.input name="area" :label="$labels['area']" required maxlength="120" :value="$address?->area" wrap="account-field" />
<x-form.input name="city" :label="$labels['city']" required maxlength="60" :value="$address?->city" wrap="account-field" />
<x-form.input name="landmark" :label="$labels['landmark']" maxlength="120" :value="$address?->landmark" wrap="account-field" />
<x-form.input name="district" :label="$labels['district']" required maxlength="80" :value="$address?->district" wrap="account-field" />
<x-form.input name="state" :label="$labels['state']" required maxlength="60" :value="$address?->state" wrap="account-field" />
<x-form.input name="pincode" :label="$labels['pincode']" inputmode="numeric" maxlength="6" required :value="$address?->pincode"
    placeholder="6-digit PIN code" help="A blank district and state are filled in from the PIN code." wrap="account-field" />
