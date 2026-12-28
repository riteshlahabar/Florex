@php($customerName = $customer->name ?: 'No name yet')

<x-admin.layout :title="'Customer '.($customer->name ?: $customer->email)" :heading="$customerName"
                :breadcrumbs="['Customers' => null, 'All customers' => route('admin.customers.index'), $customerName => null]">
    <div class="row">
        <div class="col-xl-4">
            <x-admin.card :title="$customerName">
                <x-slot:sub>
                    <span class="badge {{ $customer->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $customer->isDeleted() ? 'Deleted' : ($customer->is_active ? 'Active' : 'Disabled') }}</span>
                </x-slot:sub>

                <p class="mb-0">
                    <code>{{ $customer->email }}</code>
                    @if ($customer->phone) &middot; <code>{{ $customer->phone }}</code> @endif
                    <br><span class="f-light">
                        joined {{ \App\Support\Dates::date($customer->created_at) }}
                        &middot; last sign-in {{ \App\Support\Dates::dateTime($customer->last_login_at) ?? 'never' }}
                    </span>
                </p>
                <p class="mt-3 mb-0">
                    {{ $customer->customer_type?->label() }}
                    @if ($customer->business_name) &middot; {{ $customer->business_name }} @endif
                    @if ($customer->gstin) <br>GSTIN <code>{{ $customer->gstin }}</code> @endif
                </p>

                @if ($customer->isDeleted())
                    <p class="f-light mt-3 mb-0">The customer deleted this account on {{ \App\Support\Dates::dateTime($customer->deleted_at) }}. Its orders and payments are kept.</p>
                @elseif (auth('admin')->user()?->can('customers.manage'))
                    <form novalidate method="POST" action="{{ route('admin.customers.toggle', $customer) }}" class="mt-4">
                        @csrf
                        @if ($customer->is_active)
                            <button type="submit" class="btn btn-outline-danger">Disable this account</button>
                            <p class="f-light mt-2 mb-0">Signs them out everywhere and stops them signing in.</p>
                        @else
                            <button type="submit" class="btn btn-success">Enable this account</button>
                        @endif
                    </form>
                @endif
            </x-admin.card>

            <x-admin.card title="Approval">
                @unless ($customer->isDeleted())
                    <x-slot:sub><span class="badge {{ $customer->approval_status->badge() }}">{{ $customer->approval_status->label() }}</span></x-slot:sub>
                @endunless
                @include('admin.customers.approval')
            </x-admin.card>

            <x-admin.card title="Saved addresses">
                @forelse ($customer->addresses as $address)
                    <p @class(['mb-0' => $loop->last])>
                        <strong>{{ $address->label ?: 'Address' }}</strong>
                        @if ($address->is_default) <span class="badge badge-light-success">Default</span> @endif<br>
                        {{ $address->recipient_name }}, <code>{{ $address->recipient_phone }}</code><br>
                        <span class="f-light">
                            <x-address-lines :of="$address" />
                        </span>
                    </p>
                @empty
                    <p class="f-light mb-0">No saved addresses.</p>
                @endforelse
            </x-admin.card>
        </div>

        <div class="col-xl-8">
            <x-admin.card :title="'Orders ('.$customer->orders_count.')'">
                @if ($customer->orders->isEmpty())
                    <div class="text-center py-5"><p class="f-light">No orders yet.</p></div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="bg-primary">
                                <tr>
                                    <th scope="col">Order</th>
                                    <th scope="col">Placed</th>
                                    <th scope="col">Delivery</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($customer->orders as $order)
                                <tr>
                                    <td><a href="{{ route('admin.orders.show', $order->order_number) }}" class="font-monospace">{{ $order->order_number }}</a></td>
                                    <td>{{ \App\Support\Dates::dateTime($order->placed_at) }}</td>
                                    <td>{{ \App\Support\Dates::date($order->delivery_date) }}</td>
                                    <td><span class="badge badge-light-primary">{{ \Florex\Orders\Support\OrderStatusLabel::for($order->status) }}</span></td>
                                    <td class="text-end">{{ $order->total_paise->format() }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($customer->orders_count > $customer->orders->count())
                        <p class="f-light mt-3 mb-0">Showing the latest {{ $customer->orders->count() }}. Search the orders list by recipient phone for the rest.</p>
                    @endif
                @endif
            </x-admin.card>
        </div>
    </div>
</x-admin.layout>
