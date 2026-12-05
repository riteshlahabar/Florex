{{--
    A product's photo gallery. The first photo by order is the shop grid's
    cover image.
--}}
<div class="card" style="max-width:860px">
    <h2 style="margin-top:0">Photos</h2>

    @if ($product->images->isEmpty())
        <p class="sub">No photos yet. The shop shows a placeholder until one is added.</p>
    @else
        <div class="scroll">
            <table>
                <thead><tr><th>Photo</th><th>Description and order</th><th></th></tr></thead>
                <tbody>
                @foreach ($product->images as $image)
                    <tr>
                        <td>
                            <img src="{{ asset($image->path) }}" alt="{{ $image->alt }}" style="width:72px;height:72px;object-fit:cover">
                            @if ($loop->first)<br><span class="pill on">Cover</span>@endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.catalog.products.images.update', [$product, $image]) }}">
                                @csrf
                                @method('PATCH')
                                <div class="row">
                                    <div class="field">
                                        <label for="image-alt-{{ $image->id }}">Description</label>
                                        <input id="image-alt-{{ $image->id }}" name="photo_alt" value="{{ $image->alt }}" maxlength="255">
                                    </div>
                                    <div class="field" style="flex:0 1 90px">
                                        <label for="image-order-{{ $image->id }}">Order</label>
                                        <input id="image-order-{{ $image->id }}" name="photo_order" value="{{ $image->sort_order }}" inputmode="numeric">
                                    </div>
                                </div>
                                <button type="submit">Save</button>
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.catalog.products.images.destroy', [$product, $image]) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="no">Remove</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h3>Add a photo</h3>
    <form method="POST" action="{{ route('admin.catalog.products.images.store', $product) }}" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <x-admin.field name="photo" label="Upload" help="JPG, PNG, WebP or GIF, up to 4 MB.">
                <input id="photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,.gif"
                       aria-invalid="{{ $errors->has('photo') ? 'true' : 'false' }}" aria-describedby="photo-error">
            </x-admin.field>
            <x-admin.field name="photo_path" label="Or pick from the media library">
                <select id="photo_path" name="photo_path" aria-describedby="photo_path-error"
                        aria-invalid="{{ $errors->has('photo_path') ? 'true' : 'false' }}">
                    <option value="">&mdash;</option>
                    @foreach ($libraryImages as $path => $label)
                        <option value="{{ $path }}" @selected(old('photo_path') === $path)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-admin.field>
        </div>
        <div class="row">
            <x-admin.field name="photo_alt" label="Description">
                <input id="photo_alt" name="photo_alt" value="{{ old('photo_alt') }}" maxlength="255" aria-describedby="photo_alt-error">
            </x-admin.field>
            <x-admin.field name="photo_order" label="Order" width="120px" help="Empty puts it last.">
                <input id="photo_order" name="photo_order" value="{{ old('photo_order') }}" inputmode="numeric" aria-describedby="photo_order-error">
            </x-admin.field>
        </div>
        <button type="submit" class="brand">Add photo</button>
    </form>
</div>
