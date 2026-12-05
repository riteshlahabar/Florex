<x-admin.layout title="Media library">
    <h1>Media library</h1>
    <p class="sub">
        Upload an image once and use its path wherever an image is asked for &mdash; a
        product photo, a banner, a category tile. An image still in use cannot be deleted.
    </p>

    <form method="POST" action="{{ route('admin.content.media.store') }}" enctype="multipart/form-data" class="card" style="max-width:640px">
        @csrf
        <div class="row">
            <x-admin.field name="image" label="Image" :required="true" help="JPG, PNG, WebP or GIF, up to 4 MB.">
                <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,.gif" required
                       aria-invalid="{{ $errors->has('image') ? 'true' : 'false' }}" aria-describedby="image-error">
            </x-admin.field>
            <x-admin.field name="alt" label="Description" help="What the image shows, for screen readers.">
                <input id="alt" name="alt" value="{{ old('alt') }}" maxlength="255"
                       aria-invalid="{{ $errors->has('alt') ? 'true' : 'false' }}" aria-describedby="alt-error">
            </x-admin.field>
        </div>
        <button type="submit" class="brand">Upload</button>
    </form>

    <livewire:admin.content.media-table />
</x-admin.layout>
