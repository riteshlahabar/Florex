{{-- Stands where the price is, for anyone FLOREX has not approved. No price reaches this page. --}}
@props(['customer' => null])

<div class="price-hidden">
    @if ($customer === null)
        <a href="{{ route('login') }}">Sign in</a> or <a href="{{ route('register') }}">create an account</a> to see prices and order.
    @else
        {{ $customer->approval_status->customerMessage() }}
        <a href="{{ route('account.dashboard') }}">View your account</a>
    @endif
</div>
