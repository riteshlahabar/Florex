@php($editing = $category !== null)
@php($heading = $editing ? 'Edit '.$category->name : 'Add a category')

<x-admin.layout :title="$heading" :breadcrumbs="['Catalogue' => null, 'Categories' => route('admin.catalog.categories.index'), $heading => null]">
    <form novalidate
        method="POST"
        action="{{ $editing ? route('admin.catalog.categories.update', $category) : route('admin.catalog.categories.store') }}"
        class="theme-form"
        enctype="multipart/form-data"
    >
        @csrf
        @if ($editing)
            @method('PATCH')
        @endif

        <x-admin.card :title="$heading">

            <div class="row g-3">
                @include('admin.catalog.categories.fields')
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Save category' : 'Add category' }}</button>
                <a href="{{ route('admin.catalog.categories.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>

    @if ($editing)
        <x-admin.card title="Delete this category">
            @error('category')
                <div class="alert alert-light-danger" role="alert">{{ $message }}</div>
            @enderror
            <p class="f-light">Permanent. Only possible when no products, offers or homepage sections use it - otherwise switch it off instead.</p>
            <form novalidate method="POST" action="{{ route('admin.catalog.categories.destroy', $category) }}"
                  onsubmit="return confirm({{ Illuminate\Support\Js::from("Delete {$category->name} permanently?") }});">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Delete category</button>
            </form>
        </x-admin.card>
    @endif
</x-admin.layout>
