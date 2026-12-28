{{-- One payment and its refunds. $refusal says why it cannot be refunded; null when it can. --}}
@php
    use App\Support\Admin\FormState;
    use App\Support\Dates;
    use Florex\Orders\Support\OrderBadge;
    use Florex\Orders\Support\OrderStatusLabel;
    use Florex\Payments\Support\PaymentMethodLabel;
    use Florex\Payments\Support\RefundableAmount;
    $order = $payment->order;
    $admin = auth('admin')->user();
    $form = FormState::for('payment-refund-modal');
    $left = RefundableAmount::of($payment)->format();
    $canRefund = $refusal === null && $admin?->can('payments.refund');
    $title = 'Payment for '.$order->order_number;
@endphp

<x-admin.layout :title="$title" :breadcrumbs="['Orders' => null, 'Payments' => route('admin.payments.index'), $title => null]">
    @if ($payment->isTest())
        <div class="alert alert-light-warning txt-warning border-left-warning" role="alert">
            <strong>Test payment - no money was taken.</strong> It was recorded because Razorpay is in bypass mode.
        </div>
    @endif

    <div class="row">
        <div class="col-xl-5">
            <x-admin.card title="Payment">
                <dl class="row mb-0">
                    <dt class="col-5 f-light fw-normal">Status</dt>
                    <dd class="col-7 text-end"><span class="badge {{ $payment->status->badge() }}">{{ $payment->status->label() }}</span></dd>
                    <dt class="col-5 f-light fw-normal">Amount</dt>
                    <dd class="col-7 text-end">{{ $payment->amount_paise->format() }}</dd>
                    <dt class="col-5 f-light fw-normal">Method</dt>
                    <dd class="col-7 text-end">{{ PaymentMethodLabel::for($payment->method) }}</dd>
                    <dt class="col-5 f-light fw-normal">Started</dt>
                    <dd class="col-7 text-end">{{ Dates::dateTime($payment->created_at) }}</dd>
                    <dt class="col-5 f-light fw-normal">Paid on</dt>
                    <dd class="col-7 text-end">{{ Dates::dateTime($payment->verified_at) ?? 'Not paid' }}</dd>
                    <dt class="col-5 f-light fw-normal">Razorpay payment ID</dt>
                    <dd class="col-7 text-end text-break">{{ $payment->razorpay_payment_id ?? '—' }}</dd>
                    <dt class="col-5 f-light fw-normal">Razorpay order ID</dt>
                    <dd class="col-7 text-end text-break mb-0">{{ $payment->razorpay_order_id ?? '—' }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Order">
                <dl class="row mb-0">
                    <dt class="col-5 f-light fw-normal">Order</dt>
                    <dd class="col-7 text-end">
                        @if ($admin?->can('orders.view'))
                            <a href="{{ route('admin.orders.show', $order->order_number) }}">{{ $order->order_number }}</a>
                        @else
                            {{ $order->order_number }}
                        @endif
                    </dd>
                    <dt class="col-5 f-light fw-normal">Order status</dt>
                    <dd class="col-7 text-end"><span class="badge {{ OrderBadge::status($order->status) }}">{{ OrderStatusLabel::for($order->status) }}</span></dd>
                    <dt class="col-5 f-light fw-normal">Payment status</dt>
                    <dd class="col-7 text-end"><span class="badge {{ OrderBadge::payment($order->payment_status) }}">{{ $order->payment_status->label() }}</span></dd>
                    <dt class="col-5 f-light fw-normal">Customer</dt>
                    <dd class="col-7 text-end mb-0">
                        @if ($order->user && $admin?->can('customers.view'))
                            <a href="{{ route('admin.customers.show', $order->user) }}">{{ $order->user->name ?: $order->user->phone }}</a>
                        @else
                            {{ $order->user?->name ?: $order->user?->phone }}
                        @endif
                    </dd>
                </dl>
            </x-admin.card>
        </div>

        <div class="col-xl-7">
            <x-admin.card title="Refunds">
                @if ($canRefund)
                    <x-slot:actions>
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#payment-refund-modal"
                                data-order-key="{{ $payment->id }}" data-order-number="{{ $order->order_number }}">Refund {{ $left }}</button>
                    </x-slot:actions>
                @endif

                @if ($payment->refunds->isEmpty())
                    <p class="f-light mb-0">No refunds.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-primary">
                                <tr>
                                    <th scope="col">Asked on</th>
                                    <th scope="col">Asked by</th>
                                    <th scope="col" class="text-end">Amount</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Refunded on</th>
                                    <th scope="col">Reason</th>
                                    <th scope="col">Razorpay refund ID</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($payment->refunds as $refund)
                                <tr>
                                    <td class="text-nowrap">{{ Dates::dateTime($refund->created_at) }}</td>
                                    <td>{{ $refund->requestedBy?->name ?? 'Not staff, or not recorded' }}</td>
                                    <td class="text-end">{{ $refund->amount_paise->format() }}</td>
                                    <td><span class="badge {{ $refund->status->badge() }}">{{ $refund->status->label() }}</span></td>
                                    <td class="text-nowrap">{{ Dates::dateTime($refund->processed_at) ?? '—' }}</td>
                                    <td class="text-break">{{ $refund->reason }}</td>
                                    <td class="text-break">{{ $refund->razorpay_refund_id ?? '—' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($refusal !== null)
                    <p class="f-light mt-3 mb-0">{{ $refusal }}</p>
                @endif
            </x-admin.card>
        </div>
    </div>

    @if ($canRefund)
        <x-admin.modal-form id="payment-refund-modal" title="Refund payment" :state="$form" submit="Refund {{ $left }}" submit-class="btn-danger"
                            :action-template="route('admin.payments.refund', '__ORDER__')">
            @if ($form->hasError('refund'))
                <div class="alert alert-light-danger txt-danger" role="alert">{{ $form->errors()->first('refund') }}</div>
            @endif
            <p>Refund {{ $left }}, all that is left of this payment? If somebody may have refunded it in Razorpay already, check there first.</p>
            <div class="row g-3">
                <x-admin.field name="refund_reason" id="refund-reason" label="Reason (the customer sees it)" :required="true" col="col-12" :form="$form">
                    <textarea id="refund-reason" class="form-control" name="refund_reason" rows="2" maxlength="500" required
                              @if ($form->hasError('refund_reason')) aria-invalid="true" aria-describedby="refund-reason-error" @endif>{{ $form->old('refund_reason') }}</textarea>
                </x-admin.field>
            </div>
        </x-admin.modal-form>
    @endif
</x-admin.layout>
