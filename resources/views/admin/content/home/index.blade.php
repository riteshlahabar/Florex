<x-admin.layout title="Homepage">
    <h1>Homepage</h1>
    <p class="sub">
        The homepage is these sections, top to bottom by order. The website and the app's
        home screen both read this list, so a change here shows on both.
    </p>

    <p><a href="{{ route('admin.content.home.create') }}" class="btn brand">Add a section</a></p>

    <x-admin.import-form
        :action="route('admin.content.home.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\HomeSectionsTable::HEADINGS"
        matched-on="Type and Title"
    />

    <livewire:admin.content.home-sections-table />
</x-admin.layout>
