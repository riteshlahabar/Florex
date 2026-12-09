{{--
    A product's photo gallery. The first photo by order is the shop grid's
    cover image.
--}}
<x-admin.card title="Photos">
    @if ($product->images->isEmpty())
        <p class="f-light">No photos yet. The shop shows a placeholder until one is added.</p>
    @else
        <div class="table-responsive mb-4">
            <table class="table table-hover">
                <thead class="bg-primary">
                    <tr><th scope="col">Photo</th><th scope="col">Description and order</th><th scope="col"></th></tr>
                </thead>
                <tbody>
                @foreach ($product->images as $image)
                    <tr>
                        <td>
                            <img src="{{ asset($image->path) }}" alt="{{ $image->alt }}" width="72" height="72" class="rounded object-fit-cover">
                            @if ($loop->first)<br><span class="badge badge-light-success">Cover</span>@endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.catalog.products.images.update', [$product, $image]) }}">
                                @csrf
                                @method('PATCH')
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-7">
                                        <label class="form-label" for="image-alt-{{ $image->id }}">Description</label>
                                        <input id="image-alt-{{ $image->id }}" class="form-control form-control-sm" name="photo_alt" value="{{ $image->alt }}" maxlength="255">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label" for="image-order-{{ $image->id }}">Order</label>
                                        <input id="image-order-{{ $image->id }}" class="form-control form-control-sm" name="photo_order" value="{{ $image->sort_order }}" inputmode="numeric">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                    </div>
                                </div>
                            </form>
                        </td>
                        <td class="text-nowrap">
                            <form method="POST" action="{{ route('admin.catalog.products.images.destroy', [$product, $image]) }}" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h5 class="mb-3">Add a photo</h5>
    <form method="POST" action="{{ route('admin.catalog.products.images.store', $product) }}" enctype="multipart/form-data" class="theme-form">
        @csrf
        <div class="row g-3">
            <x-admin.field name="photo" label="Upload" help="JPG, PNG, WebP or GIF, up to 4 MB.">
                <input id="photo" class="form-control" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,.gif"
                       aria-invalid="{{ $errors->has('photo') ? 'true' : 'false' }}" aria-describedby="photo-error">
            </x-admin.field>
            <x-admin.field name="photo_path" label="Or pick from the media library">
                <select id="photo_path" class="form-select" name="photo_path" aria-describedby="photo_path-error"
                        aria-invalid="{{ $errors->has('photo_path') ? 'true' : 'false' }}">
                    <option value="">&mdash;</option>
                    @foreach ($libraryImages as $path => $label)
                        <option value="{{ $path }}" @selected(old('photo_path') === $path)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field name="photo_alt" label="Description" col="col-md-9">
                <input id="photo_alt" class="form-control" name="photo_alt" value="{{ old('photo_alt') }}" maxlength="255" aria-describedby="photo_alt-error">
            </x-admin.field>
            <x-admin.field name="photo_order" label="Order" col="col-md-3" help="Empty puts it last.">
                <input id="photo_order" class="form-control" name="photo_order" value="{{ old('photo_order') }}" inputmode="numeric" aria-describedby="photo_order-error">
            </x-admin.field>
        </div>
        <div class="mt-4">
            <button type="submit" class="btn btn-primary">Add photo</button>
        </div>
    </form>
</x-admin.card>
