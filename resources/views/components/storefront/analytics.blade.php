{{--
 | Google Analytics: the consent bar and the data for public/js/analytics.js,
 | which loads nothing from Google before the visitor accepts. Both blocks start
 | hidden; the script shows the one that fits.
 --}}
<div class="consent-bar" data-analytics-ask role="region" aria-label="{{ $text('consent_change') }}" hidden>
    <p>{{ $text('consent_text') }}</p>
    <div>
        <button type="button" class="btn-primary" data-analytics-choice="yes">{{ $text('consent_accept') }}</button>
        <button type="button" class="btn-outline" data-analytics-choice="no">{{ $text('consent_decline') }}</button>
    </div>
</div>
<div class="consent-change" data-analytics-change hidden>
    <button type="button">{{ $text('consent_change') }}</button>
</div>

<script type="application/json" id="analytics-data">{!! $payload() !!}</script>
<script src="{{ asset('js/analytics.js') }}?v={{ filemtime(public_path('js/analytics.js')) }}" defer></script>
