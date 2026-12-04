{{-- Admin can switch the strip off entirely, so absence is a valid state. --}}
@if (setting('topstrip.enabled') && filter_var(setting('topstrip.enabled'), FILTER_VALIDATE_BOOLEAN))
    <div class="top-strip">{{ setting('topstrip.text') }}</div>
@endif
