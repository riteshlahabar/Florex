@php
    $statusLabel = setting('orders.status_label.'.$order->status->value, $order->status->value);
    // Colour only: green once FLOREX has said yes, red when the sale is off, amber while someone must act.
    $statusBadge = match ($order->status->value) {
        'confirmed', 'processing', 'packed', 'dispatched', 'delivered' => 'badge-light-success',
        'rejected', 'cancelled' => 'badge-light-danger',
        'expired' => 'badge-light-secondary',
        default => 'badge-light-warning',
    };
@endphp

<x-admin.layout :title="'Order '.$order->order_number" :heading="$order->order_number"
                :breadcrumbs="['Orders' => null, 'All orders' => route('admin.orders.index'), $order->order_number => null]">
    @if ($order->rejection_reason)
        {{-- The customer was told this, so staff must be able to see it. --}}
        <div class="alert alert-light-danger txt-danger border-left-danger" role="alert">Turned down: {{ $order->rejection_reason }}</div>
    @endif

    <div class="row">
        <div class="col-xl-8">
            <x-admin.card body-class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-primary">
                            <tr>
                                <th scope="col">Item</th>
                                <th scope="col" class="text-end">Qty</th>
                                <th scope="col" class="text-end">Unit</th>
                                <th scope="col" class="text-end">Line</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }} <small class="f-light">{{ $item->variant_name }}</small></td>
                                <td class="text-end">{{ $item->quantity }}</td>
                                <td class="text-end">{{ $item->unit_price_paise->format() }}</td>
                                <td class="text-end">{{ $item->line_total_paise->format() }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </x-admin.card>

            @if ($nextStatuses !== [])
                <x-admin.card title="Fulfilment">
                    {{--
                        Only the moves that are legal from the current status, so the screen
                        cannot offer a button the domain will refuse. One form per step,
                        because a select plus a submit would let a stale page post a move
                        that was legal when it rendered.
                    --}}
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($nextStatuses as $next)
                            <form method="POST" action="{{ route('admin.orders.advance', $order->order_number) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="to" value="{{ $next->value }}">
                                <button type="submit" class="btn btn-success">
                                    Mark {{ setting('orders.status_label.'.$next->value, $next->value) }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                </x-admin.card>
            @endif

            @include('admin.orders.actions', ['order' => $order])

            <x-admin.card title="History" body-class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-primary">
                            <tr>
                                <th scope="col">When</th>
                                <th scope="col">Became</th>
                                <th scope="col">Note</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($order->statusHistory->sortBy('id') as $entry)
                            <tr>
                                <td class="text-nowrap">{{ \App\Support\Dates::dateTime($entry->created_at) }}</td>
                                <td>{{ setting('orders.status_label.'.$entry->to_status, $entry->to_status) }}</td>
                                <td>{{ $entry->note }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </x-admin.card>
        </div>

        <div class="col-xl-4">
            <x-admin.card :title="$order->order_number">
                <span class="badge {{ $statusBadge }}">{{ $statusLabel }}</span>
                <span class="badge badge-light-info">{{ $order->payment_status->label() }}</span>
                <span class="badge badge-light-secondary">{{ $order->payment_method->label() }}</span>
                <p class="f-light mt-2 mb-0">
                    placed {{ \App\Support\Dates::dateTime($order->placed_at) }}
                    &middot; {{ $order->total_paise->format() }}
                </p>
            </x-admin.card>

            <x-admin.card title="Delivery">
                {{ \App\Support\Dates::date($order->delivery_date) }}<br>
                <span class="f-light">{{ $order->slot?->label }}</span>
            </x-admin.card>

            <x-admin.card title="Recipient">
                {{ $order->recipient_name }}<br>
                <span class="f-light">
                    {{ $order->recipient_phone }}<br>
                    {{ $order->full_address }}<br>
                    {{ $order->area }}, {{ $order->city ? $order->city.', ' : '' }}{{ $order->state ? $order->state.' ' : '' }}{{ $order->pincode }}
                    @if ($order->landmark)<br>Near {{ $order->landmark }}@endif
                </span>
                @if ($order->special_instructions)
                    <br><strong>{{ $order->special_instructions }}</strong>
                @endif
            </x-admin.card>

            <x-admin.card title="Charges">
                <dl class="row mb-0">
                    <dt class="col-6 f-light fw-normal">Subtotal</dt>
                    <dd class="col-6 text-end">{{ $order->subtotal_paise->format() }}</dd>
                    <dt class="col-6 f-light fw-normal">Discount</dt>
                    <dd class="col-6 text-end">{{ $order->discount_paise->format() }}</dd>
                    <dt class="col-6 f-light fw-normal">Delivery</dt>
                    <dd class="col-6 text-end">{{ $order->delivery_charge_paise->format() }}</dd>
                    <dt class="col-6 f-light fw-normal">Tax</dt>
                    <dd class="col-6 text-end">{{ $order->tax_paise->format() }}</dd>
                    <dd class="col-12 text-end border-top pt-2 mb-0"><strong>{{ $order->total_paise->format() }}</strong></dd>
                </dl>
            </x-admin.card>
        </div>
    </div>
</x-admin.layout>
