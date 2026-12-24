{{--
 | What a new customer tells FLOREX, on the sign-up form and - when a login
 | found no account - on the code screen. Rules: SignUpFields. The business
 | fields show only for a business; without JavaScript they stay visible, and
 | SignUpDetails drops them for an individual either way.
 --}}
@props(['details' => null])
@php($businessValue = \Florex\Customers\Enums\CustomerType::Business->value)

<x-form.input name="name" label="Your name" autocomplete="name" maxlength="100" required
    placeholder="Your full name" :value="$details?->name" wrap="auth-field" />

<x-form.input name="email" label="Email address" type="email" inputmode="email" autocomplete="email"
    maxlength="255" required placeholder="you@example.com" :value="$details?->email"
    help="For your order emails." wrap="auth-field" />

<x-form.select name="customer_type" label="Account type" :options="\Florex\Customers\Enums\CustomerType::options()"
    required :value="$details?->type->value ?? \Florex\Customers\Enums\CustomerType::Individual->value" wrap="auth-field" />

<div data-business-fields>
    {{-- Marked required, but not by the browser: it would block an individual's form. --}}
    <x-form.field name="business_name" label="Business name" required wrap="auth-field">
        <input class="form-control" type="text" name="business_name" id="business_name" autocomplete="organization" maxlength="150"
            placeholder="Your business name" value="{{ old('business_name', $details?->businessName) }}"
            @if ($errors->has('business_name')) aria-invalid="true" aria-describedby="business_name-error" @endif>
    </x-form.field>

    <x-form.input name="gstin" label="GSTIN" maxlength="15" autocapitalize="characters"
        placeholder="15-character GSTIN" help="Optional." :value="$details?->gstin" wrap="auth-field" />
</div>

<script>
    (function () {
        var type = document.getElementById('customer_type');
        var fields = document.querySelector('[data-business-fields]');

        function show() {
            fields.hidden = type.value !== @json($businessValue);
        }

        type.addEventListener('change', show);
        show();
    })();
</script>
