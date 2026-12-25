<?php

declare(strict_types=1);

namespace Florex\Payments\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use App\Support\Money;
use Florex\Orders\Support\OrderStatusLabel;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Florex\Payments\Repositories\Admin\PaymentAdminRepository;
use Florex\Payments\Support\PaymentMethodLabel;

/**
 * Every payment started, paid or not. Export only: an imported payment would be
 * money nobody received.
 */
class PaymentsTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('created_at', 'Started')->sortable(),
            Column::make('order_number', 'Order')->sortable(),
            Column::make('customer', 'Customer'),
            Column::make('razorpay_payment_id', 'Razorpay payment ID')->sortable(),
            Column::make('amount_paise', 'Amount')->sortable()->numeric(),
            Column::make('method', 'Method')->sortable(),
            Column::make('status', 'Status')->sortable(),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(PaymentAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.payments.rows.payment';
    }

    protected function filterOptions(): array
    {
        return [
            'status' => ['label' => 'Status', 'options' => PaymentStatus::options()],
            'method' => ['label' => 'Method', 'options' => PaymentMethodLabel::options()],
            'refund' => ['label' => 'Refund', 'options' => [
                PaymentAdminRepository::REFUND_DUE => 'To be refunded',
                PaymentAdminRepository::REFUND_PENDING => 'Pending',
                PaymentAdminRepository::REFUND_FAILED => 'Failed',
                PaymentAdminRepository::REFUND_DONE => 'Refunded',
            ]],
            'from' => ['label' => 'Started from', 'type' => 'date'],
            'to' => ['label' => 'Started to', 'type' => 'date'],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No payments yet. A payment is listed here as soon as a customer places an order.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Order, customer, phone or Razorpay ID';
    }

    protected function exportHeadings(): array
    {
        return [
            'Started', 'Paid on', 'Order', 'Order status', 'Customer', 'Customer phone', 'Amount (INR)', 'Method',
            'Test payment', 'Status', 'Razorpay payment ID', 'Razorpay order ID', 'Refunded (INR)', 'Refund status', 'Refunded on',
        ];
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Payment $row */
        /** @var Refund|null $last */
        $last = $row->refunds->sortBy('id')->last();
        $done = $row->refunds->where('status', RefundStatus::Processed);
        $refunded = $done->reduce(fn (Money $sum, Refund $refund): Money => $sum->plus($refund->amount_paise), Money::zero());

        return [
            Dates::dateTime($row->created_at),
            Dates::dateTime($row->verified_at),
            $row->order?->order_number,
            $row->order === null ? null : OrderStatusLabel::for($row->order->status),
            $row->order?->user?->name,
            $row->order?->user?->phone,
            $row->amount_paise->rupees(),
            PaymentMethodLabel::for($row->method),
            $row->isTest() ? 'Yes' : 'No',
            $row->status->label(),
            $row->razorpay_payment_id,
            $row->razorpay_order_id,
            $refunded->rupees(),
            $last?->status->label(),
            Dates::dateTime($done->last()?->processed_at),
        ];
    }
}
