@php
    $editing = $coupon !== null;
    $isPercent = $coupon?->type === \Florex\Offers\Enums\CouponType::Percent;
    $value = $coupon === null ? null : ($isPercent ? $coupon->value : \App\Support\Money::fromPaise($coupon->value)->rupees());
    $heading = $editing ? 'Edit '.$coupon->code : 'Add a coupon';
    $selectedType = (string) old('type', $coupon?->type?->value ?? 'percent');
    $valueHelp = ['percent' => 'Percent off the order, 1 to 100.', 'fixed' => 'Rupees off the order, e.g. 150.'];
@endphp

<x-admin.layout :title="$heading" :breadcrumbs="['Promotions' => null, 'Coupons' => route('admin.offers.coupons.index'), $heading => null]">
    <form method="POST" action="{{ $editing ? route('admin.offers.coupons.update', $coupon) : route('admin.offers.coupons.store') }}"
          class="theme-form">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <x-admin.card :title="$heading" sub="Amounts are in rupees. Dates and times are dd-mm-yyyy HH:mm, Indian time.">
            <div class="row g-3">
                <x-admin.field name="code" label="Code" :required="true" help="Customers type this. Stored in capitals.">
                    <input id="code" class="form-control" name="code" value="{{ old('code', $coupon?->code) }}" required maxlength="32"
                           aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}" aria-describedby="code-error">
                </x-admin.field>
                <x-admin.field name="description" label="Description">
                    <input id="description" class="form-control" name="description" value="{{ old('description', $coupon?->description) }}"
                           aria-describedby="description-error">
                </x-admin.field>

                <x-admin.field name="type" label="Type" :required="true">
                    {{-- Changing the type swaps the Discount field's help text. --}}
                    <select id="type" class="form-select" name="type" required aria-describedby="type-error"
                            onchange="var v=document.getElementById('value'),h=v.parentElement.querySelector('.form-text');if(h){h.textContent=this.value==='fixed'?v.dataset.helpFixed:v.dataset.helpPercent;}"
                            aria-invalid="{{ $errors->has('type') ? 'true' : 'false' }}">
                        @foreach (['percent' => 'Percent discount', 'fixed' => 'Fixed amount discount'] as $key => $label)
                            <option value="{{ $key }}" @selected($selectedType === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-admin.field>
                <x-admin.field name="value" label="Discount" :required="true" :help="$valueHelp[$selectedType] ?? $valueHelp['percent']">
                    <input id="value" class="form-control" name="value" value="{{ old('value', $value) }}" required inputmode="decimal"
                           data-help-percent="{{ $valueHelp['percent'] }}" data-help-fixed="{{ $valueHelp['fixed'] }}"
                           aria-invalid="{{ $errors->has('value') ? 'true' : 'false' }}" aria-describedby="value-error">
                </x-admin.field>
            </div>
        </x-admin.card>

        <x-admin.card>
            <div class="row g-3">
                <x-admin.field name="min_order" label="Minimum order (₹)">
                    <input id="min_order" class="form-control" name="min_order" value="{{ old('min_order', $coupon?->min_order_paise?->rupees()) }}"
                           inputmode="decimal" aria-invalid="{{ $errors->has('min_order') ? 'true' : 'false' }}" aria-describedby="min_order-error">
                </x-admin.field>
                <x-admin.field name="usage_limit" label="Total uses" help="Empty for no limit.">
                    <input id="usage_limit" class="form-control" name="usage_limit" value="{{ old('usage_limit', $coupon?->usage_limit) }}" inputmode="numeric"
                           aria-invalid="{{ $errors->has('usage_limit') ? 'true' : 'false' }}" aria-describedby="usage_limit-error">
                </x-admin.field>
                <x-admin.field name="per_user_limit" label="Uses per customer">
                    <input id="per_user_limit" class="form-control" name="per_user_limit" value="{{ old('per_user_limit', $coupon?->per_user_limit) }}" inputmode="numeric"
                           aria-invalid="{{ $errors->has('per_user_limit') ? 'true' : 'false' }}" aria-describedby="per_user_limit-error">
                </x-admin.field>

                <x-admin.field name="starts_at" label="Starts" help="dd-mm-yyyy HH:mm. Empty starts now.">
                    <input id="starts_at" class="form-control" name="starts_at" placeholder="dd-mm-yyyy HH:mm"
                           value="{{ old('starts_at', \App\Support\Dates::dateTime($coupon?->starts_at)) }}"
                           aria-invalid="{{ $errors->has('starts_at') ? 'true' : 'false' }}" aria-describedby="starts_at-error">
                </x-admin.field>
                <x-admin.field name="ends_at" label="Ends" help="Empty never ends.">
                    <input id="ends_at" class="form-control" name="ends_at" placeholder="dd-mm-yyyy HH:mm"
                           value="{{ old('ends_at', \App\Support\Dates::dateTime($coupon?->ends_at)) }}"
                           aria-invalid="{{ $errors->has('ends_at') ? 'true' : 'false' }}" aria-describedby="ends_at-error">
                </x-admin.field>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1"
                               @checked(old('is_active', $coupon?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Usable</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success">{{ $editing ? 'Save coupon' : 'Add coupon' }}</button>
                <a href="{{ route('admin.offers.coupons.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
