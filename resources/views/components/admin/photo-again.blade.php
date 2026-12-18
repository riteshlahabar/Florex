{{--
    Under a photo input: the browser cleared this choice when the form came back
    with errors. ProductRequest flashes which inputs had a photo.
--}}
@props(['field'])

@if ($errors->any() && in_array($field, session('photos_again', []), true))
    <div class="form-text txt-warning" data-photo-again>Please choose this photo again.</div>
@endif
