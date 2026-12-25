@php($heading = 'Edit '.$person->name)
<x-admin.layout :title="$heading" :breadcrumbs="['Delivery' => null, 'Delivery staff' => route('admin.delivery.staff'), $heading => null]">
    <form novalidate method="POST" action="{{ route('admin.delivery.staff.update', $person) }}" class="theme-form">
        @csrf
        @method('PATCH')

        <x-admin.card :title="$heading">
            @include('admin.delivery.partials.staff-fields', ['form' => \App\Support\Admin\FormState::main('delivery-staff'), 'person' => $person])

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Save person</button>
                <a href="{{ route('admin.delivery.staff') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
