<x-admin.layout title="Banners">
    <h1>Banners</h1>
    <p class="sub">The slides at the top of the homepage. A schedule shows a banner only between its start and end.</p>

    <p><a href="{{ route('admin.content.banners.create') }}" class="btn brand">Add a banner</a></p>

    <x-admin.import-form
        :action="route('admin.content.banners.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\BannersTable::HEADINGS"
        matched-on="Title"
    />

    <livewire:admin.content.banners-table />
</x-admin.layout>
