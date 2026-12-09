<x-admin.layout title="Media library" :breadcrumbs="['Content' => null, 'Media library' => null]">
    <form method="POST" action="{{ route('admin.content.media.store') }}" enctype="multipart/form-data" class="theme-form">
        @csrf
        <x-admin.card title="Media library">
            <x-slot:sub>
                Upload an image once and use its path wherever an image is asked for &mdash; a
                product photo, a banner, a category tile. An image still in use cannot be deleted.
            </x-slot:sub>

            <div class="row g-3">
                <x-admin.field name="image" label="Image" :required="true" help="JPG, PNG, WebP or GIF, up to 4 MB.">
                    <input id="image" class="form-control" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,.gif" required
                           aria-invalid="{{ $errors->has('image') ? 'true' : 'false' }}" aria-describedby="image-error">
                </x-admin.field>
                <x-admin.field name="alt" label="Description" help="What the image shows, for screen readers.">
                    <input id="alt" class="form-control" name="alt" value="{{ old('alt') }}" maxlength="255"
                           aria-invalid="{{ $errors->has('alt') ? 'true' : 'false' }}" aria-describedby="alt-error">
                </x-admin.field>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Upload</button>
            </div>
        </x-admin.card>
    </form>

    <livewire:admin.content.media-table />
</x-admin.layout>
