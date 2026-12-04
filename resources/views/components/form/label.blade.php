{{--
 | Field label. The red asterisk on a required field is rendered here and
 | nowhere else, so it cannot be forgotten on a new form.
 --}}
@props(['for' => null, 'required' => false])

<label for="{{ $for }}">
    {{ $slot }}
    @if ($required)
        <span class="required-mark" aria-hidden="true">*</span>
        <span class="sr-only">(required)</span>
    @endif
</label>
