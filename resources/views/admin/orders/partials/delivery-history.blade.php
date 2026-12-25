{{--
    Each delivery attempt with its proof or failure, and every change of delivery
    person. Staff only. Orders delivered before proof was kept say so.
--}}
@php
    use App\Support\Dates;
    use Florex\Orders\Enums\DeliveryOutcome;
    use Florex\Orders\Enums\OrderStatus;
    $isDelivered = in_array($order->status, [OrderStatus::Delivered, OrderStatus::Completed], true);
    $hasProof = $order->deliveryAttempts->contains('outcome', DeliveryOutcome::Delivered);
@endphp

@if ($order->deliveryAttempts->isNotEmpty() || $isDelivered)
    <x-admin.card title="Delivery attempts" body-class="p-0">
        @if ($order->deliveryAttempts->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-primary">
                        <tr>
                            <th scope="col">When</th>
                            <th scope="col">Planned for</th>
                            <th scope="col">Delivery person</th>
                            <th scope="col">Result</th>
                            <th scope="col">Remarks</th>
                            <th scope="col">Recorded by</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($order->deliveryAttempts as $attempt)
                        <tr>
                            <td class="text-nowrap">{{ Dates::dateTime($attempt->attempted_at) }}</td>
                            <td>{{ Dates::date($attempt->delivery_date) }}<br><small class="f-light">{{ $attempt->slot?->label }}</small></td>
                            <td>{{ $attempt->staff?->label() ?? 'Not assigned' }}</td>
                            <td>
                                {{ $attempt->outcome->label() }}<br>
                                <small class="f-light">{{ $attempt->outcome === DeliveryOutcome::Delivered ? 'Received by '.$attempt->received_by : $attempt->failure_reason?->label() }}</small>
                            </td>
                            <td>{{ $attempt->remarks }}</td>
                            <td>{{ $attempt->recordedBy?->name ?? 'Unknown' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($isDelivered && ! $hasProof)
            <p class="f-light p-3 mb-0">Delivered {{ Dates::dateTime($order->delivered_at) }}. No proof of delivery was recorded.</p>
        @endif
    </x-admin.card>
@endif

@if ($order->deliveryAssignments->isNotEmpty())
    <x-admin.card title="Delivery person changes" body-class="p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-primary">
                    <tr>
                        <th scope="col">When</th>
                        <th scope="col">From</th>
                        <th scope="col">To</th>
                        <th scope="col">Changed by</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($order->deliveryAssignments as $change)
                    <tr>
                        <td class="text-nowrap">{{ Dates::dateTime($change->created_at) }}</td>
                        <td>{{ $change->fromStaff?->label() ?? 'Nobody' }}</td>
                        <td>{{ $change->toStaff?->label() ?? 'Nobody' }}</td>
                        <td>{{ $change->assignedBy?->name ?? 'Unknown' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-admin.card>
@endif
