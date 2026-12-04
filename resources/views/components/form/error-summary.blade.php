{{--
 | Summary block at the top of a form. Each entry links to its own field, so
 | the summary and the inline messages agree and keyboard users can jump
 | straight to the field that failed.
 --}}
@props(['title' => 'Please check the highlighted fields'])

@if ($errors->any())
    <div class="form-error-summary" role="alert" tabindex="-1">
        <strong>{{ $title }}</strong>
        <ul>
            @foreach ($errors->keys() as $field)
                <li><a href="#{{ $field }}">{{ $errors->first($field) }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
