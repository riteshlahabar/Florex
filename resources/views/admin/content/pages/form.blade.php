@php($editing = $page !== null)
@php($heading = $editing ? 'Edit '.$page->title : 'Add a page')

<x-admin.layout :title="$heading" :breadcrumbs="['Content' => null, 'Pages' => route('admin.content.pages.index'), $heading => null]">
    <form method="POST" action="{{ $editing ? route('admin.content.pages.update', $page) : route('admin.content.pages.store') }}"
          class="theme-form">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <x-admin.card :title="$heading">
            <x-slot:sub>
                The body accepts simple HTML: headings, paragraphs, lists, links, tables and images.
                Scripts, styles and embedded frames are removed when you save.
            </x-slot:sub>

            <div class="row g-3">
                <x-admin.field name="title" label="Title" :required="true">
                    <input id="title" class="form-control" name="title" value="{{ old('title', $page?->title) }}" required
                           aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}" aria-describedby="title-error">
                </x-admin.field>
                <x-admin.field name="slug" label="Address" help="The page lives at /this-slug. Empty makes one from the title.">
                    <input id="slug" class="form-control" name="slug" value="{{ old('slug', $page?->slug) }}"
                           aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}" aria-describedby="slug-error">
                </x-admin.field>

                <x-admin.field name="body" label="Body" col="col-12">
                    <textarea id="body" class="form-control font-monospace" name="body" rows="16"
                              aria-invalid="{{ $errors->has('body') ? 'true' : 'false' }}" aria-describedby="body-error">{{ old('body', $page?->body) }}</textarea>
                </x-admin.field>
            </div>
        </x-admin.card>

        <x-admin.card title="Search listing">
            <div class="row g-3">
                <x-admin.field name="meta_title" label="Meta title">
                    <input id="meta_title" class="form-control" name="meta_title" value="{{ old('meta_title', $page?->meta_title) }}" aria-describedby="meta_title-error">
                </x-admin.field>
                <x-admin.field name="meta_description" label="Meta description">
                    <input id="meta_description" class="form-control" name="meta_description" value="{{ old('meta_description', $page?->meta_description) }}" aria-describedby="meta_description-error">
                </x-admin.field>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" id="is_published" type="checkbox" role="switch" name="is_published" value="1" @checked(old('is_published', $page?->is_published ?? true))>
                        <label class="form-check-label" for="is_published">Published</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Save page' : 'Add page' }}</button>
                <a href="{{ route('admin.content.pages.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
