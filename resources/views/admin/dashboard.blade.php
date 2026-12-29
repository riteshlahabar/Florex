{{--
    Cuba's default dashboard: a welcome banner beside the quick actions, a row
    of `widget-1` stat cards, the New orders card (start or cancel, rule 5),
    then the next three delivery days as capacity
    cards. Sales are real sales by order date, as the sales report counts them. Each block appears only when the signed-in role may act on it (the
    controller leaves the others unset; the shortcuts check abilities).

    Cuba's widget ring ships four tones: primary, secondary, success, warning.
--}}
<x-admin.layout title="Dashboard" :breadcrumbs="['Dashboard' => null]">
    <div class="row g-4 mb-4">
        <div class="col-xl-5">
            @include('admin.dashboard.greeting')
        </div>
        <div class="col-xl-7">
            @include('admin.dashboard.shortcuts')
        </div>
    </div>

    <div class="row row-cols-xxl-5 row-cols-lg-3 row-cols-sm-2 row-cols-1 g-4 mb-4">
        @isset($newOrdersCount)
            {{-- Rule 5: paid orders waiting on a human, started on the card below. --}}
            <div class="col">
                <x-admin.widget label="New paid orders" :value="$newOrdersCount"
                    tone="primary" icon="c-invoice" href="#new-orders" action="Review" />
            </div>
            <div class="col">
                <x-admin.widget label="Paid orders today" :value="$salesToday"
                    :note="isset($today) ? \App\Support\Money::fromPaise($today['total_paise'])->format() : null"
                    tone="secondary" icon="c-revenue" />
            </div>
        @endisset
        @isset($last30)
            <div class="col">
                <x-admin.widget label="Sales, last 30 days" :value="\App\Support\Money::fromPaise($last30['total_paise'])->format()"
                    :note="$last30['count'].' '.\Illuminate\Support\Str::plural('order', $last30['count'])"
                    tone="success" icon="c-profit" :href="route('admin.reports.sales')" action="Report" />
            </div>
            <div class="col">
                <x-admin.widget label="Average order, last 30 days" :value="$averageOrder->format()"
                    tone="warning" icon="c-revenue" :href="route('admin.reports.sales')" action="Report" />
            </div>
        @endisset
        @include('admin.dashboard.waiting')
        @isset($pendingReviews)
            <div class="col">
                <x-admin.widget label="Reviews waiting" :value="$pendingReviews"
                    tone="warning" icon="c-customer" :href="route('admin.reviews.queue')" action="Moderate" />
            </div>
        @endisset
        @isset($newEnquiries)
            <div class="col">
                <x-admin.widget label="New messages" :value="$newEnquiries"
                    tone="primary" icon="c-customer" :href="route('admin.customers.messages.index', ['filters' => ['state' => 'new']])" action="Read" />
            </div>
        @endisset
    </div>

    @if (($testSales['count'] ?? 0) > 0)
        <p class="f-light mb-4">
            Test orders are not in these sales figures:
            <a href="{{ route('admin.reports.sales', ['filters' => ['kind' => \Florex\Orders\Support\SaleRule::TEST]]) }}">{{ $testSales['count'] }}
                test {{ \Illuminate\Support\Str::plural('order', $testSales['count']) }} in the last 30 days, {{ \App\Support\Money::fromPaise($testSales['total_paise'])->format() }}</a>,
            no money taken.
        </p>
    @endif

    @isset($newOrders)
        <div class="mb-4">
            @include('admin.dashboard.new-orders')
        </div>

        {{-- Outside the card, once per page: the popups its buttons open. --}}
        @include('admin.orders.modals.confirm')
        @include('admin.orders.modals.actions')
    @endisset

    @isset($outlook)
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
            <div>
                <h5 class="mb-1">Next three delivery days</h5>
                <span class="f-light">Booked against capacity.</span>
            </div>
            <a href="{{ route('admin.delivery.calendar') }}" class="btn btn-outline-primary btn-sm">
                <i data-feather="calendar"></i> Open the calendar
            </a>
        </div>
        <div class="row g-4 mb-5">
            @foreach ($outlook as $day)
                <div class="col-lg-4">
                    @include('admin.dashboard.outlook-day', ['day' => $day, 'nearPercent' => $nearPercent, 'position' => $loop->index])
                </div>
            @endforeach
        </div>
    @endisset
</x-admin.layout>
