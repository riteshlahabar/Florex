@php($form = \App\Support\Admin\FormState::main('admin-user'))
<x-admin.layout title="Admin users" :breadcrumbs="['System' => null, 'Admin users' => null]">
    <form novalidate method="POST" action="{{ route('admin.system.users.store') }}" class="theme-form">
        @csrf
        <x-admin.card title="Add an admin user">
            @include('admin.system.user-fields', ['form' => $form, 'person' => null, 'isSelf' => false])
            {{-- No switch: a new person is active. The list's toggle turns them off. --}}

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Add admin user</button>
            </div>
        </x-admin.card>
    </form>

    <livewire:admin.system.admin-users-table />
</x-admin.layout>
