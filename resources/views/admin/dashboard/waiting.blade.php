{{--
    Dashboard cards for what is waiting on staff, each linking to the list it was
    counted from. Test orders count here: they are on those lists too.

    $ordersByStatus   status => orders, whenever placed
    $pendingApprovals customers waiting for approval
    $stockAlerts      ['low' => .., 'out' => ..] variants on sale
    $refunds          ['due' => .., 'pending' => ..] payments
--}}
@php
    use Florex\Catalog\Actions\CountStockAlertsAction;
    use Florex\Catalog\Enums\StockLevel;
    use Florex\Customers\Actions\CountPendingApprovalsAction;
    use Florex\Orders\Enums\OrderStatus;
    use Florex\Orders\Support\OrderStatusLabel;
    use Florex\Payments\Repositories\Admin\PaymentAdminRepository;
@endphp

@isset($ordersByStatus)
    <div class="col">
        <x-admin.widget label="Total orders" :value="array_sum($ordersByStatus)" note="Paid or not"
            tone="primary" icon="c-invoice" :href="route('admin.orders.index')" />
    </div>
    @foreach ([
        ['Awaiting packing', OrderStatus::awaitingPackingStatuses(), 'secondary'],
        ['Awaiting delivery', OrderStatus::awaitingDeliveryStatuses(), 'success'],
    ] as [$label, $statuses, $tone])
        @php
            $waiting = [];
            foreach ($statuses as $status) {
                $waiting[$status->value] = $ordersByStatus[$status->value] ?? 0;
            }
            $waiting = array_filter($waiting);
        @endphp
        <div class="col">
            <x-admin.widget :label="$label" :value="array_sum($waiting)" :tone="$tone" icon="c-invoice">
                @foreach ($waiting as $status => $count)
                    <a href="{{ route('admin.orders.index', ['filters' => ['status' => $status]]) }}" class="f-w-500 d-block mt-1 txt-{{ $tone }}">{{ OrderStatusLabel::for($status) }}: {{ $count }}</a>
                @endforeach
            </x-admin.widget>
        </div>
    @endforeach
@endisset
@isset($pendingApprovals)
    <div class="col">
        <x-admin.widget label="Customers to approve" :value="$pendingApprovals" tone="warning" icon="c-customer"
            :href="route('admin.customers.index', ['filters' => CountPendingApprovalsAction::FILTERS])" action="Review" />
    </div>
@endisset
@isset($stockAlerts)
    <div class="col">
        <x-admin.widget label="Low stock" :value="$stockAlerts['low']" tone="warning" icon="c-profit"
            :href="route('admin.catalog.stock.index', ['filters' => CountStockAlertsAction::filters(StockLevel::LowStock)])" />
    </div>
    <div class="col">
        <x-admin.widget label="Out of stock" :value="$stockAlerts['out']" tone="secondary" icon="c-profit"
            :href="route('admin.catalog.stock.index', ['filters' => CountStockAlertsAction::filters(StockLevel::OutOfStock)])" />
    </div>
@endisset
@isset($refunds)
    <div class="col">
        <x-admin.widget label="Payments to refund" :value="$refunds['due']" tone="secondary" icon="c-revenue"
            :href="route('admin.payments.index', ['filters' => ['refund' => PaymentAdminRepository::REFUND_DUE]])" />
    </div>
    <div class="col">
        <x-admin.widget label="Refunds pending" :value="$refunds['pending']" tone="primary" icon="c-revenue"
            :href="route('admin.payments.index', ['filters' => ['refund' => PaymentAdminRepository::REFUND_PENDING]])" />
    </div>
@endisset
