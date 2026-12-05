@php($editing = $offer !== null)

<x-admin.layout :title="$editing ? 'Edit '.$offer->title : 'Add an offer'">
    <h1>{{ $editing ? 'Edit '.$offer->title : 'Add an offer' }}</h1>

    <form method="POST" action="{{ $editing ? route('admin.offers.collections.update', $offer) : route('admin.offers.collections.store') }}"
          class="card" style="max-width:760px">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <div class="row">
            <x-admin.field name="title" label="Title" :required="true">
                <input id="title" name="title" value="{{ old('title', $offer?->title) }}" required
                       aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}" aria-describedby="title-error">
            </x-admin.field>
            <x-admin.field name="slug" label="Slug" help="Leave empty to make one from the title.">
                <input id="slug" name="slug" value="{{ old('slug', $offer?->slug) }}"
                       aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}" aria-describedby="slug-error">
            </x-admin.field>
        </div>

        <x-admin.field name="banner" label="Banner image">
            <select id="banner" name="banner" aria-describedby="banner-error" aria-invalid="{{ $errors->has('banner') ? 'true' : 'false' }}">
                <option value="">No banner</option>
                @if ($offer?->banner && ! array_key_exists($offer->banner, $libraryImages))
                    <option value="{{ $offer->banner }}" selected>{{ $offer->banner }}</option>
                @endif
                @foreach ($libraryImages as $path => $label)
                    <option value="{{ $path }}" @selected(old('banner', $offer?->banner) === $path)>{{ $label }}</option>
                @endforeach
            </select>
        </x-admin.field>

        <x-admin.field name="description" label="Description">
            <textarea id="description" name="description" rows="3" aria-describedby="description-error">{{ old('description', $offer?->description) }}</textarea>
        </x-admin.field>

        <x-admin.field name="selection_type" label="Products shown" :required="true">
            <select id="selection_type" name="selection_type" required aria-describedby="selection_type-error"
                    aria-invalid="{{ $errors->has('selection_type') ? 'true' : 'false' }}">
                @foreach (['manual' => 'Hand-picked products', 'category' => 'Products from categories', 'newest' => 'Newest flowers', 'featured' => 'Featured flowers'] as $key => $label)
                    <option value="{{ $key }}" @selected(old('selection_type', $offer?->selection_type?->value ?? 'manual') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </x-admin.field>

        <x-admin.field name="skus" label="Product SKUs" help="Hand-picked only. Separated by commas, in the order to show them.">
            <textarea id="skus" name="skus" rows="2" placeholder="FLO-ROSE-010, FLO-LILY-002"
                      aria-invalid="{{ $errors->has('skus') ? 'true' : 'false' }}" aria-describedby="skus-error">{{ old('skus', $skus) }}</textarea>
        </x-admin.field>

        <x-admin.field name="category_ids" label="Categories" help="Categories only. Hold Ctrl to choose several.">
            <select id="category_ids" name="category_ids[]" multiple size="6" aria-describedby="category_ids-error"
                    aria-invalid="{{ $errors->has('category_ids') ? 'true' : 'false' }}">
                @foreach ($categories as $id => $name)
                    <option value="{{ $id }}" @selected(in_array($id, array_map('intval', (array) old('category_ids', $selectedCategories)), true))>{{ $name }}</option>
                @endforeach
            </select>
        </x-admin.field>

        <div class="row">
            <x-admin.field name="starts_at" label="Starts" help="dd-mm-yyyy HH:mm. Empty starts now.">
                <input id="starts_at" name="starts_at" placeholder="dd-mm-yyyy HH:mm"
                       value="{{ old('starts_at', \App\Support\Dates::dateTime($offer?->starts_at)) }}"
                       aria-invalid="{{ $errors->has('starts_at') ? 'true' : 'false' }}" aria-describedby="starts_at-error">
            </x-admin.field>
            <x-admin.field name="ends_at" label="Ends" help="Empty never ends.">
                <input id="ends_at" name="ends_at" placeholder="dd-mm-yyyy HH:mm"
                       value="{{ old('ends_at', \App\Support\Dates::dateTime($offer?->ends_at)) }}"
                       aria-invalid="{{ $errors->has('ends_at') ? 'true' : 'false' }}" aria-describedby="ends_at-error">
            </x-admin.field>
            <x-admin.field name="sort_order" label="Order" width="120px">
                <input id="sort_order" name="sort_order" value="{{ old('sort_order', $offer?->sort_order ?? 0) }}" inputmode="numeric"
                       aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
            </x-admin.field>
        </div>

        <div class="field">
            <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $offer?->is_active ?? true))> Live on the Offers page</label>
        </div>

        <button type="submit" class="go">{{ $editing ? 'Save offer' : 'Add offer' }}</button>
        <a href="{{ route('admin.offers.collections.index') }}" class="btn">Cancel</a>
    </form>
</x-admin.layout>
