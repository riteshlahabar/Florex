<tr>
    <td><a href="{{ route('admin.orders.show', $row->order_number) }}"><strong>{{ $row->order_number }}</strong></a></td>
    <td>{{ \App\Support\Dates::dateTime($row->placed_at) }}</td>
    <td>
        {{ \App\Support\Dates::date($row->delivery_date) }}<br>
        <small class="f-light">{{ $row->slot?->label }}</small>
    </td>
    <td>
        {{ $row->recipient_name }}<br>
        <small class="f-light">{{ $row->recipient_phone }}</small>
    </td>
    <td class="text-end">{{ $row->total_paise->format() }}</td>
    <td><span class="badge badge-light-primary">{{ \Florex\Orders\Http\Livewire\Admin\OrdersTable::label($row->status) }}</span></td>
</tr>
