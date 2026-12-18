{{--
    The three-dots menu of one order's actions (OrderAdminMenu). Each item opens a
    shared popup from admin.orders.modals.actions. Nothing is drawn when no action
    is open to this admin for this order.

    $labelled  true for a labelled "Actions" button (the order page) rather than the row icon
--}}
@php($groups = \Florex\Orders\Support\OrderAdminMenu::for($order, auth('admin')->user()))

@if ($groups !== [])
    <div class="dropdown order-action-menu">
        <button type="button" @class(['btn btn-outline-primary d-inline-flex align-items-center gap-2' => $labelled ?? false, 'row-icon' => ! ($labelled ?? false)])
                data-bs-toggle="dropdown" aria-expanded="false" data-bs-popper-config='{"strategy":"fixed"}'
                title="Order actions" aria-label="Actions for order {{ $order->order_number }}">
            @if ($labelled ?? false)<span>Actions</span>@endif
            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            @foreach ($groups as $items)
                @if (! $loop->first)<li><hr class="dropdown-divider"></li>@endif
                @foreach ($items as $item)
                    <li>
                        <button type="button" @class(['dropdown-item', 'txt-danger' => $item['danger']])
                                data-bs-toggle="modal" data-bs-target="#{{ $item['modal'] }}"
                                data-order-key="{{ $item['data']['order-key'] ?? $order->order_number }}" data-order-number="{{ $order->order_number }}"
                                @foreach ($item['data'] as $name => $value) @continue($name === 'order-key') data-{{ $name }}="{{ $value }}" @endforeach>
                            {{ $item['label'] }}
                        </button>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
