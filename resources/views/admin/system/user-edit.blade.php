@php($heading = 'Edit '.$person->name)
<x-admin.layout :title="$heading" :breadcrumbs="['System' => null, 'Admin users' => route('admin.system.users.index'), $heading => null]">
    <form novalidate method="POST" action="{{ route('admin.system.users.update', $person) }}" class="theme-form">
        @csrf
        @method('PATCH')

        <x-admin.card :title="$heading">
            @include('admin.system.user-fields', ['form' => \App\Support\Admin\FormState::main('admin-user')])

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Save admin user</button>
                <a href="{{ route('admin.system.users.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
