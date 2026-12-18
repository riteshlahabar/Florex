{{--
    The slot form's fields, shared by Add and Edit: the dates it runs on, the
    From - To time and the capacity. Label and order shown follow from the times.

    $form  the form's FormState
    $slot  the slot being edited, or null when adding
--}}
@php
    $min = $slot === null ? \App\Support\Dates::today()->format('Y-m-d') : null;
    $time = fn (?string $value): string => \Illuminate\Support\Str::substr((string) $value, 0, 5);
@endphp

<h6 class="mb-2">Dates</h6>
<div class="row g-3 mb-4">
    <x-admin.field :form="$form" name="available_from" label="From" help="dd-mm-yyyy. Empty runs every day.">
        <x-admin.date-input name="available_from" :min="$min" :invalid="$form->hasError('available_from')"
                            :value="$form->old('available_from', \App\Support\Dates::date($slot?->available_from))" />
    </x-admin.field>
    <x-admin.field :form="$form" name="available_until" label="To" help="dd-mm-yyyy. Empty has no end.">
        <x-admin.date-input name="available_until" :min="$min" :invalid="$form->hasError('available_until')"
                            :value="$form->old('available_until', \App\Support\Dates::date($slot?->available_until))" />
    </x-admin.field>
</div>

<h6 class="mb-2">Time</h6>
<div class="row g-3">
    <x-admin.field :form="$form" name="start_time" label="From" :required="true">
        <input id="start_time" class="form-control" name="start_time" type="time" required
               value="{{ $form->old('start_time', $time($slot?->start_time)) }}"
               aria-invalid="{{ $form->hasError('start_time') ? 'true' : 'false' }}" aria-describedby="start_time-error">
    </x-admin.field>
    <x-admin.field :form="$form" name="end_time" label="To" :required="true">
        <input id="end_time" class="form-control" name="end_time" type="time" required
               value="{{ $form->old('end_time', $time($slot?->end_time)) }}"
               aria-invalid="{{ $form->hasError('end_time') ? 'true' : 'false' }}" aria-describedby="end_time-error">
    </x-admin.field>
    <x-admin.field :form="$form" name="capacity" label="Capacity" :required="true"
                   help="Orders per date. 0 stops new bookings without affecting orders already in it.">
        <input id="capacity" class="form-control" name="capacity" inputmode="numeric" required
               value="{{ $form->old('capacity', $slot?->capacity) }}"
               aria-invalid="{{ $form->hasError('capacity') ? 'true' : 'false' }}" aria-describedby="capacity-error">
    </x-admin.field>
</div>
