@php($editing = $category !== null)
@php($heading = $editing ? 'Edit '.$category->name : 'Add a sub-category')

<x-admin.layout :title="$heading" :breadcrumbs="['Catalogue' => null, 'Sub-categories' => route('admin.catalog.sub-categories.index'), $heading => null]">
    <form
        method="POST"
        action="{{ $editing ? route('admin.catalog.sub-categories.update', $category) : route('admin.catalog.sub-categories.store') }}"
        class="theme-form"
        enctype="multipart/form-data"
    >
        @csrf
        @if ($editing)
            @method('PATCH')
        @endif

        <x-admin.card :title="$heading">
            <div class="row g-3">
                <x-admin.field name="parent_id" label="Parent category" :required="true"
                               help="Products already in the parent will need one of its sub-categories.">
                    <select id="parent_id" class="form-select" name="parent_id" required
                            aria-invalid="{{ $errors->has('parent_id') ? 'true' : 'false' }}"
                            aria-describedby="parent_id-error">
                        <option value="">Choose a category</option>
                        @foreach ($parents as $id => $name)
                            <option value="{{ $id }}" @selected((int) old('parent_id', $category?->parent_id) === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </x-admin.field>

                @include('admin.catalog.categories.fields')
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Save sub-category' : 'Add sub-category' }}</button>
                <a href="{{ route('admin.catalog.sub-categories.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>

    @if ($editing)
        <x-admin.card title="Delete this sub-category">
            @error('category')
                <div class="alert alert-light-danger" role="alert">{{ $message }}</div>
            @enderror
            <p class="f-light">Permanent. Only possible when no products, offers or homepage sections use it - otherwise switch it off instead.</p>
            <form method="POST" action="{{ route('admin.catalog.sub-categories.destroy', $category) }}"
                  onsubmit="return confirm({{ Illuminate\Support\Js::from("Delete {$category->name} permanently?") }});">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Delete sub-category</button>
            </form>
        </x-admin.card>
    @endif
</x-admin.layout>
