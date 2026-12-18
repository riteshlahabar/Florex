{{--
    A product's photos, by kind. One main image per device (desktop is
    required, mobile optional); any number of gallery photos per device, in
    order. Phones fall back to the desktop photos, cropped, when no mobile ones
    exist. Every upload previews before it is saved.
--}}
@php
    use Florex\Catalog\Enums\ProductImageKind;
    $byKind = $product->allImages->sortBy([['sort_order', 'asc'], ['id', 'asc']])->groupBy(fn ($image) => $image->kind->value);
@endphp

<x-admin.card title="Photos">
    {{-- A refused upload shows under its own file input below; anything else shows here. --}}
    @if ($errors->has('photo') && old('photo_kind') === null)
        <div class="alert alert-light-danger" role="alert">{{ $errors->first('photo') }}</div>
    @endif

    {{-- Two columns, as on Add a product: main desktop | main mobile, desktop | mobile gallery. One on phones. --}}
    <div class="row g-3 mb-3">
    @foreach (ProductImageKind::cases() as $kind)
        @php
            $photos = $byKind->get($kind->value, collect());
            $refused = $errors->has('photo') && old('photo_kind') === $kind->value;
        @endphp
        <div class="col-md-6 pb-3 border-bottom" data-photo-kind="{{ $kind->value }}">
            <h5 class="mb-2">
                {{ $kind->label() }}
                @if ($kind === ProductImageKind::MainDesktop)<span class="txt-danger">*</span>@endif
            </h5>
            <p class="f-light mb-3">
                @switch($kind)
                    @case(ProductImageKind::MainDesktop) Required. The cover in the shop grid and the first photo on the product page. @break
                    @case(ProductImageKind::MainMobile) Optional. Shown on phones instead of the main desktop image. @break
                    @case(ProductImageKind::GalleryDesktop) Optional, any number. Extra photos on the product page. @break
                    @case(ProductImageKind::GalleryMobile) Optional, any number. Extra photos on phones; without them phones use the desktop gallery. @break
                @endswitch
            </p>

            @foreach ($photos as $image)
                <div class="d-flex flex-wrap align-items-end gap-3 mb-3">
                    <img src="{{ asset($image->path) }}" alt="{{ $image->alt }}" width="90" height="90" class="b-r-10 border object-fit-cover">
                    <form novalidate method="POST" action="{{ route('admin.catalog.products.images.update', [$product, $image]) }}" class="d-flex flex-wrap align-items-end gap-2">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="form-label" for="image-alt-{{ $image->id }}">Description</label>
                            <input id="image-alt-{{ $image->id }}" class="form-control form-control-sm" name="photo_alt" value="{{ $image->alt }}" maxlength="255">
                        </div>
                        @unless ($kind->isMain())
                            <div style="width: 90px">
                                <label class="form-label" for="image-order-{{ $image->id }}">Order</label>
                                <input id="image-order-{{ $image->id }}" class="form-control form-control-sm" name="photo_order" value="{{ $image->sort_order }}" inputmode="numeric">
                            </div>
                        @endunless
                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                    </form>
                    @unless ($kind === ProductImageKind::MainDesktop)
                        <form novalidate method="POST" action="{{ route('admin.catalog.products.images.destroy', [$product, $image]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                        </form>
                    @endunless
                </div>
            @endforeach

                <form novalidate method="POST" action="{{ route('admin.catalog.products.images.store', $product) }}" enctype="multipart/form-data"
                      class="d-flex flex-wrap align-items-end gap-2" data-image-upload>
                    @csrf
                    <input type="hidden" name="photo_kind" value="{{ $kind->value }}">
                    <img src="" alt="" width="60" height="60" data-preview class="b-r-10 border object-fit-cover d-none">
                    <div data-invalid="{{ $refused ? 'true' : 'false' }}">
                        <label class="form-label" for="photo-{{ $kind->value }}">
                            {{ $kind->isMain() ? ($photos->isEmpty() ? 'Upload' : 'Replace with') : 'Add a photo' }}
                        </label>
                        <input id="photo-{{ $kind->value }}" class="form-control form-control-sm" type="file" name="photo"
                               accept="image/jpeg,image/png,image/webp" required
                               aria-invalid="{{ $refused ? 'true' : 'false' }}" aria-describedby="photo-{{ $kind->value }}-error">
                        @if ($refused)
                            <div class="invalid-feedback d-block" id="photo-{{ $kind->value }}-error" role="alert">{{ $errors->first('photo') }}</div>
                        @endif
                    </div>
                    <div>
                        <label class="form-label" for="photo-alt-{{ $kind->value }}">Description</label>
                        <input id="photo-alt-{{ $kind->value }}" class="form-control form-control-sm" name="photo_alt" maxlength="255">
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">{{ $kind->isMain() && $photos->isNotEmpty() ? 'Replace' : 'Upload' }}</button>
                </form>
        </div>
    @endforeach
    </div>

    @error('photo_kind')
        <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
    @enderror
    <p class="f-light mb-0">{{ \App\Support\Images\ImageStore::HELP }} Gallery photos show in order, lowest first.</p>
</x-admin.card>
