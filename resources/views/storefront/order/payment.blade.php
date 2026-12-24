{{--
 | Pay now, for an order still waiting for its payment ($order, and the
 | $paymentPrompt from OrderPaymentPrompt). Shared by the order-received and
 | order detail pages.
 |
 | public/js/razorpay-checkout.js posts the first form to open the payment,
 | shows Razorpay Checkout, and posts what it returns with the second. The
 | server checks the order again at both steps; nothing here says it is paid.
 --}}
<div data-razorpay>

    <p class="notice" role="status" data-razorpay-message hidden></p>
    <noscript><p class="notice">Please turn on JavaScript in your browser to pay.</p></noscript>

    <form method="post" action="{{ route('account.orders.pay', $order->order_number) }}"
          data-razorpay-pay @if (session('pay_now') && ! $errors->any()) data-autostart @endif>
        @csrf
        <button type="submit" class="flow-btn" style="border:0">PAY NOW &middot; {{ $order->total_paise->format() }}</button>
    </form>

    <form method="post" action="{{ route('payments.verify') }}" data-razorpay-verify hidden>
        @csrf
        <input type="hidden" name="razorpay_order_id">
        <input type="hidden" name="razorpay_payment_id">
        <input type="hidden" name="razorpay_signature">
    </form>
</div>

@push('scripts')
    <script src="{{ asset('js/razorpay-checkout.js') }}?v={{ filemtime(public_path('js/razorpay-checkout.js')) }}" defer></script>
@endpush
