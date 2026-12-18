@php($editing = $banner !== null)
@php($heading = $editing ? 'Edit '.$banner->title : 'Add a banner')

<x-admin.layout :title="$heading" :breadcrumbs="['Content' => null, 'Banners' => route('admin.content.banners.index'), $heading => null]">
    <form method="POST" action="{{ $editing ? route('admin.content.banners.update', $banner) : route('admin.content.banners.store') }}"
          class="theme-form" enctype="multipart/form-data">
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

                <x-admin.image-upload name="image" label="Desktop image" :current="$banner?->image" :required="true"
                                      help="Wide landscape image. JPG, PNG or WebP. Larger photos are reduced to under 2 MB." />
                <x-admin.image-upload name="mobile_image" label="Mobile image" :current="$banner?->mobile_image"
                                      help="Optional portrait image for phones. Without one, the desktop image is cropped to fit." />

                <x-admin.field name="cta_text" label="Button label" help="Optional. Shows a button; needs a redirect link.">
                    <input id="cta_text" class="form-control" name="cta_text" value="{{ old('cta_text', $banner?->cta_text) }}"
                           aria-invalid="{{ $errors->has('cta_text') ? 'true' : 'false' }}" aria-describedby="cta_text-error">
                </x-admin.field>
                <x-admin.field name="cta_link" label="Redirect link" help="Optional. Where a tap on the banner goes, e.g. /shop.">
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
                <x-admin.field name="sort_order" label="Display order" col="col-md-2" :required="true">
                    <input id="sort_order" class="form-control" name="sort_order" value="{{ old('sort_order', $banner?->sort_order ?? 0) }}" inputmode="numeric" required
                           aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
                </x-admin.field>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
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

    @if ($editing)
        <x-admin.card title="Delete this banner">
            @error('banner')
                <div class="alert alert-light-danger" role="alert">{{ $message }}</div>
            @enderror
            <p class="f-light">Permanent - the banner and its images are removed. Not possible while a homepage section lists it; switch it off instead.</p>
            <form method="POST" action="{{ route('admin.content.banners.destroy', $banner) }}"
                  onsubmit="return confirm('Delete {{ e($banner->title) }} permanently?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Delete banner</button>
            </form>
        </x-admin.card>
    @endif
</x-admin.layout>
