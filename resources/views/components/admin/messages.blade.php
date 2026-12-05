{{--
    Flash and validation output, in one place.

    AdminFlashMessagesTest follows each write's redirect and asserts the words
    on the *rendered* page, because `assertSessionHas('status', ...)` passes
    happily against a layout that renders nothing - which is what the storefront
    shipped with: four confirmations written to the session and read by no view.
--}}
@if (session('status'))
    <p class="flash">{{ session('status') }}</p>
@endif

@if ($errors->any())
    <div class="errors">
        @foreach ($errors->all() as $message)
            <div>{{ $message }}</div>
        @endforeach
    </div>
@endif
