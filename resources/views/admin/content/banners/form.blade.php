@php($editing = $banner !== null)
@php($heading = $editing ? 'Edit '.$banner->title : 'Add a banner')

<x-admin.layout :title="$heading" :breadcrumbs="['Content' => null, 'Banners' => route('admin.content.banners.index'), $heading => null]">
    <form method="POST" action="{{ $editing ? route('admin.content.banners.update', $banner) : route('admin.content.banners.store') }}"
          class="theme-form">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <x-admin.card :title="$heading">
            <div class="row g-3">
                <x-admin.field name="title" label="Heading" :required="true">
                    <input id="title" class="form-control" name="title" value="{{ old('title', $banner?->title) }}" required
                           aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}" aria-describedby="title-error">
                </x-admin.field>
                <x-admin.field name="subtitle" label="Subheading">
                    <input id="subtitle" class="form-control" name="subtitle" value="{{ old('subtitle', $banner?->subtitle) }}" aria-describedby="subtitle-error">
                </x-admin.field>

                <x-admin.field name="image" label="Image" :required="true" col="col-12" help="Upload images in the media library first.">
                    <select id="image" class="form-select" name="image" required aria-describedby="image-error" aria-invalid="{{ $errors->has('image') ? 'true' : 'false' }}">
                        <option value="">Choose an image</option>
                        @if ($banner?->image && ! array_key_exists($banner->image, $libraryImages))
                            <option value="{{ $banner->image }}" @selected(old('image', $banner->image) === $banner->image)>{{ $banner->image }}</option>
                        @endif
                        @foreach ($libraryImages as $path => $label)
                            <option value="{{ $path }}" @selected(old('image', $banner?->image) === $path)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-admin.field>

                <x-admin.field name="cta_text" label="Button label">
                    <input id="cta_text" class="form-control" name="cta_text" value="{{ old('cta_text', $banner?->cta_text) }}"
                           aria-invalid="{{ $errors->has('cta_text') ? 'true' : 'false' }}" aria-describedby="cta_text-error">
                </x-admin.field>
                <x-admin.field name="cta_link" label="Button link" help="A page on the site, e.g. /shop.">
                    <input id="cta_link" class="form-control" name="cta_link" value="{{ old('cta_link', $banner?->cta_link) }}"
                           aria-invalid="{{ $errors->has('cta_link') ? 'true' : 'false' }}" aria-describedby="cta_link-error">
                </x-admin.field>

                <x-admin.field name="starts_at" label="Shows from" col="col-md-5" help="dd-mm-yyyy HH:mm. Empty shows now.">
                    <input id="starts_at" class="form-control" name="starts_at" placeholder="dd-mm-yyyy HH:mm" value="{{ old('starts_at', \App\Support\Dates::dateTime($banner?->starts_at)) }}"
                           aria-invalid="{{ $errors->has('starts_at') ? 'true' : 'false' }}" aria-describedby="starts_at-error">
                </x-admin.field>
                <x-admin.field name="ends_at" label="Shows until" col="col-md-5" help="Empty never ends.">
                    <input id="ends_at" class="form-control" name="ends_at" placeholder="dd-mm-yyyy HH:mm" value="{{ old('ends_at', \App\Support\Dates::dateTime($banner?->ends_at)) }}"
                           aria-invalid="{{ $errors->has('ends_at') ? 'true' : 'false' }}" aria-describedby="ends_at-error">
                </x-admin.field>
                <x-admin.field name="sort_order" label="Order" col="col-md-2">
                    <input id="sort_order" class="form-control" name="sort_order" value="{{ old('sort_order', $banner?->sort_order ?? 0) }}" inputmode="numeric"
                           aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
                </x-admin.field>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active', $banner?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">On the slider</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Save banner' : 'Add banner' }}</button>
                <a href="{{ route('admin.content.banners.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
