<x-admin.layout title="Offers" :breadcrumbs="['Promotions' => null, 'Offers' => null]">
    <x-admin.card title="Offers" sub="The shop's Offers page: each offer is a banner and a set of products.">
        <x-slot:actions>
            <a href="{{ route('admin.offers.collections.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add an offer</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.offers.collections.import')"
        :headings="\Florex\Offers\Http\Livewire\Admin\OffersTable::HEADINGS"
        matched-on="Title"
    />

    <livewire:admin.offers.offers-table />
</x-admin.layout>
