<x-admin.layout title="Sub-categories" :breadcrumbs="['Catalogue' => null, 'Sub-categories' => null]">
    @if ($parentsHoldingProducts->isNotEmpty())
        <div class="alert alert-light-warning" role="alert">
            <p class="mb-1">These products need a sub-category. They are still in the shop, but cannot be saved in admin until you choose one.</p>
            @foreach ($parentsHoldingProducts as $parent)
                <p class="mb-0">
                    <strong>{{ $parent->name }}</strong>: {{ $parent->products_count }} {{ Str::plural('product', $parent->products_count) }} to reassign.
                    <a class="text-decoration-underline" href="{{ route('admin.catalog.products.index', ['filters' => ['category' => $parent->id, 'placement' => 'missing']]) }}">Show {{ $parent->products_count === 1 ? 'it' : 'them' }}</a>
                </p>
            @endforeach
        </div>
    @endif

    <x-admin.card title="Sub-categories">
        <x-slot:sub>Smaller groups inside a category, such as Red Roses under Roses.</x-slot:sub>
        <x-slot:actions>
            <a href="{{ route('admin.catalog.sub-categories.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add a sub-category</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.catalog.sub-categories.import')"
        :headings="app(\Florex\Catalog\Imports\SubCategoryImporter::class)->headings()"
        matched-on="Category and Parent"
    />

    <livewire:admin.catalog.sub-categories-table />
</x-admin.layout>
