{{--
 | The coupon box. Both buttons post the whole #place-order form to their own
 | address, so nothing already entered is lost, with or without JavaScript.
 --}}
<div class="checkout-coupon" id="coupon" data-invalid="{{ $errors->has('coupon_code') ? 'true' : 'false' }}">
    @if ($cart->coupon)
        <div class="checkout-coupon-row">
            <span>Coupon <b>{{ $cart->coupon->code }}</b> applied</span>
            <button type="submit" class="account-link" form="place-order" formaction="{{ route('checkout.coupon.destroy') }}">Remove</button>
        </div>
    @else
        <label for="coupon_code">Coupon code</label>
        <div class="checkout-coupon-row">
            <input id="coupon_code" name="coupon_code" form="place-order" maxlength="40" autocomplete="off" autocapitalize="characters"
                   value="{{ old('coupon_code') }}" @error('coupon_code') aria-invalid="true" aria-describedby="coupon_code-error" @enderror>
            <button type="submit" class="btn-primary" form="place-order" formaction="{{ route('checkout.coupon.store') }}" data-apply-coupon>APPLY</button>
        </div>
    @endif
    <x-form.error name="coupon_code" />
</div>
