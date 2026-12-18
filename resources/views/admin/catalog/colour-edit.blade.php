@php($heading = 'Edit '.$colour->name)

<x-admin.layout :title="$heading" :breadcrumbs="['Catalogue' => null, 'Colours' => route('admin.catalog.colours.index'), $heading => null]">
    <x-admin.card :title="$heading">
        <form novalidate method="POST" action="{{ route('admin.catalog.colours.update', $colour) }}" class="theme-form">
            @csrf
            @method('PATCH')
            @include('admin.catalog.colour-fields', ['colour' => $colour])

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Save colour</button>
                <a href="{{ route('admin.catalog.colours.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </x-admin.card>
</x-admin.layout>
