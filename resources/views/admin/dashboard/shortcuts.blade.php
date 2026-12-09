{{--
    Quick actions: the screens staff open most, each shown only when the
    signed-in role holds its ability (the same check the sidebar makes).
--}}
@php
    $admin = auth('admin')->user();
    $shortcuts = array_filter([
        ['orders.view', 'admin.orders.index', 'shopping-bag', 'All orders', 'primary'],
        ['catalog.manage', 'admin.catalog.products.create', 'plus-square', 'Add a product', 'success'],
        ['delivery.manage', 'admin.delivery.calendar', 'calendar', 'Delivery calendar', 'info'],
        ['offers.manage', 'admin.offers.coupons.index', 'tag', 'Coupons', 'warning'],
        ['content.manage', 'admin.content.home.index', 'layout', 'Home page', 'secondary'],
        ['customers.view', 'admin.customers.index', 'users', 'Customers', 'danger'],
    ], fn (array $item): bool => $admin->can($item[0]) && \Illuminate\Support\Facades\Route::has($item[1]));
@endphp

@if ($shortcuts !== [])
    <div class="card h-100">
        <div class="card-header pb-0 border-0">
            <h5>Quick actions</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                @foreach ($shortcuts as [$ability, $route, $icon, $label, $tone])
                    <div class="col-md-4 col-6">
                        <a href="{{ route($route) }}" class="florex-shortcut d-flex align-items-center gap-2 p-3 rounded">
                            <span class="florex-shortcut-icon bg-light-{{ $tone }} txt-{{ $tone }} rounded"><i data-feather="{{ $icon }}"></i></span>
                            <span class="f-w-500">{{ $label }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
