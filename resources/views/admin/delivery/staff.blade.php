@php($form = \App\Support\Admin\FormState::main('delivery-staff'))
<x-admin.layout title="Delivery staff" :breadcrumbs="['Delivery' => null, 'Delivery staff' => null]">
    <form novalidate method="POST" action="{{ route('admin.delivery.staff.store') }}" class="theme-form">
        @csrf
        {{ $form->marker() }}
        <x-admin.card title="Add a delivery person">
            @include('admin.delivery.partials.staff-fields', ['form' => $form, 'person' => null])
            {{-- No switch: a new person is active. The list's toggle turns them off. --}}

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Add person</button>
            </div>
        </x-admin.card>
    </form>

    <x-admin.import-form
        :action="route('admin.delivery.staff.import')"
        :headings="\Florex\Delivery\Http\Livewire\Admin\DeliveryStaffTable::HEADINGS"
        matched-on="Employee ID"
    />

    <livewire:admin.delivery.delivery-staff-table />
</x-admin.layout>
