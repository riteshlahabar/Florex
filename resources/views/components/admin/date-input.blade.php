{{--
    A dd-mm-yyyy date field with a calendar button. The typed text is what is
    submitted (the project's date format, as the coupon and closed-day forms
    take it); the button opens the browser's own calendar - no package - and
    writes the picked day back as dd-mm-yyyy.

    $name     field name, also the id
    $value    dd-mm-yyyy or null
    $min      Y-m-d, the earliest day the calendar offers (optional)
    $invalid  whether the field failed validation
    $label    what the calendar button names, when not the field name (optional)

    Other attributes (wire:model on a list filter) go on the typed field; a
    picked day fires its input event, so Livewire hears it too.
--}}
@props(['name', 'value' => null, 'min' => null, 'invalid' => false, 'label' => null])

<div class="input-group position-relative" data-date-picker>
    <input id="{{ $name }}" class="form-control" name="{{ $name }}" value="{{ $value }}" placeholder="dd-mm-yyyy"
           autocomplete="off" maxlength="10" aria-invalid="{{ $invalid ? 'true' : 'false' }}" aria-describedby="{{ $name }}-error" {{ $attributes }}>
    <input type="date" tabindex="-1" aria-hidden="true" @if ($min) min="{{ $min }}" @endif
           style="position:absolute;left:0;bottom:0;width:1px;height:1px;opacity:0;pointer-events:none"
           onchange="if(this.value){var p=this.value.split('-'),t=document.getElementById({{ \Illuminate\Support\Js::from($name) }});t.value=p[2]+'-'+p[1]+'-'+p[0];t.dispatchEvent(new Event('input',{bubbles:true}));}">
    <button type="button" class="btn btn-outline-primary" title="Pick a date" aria-label="Pick a date for {{ $label ?? $name }}"
            onclick="var d=this.previousElementSibling,m=/^(\d{2})-(\d{2})-(\d{4})$/.exec(document.getElementById({{ \Illuminate\Support\Js::from($name) }}).value);d.value=m?m[3]+'-'+m[2]+'-'+m[1]:'';try{d.showPicker();}catch(e){d.focus();}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
    </button>
</div>
