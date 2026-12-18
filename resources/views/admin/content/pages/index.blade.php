<x-admin.layout title="Pages" :breadcrumbs="['Content' => null, 'Pages' => null]">
    <x-admin.card title="Pages" sub="Information pages such as About, Delivery and Policies. Each is published at its own address.">
        <x-slot:actions>
            <a href="{{ route('admin.content.pages.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add a page</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.content.pages.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\PagesTable::HEADINGS"
        matched-on="Title"
    />

    <livewire:admin.content.pages-table />
</x-admin.layout>
