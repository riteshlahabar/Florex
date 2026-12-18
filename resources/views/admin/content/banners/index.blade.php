<x-admin.layout title="Banners" :breadcrumbs="['Content' => null, 'Banners' => null]">
    <x-admin.card title="Banners">
        <x-slot:actions>
            <a href="{{ route('admin.content.banners.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add a banner</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.content.banners.import')"
        :headings="\Florex\Content\Http\Livewire\Admin\BannersTable::HEADINGS"
        matched-on="Title"
    />

    <livewire:admin.content.banners-table />
</x-admin.layout>
