<x-admin.layout title="Offers">
    <h1>Offers</h1>
    <p class="sub">The shop's Offers page: each offer is a banner and a set of products.</p>

    <p><a href="{{ route('admin.offers.collections.create') }}" class="btn brand">Add an offer</a></p>

    <x-admin.import-form
        :action="route('admin.offers.collections.import')"
        :headings="\Florex\Offers\Http\Livewire\Admin\OffersTable::HEADINGS"
        matched-on="Slug"
    />

    <livewire:admin.offers.offers-table />
</x-admin.layout>
