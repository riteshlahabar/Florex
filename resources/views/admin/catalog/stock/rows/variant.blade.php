{{-- One variant's stock. The edit icon opens its page, where stock is changed with a reason. --}}
@inject('stockLevels', 'Florex\Catalog\Support\StockLevels')
@php
    $level = $stockLevels->of($row);
    $name = trim($row->product?->name.' - '.$row->name, ' -');
@endphp
<tr wire:key="stock-{{ $row->id }}">
    <td>
        <strong>{{ $row->product?->name }}</strong><br><small class="f-light">{{ $row->name }}</small>
        @unless ($row->is_active) <span class="badge badge-light-secondary">Off sale</span> @endunless
    </td>
    <td>{{ $row->sku }}</td>
    <td class="text-end">{{ $row->stock }}</td>
    <td class="text-end">{{ $row->reserved_stock }}</td>
    <td class="text-end">{{ $row->availableStock() }}</td>
    <td><span class="badge {{ $level->badge() }}">{{ $level->label() }}</span></td>
    <td><div class="row-actions"><x-admin.row-edit :href="route('admin.catalog.stock.show', $row)" :name="'the stock of '.$name" /></div></td>
</tr>
