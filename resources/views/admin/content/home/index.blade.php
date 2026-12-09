<x-admin.layout title="Homepage" :breadcrumbs="['Content' => null, 'Homepage' => null]">
    <x-admin.card title="Homepage">
        <x-slot:sub>
            The homepage is these sections, top to bottom by order. The website and the app's
            home screen both read this list, so a change here shows on both.
        </x-slot:sub>
        <x-slot:actions>
            <a href="{{ route('admin.content.home.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add a section</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.content.home.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\HomeSectionsTable::HEADINGS"
        matched-on="Type and Title"
    />

    <livewire:admin.content.home-sections-table />
</x-admin.layout>
