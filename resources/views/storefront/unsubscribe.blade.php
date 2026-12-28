{{-- The unsubscribe link of a marketing email: UnsubscribeController. $done after the button. --}}
<x-layouts.storefront title="Unsubscribe" :noindex="true">
    <section class="inner-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; Unsubscribe</div>
            <h1>{{ $done ? 'You are unsubscribed' : 'Stop offer emails?' }}</h1>
            <p>
                @if ($done)
                    FLOREX will send you no more emails about offers. Messages about your orders still come.
                @else
                    You will get no more emails about offers. Messages about your orders still come.
                @endif
            </p>
        </div>
    </section>

    <section class="inner-wrap">
        <div class="container">
            <div class="panel report-panel">
                @if ($done)
                    <p>Changed your mind? You can choose again on <a href="{{ route('account.profile') }}">Account Details</a>.</p>
                @else
                    <form method="post" action="{{ $action }}">
                        <button type="submit" class="btn-primary">Unsubscribe</button>
                    </form>
                @endif
            </div>
        </div>
    </section>
</x-layouts.storefront>
