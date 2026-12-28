{{-- Copy the product, or put it away without losing its history. --}}
<x-admin.card title="Duplicate or archive">
    <p class="f-light">
        Duplicate makes a copy to edit: off sale, with no stock.
        {{ $product->archived_at ? 'This product is archived: restoring puts it back in the list, off sale.' : 'Archive takes it out of the shop and the product list and keeps its orders and reviews.' }}
    </p>
    <form novalidate method="POST" action="{{ route('admin.catalog.products.duplicate', $product) }}" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-outline-primary">Duplicate</button>
    </form>
    <form novalidate method="POST" class="d-inline"
          action="{{ route($product->archived_at ? 'admin.catalog.products.restore' : 'admin.catalog.products.archive', $product) }}">
        @csrf
        <button type="submit" class="btn btn-outline-primary">{{ $product->archived_at ? 'Restore' : 'Archive' }}</button>
    </form>
</x-admin.card>
