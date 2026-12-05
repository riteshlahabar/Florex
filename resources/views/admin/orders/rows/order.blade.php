<tr>
    <td><a href="{{ route('admin.orders.show', $row->order_number) }}"><strong>{{ $row->order_number }}</strong></a></td>
    <td>{{ \App\Support\Dates::dateTime($row->placed_at) }}</td>
    <td>
        {{ \App\Support\Dates::date($row->delivery_date) }}<br>
        <span class="sub">{{ $row->slot?->label }}</span>
    </td>
    <td>
        {{ $row->recipient_name }}<br>
        <span class="sub">{{ $row->recipient_phone }}</span>
    </td>
    <td style="text-align:right">{{ $row->total_paise->format() }}</td>
    <td>{{ \Florex\Orders\Http\Livewire\Admin\OrdersTable::label($row->status) }}</td>
</tr>
