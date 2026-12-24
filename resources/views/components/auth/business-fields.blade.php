{{--
 | Account type, and the business name and GSTIN a business adds: on sign-up, and
 | on the profile while FLOREX has asked for more information. Rules: SignUpFields.
 --}}
@props(['type' => null, 'businessName' => null, 'gstin' => null, 'wrap' => 'auth-field'])
@php($businessValue = \Florex\Customers\Enums\CustomerType::Business->value)

<x-form.select name="customer_type" label="Account type" :options="\Florex\Customers\Enums\CustomerType::options()"
    required :value="$type ?? \Florex\Customers\Enums\CustomerType::Individual->value" :wrap="$wrap" />

<div data-business-fields>
    {{-- Marked required, but not by the browser: it would block an individual's form. --}}
    <x-form.field name="business_name" label="Business name" required :wrap="$wrap">
        <input class="form-control" type="text" name="business_name" id="business_name" autocomplete="organization" maxlength="150"
            placeholder="Your business name" value="{{ old('business_name', $businessName) }}"
            @if ($errors->has('business_name')) aria-invalid="true" aria-describedby="business_name-error" @endif>
    </x-form.field>

    <x-form.input name="gstin" label="GSTIN" maxlength="15" autocapitalize="characters"
        placeholder="15-character GSTIN" help="Optional." :value="$gstin" :wrap="$wrap" />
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
