{{--
    Flash and validation output, in one place, as Cuba's light alerts.

    AdminFlashMessagesTest follows each write's redirect and asserts the words
    on the *rendered* page, because `assertSessionHas('status', ...)` passes
    happily against a layout that renders nothing.
--}}
@if (session('status'))
    <div class="alert alert-light-success txt-success border-left-success" role="status">
        <p class="mb-0">{{ session('status') }}</p>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-light-danger txt-danger border-left-danger" role="alert">
        @foreach ($errors->all() as $message)
            <p class="mb-0">{{ $message }}</p>
        @endforeach
    </div>
@endif
