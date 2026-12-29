<?php

declare(strict_types=1);

namespace Florex\Payments\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Reports\PeriodUnit;
use App\Support\Admin\Reports\ReportTable;
use App\Support\Money;
use Florex\Admin\Enums\AdminAbility;
use Florex\Payments\Repositories\Admin\PaymentsReportRepository;
use Florex\Payments\Support\PaymentMethodLabel;

/**
 * Money received, failed, waiting and returned, to compare with Razorpay's own
 * totals. The payments one by one, with their Razorpay IDs, are on Orders > Payments.
 */
class PaymentsReport extends ReportTable
{
    private const array BY = [
        PaymentsReportRepository::BY_DAY => 'Day',
        PaymentsReportRepository::BY_MONTH => 'Month',
        PaymentsReportRepository::BY_METHOD => 'Method',
    ];

    private const array KINDS = [
        PaymentsReportRepository::ONLINE => 'Online (Razorpay)',
        PaymentsReportRepository::CASH => 'Cash (old orders)',
        PaymentsReportRepository::TEST => 'Test (no money taken)',
    ];

    protected function ability(): AdminAbility
    {
        return AdminAbility::ViewPayments;
    }

    protected function basis(): string
    {
        $kind = match ($this->chosen('kind', self::KINDS)) {
            PaymentsReportRepository::CASH => 'Cash on old orders only.',
            PaymentsReportRepository::TEST => 'Test payments only: no money was taken for these.',
            default => 'Online payments only; old cash and test payments are left out.',
        };

        return "By payment date: the day the money was received or, when none was, the day the payment was started. {$kind} "
            .'Received includes orders cancelled later. Refunds count beside their payment, whenever they were made. '
            .'Kept is received less refunded.';
    }

    protected function columns(): array
    {
        return [
            Column::make('row_key', self::BY[$this->by()])->sortable(),
            Column::make('payments_count', 'Payments')->sortable()->numeric(),
            Column::make('received_count', 'Paid')->sortable()->numeric(),
            Column::make('failed_count', 'Failed')->sortable()->numeric(),
            Column::make('unpaid_count', 'Not paid')->sortable()->numeric(),
            Column::make('received_sum', 'Received')->sortable()->numeric(),
            Column::make('refunded_sum', 'Refunded')->sortable()->numeric(),
            Column::make('pending_sum', 'Refund pending')->sortable()->numeric(),
            Column::make('kept_sum', 'Kept')->sortable()->numeric(),
        ];
    }

    protected function moneyColumns(): array
    {
        return ['received_sum', 'refunded_sum', 'pending_sum', 'kept_sum'];
    }

    protected function source(): PaymentsReportRepository
    {
        return app(PaymentsReportRepository::class);
    }

    protected function filterOptions(): array
    {
        return [
            ...$this->periodFilters(),
            'by' => ['label' => 'Show by', 'required' => true, 'options' => self::BY],
            'kind' => ['label' => 'Payments', 'required' => true, 'options' => self::KINDS],
        ];
    }

    protected function totals(): array
    {
        $sum = $this->source()->totals($this->tableQuery(), [
            'received_count', 'failed_count', 'received_sum', 'refunded_sum', 'pending_sum', 'kept_sum',
        ]);

        return [
            'Paid' => $sum['received_count'],
            'Failed' => $sum['failed_count'],
            'Received' => Money::fromPaise($sum['received_sum']),
            'Refunded' => Money::fromPaise($sum['refunded_sum']),
            'Refund pending' => Money::fromPaise($sum['pending_sum']),
            'Kept' => Money::fromPaise($sum['kept_sum']),
        ];
    }

    protected function cells(object $row): array
    {
        $key = (string) $row->row_key;

        return [
            'row_key' => match ($this->by()) {
                PaymentsReportRepository::BY_METHOD => PaymentMethodLabel::for($key),
                PaymentsReportRepository::BY_MONTH => PeriodUnit::Month->name($key),
                default => PeriodUnit::Day->name($key),
            },
            'payments_count' => (int) $row->payments_count,
            'received_count' => (int) $row->received_count,
            'failed_count' => (int) $row->failed_count,
            'unpaid_count' => (int) $row->unpaid_count,
            'received_sum' => Money::fromPaise((int) $row->received_sum),
            'refunded_sum' => Money::fromPaise((int) $row->refunded_sum),
            'pending_sum' => Money::fromPaise((int) $row->pending_sum),
            'kept_sum' => Money::fromPaise((int) $row->kept_sum),
        ];
    }

    private function by(): string
    {
        return $this->chosen('by', self::BY);
    }
}
