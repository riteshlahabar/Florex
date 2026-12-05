@php($editing = $category !== null)

<x-admin.layout :title="$editing ? 'Edit '.$category->name : 'Add a category'">
    <h1>{{ $editing ? 'Edit '.$category->name : 'Add a category' }}</h1>
    <p class="sub">
        A category is a page in the shop and a filter in the navigation. Its page also
        shows the products of its sub-categories, so a parent is never empty while a
        child has stock.
    </p>

    <form
        method="POST"
        action="{{ $editing ? route('admin.catalog.categories.update', $category) : route('admin.catalog.categories.store') }}"
        class="card"
        style="max-width:760px"
    >
        @csrf
        @if ($editing)
            @method('PATCH')
        @endif

        <div class="row">
            <x-admin.field name="name" label="Name" :required="true">
                <input id="name" name="name" value="{{ old('name', $category?->name) }}"
                       aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                       aria-describedby="name-error" required>
            </x-admin.field>

            <x-admin.field name="slug" label="Slug" help="Leave empty to make one from the name.">
                <input id="slug" name="slug" value="{{ old('slug', $category?->slug) }}"
                       aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}"
                       aria-describedby="slug-error">
            </x-admin.field>
        </div>

        <div class="row">
            <x-admin.field name="parent_id" label="Sits under">
                <select id="parent_id" name="parent_id" aria-describedby="parent_id-error"
                        aria-invalid="{{ $errors->has('parent_id') ? 'true' : 'false' }}">
                    <option value="">Top level</option>
                    {{--
                        The category being edited and its own descendants are
                        not in this list: parenting a category under its own
                        child is a cycle, and descendantIds() would then walk a
                        set that never reaches the root.
                    --}}
                    @foreach ($parents as $id => $name)
                        <option value="{{ $id }}" @selected((int) old('parent_id', $category?->parent_id) === $id)>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
            </x-admin.field>

            <x-admin.field name="sort_order" label="Sort order" width="140px">
                <input id="sort_order" name="sort_order" inputmode="numeric"
                       value="{{ old('sort_order', $category?->sort_order ?? 0) }}"
                       aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}"
                       aria-describedby="sort_order-error">
            </x-admin.field>

            <x-admin.field name="image" label="Image path" help="A path under the media library, e.g. categories/roses.jpg.">
                <input id="image" name="image" value="{{ old('image', $category?->image) }}"
                       aria-invalid="{{ $errors->has('image') ? 'true' : 'false' }}"
                       aria-describedby="image-error">
            </x-admin.field>
        </div>

        <x-admin.field name="description" label="Description">
            <textarea id="description" name="description" rows="4"
                      aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}"
                      aria-describedby="description-error">{{ old('description', $category?->description) }}</textarea>
        </x-admin.field>

        <h2>Search listing</h2>
        <div class="row">
            <x-admin.field name="meta_title" label="Meta title">
                <input id="meta_title" name="meta_title" value="{{ old('meta_title', $category?->meta_title) }}"
                       aria-describedby="meta_title-error">
            </x-admin.field>

            <x-admin.field name="meta_description" label="Meta description">
                <input id="meta_description" name="meta_description"
                       value="{{ old('meta_description', $category?->meta_description) }}"
                       aria-describedby="meta_description-error">
            </x-admin.field>
        </div>

        <div class="field">
            <label>
                <input type="checkbox" name="show_in_menu" value="1"
                       @checked(old('show_in_menu', $category?->show_in_menu ?? true))>
                Show it in the shop navigation
            </label>
            <label>
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $category?->is_active ?? true))>
                Live in the shop
            </label>
        </div>

        <button type="submit" class="go">{{ $editing ? 'Save category' : 'Add category' }}</button>
        <a href="{{ route('admin.catalog.categories.index') }}" class="btn">Cancel</a>
    </form>
</x-admin.layout>
