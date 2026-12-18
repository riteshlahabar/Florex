@php
    $form = \App\Support\Admin\FormState::main('slot');
    $heading = 'Edit slot '.$slot->label;
@endphp
<x-admin.layout :title="$heading" :breadcrumbs="['Delivery' => null, 'Slots' => route('admin.delivery.slots'), $heading => null]">
    <form method="POST" action="{{ route('admin.delivery.slots.update', $slot) }}" class="theme-form" novalidate>
        @csrf
        @method('PATCH')
        {{ $form->marker() }}
        <x-admin.card :title="$heading" sub="Orders already booked in this slot are unaffected by a change.">
            @include('admin.delivery.partials.slot-fields', ['form' => $form, 'slot' => $slot])

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Save slot</button>
                <a href="{{ route('admin.delivery.slots') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
