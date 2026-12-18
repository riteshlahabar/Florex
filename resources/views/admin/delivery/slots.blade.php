@php($form = \App\Support\Admin\FormState::main('slot'))
<x-admin.layout title="Delivery slots" :breadcrumbs="['Delivery' => null, 'Slots' => null]">
    <form method="POST" action="{{ route('admin.delivery.slots.store') }}" class="theme-form" novalidate>
        @csrf
        {{ $form->marker() }}
        <x-admin.card title="Add a slot" sub="The label customers read, e.g. 9 AM - 12 PM, is made from the times.">
            @include('admin.delivery.partials.slot-fields', ['form' => $form, 'slot' => null])

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Add slot</button>
            </div>
        </x-admin.card>
    </form>

    <x-admin.import-form
        :action="route('admin.delivery.slots.import')"
        :headings="\Florex\Delivery\Http\Livewire\Admin\SlotsTable::HEADINGS"
        matched-on="Starts, Ends, Available from and Available until"
    />

    <livewire:admin.delivery.slots-table />
</x-admin.layout>
