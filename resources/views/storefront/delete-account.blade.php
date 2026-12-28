{{--
 | Delete an account from the website. Public, because the app stores link to it:
 | a guest reads what is deleted and what is kept, and signs in to do it.
 | The lists must match decision D-27a.
 --}}
<x-layouts.storefront title="Delete your account" :noindex="true">
    <section class="inner-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; Delete your account</div>
            <h1>Delete your account</h1>
            <p>Remove your FLOREX account and your personal details, on the website and in the mobile app.</p>
        </div>
    </section>

    <section class="inner-wrap">
        <div class="container">
            <div class="panel report-panel delete-account">
                <x-form.error-summary />

                <h2>What is deleted</h2>
                <ul>
                    <li>Your name, mobile number, email address and profile photo</li>
                    <li>Saved addresses, cart, wishlist, notifications and registered phones</li>
                    <li>Names, numbers and street addresses on your past orders, and the notes made about them</li>
                    <li>Reviews and questions that are not published</li>
                </ul>

                <h2>What is kept</h2>
                <ul>
                    <li>Your orders, payments and refunds, without your contact details, because accounts and tax records need them</li>
                    <li>The business name and GSTIN of a business that has paid for an order</li>
                    <li>Published reviews and questions, without your name</li>
                </ul>

                <p class="notice">This cannot be undone. An account cannot be deleted while an order or a refund is open.
                    You can sign up again with the same mobile number, as a new customer.</p>

                @guest('web')
                    <p>To delete your account: sign in, ask for a code on WhatsApp, and enter it here.</p>
                    <a class="btn-primary" href="{{ route('delete-account.start') }}">SIGN IN TO CONTINUE</a>
                    <p>Can't sign in? <a href="{{ route('contact') }}">Contact FLOREX</a>.</p>
                @else
                    @if ($codeSent)
                        <form method="post" action="{{ route('delete-account.destroy') }}" class="review-form" novalidate>
                            @csrf
                            <x-form.input name="code" label="One-time code" inputmode="numeric" autocomplete="one-time-code"
                                :maxlength="$codeLength" :required="true" placeholder="{{ $codeLength }}-digit code"
                                :help="'Sent on WhatsApp to '.$customer->phone.'. It is valid for '.$expiresInMinutes.' minutes.'" />
                            <button type="submit" class="btn-primary">DELETE MY ACCOUNT</button>
                        </form>
                    @else
                        <p>We will send a code on WhatsApp to {{ $customer->phone }}, to make sure it is you.</p>
                    @endif

                    <form method="post" action="{{ route('delete-account.code') }}">
                        @csrf
                        <button type="submit" @class(['btn-primary' => ! $codeSent, 'auth-link' => $codeSent])>{{ $codeSent ? 'Send another code' : 'SEND CODE' }}</button>
                        @if ($resendIn > 0)
                            <small>You can ask for another code in {{ $resendIn }} seconds.</small>
                        @endif
                    </form>
                    <p><a href="{{ route('account.dashboard') }}">Keep my account</a></p>
                @endguest
            </div>
        </div>
    </section>
</x-layouts.storefront>
