<x-admin.layout title="Pages">
    <h1>Pages</h1>
    <p class="sub">Information pages such as About, Delivery and Policies. Each is published at its own address.</p>

    <p><a href="{{ route('admin.content.pages.create') }}" class="btn brand">Add a page</a></p>

    <x-admin.import-form
        :action="route('admin.content.pages.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\PagesTable::HEADINGS"
        matched-on="Slug"
    />

    <livewire:admin.content.pages-table />
</x-admin.layout>
