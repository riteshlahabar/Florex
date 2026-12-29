<?php

declare(strict_types=1);

namespace Florex\Payments\Repositories\Admin;

use App\Support\Admin\Reports\PeriodUnit;
use App\Support\Admin\Reports\ReportSource;
use App\Support\Admin\TableQuery;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Payments by day, month or method: received, failed, not paid, and what of the
 * received money went back. Received means verified by the server, as everywhere.
 *
 * A payment counts on its payment date: the day the money was received or, when
 * none was, the day the payment was started. Its refunds count beside it, whenever
 * they were made, so received less refunded is what FLOREX kept of those payments.
 */
class PaymentsReportRepository extends ReportSource
{
    public const string BY_DAY = 'day';

    public const string BY_MONTH = 'month';

    public const string BY_METHOD = 'method';

    public const string ONLINE = 'online';

    public const string CASH = 'cash';

    public const string TEST = 'test';

    private const string PAYMENT_DATE = 'coalesce(payments.verified_at, payments.created_at)';

    protected function rows(TableQuery $query): Builder
    {
        $key = match ($this->text($query, 'by')) {
            self::BY_METHOD => "coalesce(payments.method, '')",
            self::BY_MONTH => PeriodUnit::Month->sql(self::PAYMENT_DATE, $this->driver()),
            default => PeriodUnit::Day->sql(self::PAYMENT_DATE, $this->driver()),
        };

        $payments = DB::table('payments')
            ->leftJoinSub($this->refunds(), 'money_back', 'money_back.payment_id', '=', 'payments.id')
            ->selectRaw("{$key} as row_key")
            ->selectRaw('case when payments.verified_at is not null then 1 else 0 end as is_received')
            ->selectRaw(
                'case when payments.verified_at is null and payments.status = ? then 1 else 0 end as is_failed',
                [PaymentStatus::Failed->value],
            )
            ->addSelect(['payments.amount_paise', 'money_back.refunded_sum', 'money_back.pending_sum']);

        $this->period($query)->within($payments, DB::raw(self::PAYMENT_DATE));
        $this->only($payments, $this->text($query, 'kind'));

        $received = 'sum(case when is_received = 1 then amount_paise else 0 end)';

        return DB::query()->fromSub($payments, 'paid')
            ->groupBy('row_key')
            ->select('row_key')
            ->selectRaw('count(*) as payments_count')
            ->selectRaw('sum(is_received) as received_count')
            ->selectRaw('sum(is_failed) as failed_count')
            ->selectRaw('count(*) - sum(is_received) - sum(is_failed) as unpaid_count')
            ->selectRaw("{$received} as received_sum")
            ->selectRaw('coalesce(sum(refunded_sum), 0) as refunded_sum')
            ->selectRaw('coalesce(sum(pending_sum), 0) as pending_sum')
            ->selectRaw("{$received} - coalesce(sum(refunded_sum), 0) as kept_sum");
    }

    protected function defaultOrder(TableQuery $query): array
    {
        return $this->text($query, 'by') === self::BY_METHOD ? ['received_sum' => 'desc'] : ['row_key' => 'desc'];
    }

    private function refunds(): Builder
    {
        $sum = 'sum(case when refunds.status = ? then refunds.amount_paise else 0 end)';

        return DB::table('refunds')
            ->groupBy('refunds.payment_id')
            ->select('refunds.payment_id')
            ->selectRaw("{$sum} as refunded_sum", [RefundStatus::Processed->value])
            ->selectRaw("{$sum} as pending_sum", [RefundStatus::Pending->value]);
    }

    /**
     * Razorpay's money, old cash and test payments are never added together.
     */
    private function only(Builder $payments, string $kind): void
    {
        match ($kind) {
            self::TEST => $payments->where('payments.method', Payment::METHOD_TEST),
            self::CASH => $payments->where('payments.method', Payment::METHOD_CASH),
            default => $payments->where(fn (Builder $online) => $online
                ->whereNull('payments.method')
                ->orWhereNotIn('payments.method', [Payment::METHOD_TEST, Payment::METHOD_CASH])),
        };
    }
}
