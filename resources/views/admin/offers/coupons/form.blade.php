@php
    $editing = $coupon !== null;
    $isPercent = $coupon?->type === \Florex\Offers\Enums\CouponType::Percent;
    $value = $coupon === null ? null : ($isPercent ? $coupon->value : \App\Support\Money::fromPaise($coupon->value)->rupees());
@endphp

<x-admin.layout :title="$editing ? 'Edit '.$coupon->code : 'Add a coupon'">
    <h1>{{ $editing ? 'Edit '.$coupon->code : 'Add a coupon' }}</h1>
    <p class="sub">Amounts are in rupees. Dates and times are dd-mm-yyyy HH:mm, Indian time.</p>

    <form method="POST" action="{{ $editing ? route('admin.offers.coupons.update', $coupon) : route('admin.offers.coupons.store') }}"
          class="card" style="max-width:760px">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <div class="row">
            <x-admin.field name="code" label="Code" :required="true" help="Customers type this. Stored in capitals.">
                <input id="code" name="code" value="{{ old('code', $coupon?->code) }}" required maxlength="32"
                       aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}" aria-describedby="code-error">
            </x-admin.field>
            <x-admin.field name="description" label="Description">
                <input id="description" name="description" value="{{ old('description', $coupon?->description) }}"
                       aria-describedby="description-error">
            </x-admin.field>
        </div>

        <div class="row">
            <x-admin.field name="type" label="Type" :required="true">
                <select id="type" name="type" required aria-describedby="type-error"
                        aria-invalid="{{ $errors->has('type') ? 'true' : 'false' }}">
                    @foreach (['percent' => 'Percent off', 'fixed' => 'Fixed amount off'] as $key => $label)
                        <option value="{{ $key }}" @selected(old('type', $coupon?->type?->value ?? 'percent') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field name="value" label="Discount" :required="true" help="A percentage, or rupees for a fixed amount.">
                <input id="value" name="value" value="{{ old('value', $value) }}" required inputmode="decimal"
                       aria-invalid="{{ $errors->has('value') ? 'true' : 'false' }}" aria-describedby="value-error">
            </x-admin.field>
            <x-admin.field name="max_discount" label="Max discount (₹)" help="Percent coupons only.">
                <input id="max_discount" name="max_discount" value="{{ old('max_discount', $coupon?->max_discount_paise?->rupees()) }}"
                       inputmode="decimal" aria-invalid="{{ $errors->has('max_discount') ? 'true' : 'false' }}" aria-describedby="max_discount-error">
            </x-admin.field>
        </div>

        <div class="row">
            <x-admin.field name="min_order" label="Minimum order (₹)">
                <input id="min_order" name="min_order" value="{{ old('min_order', $coupon?->min_order_paise?->rupees()) }}"
                       inputmode="decimal" aria-invalid="{{ $errors->has('min_order') ? 'true' : 'false' }}" aria-describedby="min_order-error">
            </x-admin.field>
            <x-admin.field name="usage_limit" label="Total uses" help="Empty for no limit.">
                <input id="usage_limit" name="usage_limit" value="{{ old('usage_limit', $coupon?->usage_limit) }}" inputmode="numeric"
                       aria-invalid="{{ $errors->has('usage_limit') ? 'true' : 'false' }}" aria-describedby="usage_limit-error">
            </x-admin.field>
            <x-admin.field name="per_user_limit" label="Uses per customer">
                <input id="per_user_limit" name="per_user_limit" value="{{ old('per_user_limit', $coupon?->per_user_limit) }}" inputmode="numeric"
                       aria-invalid="{{ $errors->has('per_user_limit') ? 'true' : 'false' }}" aria-describedby="per_user_limit-error">
            </x-admin.field>
        </div>

        <div class="row">
            <x-admin.field name="starts_at" label="Starts" help="dd-mm-yyyy HH:mm. Empty starts now.">
                <input id="starts_at" name="starts_at" placeholder="dd-mm-yyyy HH:mm"
                       value="{{ old('starts_at', \App\Support\Dates::dateTime($coupon?->starts_at)) }}"
                       aria-invalid="{{ $errors->has('starts_at') ? 'true' : 'false' }}" aria-describedby="starts_at-error">
            </x-admin.field>
            <x-admin.field name="ends_at" label="Ends" help="Empty never ends.">
                <input id="ends_at" name="ends_at" placeholder="dd-mm-yyyy HH:mm"
                       value="{{ old('ends_at', \App\Support\Dates::dateTime($coupon?->ends_at)) }}"
                       aria-invalid="{{ $errors->has('ends_at') ? 'true' : 'false' }}" aria-describedby="ends_at-error">
            </x-admin.field>
        </div>

        <div class="field">
            <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon?->is_active ?? true))> Usable</label>
        </div>

        <button type="submit" class="go">{{ $editing ? 'Save coupon' : 'Add coupon' }}</button>
        <a href="{{ route('admin.offers.coupons.index') }}" class="btn">Cancel</a>
    </form>
</x-admin.layout>
