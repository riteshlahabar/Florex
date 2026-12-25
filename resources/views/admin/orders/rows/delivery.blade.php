{{--
    One order on the deliveries screen. In the planned order each new date, slot
    and PIN code starts with a heading row; sorted by a column there are none. The
    tick box belongs to the assign form above the table (form="assign-many-form").
--}}
@php
    use App\Support\Dates;
    use Florex\Orders\Support\OrderBadge;
    use Florex\Orders\Support\OrderStatusLabel;
    $groupOf = fn ($order) => $order->delivery_date->format('Y-m-d').'-'.$order->delivery_slot_id.'-'.$order->pincode;
    $startsGroup = $sortKey === '' && ($loop->first || $groupOf($rows[$loop->index - 1]) !== $groupOf($row));
@endphp
@if ($startsGroup)
    <tr wire:key="group-{{ $groupOf($row) }}" class="table-light">
        <th scope="rowgroup" colspan="{{ count($columns) }}">{{ Dates::date($row->delivery_date) }} &middot; {{ $row->slot?->label }} &middot; {{ $row->pincode }}</th>
    </tr>
@endif
<tr wire:key="delivery-{{ $row->id }}">
    <td>
        @if ($row->status->isAssignable() && auth('admin')->user()?->can('orders.fulfil'))
            <input class="form-check-input" type="checkbox" name="orders[]" value="{{ $row->order_number }}" form="assign-many-form" aria-label="Select order {{ $row->order_number }}">
        @endif
    </td>
    <td>
        @if (auth('admin')->user()?->can('orders.view'))
            <a href="{{ route('admin.orders.show', $row->order_number) }}"><strong>{{ $row->order_number }}</strong></a>
        @else
            <strong>{{ $row->order_number }}</strong>
        @endif
    </td>
    <td>{{ Dates::date($row->delivery_date) }}<br><small class="f-light">{{ $row->slot?->label }}</small></td>
    <td>{{ $row->recipient_name }}<br><small class="f-light">{{ $row->recipient_phone }}</small></td>
    <td>{{ $row->pincode }}<br><small class="f-light">{{ $row->area }}</small></td>
    <td><span class="badge {{ OrderBadge::status($row->status) }}">{{ OrderStatusLabel::for($row->status) }}</span></td>
    <td>{{ $row->deliveryStaff?->label() ?? 'Not assigned' }}</td>
    <td>
        <div class="row-actions">
            @include('admin.orders.partials.action-menu', ['order' => $row])
        </div>
    </td>
</tr>
