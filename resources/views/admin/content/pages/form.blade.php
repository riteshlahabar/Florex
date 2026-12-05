@php($editing = $page !== null)

<x-admin.layout :title="$editing ? 'Edit '.$page->title : 'Add a page'">
    <h1>{{ $editing ? 'Edit '.$page->title : 'Add a page' }}</h1>
    <p class="sub">
        The body accepts simple HTML: headings, paragraphs, lists, links, tables and images.
        Scripts, styles and embedded frames are removed when you save.
    </p>

    <form method="POST" action="{{ $editing ? route('admin.content.pages.update', $page) : route('admin.content.pages.store') }}"
          class="card" style="max-width:860px">
        @csrf
        @if ($editing) @method('PATCH') @endif

        <div class="row">
            <x-admin.field name="title" label="Title" :required="true">
                <input id="title" name="title" value="{{ old('title', $page?->title) }}" required
                       aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}" aria-describedby="title-error">
            </x-admin.field>
            <x-admin.field name="slug" label="Address" help="The page lives at /this-slug. Empty makes one from the title.">
                <input id="slug" name="slug" value="{{ old('slug', $page?->slug) }}"
                       aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}" aria-describedby="slug-error">
            </x-admin.field>
        </div>

        <x-admin.field name="body" label="Body">
            <textarea id="body" name="body" rows="16" class="mono"
                      aria-invalid="{{ $errors->has('body') ? 'true' : 'false' }}" aria-describedby="body-error">{{ old('body', $page?->body) }}</textarea>
        </x-admin.field>

        <h2>Search listing</h2>
        <div class="row">
            <x-admin.field name="meta_title" label="Meta title">
                <input id="meta_title" name="meta_title" value="{{ old('meta_title', $page?->meta_title) }}" aria-describedby="meta_title-error">
            </x-admin.field>
            <x-admin.field name="meta_description" label="Meta description">
                <input id="meta_description" name="meta_description" value="{{ old('meta_description', $page?->meta_description) }}" aria-describedby="meta_description-error">
            </x-admin.field>
        </div>

        <div class="field">
            <label><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page?->is_published ?? true))> Published</label>
        </div>

        <button type="submit" class="go">{{ $editing ? 'Save page' : 'Add page' }}</button>
        <a href="{{ route('admin.content.pages.index') }}" class="btn">Cancel</a>
    </form>
</x-admin.layout>
