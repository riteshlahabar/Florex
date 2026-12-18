{{--
 | The header's account action.
 |
 | Signed out, it is a link to sign in. Signed in, it opens a dropdown of the
 | account pages (the same list as the account sidebar) and Sign out, which is
 | a POST. A <details> element, so it opens with no script at all;
 | storefront/account-menu.js only closes it on an outside click or Escape.
 |
 | The customer comes from the session, never from a view variable.
 --}}
@php
    $customer = auth()->user();
    $firstName = $customer ? (explode(' ', trim((string) $customer->name))[0] ?? '') : '';
@endphp

@if ($customer === null)
    <a class="head-action" href="{{ route('login') }}">
        <x-storefront.menu-icon name="user" class="head-icon" />Login
    </a>
@else
    <details class="account-menu">
        <summary class="head-action" aria-label="Your account">
            @if ($customer->avatar)
                <img class="head-avatar" src="{{ asset($customer->avatar) }}" alt="">
            @else
                <x-storefront.menu-icon name="user" class="head-icon" />
            @endif{{ $firstName !== '' ? $firstName : 'Account' }}
            <span class="account-menu-caret" aria-hidden="true">&#9662;</span>
        </summary>

        <div class="account-menu-panel">
            <div class="account-menu-who">
                @if (filled($customer->name))<b>{{ $customer->name }}</b>@endif
                <small>{{ $customer->email }}</small>
            </div>

            @foreach (\Florex\Customers\Support\AccountLinks::all() as [$route, $glyph, $label])
                <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>
                    <span aria-hidden="true">{{ $glyph }}</span>{{ $label }}
                </a>
            @endforeach

            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><span aria-hidden="true">&#8618;</span>Sign Out</button>
            </form>
        </div>
    </details>
@endif
